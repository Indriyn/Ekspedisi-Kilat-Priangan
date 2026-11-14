@extends('layouts.app')

@section('title', 'Data Pelanggan')
@section('page-title', 'Data Pelanggan')

@section('content')

<div class="page-heading d-flex flex-wrap justify-content-between align-items-center gap-3">

    <div>
        <h4>Data Pelanggan</h4>
        <p>Kelola informasi pelanggan Priangan Kilat Express.</p>
    </div>

    @if ($role === 'admin')
        <a href="{{ route('admin.pelanggan.create') }}"
           class="btn-primary-custom">
            + Tambah Pelanggan
        </a>
    @endif

</div>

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

<div class="content-card">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

        <div>
            <h6 class="mb-1">Daftar Pelanggan</h6>
            <p class="mb-0">
                Total data: {{ $pelanggan->total() }} pelanggan
            </p>
        </div>

        <form action="{{ url()->current() }}" method="GET"
              class="d-flex gap-2">

            <input
                type="text"
                name="search"
                class="form-control form-control-sm"
                placeholder="Cari nama atau telepon..."
                value="{{ $keyword }}"
            >

            <button type="submit" class="btn-primary-custom">
                Cari
            </button>

            @if ($keyword)
                <a href="{{ url()->current() }}"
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
                    <th>Nama Pelanggan</th>
                    <th>Nomor Telepon</th>
                    <th>Alamat</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($pelanggan as $index => $item)

                    <tr>
                        <td>
                            {{ $pelanggan->firstItem() + $index }}
                        </td>

                        <td class="fw-semibold">
                            {{ $item->nama_pelanggan }}
                        </td>

                        <td>
                            {{ $item->no_telepon }}
                        </td>

                        <td>
                            {{ $item->alamat }}
                        </td>

                        <td>
                            <div class="d-flex gap-2">

                                @if ($role === 'admin')

                                    <a href="{{ route('admin.pelanggan.show', $item->id) }}"
                                       class="btn btn-sm btn-outline-secondary">
                                        Detail
                                    </a>

                                    <a href="{{ route('admin.pelanggan.edit', $item->id) }}"
                                       class="btn btn-sm btn-outline-primary">
                                        Edit
                                    </a>

                                    <form
                                        action="{{ route('admin.pelanggan.destroy', $item->id) }}"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus pelanggan ini?')"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="btn btn-sm btn-outline-danger">
                                            Hapus
                                        </button>
                                    </form>

                                @else

                                    <a href="{{ route('manajer.pelanggan.index') }}"
                                       class="btn btn-sm btn-outline-secondary">
                                        Lihat
                                    </a>

                                @endif

                            </div>
                        </td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">
                            Data pelanggan belum tersedia.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    <div class="mt-3">
        {{ $pelanggan->links() }}
    </div>

</div>

@endsection
