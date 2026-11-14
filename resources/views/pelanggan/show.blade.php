@extends('layouts.app')

@section('title', 'Detail Pelanggan')
@section('page-title', 'Detail Pelanggan')

@section('content')

<div class="page-heading">
    <h4>Detail Pelanggan</h4>
    <p>Informasi lengkap data pelanggan.</p>
</div>

<div class="content-card">

    <div class="mb-3">
        <small class="text-muted">Nama Pelanggan</small>
        <h6>{{ $pelanggan->nama_pelanggan }}</h6>
    </div>

    <hr>

    <div class="mb-3">
        <small class="text-muted">Nomor Telepon</small>
        <h6>{{ $pelanggan->no_telepon }}</h6>
    </div>

    <hr>

    <div class="mb-4">
        <small class="text-muted">Alamat</small>
        <p class="mb-0">{{ $pelanggan->alamat }}</p>
    </div>

    <div class="d-flex gap-2">

        <a href="{{ route('admin.pelanggan.edit', $pelanggan->id) }}"
           class="btn-primary-custom">
            Edit Pelanggan
        </a>

        <a href="{{ route('admin.pelanggan.index') }}"
           class="btn btn-light border">
            Kembali
        </a>

    </div>

</div>

@endsection
