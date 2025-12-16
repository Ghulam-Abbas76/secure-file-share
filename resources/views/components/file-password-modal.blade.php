<!-- Password Entry Modal for Protected Shared Files -->
<div class="modal fade" id="filePasswordModal" tabindex="-1" aria-labelledby="filePasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="filePasswordModalLabel">
                    <i class="fas fa-lock"></i> File Access Password
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="filePasswordForm" method="POST">
                @csrf
                <div class="modal-body">
                    <p class="text-muted mb-3">
                        This file is password protected. Please enter the password to access it.
                    </p>
                    
                    <div id="passwordError" class="alert alert-danger d-none" role="alert">
                        <i class="fas fa-exclamation-circle"></i> <span id="passwordErrorMessage"></span>
                    </div>
                    
                    <div class="mb-3">
                        <label for="filePassword" class="form-label">Password</label>
                        <input 
                            type="password" 
                            class="form-control" 
                            id="filePassword" 
                            name="password" 
                            placeholder="Enter password"
                            required
                            autofocus>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-unlock"></i> Unlock File
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Global state for password modal
    window.filePasswordState = {
        fileId: null,
        accessType: 'preview', // 'preview' or 'download'
    };

    // Handle password form submission
    document.getElementById('filePasswordForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const password = document.getElementById('filePassword').value;
        const fileId = window.filePasswordState.fileId;
        const accessType = window.filePasswordState.accessType;

        try {
            // Submit password to verify endpoint
            const response = await fetch(`/files/${fileId}/verify-password`, {
                method: 'POST',
                headers: {
                    'X-CSRF-Token': document.querySelector('input[name="_token"]').value,
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ password, accessType }),
            });

            const result = await response.json();

            if (result.success) {
                // Password verified - close modal and proceed with access
                const modal = bootstrap.Modal.getInstance(document.getElementById('filePasswordModal'));
                modal.hide();

                // Clear password field
                document.getElementById('filePassword').value = '';
                document.getElementById('passwordError').classList.add('d-none');

                // Proceed with the original action
                if (accessType === 'preview') {
                    window.location.href = `/files/${fileId}/preview`;
                } else if (accessType === 'download') {
                    window.location.href = `/files/${fileId}/download`;
                }
            } else {
                // Show error
                document.getElementById('passwordErrorMessage').textContent = result.message || 'Incorrect password';
                document.getElementById('passwordError').classList.remove('d-none');
            }
        } catch (error) {
            console.error('Password verification error:', error);
            document.getElementById('passwordErrorMessage').textContent = 'An error occurred. Please try again.';
            document.getElementById('passwordError').classList.remove('d-none');
        }
    });

    // Function to show password modal
    function showFilePasswordModal(fileId, accessType = 'preview') {
        window.filePasswordState.fileId = fileId;
        window.filePasswordState.accessType = accessType;
        document.getElementById('passwordError').classList.add('d-none');
        document.getElementById('filePassword').value = '';
        const modal = new bootstrap.Modal(document.getElementById('filePasswordModal'));
        modal.show();
    }
</script>
