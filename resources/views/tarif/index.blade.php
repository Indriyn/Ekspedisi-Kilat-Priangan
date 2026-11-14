@extends('layouts.app')

@section('title', 'Manajemen Zona dan Tarif')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Manajemen Zona dan Tarif</h4>
            <p class="text-muted mb-0">
                Informasi wilayah pengiriman dan riwayat tarif.
            </p>
        </div>

        @if (auth()->user()->role === 'manajer')
            <a href="{{ route('manajer.tarif.create') }}"
               class="btn btn-primary-custom">
                + Tambah Tarif
            </a>
        @endif
    </div>

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body">

            @forelse ($zona as $item)
                <div class="mb-4">

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="fw-bold mb-1">
                                {{ $item->nama_zona }}
                            </h5>

                            <small class="text-muted">
                                {{ $item->keterangan }}
                            </small>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Tarif per Kg</th>
                                    <th>Mulai Berlaku</th>
                                    <th>Akhir Berlaku</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse ($item->tarif as $index => $tarifItem)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>

                                        <td class="fw-semibold">
                                            Rp{{ number_format($tarifItem->harga_per_kg, 0, ',', '.') }}
                                        </td>

                                        <td>
                                            {{ $tarifItem->berlaku_mulai->format('d-m-Y') }}
                                        </td>

                                        <td>
                                            {{ $tarifItem->berlaku_sampai
                                                ? $tarifItem->berlaku_sampai->format('d-m-Y')
                                                : '—' }}
                                        </td>

                                        <td>
                                            @if (
                                                $tarifItem->berlaku_mulai->toDateString() <= now()->toDateString()
                                                && (
                                                    !$tarifItem->berlaku_sampai
                                                    || $tarifItem->berlaku_sampai->toDateString() >= now()->toDateString()
                                                )
                                            )
                                                <span class="badge bg-success">
                                                    Berlaku
                                                </span>
                                            @elseif ($tarifItem->berlaku_mulai->toDateString() > now()->toDateString())
                                                <span class="badge bg-info text-dark">
                                                    Akan Berlaku
                                                </span>
                                            @else
                                                <span class="badge bg-secondary">
                                                    Tidak Berlaku
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5"
                                            class="text-center text-muted py-3">
                                            Belum ada riwayat tarif.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                </div>
            @empty
                <div class="text-center text-muted py-4">
                    Belum ada data zona.
                </div>
            @endforelse

        </div>
    </div>

</div>
@endsection