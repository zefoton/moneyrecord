@extends('layouts.app')

@section('title', 'Kirim Masukan')
@section('page-title', 'Kirim Masukan')
@section('page-subtitle', 'Pesan, keluhan, saran, atau laporan bug untuk tim')

@section('content')
    <form method="POST" action="{{ route('feedback.store') }}" class="card max-860"
          enctype="multipart/form-data">
        @csrf

        <div class="card-body">
            @if (session('success'))
                <div class="alert alert-success mb-4" role="alert">
                    <i class="fa-solid fa-circle-check alert-icon" aria-hidden="true"></i>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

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
                <textarea id="fb-message" name="message" class="input" rows="6" required minlength="5" maxlength="2000"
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
@endsection