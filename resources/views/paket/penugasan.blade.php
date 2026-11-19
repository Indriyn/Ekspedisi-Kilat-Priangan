
@extends('layouts.app')

@section('content')

<div class="container-fluid">

    {{-- JUDUL HALAMAN --}}
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Penugasan Kurir</h4>
        <p class="text-muted mb-0">
            Kelola pembagian tugas pengiriman paket kepada kurir.
        </p>
    </div>

    {{-- PESAN --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <strong>Penugasan gagal.</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- RINGKASAN --}}
    <div class="row g-3 mb-4">

        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted">Paket Menunggu Penugasan</small>
                    <h3 class="fw-bold mb-0">
                        {{ $jumlahMenunggu }}
                    </h3>
                    <small class="text-muted">
                        Paket yang belum memiliki kurir aktif.
                    </small>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted">Kurir Tersedia</small>
                    <h3 class="fw-bold mb-0">
                        {{ $kurir->count() }}
                    </h3>
                    <small class="text-muted">
                        Kurir aktif dengan kapasitas penugasan tersedia.
                    </small>
                </div>
            </div>
        </div>

    </div>

    {{-- DAFTAR PAKET --}}
    <div class="card border-0 shadow-sm">

        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-1">Daftar Paket</h5>
                    <small class="text-muted">
                        Pilih kurir untuk setiap paket yang tersedia.
                    </small>
                </div>

                <a href="{{ route('admin.paket.index') }}"
                   class="btn btn-outline-secondary btn-sm">
                    Data Pengiriman
                </a>
            </div>

            {{-- PENCARIAN --}}
            <form action="{{ route('admin.penugasan.index') }}"
                  method="GET"
                  class="mb-4">

                <div class="row g-2">

                    <div class="col-md-5">
                        <input type="text"
                               name="search"
                               class="form-control"
                               placeholder="Cari resi, penerima, atau kota tujuan..."
                               value="{{ request('search') }}">
                    </div>

                    <div class="col-auto">
                        <button type="submit" class="btn btn-primary-custom">
                            Cari
                        </button>
                    </div>

                    @if (request('search'))
                        <div class="col-auto">
                            <a href="{{ route('admin.penugasan.index') }}"
                               class="btn btn-outline-secondary">
                                Reset
                            </a>
                        </div>
                    @endif

                </div>
            </form>

            {{-- TABEL --}}
            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nomor Resi</th>
                            <th>Penerima</th>
                            <th>Kota Tujuan</th>
                            <th>Berat</th>
                            <th>Status</th>
                            <th>Kurir Sebelumnya</th>
                            <th style="min-width: 220px;">Pilih Kurir</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($paket as $item)

                            <tr>

                                <td>
                                    {{ $paket->firstItem() + $loop->index }}
                                </td>

                                <td class="fw-semibold">
                                    {{ $item->nomor_resi }}
                                </td>

                                <td>
                                    {{ $item->nama_penerima }}
                                </td>

                                <td>
                                    {{ $item->kota_tujuan }}
                                </td>

                                <td>
                                    {{ $item->berat_tagih }} kg
                                </td>

                                <td>
                                    @if ($item->status_paket === 'Transit')
                                        <span class="badge bg-info text-dark">
                                            Transit
                                        </span>
                                    @else
                                        <span class="badge bg-warning text-dark">
                                            Gagal Kirim
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    {{ $item->penugasanTerakhir?->kurir?->kode_kurir ?? '-' }}
                                </td>

                                <td>

                                    @if ($kurir->isEmpty())

                                        <span class="text-muted small">
                                            Tidak ada kurir tersedia.
                                        </span>

                                    @else

                                        <form
                                            action="{{ route('admin.paket.assign-kurir', $item->id) }}"
                                            method="POST"
                                        >
                                            @csrf

                                            <select
                                                name="kurir_id"
                                                id="kurir_id_{{ $item->id }}"
                                                class="form-select form-select-sm mb-2"
                                                required
                                            >
                                                <option value="">
                                                    -- Pilih Kurir --
                                                </option>

                                                @foreach ($kurir as $petugas)
                                                    <option value="{{ $petugas->id }}">
                                                        {{ $petugas->user->name }}
                                                        ({{ $petugas->kode_kurir }})
                                                        - {{ $petugas->jumlah_paket_dikirim }}/20 paket
                                                    </option>
                                                @endforeach

                                            </select>

                                            <input type="hidden"
                                                   name="source"
                                                   value="penugasan">

                                            <button type="submit"
                                                    class="btn btn-primary-custom btn-sm w-100"
                                                    onclick="return confirm('Yakin ingin menugaskan kurir untuk paket {{ $item->nomor_resi }}?')">

                                                {{ $item->status_paket === 'Gagal Kirim'
                                                    ? 'Tugaskan Ulang'
                                                    : 'Tugaskan Kurir' }}

                                            </button>

                                        </form>

                                    @endif

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="8" class="text-center text-muted py-5">

                                    @if (request('search'))
                                        Paket yang dicari tidak ditemukan.
                                    @else
                                        <strong>Tidak ada paket yang menunggu penugasan.</strong>
                                        <div class="small mt-1">
                                            Paket yang dapat ditugaskan akan muncul di halaman ini.
                                        </div>
                                    @endif

                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            {{-- PAGINATION --}}
            <div class="mt-3">
                {{ $paket->links() }}
            </div>

        </div>
    </div>

</div>

@endsection
