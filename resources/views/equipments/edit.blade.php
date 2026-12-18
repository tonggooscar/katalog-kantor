@extends('layouts.app')

@section('title', 'Ubah Peralatan - Katalog Kantor')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('equipments.show', ['equipment' => $equipmentId]) }}" class="page-sub text-decoration-none">&larr; Kembali ke detail</a>
            <h1 class="page-title mt-1">Ubah peralatan</h1>
        </div>
    </div>

    <div class="panel panel-narrow">
        <div class="alert alert-info m-3 mb-0" role="status" data-form-loading>Memuat data peralatan...</div>
        <div class="alert alert-danger m-3 mb-0" role="alert" data-form-error hidden></div>

        <form data-equipment-form data-mode="edit" data-equipment-id="{{ $equipmentId }}">
            <div class="panel-pad">
                @include('equipments._form')
            </div>

            <div class="panel-foot">
                <a href="{{ route('equipments.show', ['equipment' => $equipmentId]) }}" class="btn btn-sm btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-sm btn-primary">Simpan perubahan</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/equipment-form.js') }}" defer></script>
@endpush
