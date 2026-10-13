@extends('layouts.setup')

@section('title', 'Buat Aset')
@section('heading', 'Mulai dari aset kamu')

@section('content')
    <p class="setup-lead">
        Semua uang yang kamu catat harus punya tempat. Buat satu aset dulu — misalnya rekening,
        dompet tunai, atau e-wallet — supaya sisa uangmu bisa dihitung dengan benar.
    </p>

    <form method="POST" action="{{ route('setup.asset.store') }}">
        @csrf

        <div class="field">
            <label class="label" for="name">Nama Aset <span class="req">*</span></label>
            <input type="text" id="name" name="name" class="input @error('name') is-invalid @enderror" required maxlength="100"
                   placeholder="Contoh: BCA Tabungan"
                   value="{{ old('name') }}">
            @error('name')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label class="label" for="type">Jenis <span class="req">*</span></label>
            <select id="type" name="type" class="select" required>
                @foreach ($jenisAset as $jenis)
                    <option value="{{ $jenis->value }}" @selected(old('type', $jenis->value) === $jenis->value)>
                        {{ $jenis->label() }}
                    </option>
                @endforeach
            </select>
            @error('type')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="field mb-0">
            <label class="label" for="balance">Saldo Awal</label>
            <div class="input-group">
                <span class="input-affix input-affix-start">Rp</span>
                <input type="text" inputmode="numeric" id="balance" name="balance" class="input"
                       value="{{ old('balance', '0') }}">
            </div>
            <p class="field-hint">Boleh diisi 0 kalau uangmu belum dihitung semua.</p>
            @error('balance')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="setup-actions">
            <button type="submit" class="btn btn-primary btn-block">
                Lanjut ke kategori <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </button>
        </div>
    </form>
@endsection