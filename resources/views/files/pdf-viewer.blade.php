@once
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script>
        // Set up PDF.js worker
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    </script>
@endonce

<style>
    .pdf-viewer-container {
        display: flex;
        flex-direction: column;
        height: 100%;
        border: 1px solid #ddd;
        border-radius: 8px;
        overflow: hidden;
        background: #f5f5f5;
    }

    .pdf-toolbar {
        display: flex;
        gap: 10px;
        align-items: center;
        padding: 12px 15px;
        background: #fff;
        border-bottom: 1px solid #ddd;
        flex-wrap: wrap;
    }

    .pdf-toolbar button {
        padding: 8px 12px;
        border: 1px solid #ccc;
        background: #fff;
        border-radius: 4px;
        cursor: pointer;
        font-size: 14px;
        transition: background 0.2s;
    }

    .pdf-toolbar button:hover:not(:disabled) {
        background: #f0f0f0;
    }

    .pdf-toolbar button:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .pdf-toolbar .separator {
        width: 1px;
        height: 24px;
        background: #ddd;
        margin: 0 5px;
    }

    .pdf-toolbar .page-info {
        font-size: 14px;
        color: #666;
        margin: 0 10px;
    }

    .pdf-canvas-container {
        flex: 1;
        overflow: auto;
        display: flex;
        justify-content: center;
        align-items: flex-start;
        padding: 20px;
        background: #f5f5f5;
    }

    #pdfCanvas {
        border: 1px solid #ccc;
        background: white;
        max-width: 100%;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .pdf-status {
        padding: 10px 15px;
        text-align: center;
        background: #fff;
        border-top: 1px solid #ddd;
        font-size: 14px;
        color: #666;
    }

    .permission-notice {
        background: #e3f2fd;
        border-left: 4px solid #2196f3;
        padding: 12px 15px;
        margin-bottom: 10px;
        border-radius: 4px;
        font-size: 14px;
        color: #1565c0;
    }
</style>

<div class="permission-notice">
    @if($canDownload)
        <strong>Edit Access:</strong> You can view, download, and print this PDF.
    @else
        <strong>View Only:</strong> You can preview this PDF, but cannot download or print. Contact the owner for edit access.
    @endif
</div>

<div class="pdf-viewer-container" id="pdfViewerContainer">
    <div class="pdf-toolbar">
        <button id="prevBtn" title="Previous Page" aria-label="Previous Page">← Prev</button>
        <button id="nextBtn" title="Next Page" aria-label="Next Page">Next →</button>
        <div class="separator"></div>
        <span class="page-info">
            Page <input type="number" id="pageNum" value="1" min="1" style="width: 50px; padding: 4px; border: 1px solid #ccc; border-radius: 3px;">
            of <span id="pageCount">-</span>
        </span>
        <div class="separator"></div>
        <button id="zoomInBtn" title="Zoom In" aria-label="Zoom In">🔍+</button>
        <button id="zoomOutBtn" title="Zoom Out" aria-label="Zoom Out">🔍−</button>
        <button id="fitWidthBtn" title="Fit to Width" aria-label="Fit to Width">Fit Width</button>
        @if($canDownload)
            <div class="separator"></div>
            <button id="downloadBtn" title="Download PDF" aria-label="Download PDF">⬇ Download</button>
            <button id="printBtn" title="Print PDF" aria-label="Print PDF">🖨 Print</button>
        @endif
    </div>

    <div class="pdf-canvas-container">
        <canvas id="pdfCanvas"></canvas>
    </div>

    <div class="pdf-status">
        <span id="pdfStatus">Loading PDF...</span>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const canvas = document.getElementById('pdfCanvas');
        const ctx = canvas.getContext('2d');
        const pageNumInput = document.getElementById('pageNum');
        const pageCount = document.getElementById('pageCount');
        const pdfStatus = document.getElementById('pdfStatus');
        const pdfUrl = '{{ route("files.pdf-content", $file->id) }}';
        const canDownload = {{ $canDownload ? 'true' : 'false' }};

        let pdfDoc = null;
        let currentPage = 1;
        let scale = 1.5;

        // Fetch PDF content from secure endpoint
        async function initPdf() {
            try {
                pdfStatus.textContent = 'Loading...';
                const response = await fetch(pdfUrl);
                
                if (!response.ok) {
                    throw new Error(`Server error: ${response.status}`);
                }

                const data = await response.json();

                if (data.error) {
                    pdfStatus.textContent = 'Error: ' + data.error;
                    return;
                }

                // Parse base64 from data URI (format: "data:application/pdf;base64,...")
                const base64String = data.data.split(',')[1];
                if (!base64String) {
                    throw new Error('Invalid base64 data received');
                }

                // Decode base64 to binary
                const binaryString = atob(base64String);
                const bytes = new Uint8Array(binaryString.length);
                for (let i = 0; i < binaryString.length; i++) {
                    bytes[i] = binaryString.charCodeAt(i);
                }

                // Load PDF document
                pdfDoc = await pdfjsLib.getDocument({ data: bytes }).promise;
                pageCount.textContent = pdfDoc.numPages;
                currentPage = 1;
                renderPage(currentPage);
                pdfStatus.textContent = 'Ready';
            } catch (error) {
                console.error('PDF loading error:', error);
                pdfStatus.textContent = 'Error loading PDF: ' + error.message;
            }
        }

        // Render a specific page
        async function renderPage(num) {
            if (!pdfDoc) return;

            try {
                const page = await pdfDoc.getPage(num);
                const viewport = page.getViewport({ scale });
                canvas.width = viewport.width;
                canvas.height = viewport.height;

                const renderContext = {
                    canvasContext: ctx,
                    viewport: viewport,
                };

                await page.render(renderContext).promise;
                pageNumInput.value = num;
                pdfStatus.textContent = `Page ${num} of ${pdfDoc.numPages}`;
            } catch (error) {
                console.error('Page render error:', error);
                pdfStatus.textContent = 'Error rendering page';
            }
        }

        // Navigation
        document.getElementById('prevBtn').addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage--;
                renderPage(currentPage);
            }
        });

        document.getElementById('nextBtn').addEventListener('click', () => {
            if (pdfDoc && currentPage < pdfDoc.numPages) {
                currentPage++;
                renderPage(currentPage);
            }
        });

        pageNumInput.addEventListener('change', () => {
            const num = Math.max(1, Math.min(pdfDoc.numPages, parseInt(pageNumInput.value) || 1));
            currentPage = num;
            renderPage(currentPage);
        });

        // Zoom controls
        document.getElementById('zoomInBtn').addEventListener('click', () => {
            scale = Math.min(scale + 0.25, 3);
            renderPage(currentPage);
        });

        document.getElementById('zoomOutBtn').addEventListener('click', () => {
            scale = Math.max(scale - 0.25, 0.5);
            renderPage(currentPage);
        });

        document.getElementById('fitWidthBtn').addEventListener('click', () => {
            scale = 1.5;
            renderPage(currentPage);
        });

        // Download button (only if user has edit permission)
        if (canDownload) {
            document.getElementById('downloadBtn').addEventListener('click', () => {
                window.location.href = '{{ route("files.download", $file->id) }}';
            });

            document.getElementById('printBtn').addEventListener('click', () => {
                window.print();
            });
        }

        // Initialize PDF on page load
        initPdf();
    });
</script>
