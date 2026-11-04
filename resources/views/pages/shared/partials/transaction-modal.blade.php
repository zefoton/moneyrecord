<div class="modal-backdrop" id="shared-trx-create" hidden>
    <div class="modal modal-lg" role="dialog" aria-modal="true" aria-labelledby="shared-trx-title">
        <div class="modal-head">
            <div class="flex items-center gap-2">
                <div class="avatar avatar-sm bg-brand-light text-brand">
                    <i class="fa-solid fa-book-open"></i>
                </div>
                <div>
                    <h2 class="font-semibold text-base leading-tight" id="shared-trx-title">Catat Transaksi Bersama</h2>
                    <p class="text-xs text-muted leading-tight mt-0.5">{{ $book->name }}</p>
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
                {{-- ---------- 1. Tipe Transaksi: Segmented Control ---------- --}}
                <div class="mb-4">
                    <label class="label font-semibold mb-1.5">Jenis Transaksi</label>
                    <div class="grid grid-cols-2 gap-2 p-1 bg-surface-muted rounded-xl border border-border">
                        <button type="button" id="btn_type_expense"
                                class="flex items-center justify-center gap-2 py-2.5 px-4 rounded-lg font-semibold text-sm transition-all"
                                style="background: var(--expense-color, #ef4444); color: #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.1);"
                                onclick="setSharedTxType('expense')">
                            <i class="fa-solid fa-arrow-trend-down"></i>
                            <span>Pengeluaran Kas</span>
                        </button>
                        <button type="button" id="btn_type_income"
                                class="flex items-center justify-center gap-2 py-2.5 px-4 rounded-lg font-medium text-sm text-muted hover:text-foreground transition-all"
                                style="background: transparent;"
                                onclick="setSharedTxType('income')">
                            <i class="fa-solid fa-arrow-trend-up"></i>
                            <span>Pemasukan / Setor Kas</span>
                        </button>
                    </div>
                </div>

                {{-- ---------- Info Kas Bersama (Hanya muncul saat PENGELUARAN) ---------- --}}
                {{-- Pengeluaran kas sudah pasti dari kas bersama itu, jadi tidak perlu dropdown aset sama sekali --}}
                <div id="expense_banner_wrapper" class="mb-4 p-3 rounded-lg border border-border flex items-center justify-between gap-3"
                     style="background: rgba(239, 68, 68, 0.05); border-left: 4px solid var(--expense-color, #ef4444);">
                    <div class="flex items-center gap-3">
                        <div class="avatar avatar-sm" style="background: rgba(239, 68, 68, 0.15); color: var(--expense-color, #ef4444); width: 36px; height: 36px; border-radius: 999px; display: flex; align-items: center; justify-content: center;">
                            <i class="fa-solid fa-vault"></i>
                        </div>
                        <div>
                            <div class="text-xs text-muted font-medium">Sumber Dana Pengeluaran</div>
                            <div class="font-bold text-sm">
                                {{ $assets->first()?->name ?: 'Kas Bersama' }}
                                <span class="text-xs font-normal text-muted">(Saldo: {{ \App\Support\Money::rupiah($assets->first()?->balance ?: ($totalSaldo ?? 0)) }})</span>
                            </div>
                        </div>
                    </div>
                    <span class="badge badge-neutral text-xs">Kas Buku</span>
                    <input type="hidden" name="asset_id" id="shared_expense_asset_id" value="shared:{{ $assets->first()?->id }}">
                </div>

                {{-- ---------- Mode Pemasukan: Hanya muncul saat PEMASUKAN ---------- --}}
                <div id="income_mode_section" class="mb-4" style="display: none;">
                    <label class="label font-semibold mb-1.5">Sumber Dana Pemasukan ke Kas Bersama</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        {{-- Opsi A: Aset Pribadi Sendiri --}}
                        <div id="card_income_personal"
                             class="p-3 rounded-xl border cursor-pointer transition-all flex items-start gap-3"
                             style="border: 2px solid var(--brand-color, #3b82f6); background: rgba(59, 130, 246, 0.05);"
                             onclick="setIncomeMode('personal')">
                            <input type="radio" name="_income_mode_radio" value="personal" checked class="mt-1">
                            <div>
                                <div class="font-semibold text-sm flex items-center gap-1.5">
                                    <i class="fa-solid fa-wallet text-brand"></i> Aset Pribadi Saya
                                </div>
                                <p class="text-xs text-muted mt-0.5">Setor langsung dari rekening / dompet pribadi Anda</p>
                            </div>
                        </div>

                        {{-- Opsi B: Minta Saldo ke Anggota Lain --}}
                        <div id="card_income_request"
                             class="p-3 rounded-xl border border-border cursor-pointer transition-all flex items-start gap-3 hover:bg-surface-muted"
                             style="border: 1px solid var(--border-color, #e2e8f0); background: transparent;"
                             onclick="setIncomeMode('request')">
                            <input type="radio" name="_income_mode_radio" value="request" class="mt-1">
                            <div>
                                <div class="font-semibold text-sm flex items-center gap-1.5">
                                    <i class="fa-solid fa-hand-holding-dollar text-warning"></i> Minta ke Anggota
                                </div>
                                <p class="text-xs text-muted mt-0.5">Request iuran kas ke anggota lain (perlu disetujui)</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ---------- Dropdown Aset Pribadi (Muncul hanya jika Pemasukan -> Aset Pribadi) ---------- --}}
                <div id="personal_asset_wrapper" class="field mb-3" style="display: none;">
                    <label class="label" for="personal_asset_id">Pilih Aset Pribadi Anda (Sumber Dana) <span class="text-expense">*</span></label>
                    <select id="personal_asset_id" name="asset_id" class="select" disabled>
                        @if (isset($personalAssets) && $personalAssets->isNotEmpty())
                            @foreach ($personalAssets as $pa)
                                <option value="personal:{{ $pa->id }}">{{ $pa->name }} (Saldo: {{ \App\Support\Money::rupiah($pa->balance) }})</option>
                            @endforeach
                        @else
                            <option value="" disabled selected>Belum ada aset pribadi terdaftar</option>
                        @endif
                    </select>
                    <p class="text-xs text-muted mt-1">Saldo aset pribadi Anda akan berkurang dan otomatis masuk ke saldo kas bersama ini.</p>
                </div>

                {{-- ---------- Dropdown Target Anggota (Muncul hanya jika Pemasukan -> Request) ---------- --}}
                <div id="target_member_wrapper" class="field mb-3" style="display: none;">
                    <label class="label" for="target_user_id">Pilih Anggota yang Dimintai Saldo <span class="text-expense">*</span></label>
                    <select id="target_user_id" name="target_user_id" class="select" disabled>
                        <option value="">-- Pilih Anggota --</option>
                        @if (isset($otherMembers) && $otherMembers->isNotEmpty())
                            @foreach ($otherMembers as $mem)
                                <option value="{{ $mem->id }}">{{ $mem->nama_lengkap ?: $mem->username }} (@{{ $mem->username }})</option>
                            @endforeach
                        @else
                            <option value="" disabled>Belum ada anggota lain dalam buku ini</option>
                        @endif
                    </select>
                    <p class="text-xs text-muted mt-1">Permintaan saldo akan dikirim ke anggota tersebut. Saldo baru masuk setelah anggota mengonfirmasi.</p>
                </div>

                {{-- ---------- Nominal & Tanggal ---------- --}}
                <div class="grid-2 mb-3">
                    <div class="field m-0">
                        <label class="label" for="shared_tx_amount">Nominal (Rp) <span class="text-expense">*</span></label>
                        <input type="number" id="shared_tx_amount" name="amount" class="input font-semibold" min="1" step="any" required placeholder="0">
                    </div>
                    <div class="field m-0" id="date_field_wrapper">
                        <label class="label" for="shared_tx_date">Tanggal</label>
                        <input type="date" id="shared_tx_date" name="date" class="input" value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                </div>

                {{-- ---------- Kategori (Hanya Pengeluaran atau Setoran Pribadi) ---------- --}}
                <div class="field mb-3" id="category_field_wrapper">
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
                <div class="field">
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

