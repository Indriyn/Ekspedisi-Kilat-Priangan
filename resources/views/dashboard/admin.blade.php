@extends('layouts.app')

@section('title', 'Dashboard Admin')
@section('page-title', 'Dashboard Admin')

@section('content')

<div class="page-heading">

    <h4>Dashboard Admin</h4>

    <p>
        Selamat datang di Sistem Informasi Ekspedisi Kilat Priangan.
    </p>

</div>

<div class="row g-3 mb-4">

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card">

            <div class="stat-title">Total Paket</div>

            <h3 class="stat-number">—</h3>

            <div class="stat-note">
                Seluruh paket terdaftar
            </div>

        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card accent-peach">

            <div class="stat-title">Paket Diterima</div>

            <h3 class="stat-number">—</h3>

            <div class="stat-note">
                Menunggu proses selanjutnya
            </div>

        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card accent-magenta">

            <div class="stat-title">Dalam Pengiriman</div>

            <h3 class="stat-number">—</h3>

            <div class="stat-note">
                Paket berstatus Dikirim
            </div>

        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card accent-navy">

            <div class="stat-title">Paket Terkirim</div>

            <h3 class="stat-number">—</h3>

            <div class="stat-note">
                Paket berhasil diterima
            </div>

        </div>
    </div>

</div>

<div class="content-card">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

        <div>
            <h6>Kelola Pengiriman</h6>

            <p class="mb-0">
                Kelola data paket dan proses pengiriman melalui menu Admin.
            </p>
        </div>

        <a href="{{ route('admin.paket.create') }}" class="btn-primary-custom">
            + Input Paket
        </a>

    </div>

</div>

@endsection
