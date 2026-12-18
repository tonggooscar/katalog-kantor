@extends('layouts.app')

@section('title', 'Kategori — Katalog Kantor')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Kategori</h1>
            <p class="page-sub">Pengelompokan peralatan. Kategori yang masih dipakai tidak dapat dihapus.</p>
        </div>

        @if (auth()->user()->isAdmin())
            <a href="{{ route('categories.create') }}" class="btn btn-primary">+ Tambah Kategori</a>
        @endif
    </div>

    <div class="panel">
        @if ($categories->isEmpty())
            <div class="empty">
                <strong>Belum ada kategori</strong>
                Tambahkan kategori terlebih dahulu sebelum mengisi peralatan.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Peralatan</th>
                            <th class="col-actions">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr>
                                <td>{{ $category->name }}</td>
                                <td class="text-secondary">{{ $category->equipments_count }}</td>
                                <td>
                                    <div class="row-actions">
                                        <a
                                            href="{{ route('equipments.index', ['category_id' => $category->id]) }}"
                                            class="link-action"
                                        >Lihat peralatan</a>

                                        @if (auth()->user()->isAdmin())
                                            <a href="{{ route('categories.edit', $category) }}" class="link-action">Edit</a>

                                            @if ($category->equipments_count === 0)
                                                <button
                                                    type="button"
                                                    class="link-action is-danger"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#confirmDialog"
                                                    data-action="{{ route('categories.destroy', $category) }}"
                                                    data-label="Kategori “{{ $category->name }}”"
                                                    data-text="akan dihapus."
                                                >Hapus</button>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
