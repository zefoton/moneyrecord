@extends('layouts.app')

@section('title', 'Kirim Masukan')
@section('page-title', 'Kirim Masukan')
@section('page-subtitle', 'Pesan, keluhan, saran, atau laporan bug untuk tim')

@section('content')
    <form method="POST" action="{{ route('feedback.store') }}" class="card max-860 mb-6"
          enctype="multipart/form-data">
        @csrf

        <div class="card-head">
            <h2 class="font-semibold text-base">Tulis Masukan Baru</h2>
        </div>

        <div class="card-body">
            <div class="grid-2">
                <div class="field m-0">
                    <label class="label" for="fb-category">Kategori <span class="req">*</span></label>
                    <select id="fb-category" name="category" class="select">
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(old('category', 'pesan') === $category)>
                                {{ ucfirst($category) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field m-0">
                    <label class="label" for="fb-shot">Screenshot (opsional)</label>
                    <input type="file" id="fb-shot" name="screenshot" class="input" accept="image/png,image/jpeg,image/webp">
                    <p class="field-hint">PNG/JPG/WebP, maksimal 5 MB.</p>
                </div>
            </div>

            <div class="field m-0 mt-3">
                <label class="label" for="fb-message">Pesan <span class="req">*</span></label>
                <textarea id="fb-message" name="message" class="textarea" rows="5" required minlength="5" maxlength="2000"
                          placeholder="Ceritakan apa yang terjadi…">{{ old('message') }}</textarea>
            </div>
        </div>

        <div class="modal-foot">
            <a href="{{ route('dashboard') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Kirim Masukan
            </button>
        </div>
    </form>

    {{-- History section --}}
    <div class="card max-860">
        <div class="card-head flex items-center justify-between">
            <h2 class="font-semibold text-base">Riwayat Masukan &amp; Status</h2>
            <span class="text-xs text-muted">Total: {{ $feedbacks->total() }} masukan</span>
        </div>

        <div class="card-body">
            @if($feedbacks->isEmpty())
                <div class="empty-state text-center py-8">
                    <i class="fa-solid fa-inbox text-3xl text-muted mb-2" aria-hidden="true"></i>
                    <p class="font-medium text-muted">Belum ada riwayat masukan.</p>
                    <p class="text-xs text-muted">Masukan atau laporan yang kamu kirimkan akan tersimpan di sini beserta respon dari admin.</p>
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($feedbacks as $fb)
                        <div class="border rounded p-4">
                            <div class="flex items-center justify-between flex-wrap gap-2 mb-2 pb-2 border-b">
                                <div class="flex items-center gap-2">
                                    @php
                                        $catBadge = match($fb->category) {
                                            'bug' => 'badge-danger',
                                            'keluhan' => 'badge-warning',
                                            'saran' => 'badge-brand',
                                            default => 'badge-neutral',
                                        };
                                        $statusBadge = match($fb->status) {
                                            'done' => 'badge-success',
                                            'read' => 'badge-info',
                                            default => 'badge-warning',
                                        };
                                        $statusLabel = match($fb->status) {
                                            'done' => 'Selesai',
                                            'read' => 'Sedang Diproses',
                                            default => 'Menunggu Ditinjau',
                                        };
                                    @endphp
                                    <span class="badge {{ $catBadge }}">{{ ucfirst($fb->category) }}</span>
                                    <span class="badge {{ $statusBadge }}">{{ $statusLabel }}</span>
                                </div>
                                <span class="text-xs text-muted">
                                    <i class="fa-regular fa-clock" aria-hidden="true"></i>
                                    {{ $fb->created_at->translatedFormat('d M Y, H:i') }}
                                </span>
                            </div>

                            <p class="text-sm whitespace-pre-line m-0">{{ $fb->message }}</p>

                            @if($fb->screenshot_path)
                                <div class="mt-2 text-xs text-muted">
                                    <i class="fa-solid fa-paperclip" aria-hidden="true"></i> Lampiran screenshot disertakan
                                </div>
                            @endif

                            {{-- Admin Reply / Comment --}}
                            @if(filled($fb->reply))
                                <div class="mt-3 p-3 rounded bg-fog border">
                                    <div class="flex items-center gap-2 mb-1">
                                        <i class="fa-solid fa-headset text-brand" aria-hidden="true"></i>
                                        <strong class="text-xs font-semibold">{{ $fb->replier_name ?? 'Admin Money Record' }}</strong>
                                        <span class="text-xs text-muted">
                                            @if($fb->replied_at)
                                                {{ $fb->replied_at->translatedFormat('d M Y, H:i') }}
                                            @endif
                                        </span>
                                    </div>
                                    <p class="text-sm text-foreground m-0 whitespace-pre-line">{{ $fb->reply }}</p>
                                </div>
                            @else
                                <p class="text-xs text-muted mt-2 mb-0">
                                    <i class="fa-regular fa-hourglass-half" aria-hidden="true"></i>
                                    Belum ada balasan dari tim admin. Tim kami akan segera meninjau masukan Anda.
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        @if($feedbacks->hasPages())
            <div class="card-foot">
                {{ $feedbacks->links() }}
            </div>
        @endif
    </div>
@endsection