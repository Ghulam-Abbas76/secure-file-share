<!-- QR Code Modal -->
<div class="modal fade" id="qrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-qrcode me-2"></i>QR Code for Sharing
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <div id="qrcode" class="mb-3"></div>
                <p class="text-muted mb-2">Scan to access file</p>
                <div id="qrFileName" class="fw-bold mb-3"></div>
                <div class="input-group">
                    <input type="text" id="shareUrl" class="form-control" readonly>
                    <button class="btn btn-primary" onclick="copyShareUrl()">
                        <i class="fas fa-copy"></i> Copy
                    </button>
                </div>
                <small id="expiryInfo" class="text-muted"></small>
            </div>
        </div>
    </div>
</div>

<!-- File Preview Modal -->
<div class="modal fade" id="previewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-eye me-2"></i><span id="previewFileName"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="max-height: 80vh; overflow: auto;">
                <div id="previewContent" class="text-center">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <a id="downloadPreviewBtn" href="#" class="btn btn-primary">
                    <i class="fas fa-download me-2"></i>Download
                </a>
            </div>
        </div>
    </div>
</div>

<style>
    #qrcode {
        display: inline-block;
        padding: 20px;
        background: white;
        border-radius: 10px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    
    .modal-content {
        border-radius: 15px;
        border: none;
        box-shadow: 0 10px 40px rgba(0,0,0,0.2);
    }
    
    .preview-image {
        max-width: 100%;
        height: auto;
        border-radius: 10px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        animation: zoomIn 0.3s ease;
    }
    
    .preview-pdf {
        width: 100%;
        height: 70vh;
        border: none;
        border-radius: 10px;
    }
    
    @keyframes zoomIn {
        from {
            opacity: 0;
            transform: scale(0.9);
        }
        to {
            opacity: 1;
            transform: scale(1);
        }
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
let currentQrCode = null;

function showQrCode(fileId, fileName, shareUrl, expiresAt) {
    // Clear previous QR code
    document.getElementById('qrcode').innerHTML = '';
    
    // Generate new QR code
    currentQrCode = new QRCode(document.getElementById('qrcode'), {
        text: shareUrl,
        width: 256,
        height: 256,
        colorDark: '#000000',
        colorLight: '#ffffff',
        correctLevel: QRCode.CorrectLevel.H
    });
    
    // Set file info
    document.getElementById('qrFileName').textContent = fileName;
    document.getElementById('shareUrl').value = shareUrl;
    
    if (expiresAt) {
        document.getElementById('expiryInfo').textContent = 'Expires: ' + new Date(expiresAt).toLocaleString();
    } else {
        document.getElementById('expiryInfo').textContent = '';
    }
    
    // Show modal
    new bootstrap.Modal(document.getElementById('qrModal')).show();
}

function copyShareUrl() {
    const shareUrlInput = document.getElementById('shareUrl');
    shareUrlInput.select();
    document.execCommand('copy');
    
    // Show feedback
    const btn = event.target.closest('button');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-check"></i> Copied!';
    btn.classList.remove('btn-primary');
    btn.classList.add('btn-success');
    
    setTimeout(() => {
        btn.innerHTML = originalText;
        btn.classList.remove('btn-success');
        btn.classList.add('btn-primary');
    }, 2000);
}

function previewFile(fileId, fileName, downloadUrl, mimeType) {
    const previewModal = new bootstrap.Modal(document.getElementById('previewModal'));
    const previewContent = document.getElementById('previewContent');
    const previewFileName = document.getElementById('previewFileName');
    const downloadBtn = document.getElementById('downloadPreviewBtn');
    
    previewFileName.textContent = fileName;
    downloadBtn.href = downloadUrl;
    
    // Reset content
    previewContent.innerHTML = '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>';
    
    previewModal.show();
    
    // Handle different file types
    if (mimeType.startsWith('image/')) {
        // Image preview
        const img = document.createElement('img');
        img.src = downloadUrl;
        img.className = 'preview-image';
        img.onload = function() {
            previewContent.innerHTML = '';
            previewContent.appendChild(img);
        };
        img.onerror = function() {
            previewContent.innerHTML = '<div class="alert alert-warning">Preview not available. Please download the file.</div>';
        };
    } else if (mimeType === 'application/pdf') {
        // PDF preview
        previewContent.innerHTML = `<iframe src="${downloadUrl}" class="preview-pdf"></iframe>`;
    } else if (mimeType.startsWith('video/')) {
        // Video preview
        previewContent.innerHTML = `
            <video controls class="w-100" style="max-height: 70vh; border-radius: 10px;">
                <source src="${downloadUrl}" type="${mimeType}">
                Your browser does not support video playback.
            </video>
        `;
    } else if (mimeType.startsWith('audio/')) {
        // Audio preview
        previewContent.innerHTML = `
            <div class="p-5">
                <i class="fas fa-music fa-5x text-primary mb-4"></i>
                <h5>${fileName}</h5>
                <audio controls class="w-100 mt-3">
                    <source src="${downloadUrl}" type="${mimeType}">
                    Your browser does not support audio playback.
                </audio>
            </div>
        `;
    } else if (mimeType.startsWith('text/') || mimeType === 'application/json') {
        // Text file preview
        fetch(downloadUrl)
            .then(response => response.text())
            .then(text => {
                previewContent.innerHTML = `<pre class="text-start p-3 bg-light rounded" style="max-height: 70vh; overflow: auto;">${escapeHtml(text)}</pre>`;
            })
            .catch(() => {
                previewContent.innerHTML = '<div class="alert alert-warning">Preview not available. Please download the file.</div>';
            });
    } else {
        // Unsupported type
        previewContent.innerHTML = `
            <div class="p-5">
                <i class="fas fa-file fa-5x text-muted mb-4"></i>
                <h5>${fileName}</h5>
                <p class="text-muted">Preview not available for this file type</p>
                <a href="${downloadUrl}" class="btn btn-primary mt-3">
                    <i class="fas fa-download me-2"></i>Download File
                </a>
            </div>
        `;
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Add wow effect to buttons
document.addEventListener('DOMContentLoaded', function() {
    // Add ripple effect to buttons
    const buttons = document.querySelectorAll('.btn');
    buttons.forEach(button => {
        button.addEventListener('click', function(e) {
            const ripple = document.createElement('span');
            ripple.className = 'ripple';
            ripple.style.left = e.offsetX + 'px';
            ripple.style.top = e.offsetY + 'px';
            this.appendChild(ripple);
            
            setTimeout(() => ripple.remove(), 600);
        });
    });
});
</script>

<style>
    .btn {
        position: relative;
        overflow: hidden;
    }
    
    .ripple {
        position: absolute;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.6);
        width: 100px;
        height: 100px;
        margin-left: -50px;
        margin-top: -50px;
        animation: ripple-animation 0.6s;
        pointer-events: none;
    }
    
    @keyframes ripple-animation {
        from {
            opacity: 1;
            transform: scale(0);
        }
        to {
            opacity: 0;
            transform: scale(2);
        }
    }
</style>
