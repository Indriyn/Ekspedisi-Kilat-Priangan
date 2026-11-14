@extends('layouts.app')

@section('title', 'Edit Pelanggan')
@section('page-title', 'Edit Pelanggan')

@section('content')

<div class="page-heading">
    <h4>Edit Pelanggan</h4>
    <p>Perbarui informasi pelanggan.</p>
</div>

<div class="content-card">

    <form action="{{ route('admin.pelanggan.update', $pelanggan->id) }}"
          method="POST">

        @csrf
        @method('PUT')

        @include('pelanggan._form')

        <div class="d-flex gap-2 mt-4">

            <button type="submit" class="btn-primary-custom">
                Simpan Perubahan
            </button>

            <a href="{{ route('admin.pelanggan.index') }}"
               class="btn btn-light border">
                Batal
            </a>

        </div>

    </form>

</div>

@endsection
