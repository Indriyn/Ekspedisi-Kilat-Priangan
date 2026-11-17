<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Tracking') - Priangan Kilat Express</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        .tracking-navbar {
            background: var(--primary);
            color: var(--white);
        }

        .tracking-navbar .navbar-brand {
            color: var(--white);
            font-weight: 700;
        }

        .tracking-page {
            min-height: 100vh;
            background: var(--cream);
        }

        .tracking-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 24px;
            box-shadow: var(--shadow);
        }

        .tracking-status {
            background: var(--beige);
            color: var(--navy);
            border-radius: 8px;
            padding: 7px 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .tracking-timeline {
            border-left: 2px solid var(--pink);
            padding-left: 20px;
            margin-left: 7px;
        }

        .tracking-timeline-item {
            position: relative;
            padding-bottom: 22px;
        }

        .tracking-timeline-item::before {
            content: "";
            position: absolute;
            left: -27px;
            top: 4px;
            width: 12px;
            height: 12px;
            background: var(--primary);
            border-radius: 50%;
        }

        .tracking-muted {
            color: var(--muted);
            font-size: 13px;
        }
    </style>
</head>
<body>

    <nav class="navbar tracking-navbar px-3 px-md-5 py-3">
        <a href="{{ route('tracking.index') }}" class="navbar-brand">
            <img src="{{ asset('images/logo.svg') }}"
                 alt="Logo"
                 width="35"
                 height="35"
                 class="me-2">
            Priangan Kilat Express
        </a>
    </nav>

    <main class="tracking-page">
        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
