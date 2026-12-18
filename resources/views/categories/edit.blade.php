@extends('layouts.app')

@section('title', 'Ubah Kategori - Katalog Kantor')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('categories.index') }}" class="page-sub text-decoration-none">&larr; Kembali ke daftar</a>
            <h1 class="page-title mt-1">Ubah kategori</h1>
        </div>
    </div>

    <div class="panel panel-narrow-sm">
        <div class="alert alert-info m-3 mb-0" role="status" data-form-loading>Memuat data kategori...</div>
        <div class="alert alert-danger m-3 mb-0" role="alert" data-form-error hidden></div>

        <form data-category-form data-mode="edit" data-category-id="{{ $categoryId }}">
            <div class="panel-pad">
                @include('categories._form')
            </div>

            <div class="panel-foot">
                <a href="{{ route('categories.index') }}" class="btn btn-sm btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-sm btn-primary">Simpan perubahan</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/category-form.js') }}" defer></script>
@endpush
