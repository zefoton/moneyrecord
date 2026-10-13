@php
    $menu = [
        ['route' => 'dashboard',    'label' => 'Dashboard',    'icon' => 'fa-solid fa-table-cells-large'],
        ['route' => 'transactions.index', 'label' => 'Transaksi',    'icon' => 'fa-solid fa-arrow-right-arrow-left'],
        ['route' => 'history.index',      'label' => 'Riwayat',      'icon' => 'fa-solid fa-clock-rotate-left'],
        ['route' => 'analisis',     'label' => 'Analisis',     'icon' => 'fa-solid fa-chart-pie'],
        ['route' => 'assets.index',       'label' => 'Aset',         'icon' => 'fa-solid fa-wallet'],
        ['route' => 'debts.index',       'label' => 'Hutang Piutang', 'icon' => 'fa-solid fa-handshake'],
        ['route' => 'categories.index',  'label' => 'Kategori',       'icon' => 'fa-solid fa-tags'],
        ['route' => 'shared.index',      'label' => 'Catat Bersama',  'icon' => 'fa-solid fa-users-rectangle'],
    ];
    $utility = [
        ['route' => 'profile',   'label' => 'Profil',        'icon' => 'fa-solid fa-user'],
        ['route' => 'settings.index', 'label' => 'Pengaturan',    'icon' => 'fa-solid fa-gear'],
        ['route' => 'feedback.create', 'label' => 'Kirim Masukan', 'icon' => 'fa-solid fa-envelope'],
        ['route' => 'help.index', 'label' => 'Bantuan',       'icon' => 'fa-solid fa-circle-question'],
    ];
@endphp

<div class="sidebar-overlay" id="sidebar-overlay" hidden></div>

<aside class="app-sidebar" id="app-sidebar" aria-label="Menu utama">
    <div class="sidebar-brand">
        <img src="{{ asset('logo/logo1.png') }}" alt="Money Record" class="sidebar-logo" width="36" height="36">
        <span class="sidebar-brand-name">Money Record</span>
        <button type="button" class="sidebar-close" id="sidebar-close" aria-label="Tutup menu">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
    </div>

    <nav class="sidebar-nav">
        <p class="sidebar-section">Menu Utama</p>
        <ul class="sidebar-list">
            @foreach ($menu as $item)
                @php
                    $isActive = request()->routeIs($item['route']) || ($item['route'] === 'shared.index' && request()->routeIs('shared.*'));
                @endphp
                <li>
                    <a href="{{ route($item['route']) }}"
                       class="sidebar-link {{ $isActive ? 'is-active' : '' }}"
                       @if($isActive) aria-current="page" @endif>
                        <i class="{{ $item['icon'] }}" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>

        @if (auth()->user()?->isAdmin())
            <p class="sidebar-section">Admin</p>
            <ul class="sidebar-list">
                <li>
                    <a href="{{ route('admin.dashboard') }}"
                       class="sidebar-link {{ request()->routeIs('admin.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                        <span>Panel Admin</span>
                    </a>
                </li>
            </ul>
        @endif

        <p class="sidebar-section">Lainnya</p>
        <ul class="sidebar-list">
            @foreach ($utility as $item)
                <li>
                    <a href="{{ route($item['route']) }}"
                       class="sidebar-link {{ request()->routeIs($item['route']) ? 'is-active' : '' }}"
                       @if(request()->routeIs($item['route'])) aria-current="page" @endif>
                        <i class="{{ $item['icon'] }}" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    @php
        $donationWidget = app(\App\Services\DonationService::class)->widget();
    @endphp

    <div class="sidebar-foot">
        @if ($donationWidget)
            <div class="donation-widget">
                <i class="{{ $donationWidget['icon'] }} donation-widget-icon" aria-hidden="true"></i>
                <strong>{{ $donationWidget['title'] }}</strong>
                @if ($donationWidget['description'])
                    <p>{{ $donationWidget['description'] }}</p>
                @endif
                <div class="donation-widget-links">
                    @foreach ($donationWidget['platforms'] as $link)
                        <a href="{{ $link['url'] }}" target="_blank" rel="noopener"
                           class="donation-widget-link">
                            <i class="{{ $link['icon'] }}" aria-hidden="true"></i>
                            <span>{{ $link['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <a href="{{ route('help.index') }}" class="sidebar-help">
            <i class="fa-solid fa-book" aria-hidden="true"></i>
            <div>
                <strong>Butuh bantuan?</strong>
                <span>Pelajari semua fiturnya</span>
            </div>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </a>

        <form method="POST" action="{{ route('logout') }}" id="logout-form">
            @csrf
            <button type="submit" class="sidebar-link sidebar-logout">
                <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                <span>Keluar</span>
            </button>
        </form>
    </div>
</aside>
