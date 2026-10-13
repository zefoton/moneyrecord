@extends('layouts.admin')

@section('title', 'Campaign Email')
@section('page-title', 'Campaign Email')

@section('content')
    <div class="flex gap-2 mb-6 flex-wrap">
        <a href="{{ route('admin.email.index') }}" class="btn btn-sm btn-secondary">
            <i class="fa-solid fa-gears" aria-hidden="true"></i> Provider
        </a>
        <a href="{{ route('admin.email.campaigns') }}" class="btn btn-sm btn-primary">
            <i class="fa-solid fa-bullhorn" aria-hidden="true"></i> Campaign
        </a>
        <a href="{{ route('admin.email.campaigns.create') }}" class="btn btn-sm btn-primary sys-ms-auto">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> Campaign Baru
        </a>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="font-semibold">Daftar Campaign</h2></div>
        <div class="card-body sys-pad-inline-0">
            @if ($campaigns->isEmpty())
                <p class="text-muted sys-subhead p-4">Belum ada campaign. Buat yang pertama untuk mengirim email massal.</p>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th class="sys-nowrap-cell">Subjek</th>
                                <th>Segmen</th>
                                <th>Waktu</th>
                                <th>Status</th>
                                <th class="num">Terkirim</th>
                                <th class="num">Gagal</th>
                                <th class="num">Dibuka</th>
                                <th class="actions">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($campaigns as $campaign)
                                <tr>
                                    <td class="sys-break-cell font-semibold">
                                        <a href="{{ route('admin.email.campaigns.show', $campaign) }}">{{ $campaign->subject }}</a>
                                    </td>
                                    <td class="sys-nowrap-cell">{{ $campaign->segmentLabel() }}</td>
                                    <td class="sys-nowrap-cell text-muted">
                                        @if ($campaign->schedule_type === \App\Models\Campaign::SCHEDULE_LATER)
                                            {{ $campaign->scheduled_at?->format('d M Y H:i') }}
                                        @else
                                            Langsung
                                        @endif
                                    </td>
                                    <td class="sys-nowrap-cell">
                                        @php
                                            $statusBadge = match ($campaign->status) {
                                                'sent' => 'badge-income',
                                                'failed' => 'badge-expense',
                                                'queued', 'sending' => 'badge-warning',
                                                'cancelled' => 'badge-neutral',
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
                                    </td>
                                    <td class="num">{{ $campaign->sent_count }}</td>
                                    <td class="num">{{ $campaign->failed_count }}</td>
                                    <td class="num">{{ $campaign->opened_count }}</td>
                                    <td class="actions">
                                        <a href="{{ route('admin.email.campaigns.show', $campaign) }}"
                                           class="btn btn-ghost btn-sm">Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection