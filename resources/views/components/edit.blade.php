@extends('bootstrap-snippet::layouts.app')
@section('title', 'Edit: ' . $component->name_bsc)

@section('head')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.snow.css">
@endsection

@section('styles')
/* ── Quill overrides for sidebar ──────────────────────────── */
.sb-quill-wrap .ql-toolbar.ql-snow { border-radius: 4px 4px 0 0; border-color: #dee2e6; padding: 4px 6px; }
.sb-quill-wrap .ql-container.ql-snow { border-radius: 0 0 4px 4px; border-color: #dee2e6; min-height: 70px; font-size: 13px; }
.sb-quill-wrap .ql-toolbar.ql-snow .ql-formats { margin-right: 6px; }
.sb-quill-wrap .ql-toolbar button { width: 22px; height: 22px; }
.sb-quill-wrap .ql-editor { padding: 6px 10px; min-height: 60px; max-height: 200px; overflow-y: auto; }
.sb-quill-wrap .ql-snow .ql-stroke { stroke: #475569; }
.sb-quill-wrap .ql-snow .ql-fill { fill: #475569; }
/* ── Overall builder chrome ─────────────────────────────────── */
body { overflow: hidden; }
.sb-builder {
    display: flex;
    height: calc(100vh - 62px);   /* subtract navbar height */
    background: #f1f5f9;
}

/* ── Left library panel ─────────────────────────────────────── */
.sb-library {
    width: 300px;
    flex-shrink: 0;
    background: #fff;
    border-right: 1px solid #e2e8f0;
    display: flex;
    flex-direction: column;
    transition: width .25s ease, opacity .25s ease;
    overflow: hidden;
}
.sb-library.collapsed {
    width: 0;
    opacity: 0;
    pointer-events: none;
}
.sb-library-head {
    padding: 12px 14px;
    border-bottom: 1px solid #e2e8f0;
    flex-shrink: 0;
}
.sb-library-cats {
    padding: 10px 14px 6px;
    flex-shrink: 0;
    border-bottom: 1px solid #f1f5f9;
}
.sb-library-list {
    flex: 1;
    overflow-y: auto;
    padding: 10px 14px 14px;
}
/* Scrollbar style for library */
.sb-library-list::-webkit-scrollbar { width: 4px; }
.sb-library-list::-webkit-scrollbar-track { background: transparent; }
.sb-library-list::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }

/* ── Section thumbnails ─────────────────────────────────────── */
.sb-section-thumb {
    cursor: pointer;
    border: 2px solid transparent;
    border-radius: 8px;
    overflow: hidden;
    transition: all .15s;
    margin-bottom: 8px;
}
.sb-section-thumb:hover { border-color: #6366f1; transform: scale(1.01); }
.sb-section-thumb img   { width: 100%; height: 80px; object-fit: cover; display: block; }
.sb-section-thumb .sb-thumb-label { padding: 5px 10px; font-size: 11px; font-weight: 600; background: #f8fafc; color: #475569; }
.sb-thumb-placeholder { width: 100%; height: 80px; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #6366f1 0%, #818cf8 100%); color: #fff; font-size: 11px; font-weight: 600; text-align: center; padding: 6px; line-height: 1.3; }

/* Category pills */
.sb-cat-pill { padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; cursor: pointer; border: 1px solid #e2e8f0; background: #fff; transition: all .15s; white-space: nowrap; }
.sb-cat-pill:hover, .sb-cat-pill.active { background: #6366f1; color: #fff; border-color: #6366f1; }

/* ── Right area: canvas + editor side-by-side ───────────────── */
.sb-right {
    flex: 1;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

/* ── Canvas (middle scrollable area) ───────────────────────── */
.sb-canvas-wrap {
    flex: 1;
    display: flex;
    overflow: hidden;
}
.sb-canvas {
    flex: 1;
    overflow-y: auto;
    padding: 20px;
}
.sb-canvas::-webkit-scrollbar { width: 5px; }
.sb-canvas::-webkit-scrollbar-track { background: #f1f5f9; }
.sb-canvas::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }

/* ── Layout section cards ───────────────────────────────────── */
.sb-layout-card {
    background: #fff;
    border: 2px solid #e2e8f0;
    border-radius: 10px;
    margin-bottom: 14px;
    overflow: hidden;
    transition: border-color .15s;
}
.sb-layout-card:hover         { border-color: #cbd5e1; }
.sb-layout-card.sb-active     { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,.12); }
.sb-layout-header {
    padding: 10px 14px;
    background: #f8fafc;
    display: flex;
    align-items: center;
    justify-content: space-between;
    cursor: grab;
    border-bottom: 1px solid #f1f5f9;
}
.sb-layout-header:active { cursor: grabbing; }
/* iframe thumbnail */
.sb-layout-preview {
    position: relative;
    height: 180px;
    overflow: hidden;
    cursor: pointer;
    background: #f8fafc;
}
.sb-layout-preview iframe {
    width: 200%;
    height: 400px;
    border: none;
    transform: scale(0.5);
    transform-origin: top left;
    pointer-events: none;
}
.sb-layout-preview-overlay {
    position: absolute;
    inset: 0;
    background: transparent;
}

/* ── Editor panel (right side, slides in) ──────────────────── */
.sb-editor-panel {
    width: 0;
    flex-shrink: 0;
    background: #fff;
    border-left: 1px solid #e2e8f0;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    transition: width .25s ease;
}
.sb-editor-panel.open {
    width: 340px;
}
.sb-editor-panel-inner {
    width: 340px;         /* fixed inner width prevents reflow during animation */
    display: flex;
    flex-direction: column;
    height: 100%;
    overflow: hidden;
}
.sb-editor-head {
    padding: 12px 14px;
    border-bottom: 1px solid #e2e8f0;
    flex-shrink: 0;
    background: #fff;
}
.sb-editor-fields {
    flex: 1;
    overflow-y: auto;
    padding-bottom: 8px;
}
.sb-editor-fields::-webkit-scrollbar { width: 4px; }
.sb-editor-fields::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
.sb-field-group { padding: 10px 14px; border-bottom: 1px solid #f8fafc; }
.sb-field-label { font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: .4px; margin-bottom: 5px; }
.sb-editor-foot { padding: 12px 14px; border-top: 1px solid #e2e8f0; flex-shrink: 0; }

/* ── Image upload field ─────────────────────────────────────── */
.sb-img-upload { position: relative; border: 2px dashed #cbd5e1; border-radius: 6px; padding: 8px; text-align: center; cursor: pointer; transition: all .15s; }
.sb-img-upload:hover { border-color: #6366f1; background: #f0f0ff; }
.sb-img-upload img { max-width: 100%; max-height: 100px; border-radius: 4px; object-fit: contain; }
.sb-img-upload input[type=file] { position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%; }

/* ── Bottom action bar ──────────────────────────────────────── */
.sb-bottom-bar {
    background: #fff;
    border-top: 1px solid #e2e8f0;
    padding: 10px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-shrink: 0;
}
.sb-status-badge.draft     { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
.sb-status-badge.published { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
.sb-status-badge { padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; }

/* ── Drag-drop ghost ────────────────────────────────────────── */
.sortable-ghost  { opacity: 0.35; }
.sortable-chosen { box-shadow: 0 8px 25px rgba(0,0,0,.12); }

/* ── Toast ──────────────────────────────────────────────────── */
.sb-toast { position: fixed; bottom: 80px; right: 24px; z-index: 9999; min-width: 240px; }

/* ── Empty state ────────────────────────────────────────────── */
.sb-empty { text-align: center; padding: 60px 20px; }

/* ── Repeater fields ─────────────────────────────────────────── */
.sb-repeater-item { border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px 12px; margin-bottom: 8px; background: #f8fafc; }
.sb-repeater-item-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; padding-bottom: 6px; border-bottom: 1px solid #e2e8f0; }
.sb-repeater-item-header .sb-repeater-item-num { font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: .4px; }
.sb-repeater-item .sb-sub-label { font-size: 10px; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: .4px; margin-bottom: 3px; }
.sb-repeater-add-btn { border: 2px dashed #cbd5e1; border-radius: 6px; color: #64748b; background: transparent; width: 100%; padding: 7px; font-size: 12px; font-weight: 600; cursor: pointer; transition: all .15s; margin-top: 6px; display: block; }
.sb-repeater-add-btn:hover { border-color: #6366f1; color: #6366f1; background: #f0f0ff; }
</style>
@endsection

@section('content')
{{-- Remove default container padding from parent layout --}}
<div class="sb-builder" style="margin: -1.5rem -1.5rem 0; overflow: hidden;">

    {{-- ════════════════════════════════════════════════
         LEFT: Section Library (fixed, scrollable list)
    ════════════════════════════════════════════════ --}}
    <div class="sb-library" id="sectionLibrary">

        <div class="sb-library-head">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="fw-bold small"><i class="bi bi-grid-3x3-gap me-1"></i> Section Library</span>
                <button class="btn btn-sm btn-light p-1 lh-1" onclick="collapseLibrary()" title="Close library">
                    <i class="bi bi-x"></i>
                </button>
            </div>
            <input type="text" class="form-control form-control-sm" id="sectionSearch" placeholder="Search sections…">
        </div>

        <div class="sb-library-cats">
            <div class="d-flex flex-wrap gap-1" id="categoryFilters">
                <span class="sb-cat-pill active" data-category="all">All</span>
                @foreach($categories as $cat)
                    <span class="sb-cat-pill" data-category="{{ $cat['slug'] }}">
                        {{ ucfirst($cat['slug']) }} ({{ $cat['count'] }})
                    </span>
                @endforeach
            </div>
        </div>

        <div class="sb-library-list" id="sectionList">
            @foreach($sections as $section)
            <div class="sb-section-thumb"
                 data-section-key="{{ $section['key'] }}"
                 data-category="{{ $section['category'] }}"
                 onclick="addSection('{{ $section['key'] }}')">
                @if(!empty($section['thumbnail']))
                    <img src="{{ $section['thumbnail'] }}" alt="{{ $section['name'] }}" loading="lazy"
                         onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                    <div class="sb-thumb-placeholder" style="display:none;">{{ $section['name'] }}</div>
                @else
                    <div class="sb-thumb-placeholder">{{ $section['name'] }}</div>
                @endif
                <div class="sb-thumb-label">{{ $section['name'] }}</div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- ════════════════════════════════════════════════
         RIGHT: Canvas + Editor + Bottom Bar
    ════════════════════════════════════════════════ --}}
    <div class="sb-right">

        {{-- Canvas row (canvas + editor panel side by side) --}}
        <div class="sb-canvas-wrap">

            {{-- ── Canvas ── --}}
            <div class="sb-canvas" id="layoutCanvas">

                {{-- "Add section" toggle when library is collapsed --}}
                <div id="libraryToggleBtn" style="display:none;" class="mb-3">
                    <button class="btn btn-outline-primary btn-sm" onclick="expandLibrary()">
                        <i class="bi bi-plus-lg me-1"></i> Add Section
                    </button>
                </div>

                <div id="layoutList">
                    @foreach($component->layouts as $layout)
                    @php $section = $sections[$layout->section_key_bsl] ?? null; @endphp
                    <div class="sb-layout-card" data-layout-id="{{ $layout->getKey() }}" data-section-key="{{ $layout->section_key_bsl }}" data-layout-type="{{ $layout->layout_type_bsl ?? 'container' }}">
                        <div class="sb-layout-header">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-grip-vertical text-muted"></i>
                                <span class="badge bg-primary bg-opacity-10 text-primary" style="font-size:10px;">{{ $layout->section_category_bsl }}</span>
                                <strong class="small">{{ $layout->section_name_bsl }}</strong>
                                @if(($layout->layout_type_bsl ?? 'container') === 'container-fluid')
                                    <span class="badge bg-info bg-opacity-10 text-info" style="font-size:10px;">fluid</span>
                                @endif
                            </div>
                            <div class="d-flex gap-1">
                                <button class="btn btn-sm btn-outline-primary py-0 px-2" onclick="editLayout({{ $layout->getKey() }})" title="Configure">
                                    <i class="bi bi-pencil" style="font-size:12px;"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger py-0 px-2" onclick="removeLayout({{ $layout->getKey() }})" title="Remove">
                                    <i class="bi bi-trash" style="font-size:12px;"></i>
                                </button>
                            </div>
                        </div>
                        <div class="sb-layout-preview" onclick="editLayout({{ $layout->getKey() }})">
                            <iframe srcdoc="" data-layout-id="{{ $layout->getKey() }}"></iframe>
                            <div class="sb-layout-preview-overlay"></div>
                        </div>
                    </div>
                    @endforeach
                </div>

                <div class="sb-empty" id="emptyState" style="{{ $component->layouts->count() ? 'display:none' : '' }}">
                    <i class="bi bi-arrow-left-circle text-primary" style="font-size:2.5rem;"></i>
                    <h6 class="text-muted mt-3">Pick a section from the library</h6>
                    <p class="text-muted small mb-0">Click any section on the left to add it here</p>
                </div>
            </div>

            {{-- ── Editor Panel (slides in from right) ── --}}
            <div class="sb-editor-panel" id="editorPanel">
                <div class="sb-editor-panel-inner">
                    <div class="sb-editor-head d-flex justify-content-between align-items-center">
                        <span class="fw-bold small"><i class="bi bi-sliders me-1"></i> <span id="editorSectionName">Configure</span></span>
                        <button class="btn btn-sm btn-light p-1 lh-1" onclick="closeEditor()">
                            <i class="bi bi-x"></i>
                        </button>
                    </div>

                    {{-- Layout type toggle inside editor --}}
                    <div class="px-3 pt-2 pb-1 border-bottom">
                        <div class="sb-field-label mb-1">Section Width</div>
                        <div class="btn-group btn-group-sm w-100" id="layoutTypeToggle">
                            <button class="btn btn-outline-secondary" data-layout-type="container" onclick="setLayoutType('container', this)">
                                <i class="bi bi-box me-1"></i>Boxed
                            </button>
                            <button class="btn btn-outline-secondary" data-layout-type="container-fluid" onclick="setLayoutType('container-fluid', this)">
                                <i class="bi bi-arrows-expand me-1"></i>Full Width
                            </button>
                        </div>
                    </div>

                    <div class="sb-editor-fields" id="editorFields"></div>

                    <div class="sb-editor-foot">
                        <button class="btn btn-primary w-100 btn-sm" onclick="saveLayoutConfig()" style="background:#6366f1;border:none;">
                            <i class="bi bi-check-lg me-1"></i> Apply Changes
                        </button>
                    </div>
                </div>
            </div>

        </div>{{-- /.sb-canvas-wrap --}}

        {{-- ════════════════════════════════════════════════
             BOTTOM ACTION BAR
        ════════════════════════════════════════════════ --}}
        <div class="sb-bottom-bar">
            {{-- Left: Component name + status + section count --}}
            <div class="d-flex align-items-center gap-2">
                <strong class="small">{{ $component->name_bsc }}</strong>
                <span class="sb-status-badge {{ $component->status_bsc }}" id="statusBadge">
                    {{ ucfirst($component->status_bsc) }}
                </span>
                <span class="text-muted small" id="layoutCount">{{ $component->layouts->count() }} sections</span>
            </div>

            {{-- Right: Action buttons --}}
            <div class="d-flex gap-2">
                <button class="btn btn-outline-secondary btn-sm" onclick="openPreviewModal()" title="Preview in modal">
                    <i class="bi bi-eye me-1"></i> Preview
                </button>
                <a href="{{ route('snippet-builder.preview', $component) }}" class="btn btn-outline-secondary btn-sm" target="_blank">
                    <i class="bi bi-fullscreen me-1"></i> Full Preview
                </a>
                <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#settingsModal">
                    <i class="bi bi-gear me-1"></i> Settings
                </button>
                @if($component->status_bsc === 'draft')
                <button class="btn btn-success btn-sm" id="publishBtn" onclick="publishComponent()">
                    <i class="bi bi-cloud-upload me-1"></i> Publish
                </button>
                @else
                <button class="btn btn-outline-warning btn-sm" id="publishBtn" onclick="unpublishComponent()">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Unpublish
                </button>
                @endif
            </div>
        </div>

    </div>{{-- /.sb-right --}}
</div>{{-- /.sb-builder --}}


{{-- ════ PREVIEW MODAL ════ --}}
<div class="modal fade" id="previewModal" tabindex="-1">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header py-2 px-3">
                <h6 class="modal-title fw-bold">Preview — {{ $component->name_bsc }}</h6>
                <div class="d-flex gap-2 align-items-center">
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-secondary active" onclick="setPreviewWidth('100%', this)" title="Desktop"><i class="bi bi-display"></i></button>
                        <button class="btn btn-outline-secondary" onclick="setPreviewWidth('768px', this)" title="Tablet"><i class="bi bi-tablet"></i></button>
                        <button class="btn btn-outline-secondary" onclick="setPreviewWidth('390px', this)" title="Mobile"><i class="bi bi-phone"></i></button>
                    </div>
                    <button class="btn-close" data-bs-dismiss="modal"></button>
                </div>
            </div>
            <div class="modal-body p-0 bg-secondary bg-opacity-10 d-flex justify-content-center align-items-start overflow-auto">
                <iframe id="previewFrame" style="border:none; width:100%; max-width:100%; height:100%; transition: max-width .3s;"></iframe>
            </div>
        </div>
    </div>
</div>


{{-- ════ SETTINGS MODAL ════ --}}
<div class="modal fade" id="settingsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('snippet-builder.update', $component) }}" method="POST">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-gear me-2"></i>Component Settings</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">

                        {{-- Basic info --}}
                        <div class="col-12">
                            <h6 class="fw-bold text-muted text-uppercase small mb-3" style="letter-spacing:.5px;">General</h6>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold small">Component Name</label>
                            <input type="text" name="name" class="form-control" value="{{ $component->name_bsc }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Active</label>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActive" {{ $component->is_active_bsc ? 'checked' : '' }}>
                                <label class="form-check-label" for="isActive">Visible to public</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Description</label>
                            <textarea name="description" class="form-control" rows="2">{{ $component->description_bsc }}</textarea>
                        </div>

                        <div class="col-12"><hr class="my-1"></div>

                        {{-- Layout configuration --}}
                        <div class="col-12">
                            <h6 class="fw-bold text-muted text-uppercase small mb-3" style="letter-spacing:.5px;">Layout Configuration</h6>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Default Section Width</label>
                            <select name="layout_type" class="form-select">
                                <option value="container" {{ $component->layout_type_bsc === 'container' ? 'selected' : '' }}>
                                    Boxed (Bootstrap container)
                                </option>
                                <option value="container-fluid" {{ $component->layout_type_bsc === 'container-fluid' ? 'selected' : '' }}>
                                    Full Width (container-fluid)
                                </option>
                            </select>
                            <div class="form-text">Applies to newly added sections. Existing sections keep their own setting.</div>
                        </div>

                        <div class="col-12"><hr class="my-1"></div>

                        {{-- Background --}}
                        <div class="col-12">
                            <h6 class="fw-bold text-muted text-uppercase small mb-3" style="letter-spacing:.5px;">Page Background</h6>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Background Color</label>
                            <div class="input-group">
                                <input type="color" name="bg_color" class="form-control form-control-color"
                                       value="{{ $component->bg_color_bsc ?: '#ffffff' }}" id="bgColorPicker">
                                <input type="text" class="form-control" id="bgColorText"
                                       value="{{ $component->bg_color_bsc ?: '' }}" placeholder="#ffffff"
                                       oninput="document.getElementById('bgColorPicker').value = this.value || '#ffffff'">
                                <input type="hidden" name="bg_color" id="bgColorHidden" value="{{ $component->bg_color_bsc }}">
                            </div>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold small">Background Image URL</label>
                            <input type="text" name="bg_image" class="form-control" value="{{ $component->bg_image_bsc }}" placeholder="https://… or /storage/…">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">BG Position</label>
                            <select name="bg_position" class="form-select">
                                @foreach(['center center','top center','bottom center','center left','center right'] as $pos)
                                <option value="{{ $pos }}" {{ ($component->bg_position_bsc ?? 'center center') === $pos ? 'selected' : '' }}>{{ $pos }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">BG Size</label>
                            <select name="bg_size" class="form-select">
                                @foreach(['cover','contain','auto'] as $sz)
                                <option value="{{ $sz }}" {{ ($component->bg_size_bsc ?? 'cover') === $sz ? 'selected' : '' }}>{{ $sz }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" style="background:#6366f1;border:none;">
                        <i class="bi bi-check-lg me-1"></i> Save Settings
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


{{-- Toast --}}
<div class="sb-toast" id="toast" style="display:none;">
    <div id="toastAlert" class="alert alert-success shadow d-flex align-items-center gap-2 mb-0 py-2 px-3">
        <i class="bi bi-check-circle-fill" id="toastIcon"></i>
        <span id="toastMsg"></span>
    </div>
</div>
@endsection


@section('scripts')
<script>
@php
    $sectionsJson = json_encode($sections, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES);
    $layoutsData = $component->layouts->map(function ($l) {
        return [
            'id'               => $l->getKey(),
            'section_key'      => $l->section_key_bsl,
            'section_name'     => $l->section_name_bsl,
            'section_category' => $l->section_category_bsl,
            'sort_order'       => $l->sort_order_bsl,
            'layout_type'      => $l->layout_type_bsl ?? 'container',
            'config'           => $l->config_bsl ?? (object)[],
        ];
    })->values()->all();
    $layoutsJson = json_encode($layoutsData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES);
@endphp

// ── STATE ──────────────────────────────────────────────
const COMPONENT_ID  = {{ $component->getKey() }};
const BASE_URL      = '{{ rtrim(url(config("bootstrap-snippet.prefix", "snippet-builder")), "/") }}';
const PREVIEW_URL   = '{{ route("snippet-builder.preview", $component) }}';
const PUBLISH_URL   = '{{ route("snippet-builder.publish", $component) }}';
const UNPUBLISH_URL = '{{ route("snippet-builder.unpublish", $component) }}';

const ALL_SECTIONS  = {!! $sectionsJson !!};
let   layouts       = {!! $layoutsJson !!};
let   activeLayoutId = null;
let   componentStatus = '{{ $component->status_bsc }}';
let   quillEditors   = {}; // fieldKey → Quill instance

// ── INIT ───────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    initSortable();
    initCategoryFilters();
    initSearch();
    renderAllPreviews();
    // sync bg color picker
    const picker = document.getElementById('bgColorPicker');
    const txt    = document.getElementById('bgColorText');
    const hidden = document.getElementById('bgColorHidden');
    if (picker) {
        picker.addEventListener('input', () => { txt.value = picker.value; hidden.value = picker.value; });
        txt.addEventListener('input', () => { if (/^#[0-9a-fA-F]{3,6}$/.test(txt.value)) { picker.value = txt.value; hidden.value = txt.value; } });
    }
});

// ── LIBRARY COLLAPSE / EXPAND ──────────────────────────
function collapseLibrary() {
    document.getElementById('sectionLibrary').classList.add('collapsed');
    document.getElementById('libraryToggleBtn').style.display = '';
}
function expandLibrary() {
    document.getElementById('sectionLibrary').classList.remove('collapsed');
    document.getElementById('libraryToggleBtn').style.display = 'none';
}

// ── SORTABLE DRAG & DROP ───────────────────────────────
function initSortable() {
    const el = document.getElementById('layoutList');
    if (!el) return;
    Sortable.create(el, {
        animation: 200,
        handle: '.sb-layout-header',
        ghostClass: 'sortable-ghost',
        chosenClass: 'sortable-chosen',
        onEnd: async () => {
            const order = [...el.querySelectorAll('.sb-layout-card')]
                .map(c => parseInt(c.dataset.layoutId));
            await sbFetch(`${BASE_URL}/${COMPONENT_ID}/layouts/reorder`, {
                method: 'POST', body: JSON.stringify({ order }),
            });
            showToast('Order saved', 'success');
        }
    });
}

// ── CATEGORY FILTER ────────────────────────────────────
function initCategoryFilters() {
    document.querySelectorAll('.sb-cat-pill').forEach(pill => {
        pill.addEventListener('click', () => {
            document.querySelectorAll('.sb-cat-pill').forEach(p => p.classList.remove('active'));
            pill.classList.add('active');
            filterSections(pill.dataset.category, document.getElementById('sectionSearch').value);
        });
    });
}
function initSearch() {
    document.getElementById('sectionSearch').addEventListener('input', e => {
        const cat = document.querySelector('.sb-cat-pill.active')?.dataset.category || 'all';
        filterSections(cat, e.target.value);
    });
}
function filterSections(category, search = '') {
    const q = search.toLowerCase();
    document.querySelectorAll('.sb-section-thumb').forEach(thumb => {
        const catMatch    = category === 'all' || thumb.dataset.category === category;
        const searchMatch = !q || thumb.querySelector('.sb-thumb-label').textContent.toLowerCase().includes(q);
        thumb.style.display = (catMatch && searchMatch) ? '' : 'none';
    });
}

// ── ADD SECTION ────────────────────────────────────────
async function addSection(sectionKey) {
    const res  = await sbFetch(`${BASE_URL}/${COMPONENT_ID}/layouts`, {
        method: 'POST', body: JSON.stringify({ section_key: sectionKey }),
    });
    const data = await res.json();
    if (!data.success) { showToast('Failed to add section', 'danger'); return; }

    const layout = data.layout;
    layouts.push({
        id: layout.id, section_key: layout.section_key,
        section_name: layout.section_name, section_category: layout.section_category,
        sort_order: layout.sort_order, layout_type: layout.layout_type || 'container',
        config: layout.config,
    });

    document.getElementById('layoutList').appendChild(createLayoutCard(layout, data.section));
    document.getElementById('emptyState').style.display = 'none';
    updateLayoutCount();
    renderPreview(layout.id);
    showToast(`Added: ${layout.section_name}`, 'success');

    // Open editor for the new section (without auto-collapsing the library)
    editLayout(layout.id);
}

function createLayoutCard(layout, section) {
    const div = document.createElement('div');
    div.className = 'sb-layout-card';
    div.dataset.layoutId   = layout.id;
    div.dataset.sectionKey = layout.section_key;
    div.dataset.layoutType = layout.layout_type || 'container';
    const isFluid = (layout.layout_type || 'container') === 'container-fluid';
    div.innerHTML = `
        <div class="sb-layout-header">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-grip-vertical text-muted"></i>
                <span class="badge bg-primary bg-opacity-10 text-primary" style="font-size:10px;">${layout.section_category || ''}</span>
                <strong class="small">${layout.section_name}</strong>
                ${isFluid ? '<span class="badge bg-info bg-opacity-10 text-info" style="font-size:10px;">fluid</span>' : ''}
            </div>
            <div class="d-flex gap-1">
                <button class="btn btn-sm btn-outline-primary py-0 px-2" onclick="editLayout(${layout.id})" title="Configure">
                    <i class="bi bi-pencil" style="font-size:12px;"></i>
                </button>
                <button class="btn btn-sm btn-outline-danger py-0 px-2" onclick="removeLayout(${layout.id})" title="Remove">
                    <i class="bi bi-trash" style="font-size:12px;"></i>
                </button>
            </div>
        </div>
        <div class="sb-layout-preview" onclick="editLayout(${layout.id})">
            <iframe srcdoc="" data-layout-id="${layout.id}"></iframe>
            <div class="sb-layout-preview-overlay"></div>
        </div>`;
    return div;
}

// ── REMOVE SECTION ─────────────────────────────────────
async function removeLayout(layoutId) {
    if (!confirm('Remove this section?')) return;
    await sbFetch(`${BASE_URL}/${COMPONENT_ID}/layouts/${layoutId}`, { method: 'DELETE' });
    layouts = layouts.filter(l => l.id !== layoutId);
    document.querySelector(`.sb-layout-card[data-layout-id="${layoutId}"]`)?.remove();
    if (activeLayoutId === layoutId) closeEditor();
    if (!layouts.length) document.getElementById('emptyState').style.display = '';
    updateLayoutCount();
    showToast('Section removed', 'success');
}

// ── OPEN EDITOR ────────────────────────────────────────
function editLayout(layoutId) {
    activeLayoutId = layoutId;
    const layout  = layouts.find(l => l.id === layoutId);
    if (!layout) return;
    const section = ALL_SECTIONS[layout.section_key];
    if (!section) return;

    // Highlight card
    document.querySelectorAll('.sb-layout-card').forEach(c => c.classList.remove('sb-active'));
    document.querySelector(`.sb-layout-card[data-layout-id="${layoutId}"]`)?.classList.add('sb-active');

    // Set editor title
    document.getElementById('editorSectionName').textContent = section.name;

    // Set layout type toggle
    const lt = layout.layout_type || 'container';
    document.querySelectorAll('#layoutTypeToggle button').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.layoutType === lt);
    });

    // Build fields
    const container = document.getElementById('editorFields');
    container.innerHTML = '';
    const config = layout.config || {};

    section.fields.forEach(field => {
        const value = config[field.key] !== undefined ? config[field.key] : (field.default || '');
        const group  = document.createElement('div');
        group.className = 'sb-field-group';
        let inputHtml = '';

        switch (field.type) {
            case 'text':
                inputHtml = `<input type="text" class="form-control form-control-sm" data-field="${field.key}" value="${esc(value)}">`;
                break;
            case 'textarea':
                inputHtml = `<div class="sb-quill-wrap"><div class="sb-quill-editor" data-field="${field.key}" data-init-value="${esc(value)}"></div></div>`;
                break;
            case 'url':
                inputHtml = `<input type="text" class="form-control form-control-sm" data-field="${field.key}" value="${esc(value)}" placeholder="https://…">`;
                break;
            case 'color':
                inputHtml = `<div class="input-group input-group-sm">
                    <input type="color" class="form-control form-control-color" data-field="${field.key}" value="${esc(value || '#6366f1')}" style="width:40px; padding:2px;">
                    <input type="text" class="form-control" data-field-text="${field.key}" value="${esc(value)}">
                </div>`;
                break;
            case 'image':
                inputHtml = `
                    <div class="sb-img-upload mb-2" data-field="${field.key}">
                        <img src="${esc(value || 'https://placehold.co/300x150/e2e8f0/94a3b8?text=Click+to+upload')}"
                             id="img-preview-${field.key}" style="max-height:90px; object-fit:contain;">
                        <input type="file" accept="image/*" onchange="uploadImage(this, '${field.key}')">
                        <div class="small text-muted mt-1" style="font-size:10px;">Click to upload</div>
                    </div>
                    <input type="text" class="form-control form-control-sm" data-field="${field.key}" value="${esc(value)}" placeholder="or paste image URL">`;
                break;
            case 'video':
                inputHtml = `
                    <div class="input-group input-group-sm mb-1">
                        <span class="input-group-text"><i class="bi bi-play-circle"></i></span>
                        <input type="text" class="form-control" data-field="${field.key}" value="${esc(value)}" placeholder="https://example.com/video.mp4">
                    </div>
                    <div class="d-flex align-items-center gap-2 mt-1">
                        <label class="btn btn-outline-secondary btn-sm py-0 px-2 mb-0" style="font-size:11px;cursor:pointer;">
                            <i class="bi bi-upload me-1"></i> Upload video
                            <input type="file" accept="video/*" style="display:none;" onchange="uploadVideoFile(this, '${field.key}')">
                        </label>
                        <span class="text-muted" style="font-size:10px;">MP4/WebM/OGV. Or paste a direct URL above.</span>
                    </div>`;
                break;
            case 'embed':
                inputHtml = `
                    <div class="input-group input-group-sm mb-1">
                        <span class="input-group-text"><i class="bi bi-youtube"></i></span>
                        <input type="text" class="form-control" data-field="${field.key}" value="${esc(value)}"
                               placeholder="YouTube, Vimeo, or /embed/ URL"
                               oninput="this.value=this.value">
                    </div>
                    <div class="text-muted" style="font-size:10px;">Paste any YouTube/Vimeo URL — watch links are auto-converted to embed links.</div>`;
                break;
            case 'datetime':
                inputHtml = `<input type="datetime-local" class="form-control form-control-sm" data-field="${field.key}" value="${esc(value)}">`;
                break;
            case 'repeater': {
                // value is an array (or falls back to field.default)
                const items = Array.isArray(value) ? value : (field.default || []);
                const repeaterWrapId = `repeater-${field.key}`;
                group.innerHTML = `<div class="sb-field-label">${escHtml(field.label)}</div>
                    <div id="${repeaterWrapId}" data-repeater="${field.key}"></div>
                    <button type="button" class="sb-repeater-add-btn" onclick="addRepeaterItem(this, '${field.key}')">
                        <i class="bi bi-plus-circle me-1"></i> Add Item
                    </button>`;
                container.appendChild(group);
                const repeaterWrap = document.getElementById(repeaterWrapId);
                items.forEach((itemValues, idx) => {
                    const itemEl = buildRepeaterItem(field, itemValues, idx);
                    repeaterWrap.appendChild(itemEl);
                    itemEl.querySelectorAll('input, textarea').forEach(inp => {
                        inp.addEventListener('input', debounce(() => renderPreview(layoutId), 280));
                    });
                });
                return; // group already appended above, skip the generic append below
            }
        }

        group.innerHTML = `<div class="sb-field-label">${escHtml(field.label)}</div>${inputHtml}`;
        container.appendChild(group);
    });

    // Color picker sync
    container.querySelectorAll('input[type=color]').forEach(cp => {
        const txt = container.querySelector(`input[data-field-text="${cp.dataset.field}"]`);
        if (txt) {
            cp.addEventListener('input', () => { txt.value = cp.value; });
            txt.addEventListener('input', () => { if (/^#[0-9a-fA-F]{3,6}$/.test(txt.value)) cp.value = txt.value; });
        }
    });

    // Live-preview on scalar inputs
    container.querySelectorAll('input, select').forEach(inp => {
        if (inp.type === 'file') return;
        inp.addEventListener('input', debounce(() => renderPreview(layoutId), 280));
    });

    // Initialize Quill rich-text editors (for textarea fields)
    quillEditors = {};
    container.querySelectorAll('.sb-quill-editor[data-field]').forEach(el => {
        const fieldKey  = el.dataset.field;
        const initValue = el.dataset.initValue || '';
        const quill = new Quill(el, {
            theme: 'snow',
            modules: { toolbar: [
                ['bold', 'italic', 'underline', 'strike'],
                [{ list: 'ordered' }, { list: 'bullet' }],
                ['link', 'clean'],
            ]},
        });
        // Set initial HTML (dangerouslyPasteHTML handles existing HTML content)
        quill.clipboard.dangerouslyPasteHTML(initValue);
        quill.on('text-change', debounce(() => renderPreview(layoutId), 350));
        quillEditors[fieldKey] = quill;
    });

    // Open panel
    document.getElementById('editorPanel').classList.add('open');
}

// ── REPEATER HELPERS ───────────────────────────────────
function buildRepeaterItem(fieldDef, values, idx) {
    const itemDiv = document.createElement('div');
    itemDiv.className = 'sb-repeater-item';
    itemDiv.dataset.itemIndex = idx;

    let html = `<div class="sb-repeater-item-header">
        <span class="sb-repeater-item-num">Item ${idx + 1}</span>
        <button type="button" class="btn btn-link btn-sm p-0 text-danger lh-1" onclick="removeRepeaterItem(this)" title="Remove">
            <i class="bi bi-x-lg" style="font-size:11px;"></i>
        </button>
    </div>`;

    (fieldDef.fields || []).forEach(subField => {
        const val = values[subField.key] !== undefined ? values[subField.key] : (subField.default || '');
        let inputHtml = '';
        switch (subField.type) {
            case 'textarea':
                inputHtml = `<textarea class="form-control form-control-sm" data-sub-field="${subField.key}" rows="2">${escHtml(val)}</textarea>`;
                break;
            case 'image':
                inputHtml = `<input type="text" class="form-control form-control-sm" data-sub-field="${subField.key}" value="${esc(val)}" placeholder="Image URL">`;
                break;
            case 'url':
                inputHtml = `<input type="text" class="form-control form-control-sm" data-sub-field="${subField.key}" value="${esc(val)}" placeholder="https://…">`;
                break;
            case 'video':
                inputHtml = `<input type="text" class="form-control form-control-sm" data-sub-field="${subField.key}" value="${esc(val)}" placeholder="https://…video.mp4">`;
                break;
            case 'embed':
                inputHtml = `<input type="text" class="form-control form-control-sm" data-sub-field="${subField.key}" value="${esc(val)}" placeholder="https://www.youtube.com/embed/…">`;
                break;
            case 'datetime':
                inputHtml = `<input type="datetime-local" class="form-control form-control-sm" data-sub-field="${subField.key}" value="${esc(val)}">`;
                break;
            default:
                inputHtml = `<input type="text" class="form-control form-control-sm" data-sub-field="${subField.key}" value="${esc(val)}">`;
        }
        html += `<div class="mb-2"><div class="sb-sub-label">${escHtml(subField.label)}</div>${inputHtml}</div>`;
    });

    itemDiv.innerHTML = html;
    return itemDiv;
}

function addRepeaterItem(btn, fieldKey) {
    if (!activeLayoutId) return;
    const layout  = layouts.find(l => l.id === activeLayoutId);
    if (!layout) return;
    const section = ALL_SECTIONS[layout.section_key];
    if (!section) return;
    const fieldDef = section.fields.find(f => f.key === fieldKey);
    if (!fieldDef) return;

    const repeaterWrap = btn.previousElementSibling;
    const idx = repeaterWrap.querySelectorAll('.sb-repeater-item').length;
    const itemEl = buildRepeaterItem(fieldDef, {}, idx);
    repeaterWrap.appendChild(itemEl);

    itemEl.querySelectorAll('input, textarea').forEach(inp => {
        inp.addEventListener('input', debounce(() => renderPreview(activeLayoutId), 280));
    });
    renderPreview(activeLayoutId);
}

function removeRepeaterItem(btn) {
    const item      = btn.closest('.sb-repeater-item');
    const container = item.parentElement;
    item.remove();
    // Re-number remaining items
    container.querySelectorAll('.sb-repeater-item').forEach((el, i) => {
        el.dataset.itemIndex = i;
        const label = el.querySelector('.sb-repeater-item-num');
        if (label) label.textContent = `Item ${i + 1}`;
    });
    if (activeLayoutId) renderPreview(activeLayoutId);
}

function closeEditor() {
    activeLayoutId = null;
    document.getElementById('editorPanel').classList.remove('open');
    document.querySelectorAll('.sb-layout-card').forEach(c => c.classList.remove('sb-active'));
}

// ── LAYOUT TYPE (fluid / container) ────────────────────
function setLayoutType(type, btn) {
    document.querySelectorAll('#layoutTypeToggle button').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    if (!activeLayoutId) return;
    const layout = layouts.find(l => l.id === activeLayoutId);
    if (layout) layout.layout_type = type;

    // Update badge in card
    const card = document.querySelector(`.sb-layout-card[data-layout-id="${activeLayoutId}"]`);
    if (card) {
        card.dataset.layoutType = type;
        let badge = card.querySelector('.badge.bg-info');
        if (type === 'container-fluid' && !badge) {
            const nameEl = card.querySelector('.sb-layout-header strong');
            if (nameEl) nameEl.insertAdjacentHTML('afterend', '<span class="badge bg-info bg-opacity-10 text-info ms-1" style="font-size:10px;">fluid</span>');
        } else if (type === 'container' && badge) {
            badge.remove();
        }
    }

    renderPreview(activeLayoutId);
}

// ── SAVE CONFIG ────────────────────────────────────────
async function saveLayoutConfig() {
    if (!activeLayoutId) return;
    const config = collectConfig();
    const layout = layouts.find(l => l.id === activeLayoutId);
    if (layout) layout.config = config;

    const body = { config };
    if (layout) body.layout_type = layout.layout_type || 'container';

    const res  = await sbFetch(`${BASE_URL}/${COMPONENT_ID}/layouts/${activeLayoutId}`, {
        method: 'PUT', body: JSON.stringify(body),
    });
    const data = await res.json();
    if (data.success) {
        renderPreview(activeLayoutId);
        showToast('Changes saved!', 'success');
    }
}

function collectConfig() {
    const config    = {};
    const container = document.getElementById('editorFields');

    // Regular scalar fields (skip file inputs and Quill container divs)
    container.querySelectorAll('[data-field]').forEach(input => {
        if (input.type === 'file') return;
        if (input.tagName === 'DIV')  return; // Quill editors — handled below
        if (input.type === 'color') {
            const txt = container.querySelector(`input[data-field-text="${input.dataset.field}"]`);
            config[input.dataset.field] = txt ? txt.value : input.value;
        } else {
            // Normalize embed URLs on collect
            let val = input.value;
            if (input.closest('.sb-field-group') && input.dataset.field) {
                const layout  = layouts.find(l => l.id === activeLayoutId);
                const section = layout && ALL_SECTIONS[layout.section_key];
                if (section) {
                    const fieldDef = section.fields.find(f => f.key === input.dataset.field);
                    if (fieldDef && fieldDef.type === 'embed') val = normalizeEmbedUrl(val);
                }
            }
            config[input.dataset.field] = val;
        }
    });

    // Quill rich-text fields
    Object.entries(quillEditors).forEach(([key, quill]) => {
        const raw = quill.root.innerHTML || '';
        // Strip single wrapping <p>...</p> for inline content to avoid double-wrapping
        const stripped = raw
            .replace(/^<p>([\s\S]*)<\/p>$/, '$1')
            .replace(/<p><br><\/p>/g, '')
            .trim();
        config[key] = stripped || quill.getText().trim();
    });

    // Repeater fields — collect items as arrays
    container.querySelectorAll('[data-repeater]').forEach(repeaterEl => {
        const key   = repeaterEl.dataset.repeater;
        const items = [];
        repeaterEl.querySelectorAll('.sb-repeater-item').forEach(itemEl => {
            const item = {};
            itemEl.querySelectorAll('[data-sub-field]').forEach(inp => {
                item[inp.dataset.subField] = inp.value;
            });
            items.push(item);
        });
        config[key] = items;
    });

    return config;
}

// ── IMAGE UPLOAD ───────────────────────────────────────
async function uploadImage(fileInput, fieldKey) {
    const file = fileInput.files[0];
    if (!file) return;
    const formData = new FormData();
    formData.append('file', file);
    const res  = await fetch(`${BASE_URL}/media/upload`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': window.SNIPPET_BUILDER.csrfToken, 'Accept': 'application/json' },
        body: formData,
    });
    const data = await res.json();
    if (data.success) {
        const urlInput = document.querySelector(`#editorFields input[data-field="${fieldKey}"][type="text"]`);
        if (urlInput) urlInput.value = data.url;
        const previewImg = document.getElementById(`img-preview-${fieldKey}`);
        if (previewImg) previewImg.src = data.url;
        if (activeLayoutId) renderPreview(activeLayoutId);
        showToast('Image uploaded!', 'success');
    } else {
        showToast('Upload failed', 'danger');
    }
}

// ── RENDER PREVIEWS ────────────────────────────────────
function renderAllPreviews() {
    layouts.forEach(l => renderPreview(l.id));
}

function renderPreview(layoutId) {
    const layout  = layouts.find(l => l.id === layoutId);
    if (!layout) return;
    const section = ALL_SECTIONS[layout.section_key];
    if (!section) return;

    let config = { ...(layout.config || {}) };
    if (activeLayoutId === layoutId) config = { ...config, ...collectConfig() };

    const OPEN = '{' + '{', CLOSE = '}' + '}';
    let html = section.html;

    // ── Repeater blocks: OPEN#keyCLOSE...template...OPEN/keyCLOSE ──
    const repeaterPat = new RegExp(
        OPEN + '#(\\w+)' + CLOSE + '([\\s\\S]*?)' + OPEN + '\\/(\\w+)' + CLOSE, 'g'
    );
    html = html.replace(repeaterPat, (match, openKey, template, closeKey) => {
        if (openKey !== closeKey) return match;
        const field = section.fields.find(f => f.key === openKey);
        let items = config[openKey];
        if (!Array.isArray(items)) items = (field && field.default) ? field.default : [];
        return items.map((item, idx) => {
            let t = template;
            Object.entries(item).forEach(([k, v]) => {
                t = t.split(OPEN + k + CLOSE).join(v || '');
            });
            t = t.split(OPEN + '_idx' + CLOSE).join(String(idx + 1));
            return t;
        }).join('');
    });

    // ── Scalar placeholders ───────────────────────────────────────
    section.fields.forEach(field => {
        if (field.type === 'repeater') return; // already handled above
        let val = config[field.key] !== undefined ? config[field.key] : (field.default || '');
        // Normalize embed URLs client-side too
        if (field.type === 'embed') val = normalizeEmbedUrl(val);
        html = html.split(OPEN + field.key + CLOSE).join(val);
    });

    // Apply layout_type
    const lt = (activeLayoutId === layoutId)
        ? (document.querySelector('#layoutTypeToggle button.active')?.dataset.layoutType || layout.layout_type || 'container')
        : (layout.layout_type || 'container');
    if (lt === 'container-fluid') {
        // Boxed → Full width: replace "container" (not already container-fluid) with container-fluid
        html = html.replace(/class="([^"]*)\bcontainer\b(?!-fluid)([^"]*)"/g, 'class="$1container-fluid$2"');
    } else {
        // Full width → Boxed: replace "container-fluid" with "container"
        html = html.replace(/\bcontainer-fluid\b/g, 'container');
    }

    const fullHtml = `<!DOCTYPE html><html><head>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>body{margin:0;overflow:hidden;}</style>
</head><body>${html}<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"><\/script></body></html>`;

    const iframe = document.querySelector(`iframe[data-layout-id="${layoutId}"]`);
    if (iframe) iframe.srcdoc = fullHtml;
}

// ── PREVIEW MODAL ──────────────────────────────────────
function openPreviewModal() {
    const modal = new bootstrap.Modal(document.getElementById('previewModal'));
    document.getElementById('previewFrame').src = PREVIEW_URL + '?t=' + Date.now();
    modal.show();
}
function setPreviewWidth(width, btn) {
    document.getElementById('previewFrame').style.maxWidth = width;
    document.querySelectorAll('#previewModal .btn-group .btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
}

// ── PUBLISH / UNPUBLISH ────────────────────────────────
async function publishComponent() {
    const res  = await sbFetch(PUBLISH_URL, { method: 'POST' });
    const data = await res.json();
    if (data.success) {
        componentStatus = 'published';
        updateStatusBadge('published');
        const btn = document.getElementById('publishBtn');
        btn.className = 'btn btn-outline-warning btn-sm';
        btn.innerHTML = '<i class="bi bi-arrow-counterclockwise me-1"></i> Unpublish';
        btn.setAttribute('onclick', 'unpublishComponent()');
        showToast(data.message, 'success');
    }
}
async function unpublishComponent() {
    const res  = await sbFetch(UNPUBLISH_URL, { method: 'POST' });
    const data = await res.json();
    if (data.success) {
        componentStatus = 'draft';
        updateStatusBadge('draft');
        const btn = document.getElementById('publishBtn');
        btn.className = 'btn btn-success btn-sm';
        btn.innerHTML = '<i class="bi bi-cloud-upload me-1"></i> Publish';
        btn.setAttribute('onclick', 'publishComponent()');
        showToast(data.message, 'warning');
    }
}
function updateStatusBadge(status) {
    const badge = document.getElementById('statusBadge');
    badge.className = 'sb-status-badge ' + status;
    badge.textContent = status.charAt(0).toUpperCase() + status.slice(1);
}

// ── UTILITIES ──────────────────────────────────────────
function updateLayoutCount() {
    document.getElementById('layoutCount').textContent = layouts.length + ' sections';
}
let _toastTimer;
function showToast(msg, type = 'success') {
    const toast = document.getElementById('toast');
    const alert = document.getElementById('toastAlert');
    const icon  = document.getElementById('toastIcon');
    document.getElementById('toastMsg').textContent = msg;
    alert.className = `alert alert-${type} shadow d-flex align-items-center gap-2 mb-0 py-2 px-3`;
    icon.className  = type === 'success' ? 'bi bi-check-circle-fill' : (type === 'danger' ? 'bi bi-x-circle-fill' : 'bi bi-exclamation-circle-fill');
    toast.style.display = '';
    clearTimeout(_toastTimer);
    _toastTimer = setTimeout(() => { toast.style.display = 'none'; }, 2800);
}
function esc(str)     { return String(str).replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/'/g,'&#39;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
function escHtml(str) { const d = document.createElement('div'); d.textContent = str; return d.innerHTML; }
function debounce(fn, ms) { let t; return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); }; }

// ── EMBED URL NORMALIZER ────────────────────────────────
function normalizeEmbedUrl(url) {
    url = (url || '').trim();
    if (!url) return url;
    // YouTube watch URL
    let m = url.match(/youtube\.com\/watch\?(?:.*&)?v=([a-zA-Z0-9_-]+)/);
    if (m) return 'https://www.youtube.com/embed/' + m[1];
    // YouTube short URL
    m = url.match(/youtu\.be\/([a-zA-Z0-9_-]+)/);
    if (m) return 'https://www.youtube.com/embed/' + m[1];
    // Vimeo
    m = url.match(/vimeo\.com\/(\d+)/);
    if (m) return 'https://player.vimeo.com/video/' + m[1];
    return url;
}

// ── VIDEO FILE UPLOAD ───────────────────────────────────
async function uploadVideoFile(fileInput, fieldKey) {
    const file = fileInput.files[0];
    if (!file) return;
    const formData = new FormData();
    formData.append('file', file);
    showToast('Uploading video…', 'warning');
    const res  = await fetch(`${BASE_URL}/media/upload`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': window.SNIPPET_BUILDER.csrfToken, 'Accept': 'application/json' },
        body: formData,
    });
    const data = await res.json();
    if (data.success) {
        const urlInput = document.querySelector(`#editorFields input[data-field="${fieldKey}"]`);
        if (urlInput) { urlInput.value = data.url; }
        if (activeLayoutId) renderPreview(activeLayoutId);
        showToast('Video uploaded!', 'success');
    } else {
        showToast('Upload failed', 'danger');
    }
}
</script>
<script src="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.min.js"></script>
@endsection
