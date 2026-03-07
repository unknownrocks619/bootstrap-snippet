@extends('bootstrap-snippet::layouts.app')
@section('title', 'Snippet Builder')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Page Components</h2>
        <p class="text-muted mb-0 small">Create and manage page components built from configurable Bootstrap 5 sections</p>
    </div>
    <a href="{{ route('snippet-builder.create') }}" class="btn btn-primary btn-sm px-4" style="background:#6366f1;border:none;">
        <i class="bi bi-plus-lg me-1"></i> New Component
    </a>
</div>

{{-- ─── PUBLISHED ─── --}}
@if($published->isNotEmpty())
<div class="mb-4">
    @if($isAdmin && $drafts->isNotEmpty())
    <div class="d-flex align-items-center gap-2 mb-3">
        <span class="badge bg-success px-3 py-2" style="font-size:12px;">
            <i class="bi bi-cloud-check me-1"></i> Published ({{ $published->count() }})
        </span>
        <hr class="flex-grow-1 m-0">
    </div>
    @endif
    <div class="row g-3">
        @foreach($published as $comp)
        <div class="col-md-6 col-lg-4">
            @include('bootstrap-snippet::components._card', ['comp' => $comp])
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- ─── DRAFT (admins only) ─── --}}
@if($isAdmin && $drafts->isNotEmpty())
<div class="mb-4">
    <div class="d-flex align-items-center gap-2 mb-3">
        <span class="badge px-3 py-2" style="font-size:12px; background:#fef3c7; color:#92400e; border:1px solid #fde68a;">
            <i class="bi bi-pencil-square me-1"></i> Drafts ({{ $drafts->count() }})
        </span>
        <hr class="flex-grow-1 m-0">
        <span class="text-muted small">Only visible to admins</span>
    </div>
    <div class="row g-3">
        @foreach($drafts as $comp)
        <div class="col-md-6 col-lg-4">
            @include('bootstrap-snippet::components._card', ['comp' => $comp])
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- ─── EMPTY STATE ─── --}}
@if($published->isEmpty() && ($drafts->isEmpty() || !$isAdmin))
<div class="text-center py-5">
    <i class="bi bi-grid-3x3-gap text-muted" style="font-size:3.5rem;"></i>
    <h5 class="text-muted mt-3">No components yet</h5>
    <p class="text-muted small mb-4">Create your first component and start building beautiful pages.</p>
    <a href="{{ route('snippet-builder.create') }}" class="btn btn-primary px-5" style="background:#6366f1;border:none;">
        <i class="bi bi-plus-lg me-1"></i> Create Your First Component
    </a>
</div>
@endif
@endsection