<script>
let currentSharedTxType = 'expense';
let currentIncomeMode = 'personal';

function setSharedTxType(type) {
    currentSharedTxType = type;
    document.getElementById('shared_tx_type_input').value = type;

    const btnExpense = document.getElementById('btn_type_expense');
    const btnIncome = document.getElementById('btn_type_income');
    const expenseBanner = document.getElementById('expense_banner_wrapper');
    const sharedExpenseAsset = document.getElementById('shared_expense_asset_id');
    const incomeModeSection = document.getElementById('income_mode_section');
    const personalAssetWrapper = document.getElementById('personal_asset_wrapper');
    const personalAssetSelect = document.getElementById('personal_asset_id');
    const targetMemberWrapper = document.getElementById('target_member_wrapper');
    const targetUserSelect = document.getElementById('target_user_id');
    const dateFieldWrapper = document.getElementById('date_field_wrapper');
    const categoryWrapper = document.getElementById('category_field_wrapper');
    const submitBtn = document.getElementById('shared_tx_submit_btn');
    const descLabel = document.getElementById('shared_tx_desc_label');
    const descInput = document.getElementById('shared_tx_desc');

    if (type === 'expense') {
        // Tab styling
        btnExpense.style.background = 'var(--expense-color, #ef4444)';
        btnExpense.style.color = '#fff';
        btnExpense.style.boxShadow = '0 1px 3px rgba(0,0,0,0.1)';
        btnExpense.className = 'flex items-center justify-center gap-2 py-2.5 px-4 rounded-lg font-semibold text-sm transition-all';

        btnIncome.style.background = 'transparent';
        btnIncome.style.color = 'var(--muted, #64748b)';
        btnIncome.style.boxShadow = 'none';
        btnIncome.className = 'flex items-center justify-center gap-2 py-2.5 px-4 rounded-lg font-medium text-sm text-muted hover:text-foreground transition-all';

        // Expense view
        expenseBanner.style.display = 'flex';
        sharedExpenseAsset.disabled = false;

        incomeModeSection.style.display = 'none';
        personalAssetWrapper.style.display = 'none';
        personalAssetSelect.disabled = true;
        personalAssetSelect.required = false;

        targetMemberWrapper.style.display = 'none';
        targetUserSelect.disabled = true;
        targetUserSelect.required = false;

        dateFieldWrapper.style.display = 'block';
        categoryWrapper.style.display = 'block';

        descLabel.textContent = 'Keterangan Pengeluaran';
        descInput.placeholder = 'Contoh: Belanja bahan makanan, sewa tempat';

        submitBtn.className = 'btn btn-primary';
        submitBtn.style.background = 'var(--expense-color, #ef4444)';
        submitBtn.style.borderColor = 'var(--expense-color, #ef4444)';
        submitBtn.innerHTML = '<i class="fa-solid fa-check" aria-hidden="true"></i> Simpan Pengeluaran Kas';
    } else {
        // Income Tab styling
        btnIncome.style.background = 'var(--income-color, #10b981)';
        btnIncome.style.color = '#fff';
        btnIncome.style.boxShadow = '0 1px 3px rgba(0,0,0,0.1)';
        btnIncome.className = 'flex items-center justify-center gap-2 py-2.5 px-4 rounded-lg font-semibold text-sm transition-all';

        btnExpense.style.background = 'transparent';
        btnExpense.style.color = 'var(--muted, #64748b)';
        btnExpense.style.boxShadow = 'none';
        btnExpense.className = 'flex items-center justify-center gap-2 py-2.5 px-4 rounded-lg font-medium text-sm text-muted hover:text-foreground transition-all';

        // Expense banner hidden
        expenseBanner.style.display = 'none';
        sharedExpenseAsset.disabled = true;

        incomeModeSection.style.display = 'block';
        setIncomeMode(currentIncomeMode);
    }
}

