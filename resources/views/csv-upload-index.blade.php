<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>CSV File Uploader</title>

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Inter', sans-serif;
            background: #f5f7fa;
            min-height: 100vh;
            padding: 40px 20px;
            color: #1e293b;
        }
        .container { max-width: 1200px; margin: 0 auto; }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
        }
        
        .header-content h1 {
            font-size: 28px;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 4px;
        }
        
        .header-content p {
            color: #64748b;
            font-size: 14px;
        }
        
        .upload-btn-top {
            background: #0f172a;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .upload-btn-top:hover {
            background: #1e293b;
            transform: translateY(-1px);
        }
        
        .card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #e2e8f0;
            padding: 32px;
            margin-bottom: 24px;
        }

        .upload-area {
            border: 2px dashed #cbd5e1;
            border-radius: 8px;
            padding: 40px;
            text-align: center;
            background: #f8fafc;
            transition: all 0.2s ease;
            cursor: pointer;
        }
        
        .upload-area:hover {
            border-color: #94a3b8;
            background: #f1f5f9;
        }
        
        .upload-area.dragover {
            border-color: #475569;
            background: #e2e8f0;
        }
        
        .upload-area.loading {
            border-color: #64748b;
            background: #f1f5f9;
            cursor: wait;
        }
        

        
        .upload-icon {
            font-size: 40px;
            margin-bottom: 16px;
            color: #64748b;
        }
        
        .upload-area h3 {
            font-size: 16px;
            color: #0f172a;
            margin-bottom: 8px;
            font-weight: 500;
        }
        
        .upload-area p {
            color: #64748b;
            font-size: 14px;
        }
        
        input[type="file"] { display: none; }

        .alert {
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }
        
        .alert-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
        }

        .filename {
            color: #0f172a;
            font-weight: 500;
            margin-top: 12px;
            font-size: 14px;
        }
        
        .history-section h2 {
            color: #0f172a;
            margin-bottom: 20px;
            font-size: 18px;
            font-weight: 600;
        }

        .table-container {
            overflow-x: auto;
            border-radius: 8px;
            border: 1px solid #000;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }
        
        th, td {
            padding: 12px 16px;
            text-align: left;
            border-bottom: 1px solid #000;
            border-right: 1px solid #000;
            font-size: 14px;
        }
        
        th:last-child, td:last-child {
            border-right: none;
        }
        
        th {
            background: #f8fafc;
            color: #475569;
            font-weight: 600;
            position: sticky;
            top: 0;
            cursor: pointer;
            user-select: none;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.5px;
            border-top: 1px solid #000;
        }
        
        tr:hover {
            background: #f8fafc;
        }
        
        tr:last-child td {
            border-bottom: none;
        }

        .status {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        
        .status-queued {
            background: #f1f5f9;
            color: #475569;
        }
        
        .status-processing {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .status-completed {
            background: #dcfce7;
            color: #166534;
        }
        
        .status-failed {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #94a3b8;
            font-size: 14px;
        }

        @keyframes highlightChange {
            0% { background-color: #fef3c7; }
            100% { background-color: transparent; }
        }
        
        tr.updated {
            animation: highlightChange 0.8s ease-out;
        }
        
        .sort-arrow {
            font-size: 10px;
            margin-left: 4px;
            display: inline-block;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-content">
                <h1>CSV File Uploader</h1>
                <p>Upload and manage your CSV files</p>
            </div>
            <button class="upload-btn-top" onclick="document.getElementById('csvFile').click()">
                <span>↑</span> Upload File
            </button>
        </div>

        <div class="card">
            <form id="uploadForm" enctype="multipart/form-data">
                <div class="upload-area" id="uploadArea">
                    <div class="upload-icon">📄</div>
                    <h3>Drop your CSV file here or click to browse</h3>
                    <p>Maximum file size: 64MB</p>
                    <input type="file" name="csv_file" id="csvFile" accept=".csv" required>
                    <p class="filename" id="filename"></p>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="history-section">
                <h2>Upload History</h2>
                <div class="table-container">
                    <table id="historyTable">
                        <thead>
                            <tr>
                                <th onclick="sortTable('time')" style="cursor: pointer;">
                                    Time <span id="time-arrow">▼</span>
                                </th>
                                <th onclick="sortTable('filename')" style="cursor: pointer;">
                                    File Name <span id="filename-arrow">▼</span>
                                </th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="3" class="empty-state">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div id="pagination" style="margin-top: 15px; text-align: center; font-size: 14px;"></div>
            </div>
        </div>
    </div>

    <!-- ✅ Pusher & Echo -->
    <script src="https://cdn.jsdelivr.net/npm/pusher-js@8.4.0/dist/web/pusher.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.1/dist/echo.iife.js"></script>

    <script>
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('csvFile');
        const uploadForm = document.getElementById('uploadForm'); 
        const filenameDisplay = document.getElementById('filename');
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

        // Prevent normal form reload (fixes DOMException)
        uploadForm.addEventListener('submit', e => e.preventDefault());

        // === Upload handler ===
        function handleUpload(file) {
            if (!file || !file.name.toLowerCase().endsWith('.csv')) {
                alert('Please upload a valid CSV file');
                return;
            }

            //console.log('Uploading file:', file.name);
            filenameDisplay.textContent = '📄 ' + file.name;
            uploadArea.classList.add('loading');

            const formData = new FormData();
            formData.append('csv_files[]', file);
            formData.append('_token', csrfToken);

            // <-- Ensure this route name matches your routes.php: change to route('csv.upload') or correct name
            fetch('{{ route('csv.upload') }}', { method: 'POST', body: formData })
                .then(res => {
                    if (!res.ok) {
                        throw new Error('Network response was not ok: ' + res.status);
                    }
                    return res.text();
                })
                .then(() => {
                    uploadArea.classList.remove('loading');
                })
                .catch(err => {
                    uploadArea.classList.remove('loading');
                    //console.error('Upload failed:', err);
                    alert('Upload failed. Check console for details.');
                });
        }

        // === Drag & Drop + Click handling ===
        // Prevent browser from opening dropped file (global)
        window.addEventListener('dragover', e => e.preventDefault());
        window.addEventListener('drop', e => e.preventDefault());

        // Highlight when dragging over dropzone
        uploadArea.addEventListener('dragenter', e => {
            e.preventDefault();
            e.stopPropagation();
            uploadArea.classList.add('dragover');
        });

        uploadArea.addEventListener('dragover', e => {
            e.preventDefault();
            e.stopPropagation();
            uploadArea.classList.add('dragover');
        });

        // Remove highlight when leaving
        uploadArea.addEventListener('dragleave', e => {
            e.preventDefault();
            e.stopPropagation();
            uploadArea.classList.remove('dragover');
        });

        // Upload box 
        ['drop', 'dragover', 'dragenter', 'dragleave'].forEach(evt => {
            uploadArea.addEventListener(evt, e => {
                e.preventDefault();
                e.stopPropagation();
            });
        });

        // Listen for drop inside uploadArea
        uploadArea.addEventListener('drop', e => {
            uploadArea.classList.remove('dragover');

            const dt = e.dataTransfer;
            const files = dt?.files;

            if (!files || !files.length) {
                //console.log("No file in drop. Event target:", e.target);
                return;
            }

            handleUpload(files[0]);
        });


        // Click-to-open file dialog
        uploadArea.addEventListener('click', () => fileInput.click());
        fileInput.addEventListener('change', e => {
            if (e.target.files.length) handleUpload(e.target.files[0]);
        });

        // Sorting state
        let sortState = { time: 'desc', filename: 'asc' };

        function sortTable(column) {
            const tbody = document.querySelector('#historyTable tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            if (rows.length === 1 && rows[0].querySelector('.empty-state')) return;

            if (column === 'time') {
                sortState.time = sortState.time === 'desc' ? 'asc' : 'desc';
                document.getElementById('filename-arrow').textContent = '▼';
            } else {
                sortState.filename = sortState.filename === 'asc' ? 'desc' : 'asc';
                document.getElementById('time-arrow').textContent = '▼';
            }

            const arrow = document.getElementById(`${column}-arrow`);
            arrow.textContent = sortState[column] === 'asc' ? '▲' : '▼';

            rows.sort((a, b) => {
                if (column === 'time') {
                    const aTime = new Date(a.cells[0].textContent.trim()).getTime();
                    const bTime = new Date(b.cells[0].textContent.trim()).getTime();
                    return sortState.time === 'asc' ? aTime - bTime : bTime - aTime;
                } else {
                    const aVal = a.cells[1].textContent.trim().toLowerCase();
                    const bVal = b.cells[1].textContent.trim().toLowerCase();
                    return sortState.filename === 'asc' ? aVal.localeCompare(bVal) : bVal.localeCompare(aVal);
                }
            });

            tbody.innerHTML = '';
            rows.forEach(r => tbody.appendChild(r));
        }

        // === Refresh upload history ===
        let historyData = [];
        let currentPage = 1;
        const rowsPerPage = 5;
        let lastHistoryCount = 0;

        function refreshHistory() {
            fetch('{{ route('csv.history') }}?_=' + Date.now(), { cache: 'no-store' })
                .then(res => res.json())
                .then(data => {
                    const newData = data.reverse();
                    
                    // Only re-render if count changed or data actually changed
                    if (newData.length !== lastHistoryCount) {
                        historyData = newData;
                        lastHistoryCount = newData.length;
                        currentPage = 1;
                        renderHistoryPage();
                    } else if (JSON.stringify(newData) !== JSON.stringify(historyData)) {
                        // Data changed (status updated), re-render current page
                        historyData = newData;
                        renderHistoryPage();
                    }
                })
                .catch(err => console.error("Failed to fetch upload history:", err));
        }

        function renderHistoryPage() {
            const tbody = document.querySelector('#historyTable tbody');

            if (!historyData.length) {
                tbody.innerHTML = `<tr><td colspan="3" class="empty-state">No uploads yet</td></tr>`;
                document.getElementById('pagination').innerHTML = '';
                return;
            }

            let start = (currentPage - 1) * rowsPerPage;
            let end = start + rowsPerPage;
            let pageData = historyData.slice(start, end);

            tbody.innerHTML = pageData.map(u => `
                <tr data-batch-id="${u.batch_id}">
                    <td>${u.uploaded_at}</td>
                    <td>${u.filename}</td>
                    <td><span class="status status-${u.status.toLowerCase()}">${u.status}</span></td>
                </tr>
            `).join('');

            renderPagination();
        }

        function renderPagination() {
            const totalPages = Math.ceil(historyData.length / rowsPerPage);
            const pagination = document.getElementById('pagination');

            if (totalPages <= 1) {
                pagination.innerHTML = '';
                return;
            }

            let html = `
                <button onclick="changePage(${currentPage - 1})" ${currentPage === 1 ? 'disabled' : ''}>Prev</button>
                <span style="margin: 0 10px;">Page ${currentPage} of ${totalPages}</span>
                <button onclick="changePage(${currentPage + 1})" ${currentPage === totalPages ? 'disabled' : ''}>Next</button>
            `;

            pagination.innerHTML = html;
        }

        function changePage(page) {
            const totalPages = Math.ceil(historyData.length / rowsPerPage);
            if (page < 1 || page > totalPages) return;
            currentPage = page;
            renderHistoryPage();
        }


        // === Update table instantly when broadcast received ===
        // Match by batchId which is unique per upload
        function updateStatusUIByBatchId(batchId, filename, status) {
            if (!batchId) return;

            // Re-fetch history to get latest data with correct batch_id
            fetch('{{ route('csv.history') }}?_=' + Date.now(), { cache: 'no-store' })
                .then(r => r.json())
                .then(data => {
                    historyData = data.reverse();
                    // Find row matching this batch_id
                    const tbody = document.querySelector('#historyTable tbody');
                    let rows = Array.from(tbody.querySelectorAll('tr'));

                    let updated = false;
                    rows.forEach(row => {
                        // Try to match by stored data attribute or by filename
                        const dataAttr = row.getAttribute('data-batch-id');
                        if (dataAttr === batchId) {
                            const statusCell = row.querySelector('.status');
                            if (statusCell) {
                                statusCell.textContent = status.charAt(0).toUpperCase() + status.slice(1);
                                statusCell.className = 'status status-' + status.toLowerCase();
                                row.classList.add('updated');
                                setTimeout(() => row.classList.remove('updated'), 800);
                                updated = true;
                            }
                        }
                    });

                    // If not found in current page, refresh entire history
                    if (!updated) {
                        renderHistoryPage();
                    }
                })
                .catch(e => console.error('Error updating status:', e));
        }

        // === Echo setup (keep as-is) ===
        // Pusher.logToConsole = true;
        window.Pusher = Pusher;
        window.Echo = new Echo({
            broadcaster: 'pusher',
            key: '{{ config("broadcasting.connections.pusher.key") }}',
            wsHost: '{{ config("broadcasting.connections.pusher.options.host", request()->getHost()) }}',
            wsPort: {{ config("broadcasting.connections.pusher.options.port", 6001) }},
            wssPort: {{ config("broadcasting.connections.pusher.options.port", 6001) }},
            forceTLS: false,
            enabledTransports: ['ws', 'wss'],
            disableStats: true,
            cluster: '',
        });

        window.Echo.channel('csv-processing')
            .listen('.status-updated', (e) => {
                // Console.log('CSV Status Event (received):', e);
                // Use batchId as primary identifier (most reliable)
                const batchId = e.batchId;
                const filename = e.filename;
                const status = e.status ? e.status.toLowerCase() : 'pending';
                if (batchId) {
                    updateStatusUIByBatchId(batchId, filename, status);
                }
            });

        // Load history on page open
        document.addEventListener('DOMContentLoaded', refreshHistory);
        
        // Poll for history updates every 1 second
        setInterval(refreshHistory, 1000);
    </script>

</body>
</html>
