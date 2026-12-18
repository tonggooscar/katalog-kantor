@extends('layouts.app')

@section('title', $equipment->name.' — Katalog Kantor')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('equipments.index') }}" class="page-sub text-decoration-none">&larr; Kembali ke daftar</a>
            <h1 class="page-title mt-1">{{ $equipment->name }}</h1>
        </div>

        <div class="form-actions">
            @if (auth()->user()->isAdmin())
                <a href="{{ route('equipments.edit', $equipment) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                <button
                    type="button"
                    class="btn btn-sm btn-danger"
                    data-bs-toggle="modal"
                    data-bs-target="#confirmDialog"
                    data-action="{{ route('equipments.destroy', $equipment) }}"
                    data-label="Peralatan “{{ $equipment->name }}”"
                    data-text="akan dihapus dari katalog."
                >Hapus</button>
            @endif
        </div>
    </div>

    <div class="panel panel-pad">
        <table class="detail">
            <tbody>
                <tr>
                    <th>Kode inventaris</th>
                    <td><span class="code">{{ $equipment->code }}</span></td>
                </tr>
                <tr>
                    <th>Kategori</th>
                    <td>
                        @if ($equipment->category)
                            <a href="{{ route('equipments.index', ['category_id' => $equipment->category->id]) }}">
                                {{ $equipment->category->name }}
                            </a>
                        @else
                            —
                        @endif
                    </td>
                </tr>
                <tr>
                    <th>Status</th>
                    <td>
                        @if ($equipment->status === 'aktif')
                            <span class="status status-on">Aktif</span>
                        @else
                            <span class="status status-off">Nonaktif</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <th>Ditambahkan</th>
                    <td class="text-secondary">{{ $equipment->created_at?->format('d/m/Y H:i') }}</td>
                </tr>
                <tr>
                    <th>Terakhir diubah</th>
                    <td class="text-secondary">{{ $equipment->updated_at?->format('d/m/Y H:i') }}</td>
                </tr>
            </tbody>
        </table>
    </div>
@endsection
