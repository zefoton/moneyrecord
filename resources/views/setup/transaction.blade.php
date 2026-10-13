@extends('layouts.setup')

@section('title', 'Transaksi Pertama')
@section('heading', 'Mau catat transaksi pertama?')

@section('content')
    <p class="setup-lead">
        Ini langkah terakhir, dan <strong>bisa dilewati</strong>. Kalau uangmu belum ingin
        dicatat sekarang, tidak apa-apa — kamu bisa menambahkannya nanti.
    </p>

    <form method="POST" action="{{ route('setup.transaction.store') }}">
        @csrf

        <fieldset class="setup-toggle">
            <legend class="label">Jenis transaksi</legend>
            <div class="setup-toggle-group">
                <label class="setup-toggle-item">
                    <input type="radio" name="type" value="income" @checked(old('type', 'income') === 'income')>
                    <span><i class="fa-solid fa-arrow-trend-up" aria-hidden="true"></i> Pemasukan</span>
                </label>
                <label class="setup-toggle-item">
                    <input type="radio" name="type" value="expense" @checked(old('type') === 'expense')>
                    <span><i class="fa-solid fa-arrow-trend-down" aria-hidden="true"></i> Pengeluaran</span>
                </label>
            </div>
            @error('type')<p class="field-error">{{ $message }}</p>@enderror
        </fieldset>

        <div class="field">
            <label class="label" for="amount">Nominal <span class="req">*</span></label>
            <div class="input-group">
                <span class="input-affix input-affix-start">Rp</span>
                <input type="text" inputmode="numeric" id="amount" name="amount" class="input"
                       value="{{ old('amount') }}" placeholder="0" required>
            </div>
            @error('amount')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label class="label" for="date">Tanggal <span class="req">*</span></label>
            <input type="date" id="date" name="date" class="input" required
                   value="{{ old('date', now()->format('Y-m-d')) }}">
            @error('date')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label class="label" for="category_id">Kategori <span class="req">*</span></label>
            <select id="category_id" name="category_id" class="select" required>
                <option value="">— pilih —</option>
                @foreach (['income' => $income, 'expense' => $expense] as $tipe => $kelompok)
                    <optgroup label="{{ $tipe === 'income' ? 'Pemasukan' : 'Pengeluaran' }}">
                        @foreach ($kelompok as $kategori)
                            <option value="{{ $kategori->id }}" @selected(old('category_id') === $kategori->id)>
                                {{ $kategori->name }}
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            @error('category_id')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label class="label" for="asset_id">Masuk ke Aset <span class="req">*</span></label>
            <select id="asset_id" name="asset_id" class="select" required>
                @foreach ($aset as $a)
                    <option value="{{ $a->id }}" @selected(old('asset_id', $aset->first()?->id) === $a->id)>
                        {{ $a->name }}
                    </option>
                @endforeach
            </select>
            @error('asset_id')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label class="label" for="description">Keterangan</label>
            <input type="text" id="description" name="description" class="input" maxlength="120"
                   value="{{ old('description') }}" placeholder="Contoh: Gaji bulan ini">
            @error('description')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="setup-actions">
            <button type="submit" class="btn btn-primary btn-block">
                Simpan transaksi
            </button>
        </div>
    </form>

    {{-- Skipping is a separate form on purpose. A skip button inside the
         transaction form would post that form instead, silently saving a
         half-filled transaction the user never asked for. --}}
    <form method="POST" action="{{ route('setup.transaction.skip') }}" class="setup-skip">
        @csrf
        <button type="submit" class="btn btn-ghost btn-block">
            Nanti saja, lewati langkah ini
        </button>
    </form>
@endsection