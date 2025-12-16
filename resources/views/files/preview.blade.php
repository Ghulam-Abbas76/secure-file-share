@extends('layouts.app')

@section('title', 'Preview: ' . $file->original_filename)

@section('content')
<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3><i class="fas fa-eye"></i> Preview: {{ $file->original_filename }}</h3>
            <div>
                @if($canDownload && !$isPdf)
                    <a href="{{ route('files.download', $file->id) }}" class="btn btn-primary">
                        <i class="fas fa-download"></i> Download
                    </a>
                @endif
                @if($canEdit)
                    <!-- If edit functionality exists, link to edit page -->
                    <a href="#" class="btn btn-outline-secondary">Edit</a>
                @endif
                <a href="{{ route('files.list') }}" class="btn btn-secondary">Back</a>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                @if($isImage)
                    <img src="{{ $content }}" alt="{{ $file->original_filename }}" class="img-fluid" />
                @elseif($isPdf)
                    @include('files.pdf-viewer', ['file' => $file, 'canDownload' => $canDownload, 'canEdit' => $canEdit])
                @elseif($isDocx)
                    <div style="background: white; padding: 20px; border-radius: 8px; overflow-x: auto;">
                        {!! $content !!}
                    </div>
                @else
                    <pre style="white-space: pre-wrap; word-break: break-word;">{{ $content }}</pre>
                @endif
            </div>
        </div>
    </div>
</div>

@endsection
