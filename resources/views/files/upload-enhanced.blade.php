@extends('layouts.app')

@section('title', 'Upload Files')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card upload-card">
                <div class="card-header">
                    <h4 class="mb-0"><i class="fas fa-cloud-upload-alt me-2"></i>Upload Files</h4>
                </div>
                <div class="card-body">
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <form id="uploadForm" action="{{ route('files.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        
                        <!-- Drag and Drop Zone -->
                        <div id="dropZone" class="drop-zone">
                            <div class="drop-zone-content">
                                <i class="fas fa-cloud-upload-alt drop-icon"></i>
                                <h5>Drag & Drop files here</h5>
                                <p class="text-muted">or click to browse</p>
                                <input type="file" name="file" id="fileInput" class="d-none" required>
                                <button type="button" class="btn btn-primary mt-3" onclick="document.getElementById('fileInput').click()">
                                    <i class="fas fa-folder-open me-2"></i>Choose File
                                </button>
                            </div>
                        </div>

                        <!-- Selected File Display -->
                        <div id="filePreview" class="file-preview d-none">
                            <div class="d-flex align-items-center">
                                <div class="file-icon-large me-3">
                                    <i class="fas fa-file"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 id="fileName" class="mb-1"></h6>
                                    <small id="fileSize" class="text-muted"></small>
                                </div>
                                <button type="button" class="btn btn-sm btn-danger" onclick="clearFile()">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            
                            <!-- Progress Bar -->
                            <div id="uploadProgress" class="upload-progress d-none mt-3">
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Uploading...</span>
                                    <span id="progressPercent">0%</span>
                                </div>
                                <div class="progress" style="height: 25px;">
                                    <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated" 
                                         role="progressbar" style="width: 0%">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Upload Options -->
                        <div class="row mt-4">
                            <div class="col-md-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="password_protected" 
                                           name="password_protected" onchange="togglePasswordField()">
                                    <label class="form-check-label" for="password_protected">
                                        <i class="fas fa-lock me-1"></i>Password Protect
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="set_expiry" 
                                           onchange="toggleExpiryField()">
                                    <label class="form-check-label" for="set_expiry">
                                        <i class="fas fa-clock me-1"></i>Set Expiry Date
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Password Field -->
                        <div id="passwordField" class="mt-3 d-none">
                            <label class="form-label">File Password</label>
                            <div class="input-group">
                                <input type="password" class="form-control" name="password" id="password">
                                <button class="btn btn-outline-secondary" type="button" onclick="generatePassword()">
                                    <i class="fas fa-key"></i> Generate
                                </button>
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePasswordVisibility()">
                                    <i class="fas fa-eye" id="eyeIcon"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Expiry Date Field -->
                        <div id="expiryField" class="mt-3 d-none">
                            <label class="form-label">Expiry Date</label>
                            <input type="datetime-local" class="form-control" name="expires_at">
                        </div>

                        <!-- Submit Button -->
                        <div class="d-grid mt-4">
                            <button type="submit" id="submitBtn" class="btn btn-lg btn-primary" disabled>
                                <i class="fas fa-upload me-2"></i>Upload File
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .upload-card {
        border: none;
        border-radius: 15px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        animation: fadeInUp 0.5s ease;
    }

    .drop-zone {
        border: 3px dashed #cbd5e1;
        border-radius: 15px;
        padding: 60px 20px;
        text-align: center;
        transition: all 0.3s ease;
        cursor: pointer;
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    }

    .drop-zone:hover {
        border-color: #4f46e5;
        background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
        transform: scale(1.02);
    }

    .drop-zone.drag-over {
        border-color: #10b981;
        background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
        transform: scale(1.05);
    }

    .drop-icon {
        font-size: 64px;
        color: #4f46e5;
        margin-bottom: 20px;
        animation: bounce 2s infinite;
    }

    .file-preview {
        border: 2px solid #e5e7eb;
        border-radius: 10px;
        padding: 20px;
        background: white;
        animation: slideDown 0.4s ease;
    }

    .file-icon-large {
        width: 60px;
        height: 60px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 30px;
        color: white;
    }

    .upload-progress {
        animation: fadeIn 0.3s ease;
    }

    .progress {
        background: #e5e7eb;
        overflow: visible;
    }

    .progress-bar {
        background: linear-gradient(90deg, #4f46e5 0%, #7c3aed 50%, #ec4899 100%);
        background-size: 200% 100%;
        animation: shimmer 2s infinite;
        font-weight: bold;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            max-height: 0;
        }
        to {
            opacity: 1;
            max-height: 500px;
        }
    }

    @keyframes bounce {
        0%, 100% {
            transform: translateY(0);
        }
        50% {
            transform: translateY(-10px);
        }
    }

    @keyframes shimmer {
        0% {
            background-position: 200% 0;
        }
        100% {
            background-position: -200% 0;
        }
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
        }
        to {
            opacity: 1;
        }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const dropZone = document.getElementById('dropZone');
    const fileInput = document.getElementById('fileInput');
    const filePreview = document.getElementById('filePreview');
    const submitBtn = document.getElementById('submitBtn');
    const uploadForm = document.getElementById('uploadForm');

    // Drag and drop handlers
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        dropZone.addEventListener(eventName, preventDefaults, false);
    });

    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    ['dragenter', 'dragover'].forEach(eventName => {
        dropZone.addEventListener(eventName, () => {
            dropZone.classList.add('drag-over');
        });
    });

    ['dragleave', 'drop'].forEach(eventName => {
        dropZone.addEventListener(eventName, () => {
            dropZone.classList.remove('drag-over');
        });
    });

    dropZone.addEventListener('drop', function(e) {
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            fileInput.files = files;
            handleFileSelect();
        }
    });

    dropZone.addEventListener('click', function() {
        fileInput.click();
    });

    fileInput.addEventListener('change', handleFileSelect);

    function handleFileSelect() {
        const file = fileInput.files[0];
        if (file) {
            document.getElementById('fileName').textContent = file.name;
            document.getElementById('fileSize').textContent = formatFileSize(file.size);
            dropZone.classList.add('d-none');
            filePreview.classList.remove('d-none');
            submitBtn.disabled = false;
        }
    }

    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
    }

    // Form submission with progress
    uploadForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const progressDiv = document.getElementById('uploadProgress');
        const progressBar = document.getElementById('progressBar');
        const progressPercent = document.getElementById('progressPercent');
        
        progressDiv.classList.remove('d-none');
        submitBtn.disabled = true;

        const xhr = new XMLHttpRequest();

        xhr.upload.addEventListener('progress', function(e) {
            if (e.lengthComputable) {
                const percent = Math.round((e.loaded / e.total) * 100);
                progressBar.style.width = percent + '%';
                progressPercent.textContent = percent + '%';
                progressBar.textContent = percent + '%';
            }
        });

        xhr.addEventListener('load', function() {
            if (xhr.status === 200 || xhr.status === 302) {
                progressBar.classList.remove('progress-bar-animated');
                progressBar.classList.add('bg-success');
                progressPercent.textContent = '100%';
                
                setTimeout(() => {
                    window.location.href = '{{ route("files.list") }}';
                }, 1000);
            } else {
                alert('Upload failed. Please try again.');
                submitBtn.disabled = false;
            }
        });

        xhr.addEventListener('error', function() {
            alert('Upload failed. Please try again.');
            submitBtn.disabled = false;
        });

        xhr.open('POST', this.action);
        xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name="csrf-token"]').content);
        xhr.send(formData);
    });
});

