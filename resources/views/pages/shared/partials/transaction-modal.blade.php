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
                {{-- Jenis Transaksi --}}
                <div class="field mb-3">
                    <label class="label" for="shared_tx_type">Jenis Transaksi</label>
                    <select id="shared_tx_type" name="type" class="select" required onchange="handleSharedTxTypeChange(this.value)">
                        <option value="expense" selected>Pengeluaran (Uang Keluar dari Kas Bersama)</option>
                        <option value="income">Pemasukan / Setor Kas (Uang Masuk ke Kas Bersama)</option>
                    </select>
                </div>

                {{-- Mode Pemasukan: Hanya muncul jika Jenis = Pemasukan --}}
                <div id="income_mode_wrapper" class="field mb-3" style="display: none; background: rgba(59, 130, 246, 0.05); padding: 12px; border-radius: 8px; border: 1px solid rgba(59, 130, 246, 0.2);">
                    <label class="label font-semibold mb-2">Sumber Pemasukan:</label>
                    <div class="flex items-center gap-4 flex-wrap">
                        <label class="flex items-center gap-2 cursor-pointer text-sm font-medium">
                            <input type="radio" name="income_mode" value="personal" checked onchange="handleIncomeModeChange(this.value)">
                            <span>Setor dari Aset Pribadi Saya</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer text-sm font-medium">
                            <input type="radio" name="income_mode" value="request" onchange="handleIncomeModeChange(this.value)">
                            <span>Minta Saldo ke Anggota Lain</span>
                        </label>
                    </div>
                </div>

                {{-- Field Anggota Target: Hanya muncul jika Pemasukan & Mode = Request --}}
                <div id="target_member_wrapper" class="field mb-3" style="display: none;">
                    <label class="label" for="target_user_id">Pilih Anggota yang Dimintai Saldo <span class="text-expense">*</span></label>
                    <select id="target_user_id" name="target_user_id" class="select">
                        <option value="">-- Pilih Anggota --</option>
                        @if (isset($otherMembers) && $otherMembers->isNotEmpty())
                            @foreach ($otherMembers as $mem)
                                <option value="{{ $mem->id }}">{{ $mem->nama_lengkap ?: $mem->username }} (@{{ $mem->username }})</option>
                            @endforeach
                        @else
                            <option value="" disabled>Belum ada anggota lain dalam buku ini</option>
                        @endif
                    </select>
                    <p class="text-xs text-muted mt-1">Permintaan saldo akan dikirim ke anggota tersebut dan harus disetujui olehnya.</p>
                </div>

                {{-- Field Aset Kas Bersama: Digunakan untuk Pengeluaran --}}
                <div id="expense_asset_wrapper" class="field mb-3">
                    <label class="label" for="expense_asset_id">Kas Bersama yang Digunakan <span class="text-expense">*</span></label>
                    <select id="expense_asset_id" name="asset_id" class="select">
                        @if (isset($assets) && $assets->isNotEmpty())
                            @foreach ($assets as $a)
                                <option value="shared:{{ $a->id }}">{{ $a->name }} (Saldo Kas: {{ \App\Support\Money::rupiah($a->balance) }})</option>
                            @endforeach
                        @else
                            <option value="shared:default">Kas Bersama (Rp 0)</option>
                        @endif
                    </select>
                    <p class="text-xs text-muted mt-1">Pengeluaran ini memotong saldo kas bersama (tidak memotong aset pribadi Anda).</p>
                </div>

                {{-- Field Aset Pribadi: Digunakan untuk Pemasukan Sendiri --}}
                <div id="personal_asset_wrapper" class="field mb-3" style="display: none;">
                    <label class="label" for="personal_asset_id">Pilih Aset Pribadi Anda (Sumber Dana) <span class="text-expense">*</span></label>
                    <select id="personal_asset_id" name="asset_id" class="select" disabled>
                        @if (isset($personalAssets) && $personalAssets->isNotEmpty())
                            @foreach ($personalAssets as $pa)
                                <option value="personal:{{ $pa->id }}">{{ $pa->name }} (Saldo: {{ \App\Support\Money::rupiah($pa->balance) }})</option>
                            @endforeach
                        @else
                            <option value="" disabled selected>Belum ada aset pribadi</option>
                        @endif
                    </select>
                    <p class="text-xs text-muted mt-1">Saldo aset pribadi Anda akan terpotong dan otomatis dicatat sebagai pengeluaran pribadi Anda.</p>
                </div>

                <div class="grid-2 mb-3">
                    <div class="field m-0">
                        <label class="label" for="shared_tx_amount">Nominal (Rp) <span class="text-expense">*</span></label>
                        <input type="number" id="shared_tx_amount" name="amount" class="input" min="1" step="any" required placeholder="0">
                    </div>
                    <div class="field m-0" id="date_field_wrapper">
                        <label class="label" for="shared_tx_date">Tanggal</label>
                        <input type="date" id="shared_tx_date" name="date" class="input" value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                </div>

                <div class="field mb-3" id="category_field_wrapper">
                    <label class="label" for="shared_tx_category">Kategori</label>
                    <select id="shared_tx_category" name="category_id" class="select">
                        <option value="">Pilih Kategori (opsional)</option>
                        @if (isset($categories))
                            @foreach ($categories as $c)
                                <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }})</option>
                            @endforeach
                        @elseif (isset($book->categories))
                            @foreach ($book->categories as $c)
                                <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }})</option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <div class="field">
                    <label class="label" for="shared_tx_desc">Keterangan / Keperluan</label>
                    <input type="text" id="shared_tx_desc" name="description" class="input" placeholder="Contoh: Belanja bahan makanan, Iuran kas bersama">
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary" id="shared_tx_submit_btn">
                    <i class="fa-solid fa-check" aria-hidden="true"></i> Simpan Transaksi
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function handleSharedTxTypeChange(type) {
    const incomeModeWrapper = document.getElementById('income_mode_wrapper');
    const targetMemberWrapper = document.getElementById('target_member_wrapper');
    const expenseAssetWrapper = document.getElementById('expense_asset_wrapper');
    const expenseAssetSelect = document.getElementById('expense_asset_id');
    const personalAssetWrapper = document.getElementById('personal_asset_wrapper');
    const personalAssetSelect = document.getElementById('personal_asset_id');
    const targetUserSelect = document.getElementById('target_user_id');
    const categoryWrapper = document.getElementById('category_field_wrapper');
    const submitBtn = document.getElementById('shared_tx_submit_btn');

    if (type === 'expense') {
        incomeModeWrapper.style.display = 'none';
        targetMemberWrapper.style.display = 'none';
        if (targetUserSelect) targetUserSelect.required = false;

        expenseAssetWrapper.style.display = 'block';
        expenseAssetSelect.disabled = false;
        expenseAssetSelect.required = true;

        personalAssetWrapper.style.display = 'none';
        personalAssetSelect.disabled = true;
        personalAssetSelect.required = false;

        categoryWrapper.style.display = 'block';
        submitBtn.innerHTML = '<i class="fa-solid fa-check" aria-hidden="true"></i> Simpan Pengeluaran';
    } else {
        // Income
        incomeModeWrapper.style.display = 'block';
        const checkedMode = document.querySelector('input[name="income_mode"]:checked')?.value || 'personal';
        handleIncomeModeChange(checkedMode);
    }
}

