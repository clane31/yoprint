<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Jobs\ProcessCsvUpload;
use App\Events\CsvStatusUpdated;
use Carbon\Carbon;

class CsvUploadController extends Controller
{
    /**
     * Show the upload page with current upload history.
     */
    public function index()
    {
        $uploads = $this->getUploadHistory();
        return view('csv-upload-index', compact('uploads'));
    }


    /**
     * Handle new CSV file uploads.
     */
    public function upload(Request $request)
    {
        Log::info('CSV upload request received');

        // === Validate files (multiple allowed) ===
        $request->validate([
            'csv_files'   => 'required|array',
            'csv_files.*' => 'file|mimes:csv,txt|max:65536', // 64MB max per file
        ]);

        $files = $request->file('csv_files');
        $uploadedFiles = [];
        $queuedLater = [];

        foreach ($files as $file) {
            if (!$file->isValid()) {
                Log::warning('Invalid file skipped: ' . $file->getClientOriginalName());
                continue;
            }

            // === Store file temporarily in storage ===
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('uploads/csv', $filename);
            $fullPath = Storage::path($path);

            // === Convert to UTF-8 (clean encoding) ===
            $raw = file_get_contents($fullPath);
            $utf8 = mb_convert_encoding($raw, 'UTF-8', 'auto');
            file_put_contents($fullPath, $utf8);

            // === Create batch ID ===
            $batchId = time() . '_' . substr(md5($filename), 0, 8);

            // === Check if a file is currently processing ===
            $processingFile = \Illuminate\Support\Facades\Cache::get('csv_file_currently_processing');
            
            if ($processingFile) {
                // A file is being processed; add this to pending queue
                Log::info("File already processing; adding to pending queue", [
                    'current_processing' => $processingFile,
                    'new_file' => $filename,
                ]);
                
                // Save to history as queued IMMEDIATELY (for UI to show)
                $this->saveUploadRecord($filename, 'queued', $batchId);
                
                // Store pending file in cache list (for job dispatch later)
                $pending = \Illuminate\Support\Facades\Cache::get('csv_pending_files', []);
                $pending[] = [
                    'path' => $fullPath,
                    'filename' => $filename,
                    'batch_id' => $batchId,
                ];
                \Illuminate\Support\Facades\Cache::put('csv_pending_files', $pending, 3600);
                
                $queuedLater[] = $filename;
            } else {
                // No file processing; queue this one immediately
                Log::info("Dispatching ProcessCsvUpload job", [
                    'file' => $filename,
                    'path' => $fullPath,
                    'batch_id' => $batchId,
                ]);

                // === Dispatch async job ===
                ProcessCsvUpload::dispatch($fullPath, $filename, null, $batchId, 0)
                    ->onQueue('csv-processing');

                // === Save to upload history (as queued) ===
                $this->saveUploadRecord($filename, 'queued', $batchId);
                $uploadedFiles[] = $filename;
            }
        }

        $message = "Files uploaded successfully";
        if (!empty($uploadedFiles)) {
            $message .= " and queued: " . implode(', ', $uploadedFiles);
        }
        if (!empty($queuedLater)) {
            $message .= ". Pending (will process after current file): " . implode(', ', $queuedLater);
        }

        if (empty($uploadedFiles) && empty($queuedLater)) {
            return back()->with('error', 'No valid files were uploaded.');
        }

        return back()->with('message', $message);
    }


    /**
     * Save a new upload record into history.json
     */
    private function saveUploadRecord(string $filename, string $status, string $batchId)
    {
        $historyFile = storage_path('app/uploads/csv/history.json');

        // Ensure directory exists
        if (!is_dir(dirname($historyFile))) {
            mkdir(dirname($historyFile), 0755, true);
        }

        // Load existing history
        $history = file_exists($historyFile)
            ? json_decode(file_get_contents($historyFile), true)
            : [];

        // Append new record
        $history[] = [
            'filename' => $filename,
            'status' => $status,
            'uploaded_at' => Carbon::now()->toDateTimeString(),
            'batch_id' => $batchId,
        ];

        file_put_contents($historyFile, json_encode($history, JSON_PRETTY_PRINT));
    }

    /**
     * Update an existing record's status in history.json
     */
    public function updateUploadStatus(string $batchId, string $newStatus)
    {
        $historyFile = storage_path('app/uploads/csv/history.json');

        if (!file_exists($historyFile)) {
            Log::warning("updateUploadStatus: history.json not found");
            return;
        }

        $history = json_decode(file_get_contents($historyFile), true);
        $updated = false;

        foreach ($history as &$record) {
            if ($record['batch_id'] === $batchId) {
                $record['status'] = $newStatus;
                $updated = true;
                break;
            }
        }

        if ($updated) {
            file_put_contents($historyFile, json_encode($history, JSON_PRETTY_PRINT));
            Log::info("Updated upload history for batch {$batchId} to status '{$newStatus}'");
        } else {
            Log::warning("updateUploadStatus: Batch {$batchId} not found in history.json");
        }
    }

    /**
     * Retrieve upload history from history.json
     */
    private function getUploadHistory(): array
    {
        $historyFile = storage_path('app/uploads/csv/history.json');
        if (file_exists($historyFile)) {
            return json_decode(file_get_contents($historyFile), true) ?? [];
        }
        return [];
    }

    /**
     * Return upload history as JSON (for AJAX frontend)
     */
    public function history()
    {
        $history = $this->getUploadHistory();
        return response()
            ->json($history)
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }
}
