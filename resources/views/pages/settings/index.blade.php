@extends('layouts.app')

@section('title', 'Pengaturan')
@section('page-title', 'Pengaturan')
@section('page-subtitle', 'Atur anggaran dan asisten AI')

@section('content')
    {{-- ---------- navigation ---------- --}}
    <div class="flex gap-2 mb-6 flex-wrap">
        <a href="{{ route('settings.index') }}" class="btn btn-primary btn-sm">Umum</a>
        <a href="{{ route('settings.ai') }}" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> Asisten AI
        </a>
        @if (false)
            <a href="{{ route('settings.telegram') }}" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Telegram
            </a>
        @endif
    </div>

    <div class="card">
        <div class="card-head"><h2 class="font-semibold">Anggaran & Target</h2></div>
        <div class="card-body">
            <form class="max-560" method="POST" action="{{ route('settings.budget') }}">
                @csrf
                @method('PUT')

                <div class="card card-pad mb-4 card-subtle">
                    <label class="switch mb-3">
                        <input type="checkbox" name="expense_limit_enabled" value="1"
                               @checked(old('expense_limit_enabled', $budget?->expense_limit_enabled))>
                        <span class="switch-track"></span>
                        <span class="font-semibold">Batasan Pengeluaran</span>
                    </label>

                    <div class="field m-0">
                        <label class="label" for="expense_limit">Nominal Batas per Bulan</label>
                        <div class="input-group">
                            <span class="input-affix input-affix-start">{{ $currency['symbol'] }}</span>
                            <input type="text" inputmode="numeric" id="expense_limit" name="expense_limit"
                                   class="input" value="{{ old('expense_limit', $budget?->expense_limit ?? 0) }}">
                        </div>
                        <p class="field-hint">
                            Dashboard menampilkan progres: hijau di bawah 50%, kuning sampai 85%, merah di atasnya.
                        </p>
                    </div>
                </div>

                <div class="card card-pad card-subtle">
                    <label class="switch mb-3">
                        <input type="checkbox" name="income_target_enabled" value="1"
                               @checked(old('income_target_enabled', $budget?->income_target_enabled))>
                        <span class="switch-track"></span>
                        <span class="font-semibold">Target Pemasukan</span>
                    </label>

                    <div class="field m-0">
                        <label class="label" for="income_target">Nominal Target per Bulan</label>
                        <div class="input-group">
                            <span class="input-affix input-affix-start">{{ $currency['symbol'] }}</span>
                            <input type="text" inputmode="numeric" id="income_target" name="income_target"
                                   class="input" value="{{ old('income_target', $budget?->income_target ?? 0) }}">
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary mt-4">
                    <i class="fa-solid fa-check" aria-hidden="true"></i> Simpan Pengaturan
                </button>
            </form>
        </div>
    </div>

    {{-- ---------- Modul 3: Master mata uang (1.3.4) ---------- --}}
    <div class="card">
        <div class="card-head"><h2 class="font-semibold">Mata Uang</h2></div>
        <div class="card-body">
            <p class="field-hint mb-3">
                Ubah simbol yang dipakai di seluruh aplikasi. Nilai tersimpan tidak berubah,
                hanya cara tampilnya. Default: Rupiah (Rp di depan).
            </p>
            <form class="max-560" method="POST" action="{{ route('settings.currency') }}">
                @csrf
                @method('PUT')

                <div class="field">
                    <label class="label" for="currency_code">Mata uang aktif</label>
                    <select id="currency_code" name="currency_code" class="select" required>
                        @foreach ($currencies as $c)
                            <option value="{{ $c['code'] }}" @selected($currency['code'] === $c['code'])>
                                {{ $c['code'] }} — {{ $c['name'] }} ({{ $c['symbol'] }})
                            </option>
                        @endforeach
                    </select>
                    @error('currency_code')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <label class="switch mb-3" for="symbol_before">
                    <input type="checkbox" name="symbol_before" value="1" id="symbol_before"
                           @checked(old('symbol_before', \App\Support\CurrencyCatalog::symbolBefore()))>
                    <span class="switch-track" aria-hidden="true"></span>
                    <span>Simbol di depan angka (contoh: {{ $currency['code'] === 'EUR' || ! \App\Support\CurrencyCatalog::symbolBefore() ? '1.234 euro' : 'Rp 1.234' }})</span>
                </label>

                <p class="sys-log-meta text-muted mb-3">
                    Sebelum simpan: format saat ini —
                    <span class="font-semibold">{{ \App\Support\Money::rupiah(1234567) }}</span>
                </p>

                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check" aria-hidden="true"></i> Simpan Mata Uang
                </button>
            </form>
        </div>
    </div>
@endsection
