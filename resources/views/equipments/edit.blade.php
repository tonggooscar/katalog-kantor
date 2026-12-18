@extends('layouts.app')

@section('title', 'Ubah '.$equipment->name.' — Katalog Kantor')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('equipments.show', $equipment) }}" class="page-sub text-decoration-none">&larr; Kembali ke detail</a>
            <h1 class="page-title mt-1">Ubah peralatan</h1>
        </div>
    </div>

    <div class="panel panel-narrow">
        <form method="POST" action="{{ route('equipments.update', $equipment) }}">
            @csrf
            @method('PUT')

            <div class="panel-pad">
                @include('equipments._form')
            </div>

            <div class="panel-foot">
                <a href="{{ route('equipments.show', $equipment) }}" class="btn btn-sm btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-sm btn-primary">Simpan perubahan</button>
            </div>
        </form>
    </div>
@endsection
