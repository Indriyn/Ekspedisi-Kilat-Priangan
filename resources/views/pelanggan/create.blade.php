@extends('layouts.app')

@section('title', 'Tambah Pelanggan')
@section('page-title', 'Tambah Pelanggan')

@section('content')

<div class="page-heading">
    <h4>Tambah Pelanggan</h4>
    <p>Masukkan informasi pelanggan baru.</p>
</div>

<div class="content-card">

    <form action="{{ route('admin.pelanggan.store') }}"
          method="POST">

        @csrf

        @include('pelanggan._form')

        <div class="d-flex gap-2 mt-4">

            <button type="submit" class="btn-primary-custom">
                Simpan Pelanggan
            </button>

            <a href="{{ route('admin.pelanggan.index') }}"
               class="btn btn-light border">
                Batal
            </a>

        </div>

    </form>

</div>

@endsection
