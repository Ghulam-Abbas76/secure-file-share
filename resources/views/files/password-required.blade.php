@extends('layouts.app')

@section('title', 'File Access - Password Required')

@section('content')
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-body p-5 text-center">
                    <div class="mb-4">
                        <i class="fas fa-lock" style="font-size: 3rem; color: #dc3545;"></i>
                    </div>
                    
                    <h3 class="card-title mb-2">Password Protected File</h3>
                    <p class="text-muted mb-4">
                        This file is password protected. Please enter the password to {{ $accessType === 'download' ? 'download' : 'view' }} it.
                    </p>

                    <div class="mb-3">
                        <strong class="d-block mb-2" style="font-size: 0.9rem; color: #666;">
                            <i class="fas fa-file"></i> {{ $file->original_filename }}
                        </strong>
                    </div>

                    <div id="passwordError" class="alert alert-danger d-none" role="alert">
                        <i class="fas fa-exclamation-circle"></i> 
                        <span id="passwordErrorMessage">Incorrect password. Please try again.</span>
                    </div>

                    <form id="passwordForm">
                        @csrf
                        <div class="mb-3">
                            <input 
                                type="password" 
                                id="password" 
                                name="password"
                                class="form-control form-control-lg" 
                                placeholder="Enter password"
                                required
                                autofocus>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg w-100" id="submitBtn">
                            <i class="fas fa-unlock"></i> Unlock {{ ucfirst($accessType) }}
                        </button>

                        <a href="{{ route('files.list') }}" class="btn btn-link w-100 mt-2">
                            <i class="fas fa-arrow-left"></i> Back to Files
                        </a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@push('js')
<script>
    const form = document.getElementById('passwordForm');
    const passwordInput = document.getElementById('password');
    const errorDiv = document.getElementById('passwordError');
    const errorMsg = document.getElementById('passwordErrorMessage');
    const submitBtn = document.getElementById('submitBtn');
    const fileId = {{ $file->id }};
    const accessType = '{{ $accessType }}';

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const password = passwordInput.value;
        
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying...';
        errorDiv.classList.add('d-none');

        try {
            const response = await fetch(`/files/${fileId}/verify-password`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    password: password,
                    accessType: accessType
                })
            });

            // Try to parse JSON response (validation or errors will be JSON)
            let data = null;
            try {
                data = await response.json();
            } catch (err) {
                // Non-JSON response (unexpected) - show generic error
                errorMsg.textContent = 'An unexpected error occurred. Please try again.';
                errorDiv.classList.remove('d-none');
                return;
            }

            if (response.ok && data.success) {
                // Password verified - redirect to the actual content
                if (accessType === 'download') {
                    window.location.href = `/files/download/${fileId}`;
                } else {
                    window.location.href = `/files/preview/${fileId}`;
                }
                return;
            }

            // Handle validation errors (422) or unauthorized (401)
            if (response.status === 422 && data.errors) {
                // Show first validation error
                const firstKey = Object.keys(data.errors)[0];
                const msg = data.errors[firstKey][0];
                errorMsg.textContent = msg;
            } else if (data && data.message) {
                errorMsg.textContent = data.message;
            } else {
                errorMsg.textContent = 'Incorrect password. Please try again.';
            }

            errorDiv.classList.remove('d-none');
            passwordInput.value = '';
            passwordInput.focus();
        } catch (error) {
            console.error('Error:', error);
            errorMsg.textContent = 'An error occurred. Please try again.';
            errorDiv.classList.remove('d-none');
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-unlock"></i> Unlock {{ ucfirst($accessType) }}';
        }
    });

    // Focus on password input on load
    window.addEventListener('load', () => {
        passwordInput.focus();
    });
</script>
@endpush

@endsection
