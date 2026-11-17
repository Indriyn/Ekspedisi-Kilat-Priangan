@extends('layouts.app')

@section('title', 'Laporan Pendapatan Zona')

@section('content')

<div class="page-heading">
    <h4>Laporan Pendapatan Zona</h4>
    <p>Rekap pendapatan ongkir dan biaya COD berdasarkan zona tujuan.</p>
</div>

{{-- Filter periode --}}
<div class="content-card mb-4">

    <h6>Filter Periode Laporan</h6>

    <form action="{{ route('manajer.laporan.pendapatan-zona') }}"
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

            <a href="{{ route('manajer.laporan.pendapatan-zona') }}"
               class="btn btn-light border">
                Reset
            </a>
        </div>

    </form>

</div>

{{-- Ringkasan pendapatan --}}
<div class="row g-3 mb-4">

    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-title">Total Paket</div>
            <h3 class="stat-number">
                {{ number_format($totalPaket, 0, ',', '.') }}
            </h3>
        </div>
    </div>

    <div class="col-md-3">
        <div class="stat-card accent-peach">
            <div class="stat-title">Total Ongkir</div>
            <h3 class="stat-number">
                Rp{{ number_format($totalOngkir, 0, ',', '.') }}
            </h3>
        </div>
    </div>

    <div class="col-md-3">
        <div class="stat-card accent-navy">
            <div class="stat-title">Total Biaya COD</div>
            <h3 class="stat-number">
                Rp{{ number_format($totalBiayaCod, 0, ',', '.') }}
            </h3>
        </div>
    </div>

    <div class="col-md-3">
        <div class="stat-card accent-magenta">
            <div class="stat-title">Total Pendapatan</div>
            <h3 class="stat-number">
                Rp{{ number_format($totalPendapatan, 0, ',', '.') }}
            </h3>
        </div>
    </div>

</div>

{{-- Tabel pendapatan --}}
<div class="content-card">

    <div class="mb-3">
        <h6 class="mb-1">Rincian Pendapatan per Zona</h6>
        <p class="mb-0">
            Periode {{ \Carbon\Carbon::parse($tanggalMulai)->format('d-m-Y') }}
            sampai {{ \Carbon\Carbon::parse($tanggalAkhir)->format('d-m-Y') }}
        </p>
    </div>

    <div class="table-responsive">

        <table class="table table-hover align-middle">

            <thead>
                <tr>
                    <th>No.</th>
                    <th>Zona Tujuan</th>
                    <th class="text-end">Jumlah Paket</th>
                    <th class="text-end">Pendapatan Ongkir</th>
                    <th class="text-end">Biaya COD</th>
                    <th class="text-end">Total Pendapatan</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($laporanZona as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>

                        <td>{{ $item->nama_zona }}</td>

                        <td class="text-end">
                            {{ number_format($item->jumlah_paket, 0, ',', '.') }}
                        </td>

                        <td class="text-end">
                            Rp{{ number_format($item->total_ongkir ?? 0, 0, ',', '.') }}
                        </td>

                        <td class="text-end">
                            Rp{{ number_format($item->total_biaya_cod ?? 0, 0, ',', '.') }}
                        </td>

                        <td class="text-end fw-semibold">
                            Rp{{ number_format($item->total_pendapatan ?? 0, 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            Tidak ada data paket pada periode ini.
                        </td>
                    </tr>
                @endforelse

            </tbody>

            <tfoot>
                <tr class="fw-bold">
                    <td colspan="2">Total Keseluruhan</td>

                    <td class="text-end">
                        {{ number_format($totalPaket, 0, ',', '.') }}
                    </td>

                    <td class="text-end">
                        Rp{{ number_format($totalOngkir, 0, ',', '.') }}
                    </td>

                    <td class="text-end">
                        Rp{{ number_format($totalBiayaCod, 0, ',', '.') }}
                    </td>

                    <td class="text-end">
                        Rp{{ number_format($totalPendapatan, 0, ',', '.') }}
                    </td>
                </tr>
            </tfoot>

        </table>

    </div>

    <div class="tracking-muted mt-3">
        Pendapatan dihitung dari ongkir dan biaya COD seluruh paket yang masuk
        pada periode laporan, tanpa membedakan status akhirnya.
    </div>

</div>

@endsection
