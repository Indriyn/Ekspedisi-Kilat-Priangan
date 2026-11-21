@extends('layouts.app')

@section('title', 'Data Pengiriman')
@section('page-title', 'Data Pengiriman')

@section('content')

<div class="page-heading d-flex flex-wrap justify-content-between align-items-center gap-3">

    <div>
        <h4>Data Pengiriman</h4>
        <p>Daftar seluruh paket yang telah terdaftar.</p>
    </div>

    <div class="d-flex flex-wrap gap-2">

        <a href="{{ route('admin.paket.import-historis') }}"
           class="btn btn-outline-secondary">
            <i class="bi bi-upload"></i>
            Import Paket Historis
        </a>

        <a href="{{ route('admin.paket.create') }}"
           class="btn-primary-custom">
            + Input Paket
        </a>

    </div>

</div>

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">

        {{ session('success') }}

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close">
        </button>

    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">

        {{ session('error') }}

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close">
        </button>

    </div>
@endif

<div class="content-card">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

        <div>
            <h6 class="mb-1">Daftar Pengiriman</h6>

            <p class="mb-0 text-muted">
                Total data: {{ $paket->total() }} paket
            </p>
        </div>

        <form action="{{ route('admin.paket.index') }}"
              method="GET"
              class="d-flex flex-wrap gap-2">

            <input
                type="text"
                name="search"
                class="form-control form-control-sm"
                placeholder="Cari nomor resi atau nama penerima..."
                value="{{ request('search') }}"
            >

            <button type="submit" class="btn-primary-custom">
                Cari
            </button>

            @if (request()->filled('search'))
                <a href="{{ route('admin.paket.index') }}"
                   class="btn btn-light border btn-sm">
                    Reset
                </a>
            @endif

        </form>

    </div>

    <div class="table-responsive">

        <table class="table table-hover align-middle">

            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nomor Resi</th>
                    <th>Nama Penerima</th>
                    <th>Kota Tujuan</th>
                    <th>Berat</th>
                    <th>Ongkir</th>
                    <th>Kode Kurir</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($paket as $index => $item)

                    <tr>

                        <td>
                            {{ $paket->firstItem() + $index }}
                        </td>

                        <td>
                            <div class="fw-semibold">
                                {{ $item->nomor_resi }}
                            </div>

                            @if ($item->perlu_verifikasi)
                                <span class="badge bg-warning text-dark mt-1">
                                    Perlu Verifikasi
                                </span>
                            @endif

                            @if ($item->zona_manual)
                                <span class="badge bg-secondary mt-1">
                                    Zona Manual
                                </span>
                            @endif
                        </td>

                        <td>
                            {{ $item->nama_penerima }}
                        </td>

                        <td>
                            {{ $item->kota_tujuan }}
                        </td>

                        <td>
                            {{ $item->berat_tagih !== null
                                ? number_format((float) $item->berat_tagih, 2, ',', '.') . ' kg'
                                : 'Belum diketahui' }}
                        </td>

                        <td>
                            {{ $item->ongkir !== null
                                ? 'Rp' . number_format($item->ongkir, 0, ',', '.')
                                : 'Belum dihitung' }}
                        </td>

                        <td>
                            {{ $item->penugasan->first()?->kurir?->kode_kurir ?? 'Belum Ditugaskan' }}
                        </td>

                        <td>

                            @if ($item->status_paket === 'Terkirim')
                                <span class="badge bg-success">
                                    Terkirim
                                </span>

                            @elseif ($item->status_paket === 'Retur')
                                <span class="badge bg-danger">
                                    Retur
                                </span>

                            @elseif ($item->status_paket === 'Gagal Kirim')
                                <span class="badge bg-warning text-dark">
                                    Gagal Kirim
                                </span>

                            @else
                                <span class="badge bg-secondary">
                                    {{ $item->status_paket }}
                                </span>
                            @endif

                        </td>

                        <td>
                            <a href="{{ route('admin.paket.show', $item->id) }}"
                               class="btn btn-sm btn-outline-secondary">
                                Detail
                            </a>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="9"
                            class="text-center py-4 text-muted">

                            @if (request()->filled('search'))
                                Paket yang dicari tidak ditemukan.
                            @else
                                Belum ada data paket.
                            @endif

                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    @if ($paket->hasPages())
        <div class="pagination-wrapper mt-4">

            {{ $paket->withQueryString()->onEachSide(1)->links('pagination::bootstrap-5') }}

        </div>
    @endif

</div>

@endsection