@extends('layouts.app')

@section('title', 'Detail Peralatan - Katalog Kantor')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('equipments.index') }}" class="page-sub text-decoration-none">&larr; Kembali ke daftar</a>
            <h1 class="page-title mt-1" data-equipment-name>Detail peralatan</h1>
        </div>

        <div class="form-actions">
            <a href="#" class="btn btn-sm btn-outline-secondary" data-edit-link hidden>Edit</a>
            <button
                type="button"
                class="btn btn-sm btn-danger"
                data-delete
                data-bs-toggle="modal"
                data-bs-target="#confirmDialog"
                data-confirm-method="DELETE"
                hidden
            >Hapus</button>
        </div>
    </div>

    <div class="panel panel-pad" data-equipment-show data-equipment-id="{{ $equipmentId }}">
        <div class="empty" data-state-loading>
            <span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
            Memuat data peralatan...
        </div>

        <div class="empty" data-state-error hidden role="alert">
            <strong>Gagal memuat data</strong>
            <p class="mb-3" data-error-message>Terjadi kesalahan saat mengambil data peralatan.</p>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-retry>Coba lagi</button>
        </div>

        <div data-state-content hidden>
            <table class="detail">
                <tbody>
                    <tr>
                        <th>Kode inventaris</th>
                        <td><span class="code" data-equipment-code></span></td>
                    </tr>
                    <tr>
                        <th>Kategori</th>
                        <td data-equipment-category></td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td><span class="status" data-equipment-status></span></td>
                    </tr>
                    <tr>
                        <th>Ditambahkan</th>
                        <td class="text-secondary" data-equipment-created></td>
                    </tr>
                    <tr>
                        <th>Terakhir diubah</th>
                        <td class="text-secondary" data-equipment-updated></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/equipment-show.js') }}" defer></script>
@endpush
