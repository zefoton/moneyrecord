@extends('layouts.app')

@php
    $isPiutang = $debt->type === 'piutang';
    $sisa = $debt->remaining();
@endphp

@section('title', ($isPiutang ? 'Piutang' : 'Hutang') . ' — ' . $debt->name)
@section('page-title', ($isPiutang ? 'Piutang' : 'Hutang') . ': ' . $debt->name)
@section('page-subtitle', 'Dibuat ' . \App\Support\Tanggal::panjang($debt->date))

@section('content')
    <a href="{{ route('debts.index') }}" class="btn btn-ghost btn-sm mb-4">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali
    </a>

    <div class="grid-2 mb-4">
        {{-- ---------- summary ---------- --}}
        <div class="card">
            <div class="card-head">
                <h2 class="font-semibold">Ringkasan</h2>
                <span class="badge {{ $isPiutang ? 'badge-income' : 'badge-expense' }}">
                    {{ $isPiutang ? 'Piutang' : 'Hutang' }}
                </span>
            </div>
            <div class="card-body">
                <div class="stat-grid" style="grid-template-columns:1fr 1fr">
                    <div class="stat" style="--stat-accent:var(--brand-600);box-shadow:none">
                        <div class="stat-label">Total</div>
                        <p class="stat-value text-lg">{{ \App\Support\Money::rupiah($debt->amount) }}</p>
                    </div>
                    <div class="stat" style="--stat-accent:{{ $sisa > 0 ? 'var(--warning)' : 'var(--income)' }};--stat-icon-bg:{{ $sisa > 0 ? 'var(--warning-bg)' : 'var(--income-bg)' }};box-shadow:none">
                        <div class="stat-label">Sisa</div>
                        <p class="stat-value text-lg {{ $sisa > 0 ? 'amount-expense' : 'amount-income' }}">
                            {{ \App\Support\Money::rupiah($sisa) }}
                        </p>
                    </div>
                </div>

                @if ((float) $debt->paid_amount > 0)
                    <div class="mt-4">
                        <div class="flex justify-between text-sm mb-2">
                            <span class="text-muted">Progres pembayaran</span>
                            <span class="font-semibold">{{ $debt->progressPercent() }}%</span>
                        </div>
                        <div class="progress" role="progressbar" aria-valuenow="{{ $debt->progressPercent() }}"
                             aria-valuemin="0" aria-valuemax="100" aria-label="Progres pembayaran">
                            <div class="progress-bar safe" style="width:{{ $debt->progressPercent() }}%"></div>
                        </div>
                    </div>
                @endif

                <dl class="grid-2 mt-4 text-sm" style="gap:14px">
                    <div>
                        <dt class="text-muted text-xs">Aset</dt>
                        <dd class="font-semibold">{{ $debt->asset?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted text-xs">Status</dt>
                        <dd>
                            @php $labels = ['unpaid' => 'Belum bayar', 'partial' => 'Sebagian', 'paid' => 'Lunas', 'cancelled' => 'Dibatalkan']; @endphp
                            <span class="badge {{ $debt->status === 'paid' ? 'badge-income' : ($debt->status === 'partial' ? 'badge-warning' : 'badge-neutral') }}">
                                {{ $labels[$debt->status] ?? $debt->status }}
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted text-xs">Jatuh tempo</dt>
                        <dd class="{{ $debt->isOverdue() ? 'amount-expense font-semibold' : '' }}">
                            {{ $debt->due_date ? \App\Support\Tanggal::panjang($debt->due_date) : '—' }}
                            @if ($debt->isOverdue())
                                <div class="text-xs">Terlambat {{ abs($debt->daysUntilDue()) }} hari</div>
                            @endif
                        </dd>
                    </div>
                    @if ($debt->contact)
                        <div>
                            <dt class="text-muted text-xs">Kontak</dt>
                            <dd class="font-semibold">{{ $debt->contact->name }}</dd>
                        </div>
                    @endif
                </dl>

                @if ($debt->description)
                    <div class="mt-4">
                        <p class="text-muted text-xs mb-1">Keterangan</p>
                        <p class="text-sm">{{ $debt->description }}</p>
                    </div>
                @endif
            </div>

            <div class="card-foot flex gap-2 justify-end flex-wrap">
                <a href="{{ route('debts.index') }}" class="btn btn-ghost btn-sm">Tutup</a>

                @if ($debt->status !== 'cancelled')
                    <form method="POST" action="{{ route('debts.cancel', $debt) }}"
                          data-confirm="Batalkan catatan ini? Saldo aset akan dikembalikan seperti semula."
                          data-confirm-title="Batalkan"
                          data-confirm-text="Ya, batalkan"
                          data-confirm-danger="true">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-secondary btn-sm">Batalkan</button>
                    </form>

                    <a href="{{ route('debts.index') }}#edit-{{ $debt->id }}"
                       class="btn btn-secondary btn-sm">
                        <i class="fa-solid fa-pen" aria-hidden="true"></i> Edit
                    </a>
                @endif

                <form method="POST" action="{{ route('debts.destroy', $debt) }}"
                      data-confirm="Hapus permanen catatan ini beserta riwayat pembayarannya?"
                      data-confirm-title="Hapus permanen"
                      data-confirm-text="Ya, hapus"
                      data-confirm-danger="true">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">
                        <i class="fa-solid fa-trash" aria-hidden="true"></i> Hapus
                    </button>
                </form>
            </div>
        </div>

        {{-- ---------- payment form --}}
        <div class="card">
            <div class="card-head"><h2 class="font-semibold">Catat Pembayaran</h2></div>
            <div class="card-body">
                @if ($debt->isSettled())
                    <div class="empty" style="padding:32px 16px">
                        <span class="empty-icon"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span>
                        <p class="empty-title">
                            {{ $debt->status === 'paid' ? 'Sudah lunas' : 'Sudah dibatalkan' }}
                        </p>
                        <p class="empty-text">
                            {{ $debt->status === 'paid'
                                ? 'Tidak ada sisa yang perlu dibayar.'
                                : 'Catatan ini sudah dibatalkan.' }}
                        </p>
                    </div>
                @else
                    <form method="POST" action="{{ route('debts.pay', $debt) }}">
                        @csrf

                        <div class="field">
                            <label class="label" for="amount">Nominal <span class="req">*</span></label>
                            <div class="input-group">
                                <span class="input-affix" style="border-radius:var(--radius-sm) 0 0 var(--radius-sm)">Rp</span>
                                <input type="text" inputmode="numeric" id="amount" name="amount" class="input"
                                       required maxlength="{{ $sisa }}" placeholder="{{ (int) $sisa }}"
                                       value="{{ old('amount', $sisa) }}">
                            </div>
                            <p class="field-hint">
                                Maksimal {{ \App\Support\Money::rupiah($sisa) }}. Isi lebih kecil untuk cicilan.
                            </p>
                            @error('amount')<p class="field-error">{{ $message }}</p>@enderror
                        </div>

                        <div class="field">
                            <label class="label" for="payment_date">Tanggal Bayar <span class="req">*</span></label>
                            <input type="date" id="payment_date" name="payment_date" class="input" required
                                   value="{{ old('payment_date', now()->toDateString()) }}">
                            @error('payment_date')<p class="field-error">{{ $message }}</p>@enderror
                        </div>

                        <div class="field">
                            <label class="label" for="method">Metode</label>
                            <select id="method" name="method" class="select">
                                <option value="cash">Tunai</option>
                                <option value="transfer">Transfer</option>
                                <option value="other">Lainnya</option>
                            </select>
                        </div>

                        <div class="field">
                            <label class="label" for="notes">Catatan</label>
                            <textarea id="notes" name="notes" class="textarea" rows="2" maxlength="500"
                                      placeholder="Opsional"></textarea>
                        </div>

                        <button type="submit" class="btn btn-success btn-block">
                            <i class="fa-solid fa-check" aria-hidden="true"></i> Simpan Pembayaran
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    {{-- ---------- payment history ---------- --}}
    <div class="card">
        <div class="card-head">
            <h2 class="font-semibold">Riwayat Pembayaran</h2>
            <span class="badge badge-neutral">{{ $debt->payments->count() }} kali</span>
        </div>

        @if ($debt->payments->isEmpty())
            <div class="empty">
                <span class="empty-icon"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span>
                <p class="empty-title">Belum ada pembayaran</p>
                <p class="empty-text">Riwayat pembayaran akan muncul di sini.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <caption class="sr-only">Riwayat pembayaran</caption>
                    <thead>
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Metode</th>
                            <th scope="col">Catatan</th>
                            <th scope="col" class="num">Nominal</th>
                            <th scope="col" class="actions">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($debt->payments as $p)
                            <tr>
                                <td class="text-sm" style="white-space:nowrap">{{ \App\Support\Tanggal::pendek($p->payment_date) }}</td>
                                <td class="text-sm">{{ ucfirst($p->method ?? '-') }}</td>
                                <td class="text-sm text-muted truncate" style="max-width:180px">{{ $p->notes ?? '—' }}</td>
                                <td class="num"><span class="amount amount-income">{{ \App\Support\Money::rupiah($p->amount) }}</span></td>
                                <td class="actions">
                                    <form method="POST" action="{{ route('debts.payment.destroy', $p) }}"
                                          data-confirm="Hapus riwayat pembayaran ini? Saldo aset akan disesuaikan."
                                          data-confirm-title="Hapus pembayaran"
                                          data-confirm-text="Ya, hapus"
                                          data-confirm-danger="true">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-ghost btn-icon btn-sm"
                                                aria-label="Hapus pembayaran" style="color:var(--expense)">
                                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
