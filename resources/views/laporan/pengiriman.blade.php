@extends('layouts.app')

@section('title', 'Laporan Pengiriman')

@section('content')

<div class="page-heading">
    <h4>Laporan Pengiriman</h4>
    <p>Rekap jumlah paket berdasarkan status pengiriman saat ini.</p>
</div>

{{-- Filter periode --}}
<div class="content-card mb-4">

    <h6>Filter Periode Laporan</h6>

    <form action="{{ route('manajer.laporan.pengiriman') }}"
          method="GET"
          class="row g-3 align-items-end">

        <div class="col-md-4">
            <label class="form-label small fw-semibold">
                Tanggal Mulai
            </label>

            <input type="date"
                   name="tanggal_mulai"
                   class="form-control"
                   value="{{ $tanggalMulai }}"
                   required>
        </div>

        <div class="col-md-4">
            <label class="form-label small fw-semibold">
                Tanggal Akhir
            </label>

            <input type="date"
                   name="tanggal_akhir"
                   class="form-control"
                   value="{{ $tanggalAkhir }}"
                   required>
        </div>

        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn-primary-custom">
                Tampilkan
            </button>

            <a href="{{ route('manajer.laporan.pengiriman') }}"
               class="btn btn-light border">
                Reset
            </a>
        </div>

    </form>

</div>

{{-- Ringkasan --}}
<div class="row g-3 mb-4">

    <div class="col-md-4">
        <div class="stat-card accent-magenta">
            <div class="stat-title">Total Paket Masuk</div>
            <h3 class="stat-number">
                {{ number_format($totalPaket, 0, ',', '.') }}
            </h3>
            <div class="stat-note">
                Paket pada periode terpilih
            </div>
        </div>
    </div>

</div>

{{-- Tabel laporan --}}
<div class="content-card">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h6 class="mb-1">Rincian Status Pengiriman</h6>
            <p class="mb-0">
                Periode {{ \Carbon\Carbon::parse($tanggalMulai)->format('d-m-Y') }}
                sampai {{ \Carbon\Carbon::parse($tanggalAkhir)->format('d-m-Y') }}
            </p>
        </div>
    </div>

    <div class="table-responsive">

        <table class="table table-hover align-middle">

            <thead>
                <tr>
                    <th>No.</th>
                    <th>Status Pengiriman</th>
                    <th class="text-end">Jumlah Paket</th>
                </tr>
            </thead>

            <tbody>

                @foreach ($laporanStatus as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $item['status'] }}</td>
                        <td class="text-end fw-semibold">
                            {{ number_format($item['jumlah'], 0, ',', '.') }}
                        </td>
                    </tr>
                @endforeach

            </tbody>

            <tfoot>
                <tr class="fw-bold">
                    <td colspan="2">Total Paket</td>
                    <td class="text-end">
                        {{ number_format($totalPaket, 0, ',', '.') }}
                    </td>
                </tr>
            </tfoot>

        </table>

    </div>

    <div class="tracking-muted mt-3">
        Perhitungan berdasarkan tanggal masuk paket dan status paket saat ini.
    </div>

</div>

@endsection