function handleIncomeModeChange(mode) {
    const targetMemberWrapper = document.getElementById('target_member_wrapper');
    const expenseAssetWrapper = document.getElementById('expense_asset_wrapper');
    const expenseAssetSelect = document.getElementById('expense_asset_id');
    const personalAssetWrapper = document.getElementById('personal_asset_wrapper');
    const personalAssetSelect = document.getElementById('personal_asset_id');
    const targetUserSelect = document.getElementById('target_user_id');
    const categoryWrapper = document.getElementById('category_field_wrapper');
    const submitBtn = document.getElementById('shared_tx_submit_btn');

    if (mode === 'request') {
        targetMemberWrapper.style.display = 'block';
        if (targetUserSelect) targetUserSelect.required = true;

        expenseAssetWrapper.style.display = 'none';
        expenseAssetSelect.disabled = true;
        expenseAssetSelect.required = false;

        personalAssetWrapper.style.display = 'none';
        personalAssetSelect.disabled = true;
        personalAssetSelect.required = false;

        categoryWrapper.style.display = 'none';
        submitBtn.innerHTML = '<i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Kirim Permintaan Saldo';
    } else {
        // Personal topup
        targetMemberWrapper.style.display = 'none';
        if (targetUserSelect) targetUserSelect.required = false;

        expenseAssetWrapper.style.display = 'none';
        expenseAssetSelect.disabled = true;
        expenseAssetSelect.required = false;

        personalAssetWrapper.style.display = 'block';
        personalAssetSelect.disabled = false;
        personalAssetSelect.required = true;

        categoryWrapper.style.display = 'block';
        submitBtn.innerHTML = '<i class="fa-solid fa-arrow-down-to-bracket" aria-hidden="true"></i> Setor ke Kas Bersama';
    }
}
</script>
