@extends('layouts.admin')

@section('title', 'Buat Campaign')
@section('page-title', 'Buat Campaign')

@section('content')
    <form method="POST" action="{{ route('admin.email.campaigns.store') }}" class="card max-860">
        @csrf

        <div class="card-body">
            <div class="field">
                <label class="label" for="subject">Subjek email <span class="req">*</span></label>
                <input type="text" id="subject" name="subject" class="input" required maxlength="190"
                       value="{{ old('subject') }}" placeholder="Contoh: Tips kelola keuangan November">
                @error('subject')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid-2">
                <div class="field m-0">
                    <label class="label" for="segment">Segmen penerima <span class="req">*</span></label>
                    <select id="segment" name="segment" class="select" required>
                        @foreach ($segments as $value => $label)
                            <option value="{{ $value }}" @selected(old('segment', 'all') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field m-0">
                    <label class="label" for="schedule_type">Waktu kirim <span class="req">*</span></label>
                    <select id="schedule_type" name="schedule_type" class="select" required>
                        <option value="now" @selected(old('schedule_type', 'now') === 'now')>Kirim sekarang</option>
                        <option value="scheduled" @selected(old('schedule_type') === 'scheduled')>Jadwalkan</option>
                    </select>
                </div>
            </div>

            <div class="field" id="scheduled-field" hidden>
                <label class="label" for="scheduled_at">Jadwal kirim <span class="req">*</span></label>
                <input type="datetime-local" id="scheduled_at" name="scheduled_at" class="input"
                       value="{{ old('scheduled_at') }}">
                @error('scheduled_at')
                    <p class="field-error">{{ $message }}</p>
                @enderror
                <p class="field-hint">Harus lebih dari waktu sekarang. Scheduler memeriksa tiap menit.</p>
            </div>

            <div class="field">
                <label class="label" for="body">Isi email <span class="req">*</span></label>
                <textarea id="body" name="body" class="input" rows="10" required maxlength="20000"
                          placeholder="**Halo pengguna,**
Contoh isi campaign…">{{ old('body') }}</textarea>
                <p class="field-hint">
                    Mendukung Markdown: # judul, **tebal**, *miring*, - list, [tautan](https://…).
                </p>
                @error('body')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <p class="sys-subhead text-muted">
                Pengiriman berjalan lewat antrean (queue). Penerima mengambil snapshot email saat campaign dibuat.
            </p>
        </div>

        <div class="modal-foot">
            <a href="{{ route('admin.email.campaigns') }}" class="btn btn-ghost">Kembali</a>
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-bullhorn" aria-hidden="true"></i> Buat Campaign
            </button>
        </div>
    </form>

    <script type="application/javascript" nonce="{{ request()->attributes->get('csp_nonce') }}">
        document.addEventListener('DOMContentLoaded', function () {
            var schedule = document.getElementById('schedule_type');
            var field = document.getElementById('scheduled-field');
            var input = document.getElementById('scheduled_at');

            function toggle() {
                var later = schedule.value === 'scheduled';
                field.hidden = !later;
                input.required = later;
            }

            schedule.addEventListener('change', toggle);
            toggle();
        });
    </script>
@endsection