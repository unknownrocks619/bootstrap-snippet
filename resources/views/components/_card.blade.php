<div class="card border-0 shadow-sm h-100" style="border-radius:10px; overflow:hidden;">
    {{-- Status stripe --}}
    <div style="height:4px; background: {{ $comp->status_bsc === 'published' ? '#10b981' : '#f59e0b' }};"></div>
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-start mb-3">
            <span class="badge {{ $comp->status_bsc === 'published' ? 'bg-success' : '' }}"
                  style="{{ $comp->status_bsc === 'draft' ? 'background:#fef3c7;color:#92400e;border:1px solid #fde68a;' : '' }} font-size:11px;">
                @if($comp->status_bsc === 'published')
                    <i class="bi bi-cloud-check me-1"></i>Published
                @else
                    <i class="bi bi-pencil me-1"></i>Draft
                @endif
            </span>
            <div class="dropdown">
                <button class="btn btn-sm btn-light py-0 px-2" data-bs-toggle="dropdown">
                    <i class="bi bi-three-dots-vertical"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li>
                        <a class="dropdown-item small" href="{{ route('snippet-builder.edit', $comp) }}">
                            <i class="bi bi-pencil me-2 text-primary"></i>Edit
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item small" href="{{ route('snippet-builder.preview', $comp) }}" target="_blank">
                            <i class="bi bi-eye me-2 text-secondary"></i>Preview
                        </a>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <form action="{{ route('snippet-builder.destroy', $comp) }}" method="POST"
                              onsubmit="return confirm('Delete {{ addslashes($comp->name_bsc) }}?')">
                            @csrf @method('DELETE')
                            <button class="dropdown-item small text-danger">
                                <i class="bi bi-trash me-2"></i>Delete
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>

        <h6 class="fw-bold mb-1">{{ $comp->name_bsc }}</h6>
        <p class="text-muted small mb-3" style="font-size:12px;">{{ $comp->description_bsc ?: 'No description' }}</p>

        <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex gap-2 text-muted" style="font-size:12px;">
                <span><i class="bi bi-layers me-1"></i>{{ $comp->layouts_count }} sections</span>
                <span><i class="bi bi-{{ $comp->layout_type_bsc === 'container-fluid' ? 'arrows-expand' : 'box' }} me-1"></i>{{ $comp->layout_type_bsc === 'container-fluid' ? 'Fluid' : 'Boxed' }}</span>
            </div>
            <a href="{{ route('snippet-builder.edit', $comp) }}" class="btn btn-sm btn-primary"
               style="background:#6366f1;border:none;font-size:12px;">
                <i class="bi bi-pencil me-1"></i> Edit
            </a>
        </div>
    </div>
</div>
