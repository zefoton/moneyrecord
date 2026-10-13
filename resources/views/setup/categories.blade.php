@extends('layouts.setup')

@section('title', 'Buat Kategori')
@section('heading', 'Kelompokkan uangmu')

@section('content')
    <p class="setup-lead">
        Supaya nanti gampang cari transactionsmu, kelompokkan uang masuk dan keluar.
        Tambahkan Minimal satu kategori untuk masing-masing.
    </p>

    <form method="POST" action="{{ route('setup.categories.store') }}">
        @csrf

        @foreach (['income' => 'Kategori Pemasukan', 'expense' => 'Kategori Pengeluaran'] as $type => $label)
            <div class="field">
                <label class="label" for="{{ $type }}">
                    {{ $label }} <span class="req">*</span>
                    @if ($sudahAda->contains($type))
                        <span class="badge badge-income">sudah ada</span>
                    @endif
                </label>

                {{-- One input per suggested category keeps this to a single tap each,
                     and pressing Enter accepts the whole group. --}}
                <div class="setup-chips">
                    @foreach ($saran[$type] as $i => $saranNama)
                        <div class="input-group setup-chip">
                            <input type="text" inputmode="text" class="input" name="{{ $type }}[]"
                                   id="{{ $type }}-{{ $i }}" maxlength="60"
                                   value="{{ old("$type.$i", $saranNama) }}"
                                   placeholder="{{ $saranNama }}">
                        </div>
                    @endforeach
                </div>

                <p class="field-hint">Ganti dengan milikmu sendiri, tambah dengan baris baru, atau kosongkan yang tidak dipakai.</p>
            </div>
        @endforeach

        @error('income')<p class="field-error">{{ $message }}</p>@enderror
        @error('expense')<p class="field-error">{{ $message }}</p>@enderror

        <div class="setup-actions">
            <button type="submit" class="btn btn-primary btn-block">
                Lanjut <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </button>
        </div>
    </form>
@endsection