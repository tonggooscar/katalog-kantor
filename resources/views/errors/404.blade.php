@extends('layouts.app')

@section('title', 'Halaman tidak ditemukan — Katalog Kantor')

@section('content')
    <div class="panel panel-narrow-sm mt-4" data-public-error>
        <div class="empty">
            <strong>Halaman tidak ditemukan</strong>
            Alamat yang Anda buka tidak tersedia atau sudah dipindahkan.
            <div class="mt-3">
                <a href="{{ route('equipments.index') }}" class="btn btn-sm btn-outline-secondary">Kembali ke katalog</a>
            </div>
        </div>
    </div>
@endsection
