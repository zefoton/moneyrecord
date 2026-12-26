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
        @include('partials.zf-nav-actions')
        <form method="GET" action="{{ route('transactions.index') }}" class="header-search" role="search">
            <label class="sr-only" for="header-search">Cari transaksi</label>
            <i class="fa-solid fa-magnifying-glass header-search-icon" aria-hidden="true"></i>
            <input type="search" id="header-search" name="q" class="header-search-input"
                   placeholder="Cari transaksi…" value="{{ request('q') }}"
                   @if(request()->routeIs('transactions.index')) list="transaction-suggestions" @endif>
        </form>

        {{-- AI button: desktop lives in the navbar (icon only), mobile uses the FAB --}}
        <button type="button" class="btn btn-secondary btn-icon header-ai-btn" id="ai-toggle"
                aria-label="Buka asisten AI" title="Asisten AI" aria-expanded="false">
            <i class="fa-solid fa-wand-magic-sparkles text-brand" aria-hidden="true"></i>
        </button>

        {{-- Notification Bell: Undangan Catat Bersama & Pengumuman Admin --}}
        @php
            $readNotifKeys = auth()->check()
                ? \App\Models\UserNotificationRead::where('user_id', auth()->id())
                    ->get()
                    ->mapWithKeys(fn ($r) => ["{$r->notification_type}_{$r->notification_id}" => true])
                    ->all()
                : [];
            $pendingNotifs = auth()->check() ? auth()->user()->pendingSharedBookInvitations()->with(['book', 'inviter'])->latest()->get() : collect();
            $activeAnnouncements = \App\Models\Announcement::query()
                ->where('is_published', true)
                ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
                ->latest('starts_at')
                ->take(5)
                ->get();
            $invitationCount = $pendingNotifs->count();
            $announcementCount = $activeAnnouncements->count();
            $totalNotifCount = $invitationCount + $announcementCount;

            $unreadInvitationsCount = $pendingNotifs->filter(fn ($i) => !isset($readNotifKeys["invitation_{$i->id}"]))->count();
            $unreadAnnouncementsCount = $activeAnnouncements->filter(fn ($a) => !isset($readNotifKeys["announcement_{$a->id}"]))->count();
            $unreadTotalCount = $unreadInvitationsCount + $unreadAnnouncementsCount;
        @endphp
        <div class="user-menu notif-menu" id="notif-menu">
            <button type="button" class="btn btn-secondary btn-icon notif-trigger" data-user-menu-toggle
                    aria-label="Pusat Notifikasi" title="Pusat Notifikasi" aria-expanded="false" aria-controls="notif-panel">
                <i class="fa-solid fa-bell text-muted" aria-hidden="true"></i>
                @if($unreadTotalCount > 0)
                    <span class="notif-counter-badge" aria-label="{{ $unreadTotalCount }} notifikasi belum dibaca">
                        {{ $unreadTotalCount > 9 ? '9+' : $unreadTotalCount }}
                    </span>
                @endif
            </button>

            <div class="user-menu-panel notif-menu-panel" id="notif-panel" data-user-menu-panel role="menu" hidden>
                <div class="notif-header">
                    <div class="notif-header-title">
                        <i class="fa-solid fa-bell text-brand" aria-hidden="true"></i>
                        <span>Notifikasi</span>
                        @if($unreadTotalCount > 0)
                            <span class="badge badge-brand notif-count-pill">{{ $unreadTotalCount }} Baru</span>
                        @endif
                    </div>
                    @if($unreadTotalCount > 0)
                        <form method="POST" action="{{ route('notifications.read-all') }}" class="m-0">
                            @csrf
                            <button type="submit" class="text-xs text-brand hover:underline font-semibold bg-transparent border-0 p-0 cursor-pointer flex items-center gap-1" title="Tandai semua sudah dibaca">
                                <i class="fa-solid fa-check-double text-xs"></i> Tandai semua dibaca
                            </button>
                        </form>
                    @endif
                </div>

                <div class="notif-scroll-area">
                    {{-- 1. Bagian Undangan Kolaborasi Catat Bersama --}}
                    @if($invitationCount > 0)
                        <div class="notif-section-title">
                            <span>Undangan Kolaborasi</span>
                            <span class="notif-section-badge invitation">{{ $invitationCount }}</span>
                        </div>
                        <div class="notif-items-list">
                            @foreach($pendingNotifs as $inv)
                                @php
                                    $isInvRead = isset($readNotifKeys["invitation_{$inv->id}"]);
                                @endphp
                                <div class="notif-item {{ $isInvRead ? 'opacity-70 bg-surface/50' : '' }}">
                                    <div class="notif-item-icon">
                                        <i class="fa-solid fa-users"></i>
                                    </div>
                                    <div class="notif-item-content">
                                        <div class="notif-item-head">
                                            <span class="notif-item-title truncate">{{ $inv->book?->name ?? 'Catat Bersama' }}</span>
                                            <div class="flex items-center gap-2">
                                                @if(!$isInvRead)
                                                    <form method="POST" action="{{ route('notifications.read', ['type' => 'invitation', 'id' => $inv->id]) }}" class="m-0">
                                                        @csrf
                                                        <button type="submit" class="text-xs text-muted hover:text-brand bg-transparent border-0 p-0 cursor-pointer flex items-center gap-1 font-medium" title="Tandai sudah dibaca">
                                                            <i class="fa-solid fa-check text-xs"></i> Tandai dibaca
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="text-xs text-muted font-normal flex items-center gap-1"><i class="fa-solid fa-check text-brand text-xs"></i> Dibaca</span>
                                                @endif
                                                <span class="notif-item-time">{{ $inv->created_at ? $inv->created_at->diffForHumans(null, true) : 'Baru' }}</span>
                                            </div>
                                        </div>
                                        <p class="notif-item-desc">
                                            Diundang oleh <strong>{{ $inv->inviter?->nama_lengkap ?? $inv->inviter?->username }}</strong> sebagai <em>{{ $inv->role === 'editor' ? 'Editor' : 'Viewer' }}</em>
                                        </p>
                                        <div class="notif-actions">
                                            <form method="POST" action="{{ route('shared.invitation.accept', $inv->id) }}" class="flex-1 m-0">
                                                @csrf
                                                <button type="submit" class="btn btn-primary btn-sm w-full py-1 text-xs justify-center font-bold">
                                                    <i class="fa-solid fa-check mr-1"></i> Terima
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('shared.invitation.reject', $inv->id) }}" class="flex-1 m-0">
                                                @csrf
                                                <button type="submit" class="btn btn-ghost btn-sm w-full py-1 text-xs text-expense justify-center hover:bg-danger/10">
                                                    <i class="fa-solid fa-xmark mr-1"></i> Tolak
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    {{-- 2. Bagian Pengumuman Admin & Sistem --}}
                    @if($announcementCount > 0)
                        <div class="notif-section-title">
                            <span>Pengumuman Resmi</span>
                            <span class="notif-section-badge announcement">Admin</span>
                        </div>
                        <div class="notif-items-list">
                            @foreach($activeAnnouncements as $ann)
                                @php
                                    $isAnnRead = isset($readNotifKeys["announcement_{$ann->id}"]);
                                @endphp
                                <div class="notif-item {{ $isAnnRead ? 'opacity-70 bg-surface/50' : '' }}">
                                    <div class="notif-item-icon announcement-icon">
                                        <i class="fa-solid fa-bullhorn"></i>
                                    </div>
                                    <div class="notif-item-content">
                                        <div class="notif-item-head">
                                            <span class="notif-item-title truncate">{{ $ann->title }}</span>
                                            <div class="flex items-center gap-2">
                                                @if(!$isAnnRead)
                                                    <form method="POST" action="{{ route('notifications.read', ['type' => 'announcement', 'id' => $ann->id]) }}" class="m-0">
                                                        @csrf
                                                        <button type="submit" class="text-xs text-muted hover:text-brand bg-transparent border-0 p-0 cursor-pointer flex items-center gap-1 font-medium" title="Tandai sudah dibaca">
                                                            <i class="fa-solid fa-check text-xs"></i> Tandai dibaca
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="text-xs text-muted font-normal flex items-center gap-1"><i class="fa-solid fa-check text-brand text-xs"></i> Dibaca</span>
                                                @endif
                                                <span class="notif-item-time">{{ $ann->created_at ? $ann->created_at->diffForHumans(null, true) : 'Baru' }}</span>
                                            </div>
                                        </div>
                                        <p class="notif-item-desc">{{ $ann->body }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    {{-- Jika tidak ada notifikasi sama sekali --}}
                    @if($totalNotifCount === 0)
                        <div class="notif-empty-state">
                            <div class="notif-empty-icon-wrap">
                                <i class="fa-solid fa-bell-slash"></i>
                            </div>
                            <h4 class="notif-empty-title">Semua Sudah Bersih</h4>
                            <p class="notif-empty-desc">Tidak ada undangan atau pengumuman baru untuk saat ini.</p>
                        </div>
                    @endif
                </div>

                <div class="notif-footer">
                    <a href="{{ route('shared.index') }}" class="notif-footer-link">
                        <i class="fa-solid fa-book-bookmark mr-1"></i> Buka Halaman Catat Bersama
                    </a>
                </div>
            </div>
        </div>

        <a href="{{ route('transactions.create') }}" class="btn btn-primary btn-cta" title="Tambah Transaksi" aria-label="Tambah Transaksi">
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
            <span class="btn-cta-text">Tambah Transaksi</span>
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
