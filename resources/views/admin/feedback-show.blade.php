@extends('layouts.admin')

@section('title', 'Detail Masukan')
@section('page-title', 'Detail Masukan')

@section('content')
    <a href="{{ route('admin.feedback.index') }}" class="btn btn-ghost btn-sm mb-4">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke kotak masuk
    </a>

    <div class="grid-2 items-start sys-feedback-grid">
        <div class="card">
            <div class="card-body">
                <h3 class="font-semibold mb-2">{{ ucfirst($report->category) }}</h3>
                <p class="text-muted sys-log-meta mb-3">
                    {{ $report->user?->username ?? 'Pengguna terhapus' }}
                    · {{ \Illuminate\Support\Carbon::parse($report->created_at)->isoFormat('DD MMM YYYY HH:mm') }}
                </p>

                <div class="sys-body-text">{{ $report->message }}</div>

                @if ($report->screenshot_path)
                    <h4 class="font-semibold mt-4 mb-2">Screenshot</h4>
                    <a href="{{ route('admin.feedback.screenshot', $report) }}" target="_blank" rel="noopener">
                        <img src="{{ route('admin.feedback.screenshot', $report) }}" alt="Lampiran feedback"
                             class="sys-shot" loading="lazy">
                    </a>
                @endif

                @php $statusLabels = ['new' => 'Baru', 'read' => 'Dibaca', 'done' => 'Selesai']; @endphp
                <p class="sys-log-meta text-muted mt-4 mb-0">
                    IP {{ $report->ip ?: '—' }}
                    · Status <span class="role-pill role-user">{{ $statusLabels[$report->status] ?? ucfirst($report->status) }}</span>
                </p>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                @if ($report->reply)
                    <h3 class="font-semibold mb-2">Balasan terkirim</h3>
                    <div class="sys-reply-box">{{ $report->reply }}</div>
                    <p class="sys-log-meta text-muted">
                        oleh {{ $report->replier_name }} ·
                        {{ \Illuminate\Support\Carbon::parse($report->replied_at)->isoFormat('DD MMM YYYY HH:mm') }}
                    </p>
                @else
                    <h3 class="font-semibold mb-2">Balas & tutup</h3>
                @endif

                <form method="POST" action="{{ route('admin.feedback.reply', $report) }}" class="mt-3">
                    @csrf
                    @method('PUT')
                    <div class="field">
                        <label class="label" for="reply">Balasan untuk pengguna</label>
                        <textarea id="reply" name="reply" class="input" rows="5" maxlength="2000"
                                  placeholder="Catat penangananmu di sini…">{{ old('reply', $report->reply) }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Kirim Balasan & Tutup
                    </button>
                </form>

                <hr class="my-4 sys-hr-dim">

                <div class="flex sys-tight">
                    @if ($report->status !== 'done')
                        <form method="POST" action="{{ route('admin.feedback.done', $report) }}"
                              data-confirm="Tandai laporan ini selesai tanpa balasan?"
                              data-confirm-title="Tutup laporan"
                              data-confirm-text="Ya, selesai"
                              data-confirm-danger="true">
                            @csrf
                            @method('PUT')
                            <button type="submit" class="btn btn-secondary btn-sm">
                                <i class="fa-solid fa-check" aria-hidden="true"></i> Tandai Selesai
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('admin.feedback.reopen', $report) }}"
                              data-confirm="Buka kembali laporan ini untuk ditindaklanjuti?"
                              data-confirm-title="Buka kembali"
                              data-confirm-text="Ya, buka">
                            @csrf
                            @method('PUT')
                            <button type="submit" class="btn btn-ghost btn-sm">
                                <i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Buka Kembali
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection