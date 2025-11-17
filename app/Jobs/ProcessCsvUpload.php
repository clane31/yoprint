<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use League\Csv\Reader;
use League\Csv\Statement;
use Carbon\Carbon;
use App\Events\CsvStatusUpdated;
use App\Http\Controllers\CsvUploadController;

class ProcessCsvUpload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 600; // 10 minutes per chunk

    protected string $filePath;
    protected string $fileName;
    protected ?string $fileHash;
    protected string $batchId;
    protected int $offset;

    public function __construct(string $filePath, string $fileName, ?string $fileHash, string $batchId, int $offset = 0)
    {
        $this->filePath = $filePath;
        $this->fileName = $fileName;
        $this->fileHash = $fileHash;
        $this->batchId = $batchId;
        $this->offset = $offset;
    }

    public function handle(): void
    {
        $limit = 1000;
        $now = Carbon::now();

        // === For first chunk only: Mark as currently processing ===
        if ($this->offset === 0) {
            // Broadcast that file is queued
            broadcast(new CsvStatusUpdated($this->batchId, 'queued', $this->fileName));
            Log::info("Starting first chunk", ['batch_id' => $this->batchId]);
            
            // Mark this file as currently processing so controller won't queue new ones
            Cache::put('csv_file_currently_processing', $this->batchId, 3600);
            
            // Now broadcast processing status
            broadcast(new CsvStatusUpdated($this->batchId, 'processing', $this->fileName));
            app(CsvUploadController::class)->updateUploadStatus($this->batchId, 'processing');
        }

        Log::info("Processing CSV chunk", [
            'batch_id' => $this->batchId,
            'file' => $this->fileName,
            'offset' => $this->offset,
            'pid' => getmypid(),
        ]);

        // === File check ===
        if (!file_exists($this->filePath)) {
            // Only cleanup for first chunk
            if ($this->offset === 0) {
                Cache::forget('csv_file_currently_processing');
            }
            $this->failJob("File not found: {$this->filePath}");
            return;
        }

        // === Parse CSV ===
        try {
            $csv = Reader::createFromPath($this->filePath, 'r');
            $csv->setHeaderOffset(0);

            $originalHeaders = $csv->getHeader();
            $cleanedHeaders = [];
            foreach ($originalHeaders as $header) {
                $safe = $this->cleanHeaderKey($header);
                $cleanedHeaders[$header] = $safe;
            }

            $stmt = (new Statement())->offset($this->offset)->limit($limit);
            $records = $stmt->process($csv);

            $cleanedRecords = [];
            foreach ($records as $record) {
                $row = [];
                foreach ($record as $key => $value) {
                    $safeKey = $cleanedHeaders[$key] ?? $key;
                    $row[$safeKey] = $value;
                }
                $cleanedRecords[] = $row;
            }
        } catch (\Throwable $e) {
            $this->failJob("CSV parsing error: " . $e->getMessage());
            return;
        }

        // === Allowed columns ===
        $allowed = [
            'UNIQUE_KEY',
            'PRODUCT_TITLE',
            'PRODUCT_DESCRIPTION',
            'STYLE#',
            'SANMAR_MAINFRAME_COLOR',
            'SIZE',
            'COLOR_NAME',
            'PIECE_PRICE',
        ];

        // === Collect valid rows ===
        $rows = [];
        foreach ($cleanedRecords as $record) {
            $record = array_map([$this, 'cleanValue'], $record);
            if (empty($record['UNIQUE_KEY'])) continue;

            $rows[] = [
                'UNIQUE_KEY' => $record['UNIQUE_KEY'],
                'PRODUCT_TITLE' => $record['PRODUCT_TITLE'] ?? null,
                'PRODUCT_DESCRIPTION' => $record['PRODUCT_DESCRIPTION'] ?? null,
                'STYLE#' => $record['STYLE#'] ?? null,
                'SANMAR_MAINFRAME_COLOR' => $record['SANMAR_MAINFRAME_COLOR'] ?? null,
                'SIZE' => $record['SIZE'] ?? null,
                'COLOR_NAME' => $record['COLOR_NAME'] ?? null,
                'PIECE_PRICE' => isset($record['PIECE_PRICE']) ? (float)$record['PIECE_PRICE'] : null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (empty($rows)) {
            Log::info("CSV chunk done — no more rows at offset {$this->offset}");

            broadcast(new CsvStatusUpdated($this->batchId, 'completed', $this->fileName));
            app(CsvUploadController::class)->updateUploadStatus($this->batchId, 'completed');

            @unlink($this->filePath);
            
            // Clear the processing flag
            Cache::forget('csv_file_currently_processing');
            Log::info("Cleared processing flag", ['batch_id' => $this->batchId]);
            
            // === Check if there are pending files to process ===
            $pending = Cache::get('csv_pending_files', []);
            if (!empty($pending)) {
                $nextFile = array_shift($pending);
                Cache::put('csv_pending_files', $pending, 3600);
                
                Log::info("Dispatching next pending file", [
                    'filename' => $nextFile['filename'],
                    'batch_id' => $nextFile['batch_id'],
                ]);
                
                ProcessCsvUpload::dispatch(
                    $nextFile['path'],
                    $nextFile['filename'],
                    null,
                    $nextFile['batch_id'],
                    0
                )->onQueue('csv-processing');
            }
            
            return;
        }

        // === Upsert logic ===
        $keys = array_column($rows, 'UNIQUE_KEY');
        $existing = DB::table('products')->whereIn('UNIQUE_KEY', $keys)->get()->keyBy('UNIQUE_KEY');

        $inserted = $updated = $skipped = 0;
        $upsertData = [];

        foreach ($rows as $row) {
            $exist = $existing->get($row['UNIQUE_KEY']);
            if ($exist) {
                $hasChanges = false;
                foreach ($allowed as $col) {
                    if ($col === 'UNIQUE_KEY') continue;
                    if ($exist->$col != $row[$col]) {
                        $hasChanges = true;
                        break;
                    }
                }

                if ($hasChanges) {
                    $updated++;
                    $upsertData[] = $row;
                } else {
                    $skipped++;
                }
            } else {
                $inserted++;
                $upsertData[] = $row;
            }
        }

        // === Chunked upsert ===
        if (!empty($upsertData)) {
            DB::statement('PRAGMA synchronous = OFF;');
            DB::statement('PRAGMA journal_mode = MEMORY;');

            foreach (array_chunk($upsertData, 100) as $chunk) {
                try {
                    DB::table('products')->upsert(
                        $chunk,
                        ['UNIQUE_KEY'],
                        [
                            'PRODUCT_TITLE',
                            'PRODUCT_DESCRIPTION',
                            'STYLE#',
                            'SANMAR_MAINFRAME_COLOR',
                            'SIZE',
                            'COLOR_NAME',
                            'PIECE_PRICE',
                            'updated_at'
                        ]
                    );
                } catch (\Throwable $e) {
                    Log::error("Upsert failed", ['error' => $e->getMessage()]);
                }
            }
        }

        // === Broadcast progress (live updates) ===
        $summary = [
            'offset' => $this->offset,
            'inserted' => $inserted,
            'updated' => $updated,
            'skipped' => $skipped,
        ];

        Log::info("CSV chunk {$this->offset} processed", $summary);

        // broadcast with same filename (not array)
        broadcast(new CsvStatusUpdated($this->batchId, 'processing', $this->fileName));
        app(CsvUploadController::class)->updateUploadStatus($this->batchId, 'processing');

        // === Dispatch next chunk ===
        ProcessCsvUpload::dispatch(
            $this->filePath,
            $this->fileName,
            $this->fileHash,
            $this->batchId,
            $this->offset + $limit
        )->onQueue('csv-processing');

        return;
    }

    private function failJob(string $reason): void
    {
        Log::error("CSV processing failed: " . $reason, [
            'batch_id' => $this->batchId,
            'file' => $this->fileName,
        ]);

        broadcast(new CsvStatusUpdated($this->batchId, 'failed', $this->fileName));
        app(CsvUploadController::class)->updateUploadStatus($this->batchId, 'failed');
    }

    // Remove any invalid UTF-8 sequences
    private function forceUtf8($string)
    {
        return mb_convert_encoding($string, 'UTF-8', 'UTF-8');
    }

    private function cleanHeaderKey(string $key): string
    {
        $key = $this->forceUtf8($key);

        $key = preg_replace('/[^\p{L}\p{N}_#]/u', '', $key) ?? '';
        $key = str_replace(["\r", "\n", "\t"], '', $key);

        return trim($key);
    }

    private function cleanValue($value)
    {
        if (is_null($value)) return null;

        $value = $this->forceUtf8($value);

        $value = preg_replace('/[\x00-\x1F\x7F]/u', '', $value) ?? '';

        return trim($value);
    }
}
