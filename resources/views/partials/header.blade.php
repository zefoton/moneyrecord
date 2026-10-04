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

        {{-- AI button: desktop lives in the navbar, mobile uses the FAB --}}
        @if($aiReady ?? false)
            <button type="button" class="btn btn-secondary btn-sm header-ai-btn" id="ai-toggle"
                    aria-label="Buka asisten AI" aria-expanded="false">
                <i class="fa-solid fa-sparkles" aria-hidden="true"></i>
                <span class="header-ai-label">Asisten AI</span>
            </button>
        @endif

        <a href="{{ route('transactions.create') }}" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
            <span class="hide-sm">Transaksi</span>
        </a>

        <a href="{{ route('profile') }}" class="header-avatar" aria-label="Profil saya">
            <span>{{ \Illuminate\Support\Str::of(auth()->user()->nama_lengkap)->substr(0, 1)->upper() }}</span>
        </a>
    </div>
</header>
