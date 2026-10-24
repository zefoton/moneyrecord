@php $idx = $index ?? ($loop->index ?? 0); @endphp
<div class="platform-row">
    <select name="platforms[{{ $idx }}][platform]" class="select">
        @foreach (\App\Services\DonationService::PLATFORMS as $key => $meta)
            <option value="{{ $key }}" @selected(($row['platform'] ?? '') === $key)>{{ $meta['label'] }}</option>
        @endforeach
    </select>
    <input name="platforms[{{ $idx }}][url]" type="url" class="input" placeholder="https://…"
           value="{{ $row['url'] ?? '' }}" aria-label="URL platform">
    <input name="platforms[{{ $idx }}][label]" type="text" class="input" maxlength="80" placeholder="Label singkat"
           value="{{ $row['label'] ?? '' }}" aria-label="Label">
    <button type="button" class="btn btn-ghost btn-icon js-remove-platform" aria-label="Hapus baris">
        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
    </button>
</div>