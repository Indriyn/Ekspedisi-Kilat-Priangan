@extends('layouts.app')

@section('title', 'Data Kurir')
@section('page-title', 'Data Kurir')

@section('content')

<div class="page-heading d-flex flex-wrap justify-content-between align-items-center gap-3">

    <div>
        <h4>Data Kurir</h4>
        <p>Daftar akun dan informasi kurir.</p>
    </div>

    @if (auth()->user()->role === 'admin')
        <div class="d-flex flex-wrap gap-2">

            <a
                href="{{ route('admin.kurir.import') }}"
                class="btn btn-outline-secondary"
            >
                <i class="bi bi-upload"></i>
                Import CSV
            </a>

            <a
                href="{{ route('admin.kurir.create') }}"
                class="btn-primary-custom"
            >
                + Tambah Kurir
            </a>

        </div>
    @endif

</div>

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">

        {{ session('success') }}

        <button
            type="button"
            class="btn-close"
            data-bs-dismiss="alert"
            aria-label="Close"
        ></button>

    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">

        {{ session('error') }}

        <button
            type="button"
            class="btn-close"
            data-bs-dismiss="alert"
            aria-label="Close"
        ></button>

    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">

        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>

        <button
            type="button"
            class="btn-close"
            data-bs-dismiss="alert"
            aria-label="Close"
        ></button>

    </div>
@endif

<div class="content-card">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

        <div>
            <h6 class="mb-1">Daftar Kurir</h6>

            <p class="mb-0 text-muted">
                Total data: {{ $kurir->total() }} kurir
            </p>
        </div>

        <form
            method="GET"
            action="{{ url()->current() }}"
            class="d-flex flex-wrap gap-2"
        >

            <input
                type="text"
                name="search"
                class="form-control form-control-sm"
                placeholder="Cari nama, kode, atau nomor telepon..."
                value="{{ $keyword ?? request('search') }}"
            >

            <button type="submit" class="btn-primary-custom">
                Cari
            </button>

            @if (!empty($keyword) || request()->filled('search'))
                <a
                    href="{{ url()->current() }}"
                    class="btn btn-light border btn-sm"
                >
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
                    <th>Kode Kurir</th>
                    <th>Nama Kurir</th>
                    <th>No. Telepon</th>
                    <th>Alamat</th>
                    <th>Status Akun</th>

                    @if (auth()->user()->role === 'admin')
                        <th>Status Password</th>
                        <th>Aksi</th>
                    @endif
                </tr>
            </thead>

            <tbody>

                @forelse ($kurir as $index => $item)

                    <tr>

                        <td>
                            {{ $kurir->firstItem() + $index }}
                        </td>

                        <td>
                            <span class="fw-semibold">
                                {{ $item->kode_kurir }}
                            </span>
                        </td>

                        <td>
                            {{ $item->user?->name ?? '-' }}
                        </td>

                        <td>
                            {{ $item->no_telepon ?: '-' }}
                        </td>

                        <td>
                            {{ $item->alamat ?: '-' }}
                        </td>

                        <td>
                            @if ($item->user && $item->user->is_active)
                                <span class="badge bg-success">
                                    Aktif
                                </span>
                            @else
                                <span class="badge bg-secondary">
                                    Nonaktif
                                </span>
                            @endif
                        </td>

                        @if (auth()->user()->role === 'admin')
                            <td>
                                @if ($item->user?->force_change_password)
                                    <span class="badge bg-warning text-dark">
                                        Wajib Ganti Password
                                    </span>
                                @else
                                    <span class="badge bg-success">
                                        Sudah Diperbarui
                                    </span>
                                @endif
                            </td>
                        @endif

                        @if (auth()->user()->role === 'admin')

                            <td>
                                <div class="d-flex flex-wrap gap-1">

                                    <a
                                        href="{{ route('admin.kurir.edit', $item->id) }}"
                                        class="btn btn-sm btn-outline-primary"
                                    >
                                        Edit
                                    </a>

                                    @if ($item->user)

                                        <form
                                            method="POST"
                                            action="{{ route('admin.kurir.status', $item->id) }}"
                                            onsubmit="return confirm('Yakin ingin mengubah status akun kurir ini?')"
                                        >
                                            @csrf
                                            @method('PATCH')

                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-outline-secondary"
                                            >
                                                {{ $item->user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>

                                        </form>

                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#resetModal{{ $item->id }}"
                                        >
                                            Reset Password
                                        </button>

                                    @endif

                                </div>

                                @if ($item->user)

                                    <div
                                        class="modal fade"
                                        id="resetModal{{ $item->id }}"
                                        tabindex="-1"
                                        aria-labelledby="resetModalLabel{{ $item->id }}"
                                        aria-hidden="true"
                                    >

                                        <div class="modal-dialog">
                                            <div class="modal-content">

                                                <form
                                                    method="POST"
                                                    action="{{ route('admin.kurir.reset-password', $item->id) }}"
                                                >

                                                    @csrf
                                                    @method('PATCH')

                                                    <div class="modal-header">

                                                        <h5
                                                            class="modal-title"
                                                            id="resetModalLabel{{ $item->id }}"
                                                        >
                                                            Reset Password Kurir
                                                        </h5>

                                                        <button
                                                            type="button"
                                                            class="btn-close"
                                                            data-bs-dismiss="modal"
                                                            aria-label="Close"
                                                        ></button>

                                                    </div>

                                                    <div class="modal-body">

                                                        <p>
                                                            Reset password untuk
                                                            <strong>{{ $item->user->name }}</strong>.
                                                        </p>

                                                        <div class="mb-3">

                                                            <label class="form-label">
                                                                Password Baru
                                                            </label>

                                                            <input
                                                                type="password"
                                                                name="password"
                                                                class="form-control"
                                                                minlength="8"
                                                                autocomplete="new-password"
                                                                required
                                                            >

                                                        </div>

                                                        <div class="mb-3">

                                                            <label class="form-label">
                                                                Konfirmasi Password
                                                            </label>

                                                            <input
                                                                type="password"
                                                                name="password_confirmation"
                                                                class="form-control"
                                                                minlength="8"
                                                                autocomplete="new-password"
                                                                required
                                                            >

                                                        </div>

                                                        <small class="text-muted">
                                                            Password minimal 8 karakter.
                                                        </small>

                                                    </div>

                                                    <div class="modal-footer">

                                                        <button
                                                            type="button"
                                                            class="btn btn-secondary"
                                                            data-bs-dismiss="modal"
                                                        >
                                                            Batal
                                                        </button>

                                                        <button
                                                            type="submit"
                                                            class="btn btn-primary"
                                                        >
                                                            Simpan Password
                                                        </button>

                                                    </div>

                                                </form>

                                            </div>
                                        </div>

                                    </div>

                                @endif

                            </td>

                        @endif

                    </tr>

                @empty

                    <tr>
                        <td
                            colspan="{{ auth()->user()->role === 'admin' ? 8 : 6 }}"
                            class="text-center text-muted py-4"
                        >
                            Belum ada data kurir.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    @if ($kurir->hasPages())
    <div class="pagination-wrapper mt-4">
        {{ $kurir->withQueryString()->onEachSide(1)->links('pagination::bootstrap-5') }}
    </div>
    @endif

</div>

@endsection
