@extends('layouts.app')

@section('content')

<div class="container-fluid">

    {{-- JUDUL HALAMAN --}}
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Rekap COD Kurir</h4>
        <p class="text-muted mb-0">
            Ringkasan nilai COD dari paket yang sudah terkirim berdasarkan kurir.
        </p>
    </div>

    {{-- RINGKASAN KESELURUHAN --}}
    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Jumlah Paket COD</p>
                    <h4 class="fw-bold mb-0">
                        {{ $totalKeseluruhan['jumlah_paket'] }}
                    </h4>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Total Nilai COD</p>
                    <h5 class="fw-bold mb-0">
                        Rp{{ number_format($totalKeseluruhan['total_cod'], 0, ',', '.') }}
                    </h5>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Sudah Disetorkan</p>
                    <h5 class="fw-bold text-success mb-0">
                        Rp{{ number_format($totalKeseluruhan['total_disetor'], 0, ',', '.') }}
                    </h5>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Belum Disetorkan</p>
                    <h5 class="fw-bold text-danger mb-0">
                        Rp{{ number_format($totalKeseluruhan['total_belum_disetor'], 0, ',', '.') }}
                    </h5>
                </div>
            </div>
        </div>

    </div>

    {{-- TABEL REKAP KURIR --}}
    <div class="card border-0 shadow-sm">

        <div class="card-body">

            <div class="mb-3">
                <h6 class="fw-bold mb-1">Rincian COD per Kurir</h6>
                <p class="text-muted small mb-0">
                    Data dihitung dari paket COD berstatus Terkirim.
                </p>
            </div>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Kode Kurir</th>
                            <th>Nama Kurir</th>
                            <th>Jumlah Paket</th>
                            <th>Total COD</th>
                            <th>Sudah Disetor</th>
                            <th>Belum Disetor</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($rekap as $item)

                            <tr>

                                <td>
                                    {{ $loop->iteration }}
                                </td>

                                <td class="fw-semibold">
                                    {{ $item['kurir']->kode_kurir }}
                                </td>

                                <td>
                                    {{ $item['kurir']->user?->name ?? '-' }}
                                </td>

                                <td>
                                    {{ $item['jumlah_paket'] }}
                                </td>

                                <td>
                                    Rp{{ number_format($item['total_cod'], 0, ',', '.') }}
                                </td>

                                <td class="text-success fw-semibold">
                                    Rp{{ number_format($item['total_disetor'], 0, ',', '.') }}
                                </td>

                                <td class="text-danger fw-semibold">
                                    Rp{{ number_format($item['total_belum_disetor'], 0, ',', '.') }}
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="7"
                                    class="text-center text-muted py-4">
                                    Belum ada data COD terkirim untuk direkap.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                    @if ($rekap->isNotEmpty())
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="3">
                                    Total Keseluruhan
                                </td>

                                <td>
                                    {{ $totalKeseluruhan['jumlah_paket'] }}
                                </td>

                                <td>
                                    Rp{{ number_format($totalKeseluruhan['total_cod'], 0, ',', '.') }}
                                </td>

                                <td class="text-success">
                                    Rp{{ number_format($totalKeseluruhan['total_disetor'], 0, ',', '.') }}
                                </td>

                                <td class="text-danger">
                                    Rp{{ number_format($totalKeseluruhan['total_belum_disetor'], 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    @endif

                </table>

            </div>

        </div>
    </div>

</div>

@endsection
