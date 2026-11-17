<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Cek Resi - Priangan Kilat')</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background-color: #fff9f2;
            min-height: 100vh;
        }

        .public-navbar {
            background-color: #800020;
        }

        .public-brand {
            color: #fff9f2;
            font-weight: 700;
            text-decoration: none;
        }

        .public-card {
            border: 0;
            border-radius: 12px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.06);
        }

        .btn-primary-custom {
            background-color: #800020;
            border-color: #800020;
            color: #fff9f2;
        }

        .btn-primary-custom:hover {
            background-color: #650019;
            border-color: #650019;
            color: #fff9f2;
        }

        .tracking-line {
            border-left: 3px solid #800020;
        }
    </style>

    @stack('styles')
</head>

<body>

    <nav class="navbar public-navbar py-3">
        <div class="container">
            <a href="{{ route('tracking.index') }}"
               class="public-brand">
                Priangan Kilat Express
            </a>

            <span class="text-white small">
                Layanan Cek Resi
            </span>
        </div>
    </nav>

    <main class="py-5">
        @yield('content')
    </main>

    <footer class="text-center text-muted small py-4">
        &copy; {{ date('Y') }} Priangan Kilat Express
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    @stack('scripts')

</body>
</html>
