@extends('layouts.app')

@section('title', 'Akses ditolak — Katalog Kantor')

@section('content')
    <div class="panel panel-narrow-sm mt-4" data-public-error>
        <div class="empty">
            <strong>Akses ditolak</strong>
            {{ $exception->getMessage() ?: 'Halaman ini hanya dapat dibuka oleh admin.' }}
            <div class="mt-3">
                <a href="{{ route('equipments.index') }}" class="btn btn-sm btn-outline-secondary">Kembali ke katalog</a>
            </div>
        </div>
    </div>
@endsection