function clearFile() {
    document.getElementById('fileInput').value = '';
    document.getElementById('dropZone').classList.remove('d-none');
    document.getElementById('filePreview').classList.add('d-none');
    document.getElementById('submitBtn').disabled = true;
}

function togglePasswordField() {
    const checkbox = document.getElementById('password_protected');
    const field = document.getElementById('passwordField');
    field.classList.toggle('d-none', !checkbox.checked);
}

function toggleExpiryField() {
    const checkbox = document.getElementById('set_expiry');
    const field = document.getElementById('expiryField');
    field.classList.toggle('d-none', !checkbox.checked);
}

function generatePassword() {
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%^&*';
    let password = '';
    for (let i = 0; i < 12; i++) {
        password += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    document.getElementById('password').value = password;
}

function togglePasswordVisibility() {
    const passwordField = document.getElementById('password');
    const eyeIcon = document.getElementById('eyeIcon');
    
    if (passwordField.type === 'password') {
        passwordField.type = 'text';
        eyeIcon.classList.remove('fa-eye');
        eyeIcon.classList.add('fa-eye-slash');
    } else {
        passwordField.type = 'password';
        eyeIcon.classList.remove('fa-eye-slash');
        eyeIcon.classList.add('fa-eye');
    }
}
</script>
@endsection
