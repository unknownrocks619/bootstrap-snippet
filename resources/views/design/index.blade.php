@extends('bootstrap-snippet::layouts.app')

@php
    /** Derive a human-readable label from whatever model is passed in. */
    $modelLabel = $model->name ?? $model->title ?? class_basename($model) . ' #' . $model->getKey();
@endphp

@section('title', 'Design — ' . $modelLabel)

@section('styles')
<style>
    /* ── Component cards ──────────────────────────────────────── */
    .bsd-card {
        border: 2px solid transparent;
        transition: border-color .2s, box-shadow .2s;
        cursor: pointer;
    }
    .bsd-card:hover { border-color: var(--sb-primary); }
    .bsd-card.bsd-active {
        border-color: var(--sb-primary);
        box-shadow: 0 0 0 3px rgba(99,102,241,.15);
    }
    .bsd-status-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
    .bsd-chip {
        display: inline-block; font-size: .72rem; padding: .2rem .55rem;
        border-radius: 20px; background: #e0e7ff; color: #4338ca; font-weight: 500;
    }

    /* ── Right preview pane ───────────────────────────────────── */
    #bsd-preview-frame {
        border: none; width: 100%; min-height: 500px; max-height: 78vh; display: block;
    }
    .bsd-preview-empty {
        display: flex; flex-direction: column; align-items: center;
        justify-content: center; min-height: 400px; color: #94a3b8;
    }
</style>
@endsection


@section('content')

{{-- ── Header ─────────────────────────────────────────────────────────── --}}
<div class="d-flex align-items-center gap-3 mb-4">
    {{-- Back arrow: goes to the referring page, or falls back to the builder index --}}
    <a href="{{ url()->previous(route('snippet-builder.index')) }}"
       class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left"></i>
    </a>

    <div class="flex-grow-1">
        <h4 class="fw-bold mb-0">{{ $modelLabel }}</h4>
        <p class="text-muted mb-0 small">
            <i class="bi bi-palette me-1"></i> Page Designer
            <span class="mx-1">·</span>
            {{ $components->count() }} {{ Str::plural('component', $components->count()) }} attached
        </p>
    </div>
</div>


{{-- ── Two-column layout ─────────────────────────────────────────────── --}}
<div class="row g-4">

    {{-- ── LEFT: component list + add form ─────────────────────────────── --}}
    <div class="col-12 col-lg-5 col-xl-4">

        {{-- Add-component form --}}
        <div class="card sb-card mb-3">
            <div class="card-body p-3">
                <p class="fw-semibold mb-2 small text-uppercase text-muted" style="letter-spacing:.05em">
                    <i class="bi bi-plus-circle me-1"></i> Add Component
                </p>
                <form action="{{ route('snippet-builder.design.attach', [$morphType, $modelId]) }}"
                      method="POST" class="d-flex gap-2">
                    @csrf
                    <input type="text" name="name" class="form-control form-control-sm"
                           placeholder="Component name…" required>
                    <button class="btn btn-sm sb-btn-primary text-white text-nowrap">Add</button>
                </form>
                @error('name')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>
        </div>

        {{-- Flash message --}}
        @if(session('success'))
            <div class="alert alert-success py-2 small">{{ session('success') }}</div>
        @endif

        {{-- Component cards --}}
        @forelse($components as $component)
        <div class="card sb-card bsd-card mb-3"
             data-component-id="{{ $component->getKey() }}"
             data-preview-url="{{ route('snippet-builder.preview', $component) }}">
            <div class="card-body p-3">

                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="bsd-status-dot {{ $component->isPublished() ? 'bg-success' : 'bg-warning' }}"></span>
                            <span class="fw-semibold">{{ $component->name_bsc }}</span>
                        </div>
                        <small class="text-muted">{{ $component->isPublished() ? 'Published' : 'Draft' }}</small>
                    </div>
                    <span class="badge bg-light text-dark border small">
                        {{ $component->layouts->count() }} {{ Str::plural('section', $component->layouts->count()) }}
                    </span>
                </div>

                {{-- Section chips --}}
                @if($component->layouts->isNotEmpty())
                    <div class="mb-3">
                        @foreach($component->layouts->take(4) as $layout)
                            <span class="bsd-chip me-1 mb-1">{{ $layout->section_name_bsl }}</span>
                        @endforeach
                        @if($component->layouts->count() > 4)
                            <span class="bsd-chip">+{{ $component->layouts->count() - 4 }} more</span>
                        @endif
                    </div>
                @else
                    <p class="text-muted small mb-3">No sections yet — open the builder to add some.</p>
                @endif

                {{-- Actions --}}
                <div class="d-flex gap-2">
                    <a href="{{ route('snippet-builder.edit', $component) }}"
                       class="btn btn-sm btn-primary flex-grow-1">
                        <i class="bi bi-pencil-square me-1"></i> Open Builder
                    </a>
                    <form action="{{ route('snippet-builder.design.detach', [$morphType, $modelId, $component]) }}"
                          method="POST"
                          onsubmit="return confirm('Detach this component? It will not be deleted.')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" title="Detach">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </form>
                </div>

            </div>
        </div>
        @empty
            <div class="card sb-card">
                <div class="card-body text-center text-muted py-4">
                    <i class="bi bi-grid-3x3-gap display-4"></i>
                    <p class="mt-2 small">No components yet. Add one above.</p>
                </div>
            </div>
        @endforelse

    </div>

    {{-- ── RIGHT: live preview iframe ───────────────────────────────────── --}}
    <div class="col-12 col-lg-7 col-xl-8">
        <div class="card sb-card h-100">
            <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center px-4 py-3">
                <span class="fw-semibold">
                    <i class="bi bi-eye me-1 text-muted"></i> Component Preview
                </span>
                <span class="text-muted small" id="bsd-preview-label">
                    Click a component to preview
                </span>
            </div>
            <div class="card-body p-0">
                @if($components->isNotEmpty())
                    <iframe id="bsd-preview-frame" src="" title="Component Preview"></iframe>
                @else
                    <div class="bsd-preview-empty">
                        <i class="bi bi-layout-text-window-reverse display-3"></i>
                        <p class="mt-3">Nothing to preview yet.</p>
                        <p class="small">Add a component and open the builder to add sections.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

</div>

@endsection


@section('scripts')
@if($components->isNotEmpty())
<script>
// Map component PK → { previewUrl, name }
const bsdComponents = {
@foreach($components as $component)
    {{ $component->getKey() }}: {
        url:  '{{ route('snippet-builder.preview', $component) }}',
        name: {{ Js::from($component->name_bsc) }},
    },
@endforeach
};

const bsdFirstId = {{ $components->first()->getKey() }};

function bsdSelect(id) {
    // Highlight the chosen card
    document.querySelectorAll('.bsd-card[data-component-id]').forEach(card => {
        card.classList.toggle('bsd-active', parseInt(card.dataset.componentId) === id);
    });

    // Load preview
    const frame = document.getElementById('bsd-preview-frame');
    const label = document.getElementById('bsd-preview-label');
    const comp  = bsdComponents[id];

    if (frame && comp) {
        frame.src = comp.url;
        if (label) label.textContent = comp.name;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    // Auto-select and preview the first component
    bsdSelect(bsdFirstId);

    // Click anywhere on the card body (not on a button/link/form) to switch preview
    document.querySelectorAll('.bsd-card[data-component-id]').forEach(card => {
        card.addEventListener('click', e => {
            if (e.target.closest('a, button, form')) return;
            bsdSelect(parseInt(card.dataset.componentId));
        });
    });
});
</script>
@endif
@endsection
