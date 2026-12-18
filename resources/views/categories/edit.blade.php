@extends('layouts.app')

@section('title', 'Ubah Kategori — Katalog Kantor')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('categories.index') }}" class="page-sub text-decoration-none">&larr; Kembali ke kategori</a>
            <h1 class="page-title mt-1">Ubah kategori</h1>
        </div>
    </div>

    <div class="panel panel-narrow-sm">
        <form method="POST" action="{{ route('categories.update', $category) }}">
            @csrf
            @method('PUT')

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
