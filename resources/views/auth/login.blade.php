<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - Priangan Kilat Express</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background: #f3f6fa;
            min-height: 100vh;
        }

        .login-card {
            max-width: 420px;
            width: 100%;
            border: none;
            border-radius: 16px;
        }

        .brand-title {
            color: #174a7e;
            font-weight: 700;
        }

        .btn-login {
            background: #174a7e;
            color: white;
        }

        .btn-login:hover {
            background: #10375e;
            color: white;
        }
    </style>
</head>
<body>

<div class="container min-vh-100 d-flex align-items-center justify-content-center py-4">

    <div class="card login-card shadow-sm">
        <div class="card-body p-4 p-md-5">

            <div class="text-center mb-4">
                <h3 class="brand-title">Priangan Kilat Express</h3>
                <p class="text-muted mb-0">
                    Sistem Informasi Ekspedisi Kilat
                </p>
            </div>

            <h5 class="text-center mb-4">Login</h5>

            @if (session('success'))
                <div class="alert alert-success">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login.process') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="username" class="form-label">
                        Username
                    </label>

                    <input
                        type="text"
                        name="username"
                        id="username"
                        class="form-control"
                        placeholder="Masukkan username"
                        value="{{ old('username') }}"
                        required
                        autofocus
                    >
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label">
                        Password
                    </label>

                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="form-control"
                        placeholder="Masukkan password"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-login w-100">
                    Masuk
                </button>
            </form>

            <p class="text-center text-muted small mt-4 mb-0">
                &copy; {{ date('Y') }} Priangan Kilat Express
            </p>

        </div>
    </div>

</div>

</body>
</html>
