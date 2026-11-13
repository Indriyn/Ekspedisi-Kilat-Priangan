<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Manajer</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-primary">
    <div class="container">
        <span class="navbar-brand">
            Priangan Kilat Express
        </span>

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-light btn-sm">
                Logout
            </button>
        </form>
    </div>
</nav>

<div class="container py-5">

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">

            <h3>Dashboard Manajer</h3>

            <p class="text-muted">
                Selamat datang, {{ auth()->user()->name }}.
            </p>

            <p>
                Kamu berhasil login sebagai Manajer
                Priangan Kilat Express.
            </p>

        </div>
    </div>

</div>

</body>
</html>
