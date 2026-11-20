<aside class="sidebar">

    <div class="sidebar-brand">

        <img src="{{ asset('images/logo.svg') }}" alt="Logo">

        <div>
            <h6>Priangan Kilat</h6>
            <small>Express</small>
        </div>

    </div>

    @if (auth()->user()->role === 'admin')

        <div class="sidebar-label">MENU ADMIN</div>

        <nav class="sidebar-menu">

            <a href="{{ route('admin.dashboard') }}"
               class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <span class="menu-icon">⌂</span>
                Dashboard
            </a>

            <a href="{{ route('admin.paket.create') }}"
                class="sidebar-link {{ request()->routeIs('admin.paket.*') ? 'active' : '' }}">
                <span class="menu-icon">＋</span>
                Input Paket
            </a>

            <a href="{{ route('admin.paket.index') }}"
                class="sidebar-link {{ request()->routeIs('admin.paket.index', 'admin.paket.show') ? 'active' : '' }}">
                <span class="menu-icon">▤</span>
                Data Pengiriman
            </a>

            <a href="{{ route('admin.pelanggan.index') }}"
                class="sidebar-link {{ request()->routeIs('admin.pelanggan.*') ? 'active' : '' }}">
                <span class="menu-icon">♧</span>
                Data Pelanggan
            </a>

            <a href="{{ route('admin.kurir.index') }}" class="sidebar-link">
                <span class="menu-icon">♙</span>
                Data Kurir
            </a>

            <a href="{{ route('admin.tarif.index') }}"
                class="sidebar-link {{ request()->routeIs('admin.tarif.*') ? 'active' : '' }}">
                <span class="menu-icon">Rp</span>
                Zona dan Tarif
            </a>

            <a href="{{ route('admin.penugasan.index') }}"
                class="sidebar-link {{ request()->routeIs('admin.penugasan.*') ? 'active' : '' }}">
                <span class="menu-icon">⇄</span>
                Penugasan Kurir
            </a>

            <a href="{{ route('admin.cod.index') }}"
                class="sidebar-link {{ request()->routeIs('admin.cod.*') ? 'active' : '' }}">
                <span class="menu-icon">Rp</span>
                Setoran COD
            </a>

        </nav>

    @elseif (auth()->user()->role === 'manajer')

        <div class="sidebar-label">MENU MANAJER</div>

        <nav class="sidebar-menu">

            <a href="{{ route('manajer.dashboard') }}"
               class="sidebar-link {{ request()->routeIs('manajer.dashboard') ? 'active' : '' }}">
                <span class="menu-icon">⌂</span>
                Dashboard
            </a>

            <a href="{{ route('manajer.tarif.index') }}"
                class="sidebar-link {{ request()->routeIs('manajer.tarif.*') ? 'active' : '' }}">
                <span class="menu-icon">Rp</span>
                Pengaturan Tarif
            </a>

            <a href="{{ route('manajer.laporan.pengiriman') }}"
                class="sidebar-link {{ request()->routeIs('manajer.laporan.pengiriman') ? 'active' : '' }}">
                <span class="menu-icon">▤</span>
                Laporan Pengiriman
            </a>

            <a href="{{ route('manajer.laporan.pendapatan-zona') }}"
                class="sidebar-link {{ request()->routeIs('manajer.laporan.pendapatan-zona') ? 'active' : '' }}">
                <span class="menu-icon">▥</span>
                Laporan Pendapatan Zona
            </a>

            <a href="{{ route('manajer.cod.rekap') }}"
                class="sidebar-link {{ request()->routeIs('manajer.cod.*') ? 'active' : '' }}">
                <span class="menu-icon">Rp</span>
                Rekap COD Kurir
            </a>

            <a href="{{ route('manajer.pelanggan.index') }}"
                class="sidebar-link {{ request()->routeIs('manajer.pelanggan.*') ? 'active' : '' }}">
                <span class="menu-icon">♧</span>
                Data Pelanggan
            </a>

            <a href="{{ route('manajer.kurir.index') }}"
                class="sidebar-link {{ request()->routeIs('manajer.kurir.*') ? 'active' : '' }}">
                <span class="menu-icon">♙</span>
                Data Kurir
            </a>

        </nav>

    @endif

    <div class="sidebar-label">AKUN</div>

    <nav class="sidebar-menu">

        <a href="{{ route('password.edit') }}"
        class="sidebar-link {{ request()->routeIs('password.edit') ? 'active' : '' }}">
            <span class="menu-icon">⚙</span>
            Ganti Password
        </a>

        <form action="{{ route('logout') }}" method="POST">
            @csrf

            <button type="submit"
                    class="sidebar-link w-100 text-start border-0"
                    style="background: transparent;">

                <span class="menu-icon">⇥</span>
                Keluar

            </button>
        </form>

    </nav>

</aside>
