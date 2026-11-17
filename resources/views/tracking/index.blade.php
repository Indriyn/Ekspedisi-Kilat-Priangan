@extends('layouts.public')

@section('title', 'Cek Resi - Priangan Kilat Express')

@section('content')

<div class="container" style="max-width: 850px;">

    {{-- JUDUL HALAMAN --}}
    <div class="text-center mb-4">

        <h3 class="fw-bold mb-2">
            Lacak Pengiriman
        </h3>

        <p class="text-muted mb-0">
            Masukkan nomor resi untuk mengetahui status dan perjalanan paket Anda.
        </p>

    </div>

    {{-- FORM PENCARIAN --}}
    <div class="card public-card mb-4">

        <div class="card-body p-4">

            <form action="{{ route('tracking.index') }}"
                  method="GET">

                <label for="resi" class="form-label fw-semibold">
                    Nomor Resi
                </label>

                <div class="row g-2">

                    <div class="col-md-9">

                        <input type="text"
                               name="resi"
                               id="resi"
                               class="form-control form-control-lg @error('resi') is-invalid @enderror"
                               placeholder="Contoh: PKE-261117-0001"
                               value="{{ request('resi') }}"
                               maxlength="30"
                               required>

                        @error('resi')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror

                    </div>

                    <div class="col-md-3">

                        <button type="submit"
                                class="btn btn-primary-custom btn-lg w-100">
                            Cari Resi
                        </button>

                    </div>

                </div>

            </form>

        </div>
    </div>

    {{-- HASIL PENCARIAN --}}
    @if ($sudahMencari)

        @if ($hasil)

            {{-- INFORMASI PAKET --}}
            <div class="card public-card mb-4">

                <div class="card-header bg-white py-3">
                    <strong>Informasi Pengiriman</strong>
                </div>

                <div class="card-body p-4">

                    <div class="mb-4">

                        <small class="text-muted">
                            Nomor Resi
                        </small>

                        <h5 class="fw-bold mb-0">
                            {{ $hasil['nomor_resi'] }}
                        </h5>

                    </div>

                    <div class="row g-3">

                        <div class="col-md-6">

                            <small class="text-muted">
                                Nama Penerima
                            </small>

                            <div class="fw-semibold">
                                {{ $hasil['nama_penerima'] }}
                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Nomor Telepon
                            </small>

                            <div class="fw-semibold">
                                {{ $hasil['no_telepon'] }}
                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Kota Tujuan
                            </small>

                            <div class="fw-semibold">
                                {{ $hasil['kota_tujuan'] }}
                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Tanggal Masuk
                            </small>

                            <div class="fw-semibold">
                                {{ $hasil['tanggal_masuk'] }}
                            </div>

                        </div>

                    </div>

                    <hr>

                    <div>

                        <small class="text-muted">
                            Status Pengiriman Saat Ini
                        </small>

                        <div class="mt-2">

                            @if ($hasil['status_paket'] === 'Terkirim')

                                <span class="badge bg-success fs-6">
                                    Terkirim
                                </span>

                            @elseif ($hasil['status_paket'] === 'Retur')

                                <span class="badge bg-danger fs-6">
                                    Retur
                                </span>

                            @elseif ($hasil['status_paket'] === 'Gagal Kirim')

                                <span class="badge bg-warning text-dark fs-6">
                                    Gagal Kirim
                                </span>

                            @else

                                <span class="badge bg-secondary fs-6">
                                    {{ $hasil['status_paket'] }}
                                </span>

                            @endif

                        </div>

                    </div>

                </div>
            </div>

            {{-- RIWAYAT TRACKING --}}
            <div class="card public-card">

                <div class="card-header bg-white py-3">
                    <strong>Riwayat Perjalanan Paket</strong>
                </div>

                <div class="card-body p-4">

                    @forelse ($hasil['riwayat'] as $item)

                        <div class="tracking-line ps-3 pb-4 ms-2">

                            <div class="fw-bold">
                                {{ $item['status'] }}
                            </div>

                            <div class="text-muted small mb-2">
                                {{ $item['waktu'] }}
                            </div>

                            @if ($item['catatan'])
                                <p class="mb-0">
                                    {{ $item['catatan'] }}
                                </p>
                            @endif

                        </div>

                    @empty

                        <p class="text-muted mb-0">
                            Riwayat pengiriman belum tersedia.
                        </p>

                    @endforelse

                </div>
            </div>

        @else

            {{-- RESI TIDAK DITEMUKAN --}}
            <div class="card public-card">

                <div class="card-body text-center py-5">

                    <h5 class="fw-bold">
                        Nomor Resi Tidak Ditemukan
                    </h5>

                    <p class="text-muted mb-0">
                        Periksa kembali nomor resi yang dimasukkan.
                    </p>

                </div>
            </div>

        @endif

    @endif

</div>

@endsection
