@extends('layouts.app')

@section('title', 'Setoran COD')
@section('page-title', 'Setoran COD')

@section('content')

<div class="page-heading">

    <div>
        <h4>Setoran COD</h4>
        <p>Daftar paket COD yang sudah terkirim dan pencatatan setoran dari kurir.</p>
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

@if ($errors->has('cod'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">

        {{ $errors->first('cod') }}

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
            <h6 class="mb-1">Daftar Setoran COD</h6>

            <p class="mb-0 text-muted">
                Total data: {{ $paket->total() }} paket
            </p>
        </div>

        <form action="{{ route('admin.cod.index') }}"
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
                <a href="{{ route('admin.cod.index') }}"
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
                    <th>Kode Kurir</th>
                    <th>Nilai COD</th>
                    <th>Status Setoran</th>
                    <th>Tanggal Setoran</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($paket as $index => $item)

                    <tr>

                        <td>
                            {{ $paket->firstItem() + $index }}
                        </td>

                        <td class="fw-semibold">
                            {{ $item->nomor_resi }}
                        </td>

                        <td>
                            {{ $item->nama_penerima }}
                        </td>

                        <td>
                            {{ $item->penugasanTerakhir?->kurir?->kode_kurir ?? 'Tidak diketahui' }}
                        </td>

                        <td>
                            Rp{{ number_format($item->nilai_cod, 0, ',', '.') }}
                        </td>

                        <td>

                            @if ($item->setoranCod)
                                <span class="badge bg-success">
                                    Sudah Disetor
                                </span>
                            @else
                                <span class="badge bg-warning text-dark">
                                    Belum Disetor
                                </span>
                            @endif

                        </td>

                        <td>
                            {{ $item->setoranCod?->tanggal_setoran?->format('d-m-Y H:i') ?? '-' }}
                        </td>

                        <td>

                            @if (!$item->setoranCod)

                                <form action="{{ route('admin.cod.setor', $item->id) }}"
                                      method="POST"
                                      onsubmit="return confirm('Catat setoran COD sebesar Rp{{ number_format($item->nilai_cod, 0, ',', '.') }}?')">

                                    @csrf

                                    <button type="submit"
                                            class="btn btn-sm btn-primary-custom">
                                        Catat Setoran
                                    </button>

                                </form>

                            @else

                                <span class="text-muted">
                                    Selesai
                                </span>

                            @endif

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="8"
                            class="text-center py-4 text-muted">

                            @if (request()->filled('search'))
                                Paket COD yang dicari tidak ditemukan.
                            @else
                                Belum ada paket COD yang terkirim.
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
