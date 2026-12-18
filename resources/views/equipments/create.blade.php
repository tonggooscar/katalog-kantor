@extends('layouts.app')

@section('title', 'Tambah Peralatan - Katalog Kantor')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('equipments.index') }}" class="page-sub text-decoration-none">&larr; Kembali ke daftar</a>
            <h1 class="page-title mt-1">Tambah peralatan</h1>
        </div>
    </div>

    <div class="panel panel-narrow">
        <div class="alert alert-danger m-3 mb-0" role="alert" data-form-error hidden></div>

        <form data-equipment-form data-mode="create">
            <div class="panel-pad">
                @include('equipments._form')
            </div>

            <div class="panel-foot">
                <a href="{{ route('equipments.index') }}" class="btn btn-sm btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-sm btn-primary">Simpan</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/equipment-form.js') }}" defer></script>
@endpush
