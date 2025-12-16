@extends('layouts.app')

@section('title', 'Edit File')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-warning text-dark">
                <h4 class="mb-0"><i class="fas fa-edit"></i> Edit File</h4>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('files.update', $file->id) }}">
                    @csrf
                    <div class="mb-3">
                        <label for="original_filename" class="form-label">File Name</label>
                        <input type="text" class="form-control @error('original_filename') is-invalid @enderror" id="original_filename" name="original_filename" value="{{ old('original_filename', $file->original_filename) }}" required maxlength="255">
                        @error('original_filename')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label for="expires_at" class="form-label">Expiry Date & Time (Optional)</label>
                        <input type="datetime-local" class="form-control @error('expires_at') is-invalid @enderror" id="expires_at" name="expires_at" value="{{ old('expires_at', $file->expires_at ? $file->expires_at->setTimezone(auth()->user()->timezone ?? config('app.timezone'))->format('Y-m-d\TH:i') : '') }}">
                        <input type="hidden" id="user_timezone" name="user_timezone">
                        <small class="form-text text-muted">Leave empty for no expiry.</small>
                        @error('expires_at')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="d-flex justify-content-between">
                        <a href="{{ route('files.list') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Cancel</a>
                        <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('js')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
        document.getElementById('user_timezone').value = timezone;
    });
</script>
@endsection
