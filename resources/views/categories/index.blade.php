@extends('layouts.app')

@section('title', 'Kategori - Katalog Kantor')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Kategori</h1>
            <p class="page-sub">Pengelompokan peralatan. Kategori yang masih dipakai tidak dapat dihapus.</p>
        </div>

        <a href="{{ route('categories.create') }}" class="btn btn-primary" data-admin-only hidden>+ Tambah Kategori</a>
    </div>

    <div
        class="panel"
        data-category-index
        data-api-url="{{ url('/api/categories') }}"
        data-edit-url-template="{{ route('categories.edit', ['category' => '__ID__']) }}"
        data-equipments-url="{{ route('equipments.index') }}"
    >
        <div class="empty" data-state-loading>
            <span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
            Memuat data kategori...
        </div>

        <div class="empty" data-state-error hidden role="alert">
            <strong>Gagal memuat data</strong>
            <p class="mb-3" data-error-message>Terjadi kesalahan saat mengambil data kategori.</p>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-retry>Coba lagi</button>
        </div>

        <div class="empty" data-state-empty hidden>
            <strong>Belum ada kategori</strong>
            <span>Tambahkan kategori terlebih dahulu sebelum mengisi peralatan.</span>
        </div>

        <div class="table-responsive" data-state-data hidden>
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Peralatan</th>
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
            Halaman ini membutuhkan JavaScript untuk mengambil data dari API.
        </div>
    </noscript>
@endsection

@push('scripts')
    <script src="{{ asset('js/category-list.js') }}" defer></script>
@endpush
