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
        <div class="d-flex flex-wrap gap-2">

            <a href="{{ route('admin.pelanggan.import') }}"
               class="btn btn-outline-secondary">
                <i class="bi bi-upload"></i>
                Import CSV
            </a>

            <a href="{{ route('admin.pelanggan.create') }}"
               class="btn-primary-custom">
                + Tambah Pelanggan
            </a>

        </div>
    @endif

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

@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">

        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>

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
            <h6 class="mb-1">Daftar Pelanggan</h6>

            <p class="mb-0 text-muted">
                Total data: {{ $pelanggan->total() }} pelanggan
            </p>
        </div>

        <form action="{{ url()->current() }}"
              method="GET"
              class="d-flex flex-wrap gap-2">

            <input
                type="text"
                name="search"
                class="form-control form-control-sm"
                placeholder="Cari nama atau telepon..."
                value="{{ $keyword ?? request('search') }}"
            >

            <button type="submit" class="btn-primary-custom">
                Cari
            </button>

            @if (!empty($keyword) || request()->filled('search'))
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

                    @if ($role === 'admin')
                        <th>Aksi</th>
                    @endif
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
                            {{ $item->alamat ?: '-' }}
                        </td>

                        @if ($role === 'admin')
                            <td>
                                <div class="d-flex flex-wrap gap-2">

                                    <a
                                        href="{{ route('admin.pelanggan.show', $item->id) }}"
                                        class="btn btn-sm btn-outline-secondary"
                                    >
                                        Detail
                                    </a>

                                    <a
                                        href="{{ route('admin.pelanggan.edit', $item->id) }}"
                                        class="btn btn-sm btn-outline-primary"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        action="{{ route('admin.pelanggan.destroy', $item->id) }}"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus pelanggan ini?')"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-outline-danger"
                                        >
                                            Hapus
                                        </button>

                                    </form>

                                </div>
                            </td>
                        @endif

                    </tr>

                @empty

                    <tr>
                        <td
                            colspan="{{ $role === 'admin' ? 5 : 4 }}"
                            class="text-center py-4 text-muted"
                        >
                            Data pelanggan belum tersedia.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    @if ($pelanggan->hasPages())
        <div class="pagination-wrapper mt-4">

            {{ $pelanggan->withQueryString()->onEachSide(1)->links('pagination::bootstrap-5') }}

        </div>
    @endif

</div>

@endsection
