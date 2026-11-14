@extends('layouts.guest')

@section('title', 'Login')

@section('content')

<div class="login-page">

    <div class="login-container">

        <div class="login-form-section">

            <div class="mb-4">
                <h2 class="login-title">
                    Selamat Datang!
                </h2>

                <p class="login-description">
                    Silakan masuk untuk mengakses sistem ekspedisi.
                </p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger py-2 small">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login.process') }}" method="POST">

                @csrf

                <div class="mb-3">
                    <label for="username" class="login-label">
                        Username
                    </label>

                    <input
                        type="text"
                        name="username"
                        id="username"
                        class="form-control login-input"
                        placeholder="Masukkan username"
                        value="{{ old('username') }}"
                        required
                        autofocus
                    >
                </div>

                <div class="mb-4">
                    <label for="password" class="login-label">
                        Password
                    </label>

                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="form-control login-input"
                        placeholder="Masukkan password"
                        required
                    >
                </div>

                <button type="submit" class="btn-login">
                    Masuk ke Sistem
                </button>

            </form>

        </div>

        <div class="login-brand-section">

            <img
                src="{{ asset('images/logo.svg') }}"
                alt="Logo Priangan Kilat Express"
            >

            <h3 class="fw-bold mb-2">
                Priangan Kilat Express
            </h3>

            <p class="small mb-0">
                Sistem Informasi Ekspedisi Kilat Priangan
            </p>

        </div>

    </div>

</div>

@endsection
