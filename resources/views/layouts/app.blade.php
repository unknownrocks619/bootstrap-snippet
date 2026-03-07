<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Snippet Builder')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    @yield('head')
    <style>
        :root {
            --sb-primary: #6366f1;
            --sb-sidebar: #1e293b;
        }
        body { background: #f1f5f9; font-family: 'Inter', system-ui, sans-serif; }
        .sb-navbar { background: var(--sb-sidebar); }
        .sb-card { border: none; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,.08); transition: all .2s; }
        .sb-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,.12); transform: translateY(-2px); }
        .sb-btn-primary { background: var(--sb-primary); border: none; border-radius: 8px; }
        .sb-btn-primary:hover { background: #4f46e5; }
        @yield('styles')
    </style>
</head>
<body>
    <nav class="navbar navbar-dark sb-navbar px-4 py-3">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('snippet-builder.index') }}">
                <i class="bi bi-grid-3x3-gap-fill"></i> Snippet Builder
            </a>
            <div class="d-flex gap-2">
                <a href="{{ route('snippet-builder.index') }}" class="btn btn-outline-light btn-sm"><i class="bi bi-house"></i> Dashboard</a>
                <a href="{{ route('snippet-builder.create') }}" class="btn btn-light btn-sm"><i class="bi bi-plus-lg"></i> New Component</a>
            </div>
        </div>
    </nav>
    
    <div class="container-fluid px-4 py-4">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @yield('content')
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>
    <script>
        window.SNIPPET_BUILDER = {
            csrfToken: document.querySelector('meta[name="csrf-token"]').content,
        };
        async function sbFetch(url, options = {}) {
            const defaults = {
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': window.SNIPPET_BUILDER.csrfToken,
                    'Accept': 'application/json',
                },
            };
            return fetch(url, { ...defaults, ...options });
        }
    </script>
    @yield('scripts')
</body>
</html>