function setIncomeMode(mode) {
    currentIncomeMode = mode;
    document.getElementById('shared_tx_income_mode_input').value = mode;

    const cardPersonal = document.getElementById('card_income_personal');
    const cardRequest = document.getElementById('card_income_request');
    const personalAssetWrapper = document.getElementById('personal_asset_wrapper');
    const personalAssetSelect = document.getElementById('personal_asset_id');
    const targetMemberWrapper = document.getElementById('target_member_wrapper');
    const targetUserSelect = document.getElementById('target_user_id');
    const dateFieldWrapper = document.getElementById('date_field_wrapper');
    const categoryWrapper = document.getElementById('category_field_wrapper');
    const submitBtn = document.getElementById('shared_tx_submit_btn');
    const descLabel = document.getElementById('shared_tx_desc_label');
    const descInput = document.getElementById('shared_tx_desc');

    const radioPersonal = cardPersonal.querySelector('input[type="radio"]');
    const radioRequest = cardRequest.querySelector('input[type="radio"]');

    if (mode === 'personal') {
        radioPersonal.checked = true;
        radioRequest.checked = false;

        cardPersonal.style.border = '2px solid var(--brand-color, #3b82f6)';
        cardPersonal.style.background = 'rgba(59, 130, 246, 0.05)';

        cardRequest.style.border = '1px solid var(--border-color, #e2e8f0)';
        cardRequest.style.background = 'transparent';

        personalAssetWrapper.style.display = 'block';
        personalAssetSelect.disabled = false;
        personalAssetSelect.required = true;

        targetMemberWrapper.style.display = 'none';
        targetUserSelect.disabled = true;
        targetUserSelect.required = false;

        dateFieldWrapper.style.display = 'block';
        categoryWrapper.style.display = 'block';

        descLabel.textContent = 'Keterangan Setoran';
        descInput.placeholder = 'Contoh: Iuran kas bulan ini, modal awal';

        submitBtn.className = 'btn btn-primary';
        submitBtn.style.background = 'var(--income-color, #10b981)';
        submitBtn.style.borderColor = 'var(--income-color, #10b981)';
        submitBtn.innerHTML = '<i class="fa-solid fa-arrow-down-to-bracket" aria-hidden="true"></i> Setor ke Kas Bersama';
    } else {
        radioPersonal.checked = false;
        radioRequest.checked = true;

        cardRequest.style.border = '2px solid var(--warning-color, #f59e0b)';
        cardRequest.style.background = 'rgba(245, 158, 11, 0.05)';

        cardPersonal.style.border = '1px solid var(--border-color, #e2e8f0)';
        cardPersonal.style.background = 'transparent';

        personalAssetWrapper.style.display = 'none';
        personalAssetSelect.disabled = true;
        personalAssetSelect.required = false;

        targetMemberWrapper.style.display = 'block';
        targetUserSelect.disabled = false;
        targetUserSelect.required = true;

        dateFieldWrapper.style.display = 'none';
        categoryWrapper.style.display = 'none';

        descLabel.textContent = 'Catatan / Keperluan Permintaan';
        descInput.placeholder = 'Contoh: Iuran makan bersama, tagihan patungan';

        submitBtn.className = 'btn btn-primary';
        submitBtn.style.background = 'var(--brand-color, #3b82f6)';
        submitBtn.style.borderColor = 'var(--brand-color, #3b82f6)';
        submitBtn.innerHTML = '<i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Kirim Permintaan Saldo';
    }
}
</script>
