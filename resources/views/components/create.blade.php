@extends('bootstrap-snippet::layouts.app')
@section('title', 'Create Component')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm" style="border-radius:12px;">
            <div class="card-body p-5">
                <h3 class="fw-bold mb-1">Create New Component</h3>
                <p class="text-muted mb-1">Give your component a name and start building.</p>
                <div class="alert alert-info py-2 px-3 mb-4" style="font-size:13px; border-radius:8px;">
                    <i class="bi bi-info-circle me-1"></i>
                    New components start as <strong>Draft</strong> — invisible to the public until you publish them.
                </div>

                <form action="{{ route('snippet-builder.store') }}" method="POST">
                    @csrf
                    <div class="mb-4">
                        <label class="form-label fw-semibold small">Component Name</label>
                        <input type="text" name="name"
                               class="form-control form-control-lg @error('name') is-invalid @enderror"
                               value="{{ old('name') }}"
                               placeholder="e.g. Landing Page Hero, About Us Section"
                               required autofocus>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold small">
                            Description <span class="text-muted fw-normal">(optional)</span>
                        </label>
                        <textarea name="description" class="form-control" rows="3"
                                  placeholder="Brief description of this component...">{{ old('description') }}</textarea>
                    </div>
                    <div class="d-flex gap-3">
                        <button type="submit" class="btn btn-primary btn-lg flex-grow-1" style="background:#6366f1;border:none;">
                            <i class="bi bi-plus-lg me-1"></i> Create &amp; Start Building
                        </button>
                        <a href="{{ route('snippet-builder.index') }}" class="btn btn-outline-secondary btn-lg">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
