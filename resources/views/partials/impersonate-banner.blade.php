@auth
    @if (session('impersonator_id'))
        <div class="impersonate-bar" role="status" aria-live="polite">
            <div class="impersonate-bar-inner">
                <div class="impersonate-bar-text">
                    <i class="fa-solid fa-user-secret" aria-hidden="true"></i>
                    <div>
                        <strong>Mode pemeriksaan</strong> — kamu sedang masuk sebagai
                        {{ auth()->user()->nama_lengkap }} ({{ auth()->user()->username }}).
                        Semua tindakan selama sesi ini dicatat atas nama akun tersebut.
                    </div>
                </div>
                <form method="POST" action="{{ route('impersonate.stop') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm impersonate-bar-btn">
                        <i class="fa-solid fa-arrow-right-to-bracket" aria-hidden="true"></i>
                        Kembali ke Panel Admin
                    </button>
                </form>
            </div>
        </div>
    @endif
@endauth