@php
    /**
     * Shared field block for one transaction row.
     *
     * $row    existing transaction when editing, null when creating
     * $index  batch index when creating (JS substitutes __INDEX__ in the template)
     * $edit   true when editing a single existing transaction — the payload is
     *         then flat (type/date/amount/...) rather than batched rows[][]
     */
    $edit  = $edit ?? false;
    $prefix = $edit ? '' : "rows[{$index}]";
    $path  = static fn (string $field): string => $prefix === ''
        ? $field
        : "{$prefix}.{$field}";

    $value = fn (string $field, $default = '') => old(
        $path($field),
        $row?->{$field} ?? $default
    );
    $name = $prefix;

/**
 * Emit the correct HTML name attribute: `type` when editing a single
 * transaction, `rows[0][type]` when creating (single or batch).
 */
$field = static function (string $key) use ($name): string {
    return $name === '' ? $key : "{$name}[{$key}]";
};
@endphp

<div class="grid-2">
    <div class="field m-0">
        <label class="label" for="type-{{ $index }}">Jenis <span class="req">*</span></label>
        <select id="type-{{ $index }}" name="{{ $field('type') }}" class="select" required>
            @foreach (['expense' => 'Pengeluaran', 'income' => 'Pemasukan', 'transfer' => 'Transfer'] as $val => $label)
                <option value="{{ $val }}" @selected($value('type', 'expense') === $val)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="field m-0">
        <label class="label" for="date-{{ $index }}">Tanggal <span class="req">*</span></label>
        <input type="date" id="date-{{ $index }}" name="{{ $field('date') }}" class="input"
               value="{{ old($path('date'), $row?->date instanceof \Carbon\CarbonInterface ? $row->date->toDateString() : ($row?->date ?? now()->toDateString())) }}" required>
    </div>

    <div class="field m-0">
        <label class="label" for="amount-{{ $index }}">Nominal <span class="req">*</span></label>
        <div class="input-group">
            <span class="input-affix input-affix-start">{{ \App\Support\Money::symbol() }}</span>
            <input type="text" inputmode="numeric" id="amount-{{ $index }}" name="{{ $field('amount') }}"
                   class="input" placeholder="0" required
                   value="{{ $value('amount') !== '' ? \App\Support\Money::parse($value('amount')) : '' }}">
        </div>
    </div>

    <div class="field m-0">
        <label class="label" for="asset-{{ $index }}">Aset <span class="req">*</span></label>
        <select id="asset-{{ $index }}" name="{{ $field('asset_id') }}" class="select" required>
            <option value="">— Pilih aset —</option>
            @foreach ($aset as $a)
                <option value="{{ $a->id }}" @selected($value('asset_id') === $a->id)>
                    {{ $a->name }}
                </option>
            @endforeach
        </select>
    </div>

    {{-- destination: transfers only --}}
    <div class="field m-0" data-when-transfer hidden>
        <label class="label" for="toasset-{{ $index }}">Aset Tujuan <span class="req">*</span></label>
        <select id="toasset-{{ $index }}" name="{{ $field('to_asset_id') }}" class="select">
            <option value="">— Pilih aset tujuan —</option>
            @foreach ($aset as $a)
                <option value="{{ $a->id }}" @selected($value('to_asset_id') === $a->id)>{{ $a->name }}</option>
            @endforeach
        </select>
        <p class="field-hint">Transfer memindahkan uang dari aset asal ke aset tujuan.</p>
    </div>

    {{-- category: everything except transfers. The optgroups are tagged so
         app.js (initCategoryByType) shows only the group matching the chosen
         type — expense only lists expense categories, income only income. --}}
    <div class="field m-0" data-when-not-transfer>
        <label class="label" for="category-{{ $index }}">Kategori</label>
        <select id="category-{{ $index }}" name="{{ $field('category_id') }}" class="select">
            <option value="">— Tanpa kategori —</option>
            <optgroup label="Pemasukan" data-kat-group="income">
                @foreach ($kategori->where('type', 'income') as $k)
                    <option value="{{ $k->id }}" @selected($value('category_id') === $k->id)>{{ $k->name }}</option>
                @endforeach
            </optgroup>
            <optgroup label="Pengeluaran" data-kat-group="expense">
                @foreach ($kategori->where('type', 'expense') as $k)
                    <option value="{{ $k->id }}" @selected($value('category_id') === $k->id)>{{ $k->name }}</option>
                @endforeach
            </optgroup>
        </select>
    </div>

    <div class="field m-0 col-full">
        <label class="label" for="desc-{{ $index }}">Keterangan</label>
        <input type="text" id="desc-{{ $index }}" name="{{ $field('description') }}" class="input"
               value="{{ $value('description') }}" placeholder="Contoh: Beli makan siang" maxlength="255">
    </div>
</div>

@if (! $multi ?? false)
    <div class="field mt-3 mb-0">
        <label class="label" for="notes-{{ $index }}">Catatan</label>
        <textarea id="notes-{{ $index }}" name="{{ $field('notes') }}" class="textarea" rows="3"
                  maxlength="2000" placeholder="Catatan tambahan (opsional)">{{ $value('notes') }}</textarea>
    </div>

    <div class="field mt-3 mb-0">
        <label class="label" for="image-{{ $index }}">Lampiran Bukti / Struk (JPG/PNG/WebP maks 5MB)</label>
        @if ($row?->image_path)
            <div class="flex items-center gap-2 mb-2">
                <span class="text-xs text-muted">Struk tersimpan:</span>
                <a href="{{ asset('storage/' . $row->image_path) }}" target="_blank" class="text-xs text-brand hover:underline">
                    <i class="fa-solid fa-file-image" aria-hidden="true"></i> Lihat Foto Struk
                </a>
            </div>
        @endif
        <input type="file" id="image-{{ $index }}" name="{{ $field('image') }}" class="input" accept="image/jpeg,image/png,image/webp">
    </div>
@endif

@if (! ($row ?? null))
    <div class="mt-3 text-end">
        <button type="button" class="btn btn-ghost btn-sm text-expense" data-remove-row>
            <i class="fa-solid fa-xmark" aria-hidden="true"></i> Hapus baris ini
        </button>
    </div>
@endif
