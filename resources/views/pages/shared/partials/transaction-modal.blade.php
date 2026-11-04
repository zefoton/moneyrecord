<style>
.shared-tx-switcher {
    display: flex;
    gap: 6px;
    background: var(--fog, #f1f5f9);
    padding: 4px;
    border-radius: 10px;
    border: 1px solid var(--border, #e2e8f0);
    margin-bottom: 16px;
}
[data-theme="dark"] .shared-tx-switcher {
    background: rgba(255, 255, 255, 0.05);
    border-color: rgba(255, 255, 255, 0.1);
}
.shared-tx-tab {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 9px 14px;
    border-radius: 8px;
    border: none;
    background: transparent;
    color: var(--text-muted, #64748b);
    font-size: 0.85rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s ease;
}
.shared-tx-tab:hover {
    color: var(--text, #0f172a);
}
.shared-tx-tab.active-expense {
    background: #dc2626 !important;
    color: #ffffff !important;
    box-shadow: 0 1px 3px rgba(220, 38, 38, 0.35);
}
.shared-tx-tab.active-income {
    background: #059669 !important;
    color: #ffffff !important;
    box-shadow: 0 1px 3px rgba(5, 150, 105, 0.35);
}

.source-choice-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    margin-bottom: 14px;
}
@media (max-width: 520px) {
    .source-choice-grid { grid-template-columns: 1fr; }
}
.source-choice-card {
    padding: 12px;
    border-radius: 8px;
    border: 1px solid var(--border, #e2e8f0);
    background: var(--surface, #ffffff);
    cursor: pointer;
    display: flex;
    align-items: flex-start;
    gap: 10px;
    transition: all 0.15s ease;
}
[data-theme="dark"] .source-choice-card {
    background: rgba(255, 255, 255, 0.03);
    border-color: rgba(255, 255, 255, 0.1);
}
.source-choice-card.is-selected {
    border-color: var(--brand, #3b82f6) !important;
    background: rgba(59, 130, 246, 0.09) !important;
}
.source-choice-card.is-selected-request {
    border-color: var(--warning, #f59e0b) !important;
    background: rgba(245, 158, 11, 0.09) !important;
}
.source-choice-card input[type="radio"] {
    margin-top: 3px;
}

.shared-asset-badge-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 8px;
    background: rgba(220, 38, 38, 0.06);
    border: 1px solid rgba(220, 38, 38, 0.2);
    border-left: 4px solid #dc2626;
    margin-bottom: 16px;
}
[data-theme="dark"] .shared-asset-badge-card {
    background: rgba(220, 38, 38, 0.1);
    border-color: rgba(220, 38, 38, 0.3);
    border-left-color: #ef4444;
}
</style>

<div class="modal-backdrop" id="shared-trx-create" hidden>
    <div class="modal modal-lg" role="dialog" aria-modal="true" aria-labelledby="shared-trx-title">
        <div class="modal-head">
            <div class="flex items-center gap-2">
                <span class="stat-icon stat-icon-sm stat-icon-brand">
                    <i class="fa-solid fa-users" aria-hidden="true"></i>
                </span>
                <div>
                    <h2 class="font-semibold text-base m-0 leading-tight" id="shared-trx-title">Catat Transaksi Bersama</h2>
                    <p class="text-xs text-muted m-0 mt-0.5">{{ $book->name }}</p>
                </div>
            </div>
            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('shared.transactions.store', $book) }}" id="shared-trx-form">
            @csrf
            <input type="hidden" name="type" id="shared_tx_type_input" value="expense">
            <input type="hidden" name="income_mode" id="shared_tx_income_mode_input" value="personal">

            <div class="modal-body">
                {{-- ---------- Segmented Switcher (Pengeluaran vs Pemasukan) ---------- --}}
                <div class="field mb-3">
                    <label class="label font-semibold mb-1">Jenis Transaksi</label>
                    <div class="shared-tx-switcher">
                        <button type="button" class="shared-tx-tab active-expense" id="tab_expense">
                            <i class="fa-solid fa-arrow-trend-down"></i>
                            <span>Pengeluaran Kas</span>
                        </button>
                        <button type="button" class="shared-tx-tab" id="tab_income">
                            <i class="fa-solid fa-arrow-trend-up"></i>
                            <span>Pemasukan / Setor Kas</span>
                        </button>
                    </div>
                </div>

                {{-- ---------- PANEL PENGELUARAN ---------- --}}
                {{-- Pengeluaran hanya dari kas bersama, tidak perlu dropdown aset sama sekali --}}
                <div id="panel_expense" style="display: block;">
                    <div class="shared-asset-badge-card">
                        <div class="flex items-center gap-3">
                            <span class="stat-icon stat-icon-sm text-expense" style="background: rgba(220, 38, 38, 0.15);">
                                <i class="fa-solid fa-vault"></i>
                            </span>
                            <div>
                                <div class="text-xs text-muted font-medium">Sumber Dana Pengeluaran:</div>
                                <div class="font-bold text-sm">
                                    {{ $assets->first()?->name ?: 'Kas Bersama' }}
                                    <span class="text-xs font-normal text-muted">(Saldo: {{ \App\Support\Money::rupiah($assets->first()?->balance ?: ($totalSaldo ?? 0)) }})</span>
                                </div>
                            </div>
                        </div>
                        <span class="badge badge-neutral text-xs">Kas Bersama</span>
                        <input type="hidden" name="asset_id" id="expense_shared_asset_id" value="shared:{{ $assets->first()?->id }}">
                    </div>
                </div>

                {{-- ---------- PANEL PEMASUKAN ---------- --}}
                <div id="panel_income" style="display: none;">
                    <div class="field mb-3">
                        <label class="label font-semibold mb-1">Sumber Dana Pemasukan</label>
                        <div class="source-choice-grid">
                            {{-- Choice A: Aset Pribadi --}}
                            <div class="source-choice-card is-selected" id="choice_personal">
                                <input type="radio" name="_income_choice_radio" id="radio_choice_personal" value="personal" checked>
                                <div>
                                    <div class="font-semibold text-sm flex items-center gap-1.5">
                                        <i class="fa-solid fa-wallet text-brand"></i> Aset Pribadi Saya
                                    </div>
                                    <p class="text-xs text-muted mt-0.5 m-0">Setor dari dompet / rekening pribadi</p>
                                </div>
                            </div>

                            {{-- Choice B: Request Anggota --}}
                            <div class="source-choice-card" id="choice_request">
                                <input type="radio" name="_income_choice_radio" id="radio_choice_request" value="request">
                                <div>
                                    <div class="font-semibold text-sm flex items-center gap-1.5">
                                        <i class="fa-solid fa-hand-holding-dollar text-warning"></i> Minta ke Anggota
                                    </div>
                                    <p class="text-xs text-muted mt-0.5 m-0">Kirim permintaan saldo / tagihan iuran</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Sub-section A: Dropdown Aset Pribadi --}}
                    <div id="sub_personal_asset_wrapper" class="field mb-3" style="display: block;">
                        <label class="label" for="personal_asset_id">Pilih Aset Pribadi Anda (Sumber Setoran) <span class="text-expense">*</span></label>
                        <select id="personal_asset_id" name="asset_id" class="select font-medium" disabled>
                            @if (isset($personalAssets) && $personalAssets->isNotEmpty())
                                @foreach ($personalAssets as $pa)
                                    <option value="personal:{{ $pa->id }}">{{ $pa->name }} (Saldo: {{ \App\Support\Money::rupiah($pa->balance) }})</option>
                                @endforeach
                            @else
                                <option value="" disabled selected>Belum ada aset pribadi terdaftar</option>
                            @endif
                        </select>
                        <p class="text-xs text-muted mt-1 m-0">Saldo aset pribadi Anda akan terpotong dan masuk ke kas bersama ini.</p>
                    </div>

                    {{-- Sub-section B: Dropdown Anggota / Pengguna Target --}}
                    <div id="sub_target_member_wrapper" class="field mb-3" style="display: none;">
                        <label class="label" for="target_user_id">Pilih Anggota / Pengguna yang Dimintai Saldo <span class="text-expense">*</span></label>
                        <select id="target_user_id" name="target_user_id" class="select font-medium" disabled>
                            <option value="">-- Pilih Anggota / Pengguna --</option>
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
                        <p class="text-xs text-muted mt-1 m-0">
                            Permintaan saldo akan dikirim ke pengguna tersebut dan harus disetujui (Terima) terlebih dahulu sebelum saldonya masuk ke kas bersama.
                        </p>
                    </div>
                </div>

                {{-- ---------- Nominal & Tanggal ---------- --}}
                <div class="grid-2 mb-3">
                    <div class="field m-0">
                        <label class="label" for="shared_tx_amount">Nominal (Rp) <span class="text-expense">*</span></label>
                        <input type="number" id="shared_tx_amount" name="amount" class="input font-semibold" min="1" step="any" required placeholder="0">
                    </div>
                    <div class="field m-0" id="shared_tx_date_wrapper">
                        <label class="label" for="shared_tx_date">Tanggal</label>
                        <input type="date" id="shared_tx_date" name="date" class="input" value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                </div>

                {{-- ---------- Kategori (Hanya Pengeluaran atau Setoran Pribadi) ---------- --}}
                <div class="field mb-3" id="shared_tx_category_wrapper">
                    <label class="label" for="shared_tx_category">Kategori</label>
                    <select id="shared_tx_category" name="category_id" class="select">
                        <option value="">Pilih Kategori (opsional)</option>
                        @if (isset($categories))
                            @foreach ($categories as $c)
                                <option value="{{ $c->id }}" data-type="{{ $c->type }}">
                                    {{ $c->name }} ({{ $c->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }})
                                </option>
                            @endforeach
                        @elseif (isset($book->categories))
                            @foreach ($book->categories as $c)
                                <option value="{{ $c->id }}" data-type="{{ $c->type }}">
                                    {{ $c->name }} ({{ $c->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }})
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>

                {{-- ---------- Keterangan / Keperluan ---------- --}}
                <div class="field mb-0">
                    <label class="label" for="shared_tx_desc" id="shared_tx_desc_label">Keterangan / Keperluan</label>
                    <input type="text" id="shared_tx_desc" name="description" class="input" placeholder="Contoh: Belanja bahan makanan, Iuran kas bersama">
                </div>
            </div>

            <div class="modal-foot">
                <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary" id="shared_tx_submit_btn">
                    <i class="fa-solid fa-check" aria-hidden="true"></i> Simpan Pengeluaran
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
document.addEventListener('DOMContentLoaded', function () {
    const tabExpense = document.getElementById('tab_expense');
    const tabIncome = document.getElementById('tab_income');
    const panelExpense = document.getElementById('panel_expense');
    const panelIncome = document.getElementById('panel_income');
    const sharedExpenseAsset = document.getElementById('expense_shared_asset_id');

    const choicePersonal = document.getElementById('choice_personal');
    const choiceRequest = document.getElementById('choice_request');
    const radioPersonal = document.getElementById('radio_choice_personal');
    const radioRequest = document.getElementById('radio_choice_request');

    const subPersonalWrapper = document.getElementById('sub_personal_asset_wrapper');
    const subPersonalSelect = document.getElementById('personal_asset_id');
    const subTargetWrapper = document.getElementById('sub_target_member_wrapper');
    const subTargetSelect = document.getElementById('target_user_id');

    const dateWrapper = document.getElementById('shared_tx_date_wrapper');
    const dateInput = document.getElementById('shared_tx_date');
    const categoryWrapper = document.getElementById('shared_tx_category_wrapper');
    const descLabel = document.getElementById('shared_tx_desc_label');
    const descInput = document.getElementById('shared_tx_desc');
    const submitBtn = document.getElementById('shared_tx_submit_btn');

    const typeInput = document.getElementById('shared_tx_type_input');
    const incomeModeInput = document.getElementById('shared_tx_income_mode_input');

    function applyExpenseMode() {
        typeInput.value = 'expense';

        tabExpense.classList.add('active-expense');
        tabIncome.classList.remove('active-income');

        panelExpense.style.display = 'block';
        if (sharedExpenseAsset) sharedExpenseAsset.disabled = false;

        panelIncome.style.display = 'none';

        if (subPersonalSelect) {
            subPersonalSelect.disabled = true;
            subPersonalSelect.required = false;
        }
        if (subTargetSelect) {
            subTargetSelect.disabled = true;
            subTargetSelect.required = false;
        }

        dateWrapper.style.display = 'block';
        dateInput.required = true;
        categoryWrapper.style.display = 'block';

        descLabel.textContent = 'Keterangan Pengeluaran';
        descInput.placeholder = 'Contoh: Belanja bahan makanan, sewa tempat';

        submitBtn.className = 'btn btn-primary';
        submitBtn.style.background = '#dc2626';
        submitBtn.style.borderColor = '#dc2626';
        submitBtn.innerHTML = '<i class="fa-solid fa-check" aria-hidden="true"></i> Simpan Pengeluaran';
    }

    function applyIncomeMode() {
        typeInput.value = 'income';

        tabIncome.classList.add('active-income');
        tabExpense.classList.remove('active-expense');

        panelExpense.style.display = 'none';
        if (sharedExpenseAsset) sharedExpenseAsset.disabled = true;

        panelIncome.style.display = 'block';

        // Apply current income sub-mode
        if (incomeModeInput.value === 'request') {
            applyIncomeRequestSubMode();
        } else {
            applyIncomePersonalSubMode();
        }
    }

    function applyIncomePersonalSubMode() {
        incomeModeInput.value = 'personal';
        radioPersonal.checked = true;
        radioRequest.checked = false;

        choicePersonal.classList.add('is-selected');
        choicePersonal.classList.remove('is-selected-request');
        choiceRequest.classList.remove('is-selected', 'is-selected-request');

        subPersonalWrapper.style.display = 'block';
        if (subPersonalSelect) {
            subPersonalSelect.disabled = false;
            subPersonalSelect.required = true;
        }

        subTargetWrapper.style.display = 'none';
        if (subTargetSelect) {
            subTargetSelect.disabled = true;
            subTargetSelect.required = false;
        }

        dateWrapper.style.display = 'block';
        dateInput.required = true;
        categoryWrapper.style.display = 'block';

        descLabel.textContent = 'Keterangan Setoran';
        descInput.placeholder = 'Contoh: Iuran kas bulan ini, modal awal';

        submitBtn.className = 'btn btn-primary';
        submitBtn.style.background = '#059669';
        submitBtn.style.borderColor = '#059669';
        submitBtn.innerHTML = '<i class="fa-solid fa-arrow-down-to-bracket" aria-hidden="true"></i> Setor ke Kas Bersama';
    }

    function applyIncomeRequestSubMode() {
        incomeModeInput.value = 'request';
        radioRequest.checked = true;
        radioPersonal.checked = false;

        choiceRequest.classList.add('is-selected-request');
        choiceRequest.classList.remove('is-selected');
        choicePersonal.classList.remove('is-selected', 'is-selected-request');

        subPersonalWrapper.style.display = 'none';
        if (subPersonalSelect) {
            subPersonalSelect.disabled = true;
            subPersonalSelect.required = false;
        }

        subTargetWrapper.style.display = 'block';
        if (subTargetSelect) {
            subTargetSelect.disabled = false;
            subTargetSelect.required = true;
        }

        dateWrapper.style.display = 'none';
        dateInput.required = false;
        categoryWrapper.style.display = 'none';

        descLabel.textContent = 'Catatan / Keperluan Permintaan';
        descInput.placeholder = 'Contoh: Iuran makan siang bersama, tagihan patungan';

        submitBtn.className = 'btn btn-primary';
        submitBtn.style.background = 'var(--brand, #3b82f6)';
        submitBtn.style.borderColor = 'var(--brand, #3b82f6)';
        submitBtn.innerHTML = '<i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Kirim Permintaan Saldo';
    }

    if (tabExpense) tabExpense.addEventListener('click', applyExpenseMode);
    if (tabIncome) tabIncome.addEventListener('click', applyIncomeMode);

    if (choicePersonal) choicePersonal.addEventListener('click', applyIncomePersonalSubMode);
    if (choiceRequest) choiceRequest.addEventListener('click', applyIncomeRequestSubMode);

    // Reset to expense mode on open
    document.querySelectorAll('[data-open-modal="shared-trx-create"]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            applyExpenseMode();
        });
    });

    // Default init
    applyExpenseMode();
});
</script>
@endpush
