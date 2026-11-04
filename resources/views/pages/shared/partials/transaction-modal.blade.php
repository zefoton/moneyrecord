<div class="modal-backdrop" id="shared-trx-create" hidden>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="shared-trx-title">
        <div class="modal-head">
            <h2 class="font-semibold" id="shared-trx-title">Catat Transaksi Bersama</h2>
            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('shared.transactions.store', $book) }}" id="shared-trx-form">
            @csrf

            <div class="modal-body">
                {{-- 1. Jenis Transaksi: Pengeluaran atau Pemasukan --}}
                <div class="field">
                    <label class="label" for="shared_tx_type">Jenis Transaksi <span class="req">*</span></label>
                    <select id="shared_tx_type" name="type" class="select" required>
                        <option value="expense" selected>Pengeluaran</option>
                        <option value="income">Pemasukan</option>
                    </select>
                    <p class="field-hint" id="shared_tx_type_hint">
                        Pengeluaran memotong langsung saldo kas bersama.
                    </p>
                </div>

                {{-- 2. Info Kas Bersama (Hanya muncul jika Jenis = Pengeluaran) --}}
                <div class="field" id="wrap_expense_asset">
                    <label class="label">Kas Bersama</label>
                    <input type="text" class="input" value="{{ $assets->first()?->name ?: 'Kas Bersama' }} (Saldo: {{ \App\Support\Money::rupiah($assets->first()?->balance ?: ($totalSaldo ?? 0)) }})" readonly disabled>
                    <input type="hidden" name="asset_id" id="hidden_expense_asset_id" value="shared:{{ $assets->first()?->id }}">
                    <p class="field-hint">Saldo kas bersama akan berkurang. Saldo pribadi Anda tidak akan terpotong.</p>
                </div>

                {{-- 3. Opsi Sumber Pemasukan: Hanya muncul jika Jenis = Pemasukan --}}
                <div class="field" id="wrap_income_mode" hidden>
                    <label class="label" for="shared_income_mode">Sumber Pemasukan <span class="req">*</span></label>
                    <select id="shared_income_mode" name="income_mode" class="select">
                        <option value="personal" selected>Dari Aset Pribadi Saya</option>
                        <option value="request">Minta Saldo ke Anggota</option>
                    </select>
                    <p class="field-hint" id="shared_income_mode_hint">
                        Setor saldo langsung dari rekening / dompet pribadi Anda ke kas bersama.
                    </p>
                </div>

                {{-- 4. Dropdown Aset Pribadi: Hanya muncul jika Pemasukan -> Dari Aset Pribadi --}}
                <div class="field" id="wrap_personal_asset" hidden>
                    <label class="label" for="personal_asset_id">Pilih Aset Pribadi Anda <span class="req">*</span></label>
                    <select id="personal_asset_id" name="asset_id" class="select" disabled>
                        <option value="">— Pilih Aset Pribadi —</option>
                        @if (isset($personalAssets) && $personalAssets->isNotEmpty())
                            @foreach ($personalAssets as $pa)
                                <option value="personal:{{ $pa->id }}">
                                    {{ $pa->name }} (Saldo: {{ \App\Support\Money::rupiah($pa->balance) }})
                                </option>
                            @endforeach
                        @else
                            <option value="" disabled>Belum ada aset pribadi terdaftar</option>
                        @endif
                    </select>
                    <p class="field-hint">Saldo aset pribadi Anda akan berkurang dan masuk ke kas bersama ini.</p>
                </div>

                {{-- 5. Dropdown Anggota Target: Hanya muncul jika Pemasukan -> Minta Saldo ke Anggota --}}
                <div class="field" id="wrap_target_member" hidden>
                    <label class="label" for="target_user_id">Pilih Anggota yang Dimintai Saldo <span class="req">*</span></label>
                    <select id="target_user_id" name="target_user_id" class="select" disabled>
                        <option value="">— Pilih Anggota —</option>
                        @if (isset($otherMembers) && $otherMembers->isNotEmpty())
                            @foreach ($otherMembers as $mem)
                                <option value="{{ $mem->id }}">
                                    {{ $mem->nama_lengkap ?: $mem->username }} (@{{ $mem->username }})
                                </option>
                            @endforeach
                        @else
                            <option value="" disabled>Belum ada anggota lain dalam buku ini</option>
                        @endif
                    </select>
                    <p class="field-hint">
                        Permintaan saldo akan dikirim ke anggota tersebut dan harus diterima (accept) terlebih dahulu sebelum saldonya masuk ke kas bersama.
                    </p>
                </div>

                {{-- 6. Nominal & Tanggal --}}
                <div class="grid-2">
                    <div class="field m-0">
                        <label class="label" for="shared_amount">Nominal <span class="req">*</span></label>
                        <div class="input-group">
                            <span class="input-affix input-affix-start">{{ \App\Support\Money::symbol() }}</span>
                            <input type="number" id="shared_amount" name="amount" class="input" min="1" step="any" placeholder="0" required>
                        </div>
                    </div>

                    <div class="field m-0" id="wrap_tx_date">
                        <label class="label" for="shared_date">Tanggal <span class="req">*</span></label>
                        <input type="date" id="shared_date" name="date" class="input" value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                </div>

                {{-- 7. Kategori (Hanya Pengeluaran atau Setor Pribadi) --}}
                <div class="field mt-3 mb-3" id="wrap_tx_category">
                    <label class="label" for="shared_category">Kategori</label>
                    <select id="shared_category" name="category_id" class="select">
                        <option value="">— Tanpa kategori —</option>
                        @php
                            $catCollection = isset($categories) ? $categories : ($book->categories ?? collect());
                        @endphp
                        <optgroup label="Pengeluaran" data-kat-group="expense">
                            @foreach ($catCollection->where('type', 'expense') as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Pemasukan" data-kat-group="income" hidden>
                            @foreach ($catCollection->where('type', 'income') as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                </div>

                {{-- 8. Keterangan / Keperluan --}}
                <div class="field mb-0">
                    <label class="label" for="shared_description" id="label_tx_desc">Keterangan / Keperluan</label>
                    <input type="text" id="shared_description" name="description" class="input" placeholder="Contoh: Belanja bahan makanan, sewa tempat, iuran">
                </div>
            </div>

            <div class="modal-foot">
                <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary" id="btn_shared_submit">
                    <i class="fa-solid fa-check" aria-hidden="true"></i> Simpan Pengeluaran
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
document.addEventListener('DOMContentLoaded', function () {
    const typeSelect = document.getElementById('shared_tx_type');
    const incomeModeSelect = document.getElementById('shared_income_mode');

    const wrapExpenseAsset = document.getElementById('wrap_expense_asset');
    const hiddenExpenseAsset = document.getElementById('hidden_expense_asset_id');

    const wrapIncomeMode = document.getElementById('wrap_income_mode');
    const wrapPersonalAsset = document.getElementById('wrap_personal_asset');
    const selectPersonalAsset = document.getElementById('personal_asset_id');

    const wrapTargetMember = document.getElementById('wrap_target_member');
    const selectTargetMember = document.getElementById('target_user_id');

    const wrapDate = document.getElementById('wrap_tx_date');
    const inputDate = document.getElementById('shared_date');
    const wrapCategory = document.getElementById('wrap_tx_category');
    const selectCategory = document.getElementById('shared_category');

    const labelDesc = document.getElementById('label_tx_desc');
    const inputDesc = document.getElementById('shared_description');
    const typeHint = document.getElementById('shared_tx_type_hint');
    const btnSubmit = document.getElementById('btn_shared_submit');

    function syncSharedModal() {
        const type = typeSelect ? typeSelect.value : 'expense';
        const incomeMode = incomeModeSelect ? incomeModeSelect.value : 'personal';

        if (type === 'expense') {
            // Mode Pengeluaran
            wrapExpenseAsset.hidden = false;
            hiddenExpenseAsset.disabled = false;

            wrapIncomeMode.hidden = true;
            wrapPersonalAsset.hidden = true;
            selectPersonalAsset.disabled = true;
            selectPersonalAsset.required = false;

            wrapTargetMember.hidden = true;
            selectTargetMember.disabled = true;
            selectTargetMember.required = false;

            wrapDate.hidden = false;
            inputDate.required = true;

            wrapCategory.hidden = false;
            if (selectCategory) {
                selectCategory.querySelectorAll('[data-kat-group]').forEach(function (g) {
                    g.hidden = g.dataset.katGroup !== 'expense';
                });
            }

            labelDesc.textContent = 'Keterangan Pengeluaran';
            inputDesc.placeholder = 'Contoh: Belanja bahan makanan, sewa tempat';
            typeHint.textContent = 'Pengeluaran otomatis dipotong dari saldo kas bersama.';

            btnSubmit.innerHTML = '<i class="fa-solid fa-check" aria-hidden="true"></i> Simpan Pengeluaran';
        } else {
            // Mode Pemasukan
            wrapExpenseAsset.hidden = true;
            hiddenExpenseAsset.disabled = true;

            wrapIncomeMode.hidden = false;

            if (incomeMode === 'personal') {
                // Pemasukan dari Aset Pribadi
                wrapPersonalAsset.hidden = false;
                selectPersonalAsset.disabled = false;
                selectPersonalAsset.required = true;

                wrapTargetMember.hidden = true;
                selectTargetMember.disabled = true;
                selectTargetMember.required = false;

                wrapDate.hidden = false;
                inputDate.required = true;

                wrapCategory.hidden = false;
                if (selectCategory) {
                    selectCategory.querySelectorAll('[data-kat-group]').forEach(function (g) {
                        g.hidden = g.dataset.katGroup !== 'income';
                    });
                }

                labelDesc.textContent = 'Keterangan Setoran';
                inputDesc.placeholder = 'Contoh: Iuran kas bulan ini, modal awal';
                typeHint.textContent = 'Setoran masuk ke saldo kas bersama dari aset pribadi Anda.';

                btnSubmit.innerHTML = '<i class="fa-solid fa-arrow-down-to-bracket" aria-hidden="true"></i> Setor ke Kas Bersama';
            } else {
                // Pemasukan Request ke Anggota
                wrapPersonalAsset.hidden = true;
                selectPersonalAsset.disabled = true;
                selectPersonalAsset.required = false;

                wrapTargetMember.hidden = false;
                selectTargetMember.disabled = false;
                selectTargetMember.required = true;

                wrapDate.hidden = true;
                inputDate.required = false;

                wrapCategory.hidden = true;

                labelDesc.textContent = 'Keperluan Permintaan';
                inputDesc.placeholder = 'Contoh: Iuran makan bersama, tagihan patungan';
                typeHint.textContent = 'Permintaan saldo akan dikirim ke anggota tersebut dan menunggu persetujuan.';

                btnSubmit.innerHTML = '<i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Kirim Permintaan Saldo';
            }
        }
    }

    if (typeSelect) {
        typeSelect.addEventListener('change', syncSharedModal);
    }
    if (incomeModeSelect) {
        incomeModeSelect.addEventListener('change', syncSharedModal);
    }

    // Reset when modal opens
    document.querySelectorAll('[data-open-modal="shared-trx-create"]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (typeSelect) typeSelect.value = 'expense';
            if (incomeModeSelect) incomeModeSelect.value = 'personal';
            syncSharedModal();
        });
    });

    syncSharedModal();
});
</script>
@endpush
