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
            <input type="hidden" name="type" id="shared_real_type" value="expense">
            <input type="hidden" name="income_mode" id="shared_real_income_mode" value="personal">

            <div class="modal-body">
                {{-- 1. Jenis Transaksi --}}
                <div class="field">
                    <label class="label" for="shared_action_selector">Jenis Transaksi <span class="req">*</span></label>
                    <select id="shared_action_selector" class="select" required>
                        <option value="expense" selected>Pengeluaran (Kas Bersama)</option>
                        <option value="income_personal">Pemasukan — Setor dari Aset Pribadi</option>
                        <option value="income_request">Pemasukan — Minta Saldo ke Anggota / User Lain</option>
                    </select>
                    <p class="field-hint" id="shared_action_hint">
                        Pengeluaran dipotong langsung dari saldo kas bersama ini.
                    </p>
                </div>

                {{-- 2. Sumber Kas Bersama (Hanya muncul saat Pengeluaran) --}}
                <div class="field" id="wrap_expense_source">
                    <label class="label">Kas Bersama yang Digunakan</label>
                    <input type="text" class="input" value="{{ $assets->first()?->name ?: 'Kas Bersama' }} (Saldo: {{ \App\Support\Money::rupiah($assets->first()?->balance ?: ($totalSaldo ?? 0)) }})" readonly disabled>
                    <input type="hidden" name="asset_id" id="shared_expense_asset_id" value="shared:{{ $assets->first()?->id }}">
                    <p class="field-hint">Saldo kas bersama akan berkurang. Saldo pribadi Anda tidak akan terpotong.</p>
                </div>

                {{-- 3. Aset Pribadi (Hanya muncul saat Pemasukan Setor Pribadi) --}}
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
                    <p class="field-hint">Saldo aset pribadi Anda akan berkurang dan otomatis masuk ke saldo kas bersama ini.</p>
                </div>

                {{-- 4. Target Member / User (Hanya muncul saat Pemasukan Request ke Anggota) --}}
                <div class="field" id="wrap_target_member" hidden>
                    <label class="label" for="target_user_id">Pilih Anggota / Pengguna yang Dimintai Saldo <span class="req">*</span></label>
                    <select id="target_user_id" name="target_user_id" class="select" disabled>
                        <option value="">— Pilih Pengguna —</option>
                        @if (isset($otherMembers) && $otherMembers->isNotEmpty())
                            <optgroup label="Anggota Buku Kas Ini">
                                @foreach ($otherMembers as $mem)
                                    <option value="{{ $mem->id }}">
                                        {{ $mem->nama_lengkap ?: $mem->username }} (@{{ $mem->username }})
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                        @if (isset($otherUsers) && $otherUsers->isNotEmpty())
                            <optgroup label="Pengguna Terdaftar Lainnya">
                                @foreach ($otherUsers as $ou)
                                    <option value="{{ $ou->id }}">
                                        {{ $ou->nama_lengkap ?: $ou->username }} (@{{ $ou->username }})
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                    <p class="field-hint">Permintaan saldo akan dikirim ke pengguna tersebut dan saldo baru masuk setelah disetujui (Terima).</p>
                </div>

                {{-- 5. Nominal & Tanggal (dalam .grid-2) --}}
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

                {{-- 6. Kategori --}}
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

                {{-- 7. Keterangan / Keperluan --}}
                <div class="field mb-0">
                    <label class="label" for="shared_description" id="label_tx_desc">Keterangan</label>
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
    const selector = document.getElementById('shared_action_selector');
    const realType = document.getElementById('shared_real_type');
    const realIncomeMode = document.getElementById('shared_real_income_mode');

    const wrapExpenseSource = document.getElementById('wrap_expense_source');
    const hiddenSharedAsset = document.getElementById('shared_expense_asset_id');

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
    const actionHint = document.getElementById('shared_action_hint');
    const btnSubmit = document.getElementById('btn_shared_submit');

    function syncSharedAction(val) {
        if (!val) val = selector ? selector.value : 'expense';

        if (val === 'expense') {
            realType.value = 'expense';
            realIncomeMode.value = '';

            wrapExpenseSource.hidden = false;
            hiddenSharedAsset.disabled = false;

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
            actionHint.textContent = 'Pengeluaran dipotong langsung dari saldo kas bersama ini.';

            btnSubmit.innerHTML = '<i class="fa-solid fa-check" aria-hidden="true"></i> Simpan Pengeluaran';
        } else if (val === 'income_personal') {
            realType.value = 'income';
            realIncomeMode.value = 'personal';

            wrapExpenseSource.hidden = true;
            hiddenSharedAsset.disabled = true;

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
            actionHint.textContent = 'Saldo aset pribadi Anda akan berkurang dan masuk ke kas bersama.';

            btnSubmit.innerHTML = '<i class="fa-solid fa-arrow-down-to-bracket" aria-hidden="true"></i> Setor ke Kas Bersama';
        } else if (val === 'income_request') {
            realType.value = 'income';
            realIncomeMode.value = 'request';

            wrapExpenseSource.hidden = true;
            hiddenSharedAsset.disabled = true;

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
            inputDesc.placeholder = 'Contoh: Iuran makan siang bersama, tagihan patungan';
            actionHint.textContent = 'Permintaan saldo akan dikirim ke pengguna tersebut dan menunggu konfirmasi.';

            btnSubmit.innerHTML = '<i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Kirim Permintaan Saldo';
        }
    }

    if (selector) {
        selector.addEventListener('change', function () {
            syncSharedAction(this.value);
        });
    }

    // Reset when modal is opened
    document.querySelectorAll('[data-open-modal="shared-trx-create"]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (selector) selector.value = 'expense';
            syncSharedAction('expense');
        });
    });

    // Initial state
    syncSharedAction('expense');
});
</script>
@endpush
