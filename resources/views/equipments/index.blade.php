@extends('layouts.app')

@section('title', 'Peralatan — Katalog Kantor')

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

    <div class="meta-strip">
        <span><b>{{ $stats['total'] }}</b> peralatan</span>
        <span><b>{{ $stats['aktif'] }}</b> aktif</span>
        <span><b>{{ $stats['nonaktif'] }}</b> nonaktif</span>
        <span><b>{{ $stats['categories'] }}</b> kategori</span>
    </div>

    <form method="GET" action="{{ route('equipments.index') }}" class="panel panel-pad mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label for="search" class="form-label">Cari</label>
                <input
                    type="text"
                    id="search"
                    name="search"
                    value="{{ $search }}"
                    class="form-control form-control-sm"
                    placeholder="Kode atau nama peralatan"
                >
            </div>

            <div class="col-6 col-md-3">
                <label for="category_id" class="form-label">Kategori</label>
                <select id="category_id" name="category_id" class="form-select form-select-sm">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($categoryId === $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
                </select>
            </div>

            <div class="col-12 col-md-3">
                <div class="form-actions">
                    <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                    @if ($search || $categoryId || $status)
                        <a href="{{ route('equipments.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    @endif
                </div>
            </div>
        </div>
    </form>

    <div class="panel">
        @if ($equipments->isEmpty())
            <div class="empty">
                <strong>Belum ada peralatan</strong>
                @if ($search || $categoryId || $status)
                    Tidak ada data yang cocok dengan filter tersebut.
                @elseif (auth()->user()->isAdmin())
                    Mulai dengan menambahkan peralatan pertama.
                @else
                    Data peralatan belum diisi oleh admin.
                @endif
            </div>
        @else
            <div class="table-responsive">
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
                    <tbody>
                        @foreach ($equipments as $item)
                            <tr>
                                <td><span class="code">{{ $item->code }}</span></td>
                                <td>
                                    <a href="{{ route('equipments.show', $item) }}">{{ $item->name }}</a>
                                </td>
                                <td>{{ $item->category?->name ?? '—' }}</td>
                                <td>
                                    @if ($item->status === 'aktif')
                                        <span class="status status-on">Aktif</span>
                                    @else
                                        <span class="status status-off">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-secondary">{{ $item->updated_at?->format('d/m/Y H:i') }}</td>
                                <td>
                                    <div class="row-actions">
                                        <a href="{{ route('equipments.show', $item) }}" class="link-action">Detail</a>

                                        @if (auth()->user()->isAdmin())
                                            <a href="{{ route('equipments.edit', $item) }}" class="link-action">Edit</a>
                                            <button
                                                type="button"
                                                class="link-action is-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#confirmDialog"
                                                data-action="{{ route('equipments.destroy', $item) }}"
                                                data-label="Peralatan “{{ $item->name }}”"
                                                data-text="akan dihapus dari katalog."
                                            >Hapus</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($equipments->hasPages())
                <div class="pagination-wrap">
                    {{ $equipments->links('pagination::bootstrap-5') }}
                </div>
            @endif
        @endif
    </div>
@endsection
