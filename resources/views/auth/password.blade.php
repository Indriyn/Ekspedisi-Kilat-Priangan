@extends('layouts.app')

@section('title', 'Ganti Password')

@section('content')

<div class="container-fluid py-3">

    <div class="mb-4">
        <h3 class="fw-bold mb-1">Ganti Password</h3>

        <p class="text-muted mb-0">
            Perbarui password akun untuk menjaga keamanan sistem.
        </p>
    </div>

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm" style="max-width: 650px;">

        <div class="card-body p-4">

            <div class="mb-4">
                <h5 class="fw-semibold mb-1">
                    Perbarui Password
                </h5>

                <p class="text-muted small mb-0">
                    Masukkan password lama dan password baru.
                </p>
            </div>

            <form action="{{ route('password.update') }}" method="POST">

                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="current_password" class="form-label">
                        Password Lama
                    </label>

                    <input
                        type="password"
                        name="current_password"
                        id="current_password"
                        class="form-control @error('current_password') is-invalid @enderror"
                        required
                        autocomplete="current-password"
                    >

                    @error('current_password')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">
                        Password Baru
                    </label>

                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="form-control @error('password') is-invalid @enderror"
                        minlength="8"
                        required
                        autocomplete="new-password"
                    >

                    <div class="form-text">
                        Password baru minimal 8 karakter.
                    </div>

                    @error('password')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label
                        for="password_confirmation"
                        class="form-label"
                    >
                        Konfirmasi Password Baru
                    </label>

                    <input
                        type="password"
                        name="password_confirmation"
                        id="password_confirmation"
                        class="form-control"
                        minlength="8"
                        required
                        autocomplete="new-password"
                    >
                </div>

                <div class="d-flex justify-content-end gap-2">

                    <a
                        href="{{ auth()->user()->role === 'admin'
                            ? route('admin.dashboard')
                            : route('manajer.dashboard') }}"
                        class="btn btn-secondary"
                    >
                        Kembali
                    </a>

                    <button type="submit" class="btn btn-primary-custom">
                        Simpan Password
                    </button>

                </div>

            </form>

        </div>
    </div>

</div>

@endsection
