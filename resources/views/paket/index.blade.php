@extends('layouts.app')

@section('content')

<div class="container-fluid">

    {{-- JUDUL HALAMAN --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Data Pengiriman</h4>
            <p class="text-muted mb-0">
                Daftar seluruh paket yang telah terdaftar.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a
                href="{{ route('admin.paket.import-historis') }}"
                class="btn btn-outline-secondary"
            >
                <i class="bi bi-upload"></i>
                Import Paket Historis
            </a>

            <a href="{{ route('admin.paket.create') }}"
            class="btn btn-primary-custom">
                + Input Paket
            </a>
        </div>
    </div>

    {{-- PESAN BERHASIL --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>
        </div>
    @endif

    {{-- DAFTAR PAKET --}}
    <div class="card border-0 shadow-sm">

        <div class="card-body">

            {{-- PENCARIAN --}}
            <form action="{{ route('admin.paket.index') }}"
                  method="GET"
                  class="mb-4">

                <div class="row g-2">

                    <div class="col-md-5">
                        <input type="text"
                               name="search"
                               class="form-control"
                               placeholder="Cari nomor resi atau nama penerima..."
                               value="{{ request('search') }}">
                    </div>

                    <div class="col-auto">
                        <button type="submit"
                                class="btn btn-primary-custom">
                            Cari
                        </button>
                    </div>

                    @if (request('search'))
                        <div class="col-auto">
                            <a href="{{ route('admin.paket.index') }}"
                               class="btn btn-outline-secondary">
                                Reset
                            </a>
                        </div>
                    @endif

                </div>
            </form>

            {{-- TABEL PAKET --}}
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
                                    Rp{{ number_format($item->ongkir, 0, ',', '.') }}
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
                                    class="text-center text-muted py-4">

                                    @if (request('search'))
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

            {{-- PAGINATION --}}
            <div class="mt-3">
                {{ $paket->links() }}
            </div>

        </div>
    </div>

</div>

@endsection