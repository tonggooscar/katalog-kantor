<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Katalog Kantor')</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/katalog.css') }}">
</head>
<body>
<header class="app-header">
    <div class="shell">
        <a href="{{ route('equipments.index') }}" class="brand">Katalog Kantor</a>

        @auth
            <nav class="app-nav" aria-label="Navigasi utama">
                <a href="{{ route('equipments.index') }}" class="{{ request()->routeIs('equipments.*') ? 'is-active' : '' }}">
                    Peralatan
                </a>
                <a href="{{ route('categories.index') }}" class="{{ request()->routeIs('categories.*') ? 'is-active' : '' }}">
                    Kategori
                </a>
            </nav>

            <div class="user-block">
                <span class="user-name">
                    {{ auth()->user()->name }}
                    <span class="user-role">{{ auth()->user()->isAdmin() ? 'Admin' : 'Viewer' }}</span>
                </span>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-quiet btn-sm">Keluar</button>
                </form>
            </div>
        @endauth
    </div>
</header>

<main class="shell">
    @foreach (['success' => 'success', 'error' => 'danger', 'status' => 'info'] as $key => $type)
        @if (session($key))
            <div class="alert alert-{{ $type }} mt-3 mb-0" role="status" data-autohide>
                <span>{{ session($key) }}</span>
                <button type="button" class="btn-close" data-dismiss-alert aria-label="Tutup"></button>
            </div>
        @endif
    @endforeach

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
                <form method="POST" data-confirm-form>
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/katalog.js') }}"></script>
@stack('scripts')
</body>
</html>
