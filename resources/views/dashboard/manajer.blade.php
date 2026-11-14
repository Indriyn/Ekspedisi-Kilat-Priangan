@extends('layouts.app')

@section('title', 'Dashboard Manajer')
@section('page-title', 'Dashboard Manajer')

@section('content')

<div class="page-heading">

    <h4>Dashboard Manajer</h4>

    <p>
        Pantau informasi pengiriman dan kinerja ekspedisi.
    </p>

</div>

<div class="row g-3 mb-4">

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card">

            <div class="stat-title">Total Pengiriman</div>

            <h3 class="stat-number">—</h3>

            <div class="stat-note">
                Seluruh data pengiriman
            </div>

        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card accent-peach">

            <div class="stat-title">Paket Terkirim</div>

            <h3 class="stat-number">—</h3>

            <div class="stat-note">
                Pengiriman berhasil
            </div>

        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card accent-magenta">

            <div class="stat-title">Total Pendapatan</div>

            <h3 class="stat-number">—</h3>

            <div class="stat-note">
                Pendapatan pengiriman
            </div>

        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card accent-navy">

            <div class="stat-title">COD Belum Disetor</div>

            <h3 class="stat-number">—</h3>

            <div class="stat-note">
                Menunggu penyetoran
            </div>

        </div>
    </div>

</div>

<div class="content-card">

    <h6>Informasi Sistem</h6>

    <p class="mb-0">
        Gunakan menu di samping untuk mengelola tarif,
        melihat laporan pengiriman, pendapatan zona,
        dan rekap COD kurir.
    </p>

</div>

@endsection
