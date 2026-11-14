@extends('layouts.app')

@section('title', 'Data Kurir')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Data Kurir</h4>
            <p class="text-muted mb-0">Daftar akun dan informasi kurir.</p>
        </div>

        @if (auth()->user()->role === 'admin')
            <a href="{{ route('admin.kurir.create') }}"
               class="btn-primary-custom">
                + Tambah Kurir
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

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <form method="GET"
                  action="{{ route(auth()->user()->role . '.kurir.index') }}"
                  class="row g-2 mb-4">

                <div class="col-md-5">
                    <input type="text"
                           name="search"
                           class="form-control"
                           placeholder="Cari nama, kode, atau nomor telepon..."
                           value="{{ $keyword }}">
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-primary-custom">
                        Cari
                    </button>

                    <a href="{{ route(auth()->user()->role . '.kurir.index') }}"
                       class="btn btn-outline-secondary">
                        Reset
                    </a>
                </div>
            </form>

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

                                <td>{{ $item->user->name }}</td>

                                <td>{{ $item->no_telepon }}</td>

                                <td>{{ $item->alamat }}</td>

                                <td>
                                    @if ($item->user->is_active)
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
                                        <div class="d-flex flex-wrap gap-1">

                                            <a href="{{ route('admin.kurir.edit', $item->id) }}"
                                               class="btn btn-sm btn-warning">
                                                Edit
                                            </a>

                                            <form method="POST"
                                                  action="{{ route('admin.kurir.status', $item->id) }}"
                                                  onsubmit="return confirm('Yakin ingin mengubah status akun kurir ini?')">
                                                @csrf
                                                @method('PATCH')

                                                <button type="submit"
                                                        class="btn btn-sm btn-outline-secondary">
                                                    {{ $item->user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>

                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#resetModal{{ $item->id }}">
                                                Reset Password
                                            </button>

                                        </div>

                                        <div class="modal fade"
                                             id="resetModal{{ $item->id }}"
                                             tabindex="-1">

                                            <div class="modal-dialog">
                                                <div class="modal-content">

                                                    <form method="POST"
                                                          action="{{ route('admin.kurir.reset-password', $item->id) }}">

                                                        @csrf
                                                        @method('PATCH')

                                                        <div class="modal-header">
                                                            <h5 class="modal-title">
                                                                Reset Password Kurir
                                                            </h5>

                                                            <button type="button"
                                                                    class="btn-close"
                                                                    data-bs-dismiss="modal">
                                                            </button>
                                                        </div>

                                                        <div class="modal-body">
                                                            <p>
                                                                Reset password untuk
                                                                <strong>{{ $item->user->name }}</strong>.
                                                            </p>

                                                            <label class="form-label">
                                                                Password Baru
                                                            </label>

                                                            <input type="password"
                                                                   name="password"
                                                                   class="form-control"
                                                                   minlength="8"
                                                                   required>

                                                            <label class="form-label mt-3">
                                                                Konfirmasi Password
                                                            </label>

                                                            <input type="password"
                                                                   name="password_confirmation"
                                                                   class="form-control"
                                                                   minlength="8"
                                                                   required>

                                                            <small class="text-muted">
                                                                Minimal 8 karakter.
                                                            </small>
                                                        </div>

                                                        <div class="modal-footer">
                                                            <button type="button"
                                                                    class="btn btn-secondary"
                                                                    data-bs-dismiss="modal">
                                                                Batal
                                                            </button>

                                                            <button type="submit"
                                                                    class="btn btn-primary">
                                                                Simpan Password
                                                            </button>
                                                        </div>

                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                @endif
                            </tr>

                        @empty
                            <tr>
                                <td colspan="{{ auth()->user()->role === 'admin' ? 7 : 6 }}"
                                    class="text-center text-muted py-4">
                                    Belum ada data kurir.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $kurir->links() }}
            </div>

        </div>
    </div>
</div>
@endsection