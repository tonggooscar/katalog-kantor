<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Katalog Kantor')</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/katalog.css') }}">
</head>
<body data-protected>
<header class="app-header">
    <div class="shell">
        <a href="{{ route('equipments.index') }}" class="brand">Katalog Kantor</a>

        <nav class="app-nav" aria-label="Navigasi utama">
            <a href="{{ route('equipments.index') }}" class="{{ request()->routeIs('equipments.*') ? 'is-active' : '' }}">
                Peralatan
            </a>
            <a href="{{ route('categories.index') }}" class="{{ request()->routeIs('categories.*') ? 'is-active' : '' }}">
                Kategori
            </a>
        </nav>

        <div class="user-block" data-user-block hidden>
            <span class="user-name">
                <span data-current-user></span>
                <span class="user-role" data-current-role></span>
            </span>

            <button type="button" class="btn btn-quiet btn-sm" data-logout>Keluar</button>
        </div>
    </div>
</header>

<main class="shell">
    <div class="alert mt-3 mb-0" role="status" data-flash hidden></div>

    @yield('content')
</main>

<footer class="app-footer">
    <div class="shell">
        Katalog Kantor &middot; {{ date('Y') }}
    </div>
</footer>

<div class="modal fade" id="confirmDialog" tabindex="-1" aria-labelledby="confirmDialogTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-body pb-2">
                <p class="mb-2 fw-semibold" id="confirmDialogTitle">Hapus data</p>
                <p class="mb-0 small text-secondary">
                    <span data-confirm-label>Data ini</span> <span data-confirm-text>akan dihapus.</span>
                </p>
            </div>
            <div class="modal-footer border-0 pt-1">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-sm btn-danger" data-confirm-ok>Hapus</button>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/api.js') }}"></script>
<script src="{{ asset('js/katalog.js') }}"></script>
<script src="{{ asset('js/auth.js') }}"></script>
@stack('scripts')
</body>
</html>
