@extends('layouts.app')

@section('content')

<div class="container-fluid">

    {{-- JUDUL HALAMAN --}}
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Setoran COD</h4>
        <p class="text-muted mb-0">
            Daftar paket COD yang sudah terkirim dan pencatatan setoran dari kurir.
        </p>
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

    {{-- PESAN VALIDASI --}}
    @if ($errors->has('cod'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ $errors->first('cod') }}

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>
        </div>
    @endif

    {{-- DAFTAR PAKET COD --}}
    <div class="card border-0 shadow-sm">

        <div class="card-body">

            {{-- PENCARIAN --}}
            <form action="{{ route('admin.cod.index') }}"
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
                            <a href="{{ route('admin.cod.index') }}"
                               class="btn btn-outline-secondary">
                                Reset
                            </a>
                        </div>
                    @endif

                </div>
            </form>

            {{-- TABEL COD --}}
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
                                    class="text-center text-muted py-4">

                                    @if (request('search'))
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

            {{-- PAGINATION --}}
            <div class="mt-3">
                {{ $paket->links() }}
            </div>

        </div>
    </div>

</div>

@endsection
