<header class="topbar">

    <div class="d-flex align-items-center gap-3">

        <button class="sidebar-toggle"
                type="button"
                aria-label="Buka menu">
            ☰
        </button>

        <h5 class="topbar-title">
            @yield('page-title', 'Dashboard')
        </h5>

    </div>

    <div class="topbar-user">

        <div class="text-end">
            <div class="user-name">
                {{ auth()->user()->name }}
            </div>

            <small class="text-muted">
                {{ ucfirst(auth()->user()->role) }}
            </small>
        </div>

        <div class="user-avatar">
            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
        </div>

    </div>

</header>
