@extends('layouts.app')

@section('title', 'Peralatan - Katalog Kantor')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Peralatan</h1>
            <p class="page-sub">Inventaris peralatan kantor beserta kategori dan statusnya.</p>
        </div>

        @if (auth()->user()->isAdmin())
            <a href="{{ route('equipments.create') }}" class="btn btn-primary">+ Tambah Peralatan</a>
        @endif
    </div>

    <div class="meta-strip" data-summary hidden>
        <span><b data-summary-total>0</b> peralatan</span>
        <span><b data-summary-active>0</b> aktif</span>
        <span><b data-summary-inactive>0</b> nonaktif</span>
        <span><b>{{ $categories->count() }}</b> kategori</span>
    </div>

    <form method="GET" action="{{ route('equipments.index') }}" class="panel panel-pad mb-3" data-filter-form>
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label for="search" class="form-label">Cari</label>
                <input
                    type="text"
                    id="search"
                    name="search"
                    class="form-control form-control-sm"
                    placeholder="Kode atau nama peralatan"
                >
            </div>

            <div class="col-6 col-md-3">
                <label for="category_id" class="form-label">Kategori</label>
                <select id="category_id" name="category_id" class="form-select form-select-sm">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
            </div>

            <div class="col-12 col-md-3">
                <div class="form-actions">
                    <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-filter-reset>Reset</button>
                </div>
            </div>
        </div>
    </form>

    <div
        class="panel"
        data-equipment-index
        data-api-url="{{ $apiUrl }}"
        data-is-admin="{{ auth()->user()->isAdmin() ? '1' : '0' }}"
        data-login-url="{{ route('login') }}"
        data-show-url-template="{{ route('equipments.show', ['equipment' => '__ID__']) }}"
        data-edit-url-template="{{ route('equipments.edit', ['equipment' => '__ID__']) }}"
        data-delete-url-template="{{ route('equipments.destroy', ['equipment' => '__ID__']) }}"
    >
        <div class="empty" data-state-loading>
            <span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
            Memuat data peralatan...
        </div>

        <div class="empty" data-state-error hidden role="alert">
            <strong>Gagal memuat data</strong>
            <p class="mb-3" data-error-message>Terjadi kesalahan saat mengambil data peralatan.</p>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-retry>Coba lagi</button>
        </div>

        <div class="empty" data-state-empty hidden>
            <strong data-empty-title>Belum ada peralatan</strong>
            <span data-empty-text>Data peralatan belum diisi.</span>
        </div>

        <div class="table-responsive" data-state-data hidden>
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Kategori</th>
                        <th>Status</th>
                        <th>Diperbarui</th>
                        <th class="col-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody data-rows></tbody>
            </table>
        </div>

        <div class="visually-hidden" aria-live="polite" data-live-status></div>
    </div>

    <noscript>
        <div class="alert alert-info mt-3" role="status">
            Halaman daftar membutuhkan JavaScript. Data juga tersedia langsung di
            <a href="{{ $apiUrl }}">{{ $apiUrl }}</a>.
        </div>
    </noscript>
@endsection

@push('scripts')
    <script src="{{ asset('js/equipment-list.js') }}" defer></script>
@endpush
