@extends('layouts.admin')

@section('title', $campaign->subject)
@section('page-title', 'Detail Campaign')

@section('content')
    <div class="flex gap-2 mb-6 flex-wrap">
        <a href="{{ route('admin.email.campaigns') }}" class="btn btn-sm btn-secondary">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Semua Campaign
        </a>
    </div>

    <div class="grid-2 items-start">
        <div class="card">
            <div class="card-head"><h2 class="font-semibold">{{ $campaign->subject }}</h2></div>
            <div class="card-body">
                <dl class="sys-dl">
                    <div class="sys-dl-row">
                        <dt>Segmen</dt>
                        <dd>{{ $campaign->segmentLabel() }}</dd>
                    </div>
                    <div class="sys-dl-row">
                        <dt>Waktu kirim</dt>
                        <dd>
                            @if ($campaign->schedule_type === \App\Models\Campaign::SCHEDULE_LATER)
                                {{ $campaign->scheduled_at?->format('d M Y H:i') }}
                            @else
                                Segera
                            @endif
                        </dd>
                    </div>
                    <div class="sys-dl-row">
                        <dt>Jumlah penerima</dt>
                        <dd>{{ $campaign->total_recipients }} orang</dd>
                    </div>
                    <div class="sys-dl-row">
                        <dt>Status</dt>
                        <dd>
                            @php
                                $statusBadge = match ($campaign->status) {
                                    'sent' => 'badge-income',
                                    'failed' => 'badge-expense',
                                    'queued', 'sending' => 'badge-warning',
                                    default => 'badge-neutral',
                                };
                                $statusLabel = match ($campaign->status) {
                                    'draft' => 'Draf',
                                    'queued' => 'Dalam Antrean',
                                    'sending' => 'Mengirim',
                                    'sent' => 'Terkirim',
                                    'failed' => 'Gagal',
                                    'cancelled' => 'Dibatalkan',
                                    default => ucfirst($campaign->status),
                                };
                            @endphp
                            <span class="badge {{ $statusBadge }}">{{ $statusLabel }}</span>
                        </dd>
                    </div>
                    <div class="sys-dl-row">
                        <dt>Dibuat oleh</dt>
                        <dd>{{ $campaign->creator?->nama_lengkap ?: '—' }}</dd>
                    </div>
                </dl>

                <hr class="sys-hr-dim mt-4 mb-4">

                <h3 class="font-semibold mb-2">Pratinjau isi</h3>
                <div class="sys-body-text">
                    {!! app(\App\Services\MarkdownSanitizer::class)->toHtml($campaign->body) !!}
                </div>
            </div>

            @if (! $campaign->isFinished())
                <div class="modal-foot gap-2">
                    <form method="POST" action="{{ route('admin.email.campaigns.dispatch', $campaign) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Kirim Sekarang
                        </button>
                    </form>
                    <form method="POST" action="{{ route('admin.email.campaigns.cancel', $campaign) }}"
                          data-confirm="Batalkan campaign &quot;{{ $campaign->subject }}&quot;?"
                          data-confirm-title="Batalkan campaign"
                          data-confirm-text="Ya, batalkan"
                          data-confirm-danger="true">
                        @csrf
                        <button type="submit" class="btn btn-ghost">Batalkan</button>
                    </form>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card-head"><h2 class="font-semibold">Penerima</h2></div>
            <div class="card-body sys-pad-inline-0">
                @if ($campaign->recipients->isEmpty())
                    <p class="text-muted sys-subhead p-4">Segmen ini tidak memiliki penerima.</p>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th class="sys-nowrap-cell">Gagal karena</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($campaign->recipients as $recipient)
                                    <tr>
                                        <td class="sys-break-cell">{{ $recipient->email }}</td>
                                        <td class="sys-nowrap-cell">
                                            @php
                                                $recipientBadge = match ($recipient->status) {
                                                    'sent' => 'badge-income',
                                                    'opened' => 'badge-income',
                                                    'failed' => 'badge-expense',
                                                    default => 'badge-warning',
                                                };
                                                $recipientLabel = match ($recipient->status) {
                                                    'pending' => 'Menunggu',
                                                    'sent' => 'Terkirim',
                                                    'opened' => 'Dibuka',
                                                    'failed' => 'Gagal',
                                                    default => ucfirst($recipient->status),
                                                };
                                            @endphp
                                            <span class="badge {{ $recipientBadge }}">{{ $recipientLabel }}</span>
                                        </td>
                                        <td class="sys-break-cell text-muted">{{ $recipient->error ?: '' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection