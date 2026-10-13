<header class="app-header">
    <div class="header-left">
        <button type="button" class="btn btn-ghost btn-icon header-burger" id="sidebar-toggle"
                aria-label="Buka menu" aria-expanded="false" aria-controls="app-sidebar">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>

        <div class="header-titles">
            <h1 class="header-title">@yield('page-title', 'Dashboard')</h1>
            @hasSection('page-subtitle')
                <p class="header-subtitle">@yield('page-subtitle')</p>
            @endif
        </div>
    </div>

    <div class="header-right">
        <form method="GET" action="{{ route('transactions.index') }}" class="header-search" role="search">
            <label class="sr-only" for="header-search">Cari transaksi</label>
            <i class="fa-solid fa-magnifying-glass header-search-icon" aria-hidden="true"></i>
            <input type="search" id="header-search" name="q" class="header-search-input"
                   placeholder="Cari transaksi…" value="{{ request('q') }}"
                   @if(request()->routeIs('transactions.index')) list="transaction-suggestions" @endif>
        </form>

        {{-- AI button: desktop lives in the navbar (icon only), mobile uses the FAB --}}
        @if($aiEnabled ?? ($aiState['enabled'] ?? true))
            <button type="button" class="btn btn-secondary btn-icon header-ai-btn" id="ai-toggle"
                    aria-label="Buka asisten AI" title="Asisten AI" aria-expanded="false">
                <i class="fa-solid fa-wand-magic-sparkles text-brand" aria-hidden="true"></i>
            </button>
        @endif

        <a href="{{ route('transactions.create') }}" class="btn btn-primary btn-cta">
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
            <span>Tambah Transaksi</span>
        </a>

        {{-- User menu: theme (terang/gelap) + logout, asks from the owner's
             feedback. Opened/closed by initUserMenu in app.js (no inline
             handlers — CSP). --}}
        <div class="user-menu" id="user-menu">
            <button type="button" class="header-avatar" data-user-menu-toggle
                    aria-haspopup="true" aria-expanded="false" aria-controls="user-menu-panel"
                    aria-label="Menu akun">
                <span>{{ \Illuminate\Support\Str::of(auth()->user()->nama_lengkap)->substr(0, 1)->upper() }}</span>
                <i class="fa-solid fa-chevron-down header-avatar-caret" aria-hidden="true"></i>
            </button>

            <div class="user-menu-panel" id="user-menu-panel" data-user-menu-panel role="menu" hidden>
                <p class="user-menu-head">
                    <strong class="truncate">{{ auth()->user()->nama_lengkap }}</strong>
                    <span class="text-xs text-muted truncate">{{ auth()->user()->email }}</span>
                </p>
                <a role="menuitem" class="user-menu-item" href="{{ route('profile') }}">
                    <i class="fa-solid fa-user" aria-hidden="true"></i>
                    Profil
                </a>
                <div class="user-menu-item user-menu-theme-row" role="menuitem">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-half-stroke" aria-hidden="true"></i>
                        <span>Tema</span>
                    </div>
                    <div class="theme-pill-group" role="group" aria-label="Pilih tema">
                        <button type="button" class="theme-pill-btn" data-theme-set="light" data-theme-toggle
                                aria-label="Mode Terang" title="Mode Terang">
                            <i class="fa-solid fa-sun" aria-hidden="true"></i>
                            <span>Terang</span>
                        </button>
                        <button type="button" class="theme-pill-btn" data-theme-set="dark"
                                aria-label="Mode Gelap" title="Mode Gelap">
                            <i class="fa-solid fa-moon" aria-hidden="true"></i>
                            <span>Gelap</span>
                        </button>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" role="menuitem" class="user-menu-item user-menu-logout">
                        <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
