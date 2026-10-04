@extends('layouts.app')

@section('title', 'Pengaturan')
@section('page-title', 'Pengaturan')
@section('page-subtitle', 'Atur anggaran, asisten AI, dan notifikasi')

@section('content')
    {{-- ---------- navigation ---------- --}}
    <div class="flex gap-2 mb-6 flex-wrap">
        <a href="{{ route('settings.index') }}" class="btn btn-primary btn-sm">Umum</a>
        <a href="{{ route('settings.ai') }}" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-sparkles" aria-hidden="true"></i> Asisten AI
        </a>
        <a href="{{ route('settings.telegram') }}" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Telegram
        </a>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="font-semibold">Anggaran & Target</h2></div>
        <div class="card-body">
            <form method="POST" action="{{ route('settings.budget') }}" style="max-width:560px">
                @csrf
                @method('PUT')

                <div class="card card-pad mb-4" style="box-shadow:none;background:var(--bg)">
                    <label class="switch mb-3">
                        <input type="checkbox" name="expense_limit_enabled" value="1"
                               @checked(old('expense_limit_enabled', $budget?->expense_limit_enabled))>
                        <span class="switch-track"></span>
                        <span class="font-semibold">Batasan Pengeluaran</span>
                    </label>

                    <div class="field" style="margin:0">
                        <label class="label" for="expense_limit">Nominal Batas per Bulan</label>
                        <div class="input-group">
                            <span class="input-affix" style="border-radius:var(--radius-sm) 0 0 var(--radius-sm)">Rp</span>
                            <input type="text" inputmode="numeric" id="expense_limit" name="expense_limit"
                                   class="input" value="{{ old('expense_limit', $budget?->expense_limit ?? 0) }}">
                        </div>
                        <p class="field-hint">
                            Dashboard menampilkan progres: hijau di bawah 50%, kuning sampai 85%, merah di atasnya.
                        </p>
                    </div>
                </div>

                <div class="card card-pad" style="box-shadow:none;background:var(--bg)">
                    <label class="switch mb-3">
                        <input type="checkbox" name="income_target_enabled" value="1"
                               @checked(old('income_target_enabled', $budget?->income_target_enabled))>
                        <span class="switch-track"></span>
                        <span class="font-semibold">Target Pemasukan</span>
                    </label>

                    <div class="field" style="margin:0">
                        <label class="label" for="income_target">Nominal Target per Bulan</label>
                        <div class="input-group">
                            <span class="input-affix" style="border-radius:var(--radius-sm) 0 0 var(--radius-sm)">Rp</span>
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
@endsection
