{{-- ---------- Banner Permintaan Saldo Masuk & Keluar ---------- --}}
@if (isset($incomingFundRequests) && $incomingFundRequests->isNotEmpty())
    <div class="card card-pad mb-4" style="border-left: 4px solid var(--warning, #f59e0b); background: rgba(245, 158, 11, 0.04);">
        <div class="flex items-center justify-between mb-3">
            <h3 class="font-bold flex items-center gap-2 text-warning m-0 text-sm">
                <i class="fa-solid fa-bell" aria-hidden="true"></i> Permintaan Saldo Masuk ({{ $incomingFundRequests->count() }})
            </h3>
            <span class="badge badge-warning">Menunggu Konfirmasi Anda</span>
        </div>
        <p class="text-xs text-muted mb-3 m-0">
            Anggota berikut meminta Anda menyetorkan saldo/iuran ke kas bersama ini. Klik <strong>Terima</strong> untuk memilih aset pribadi Anda yang akan dikurangi.
        </p>

        <div class="flex flex-col gap-2 mt-2">
            @foreach ($incomingFundRequests as $req)
                <div class="card card-pad flex items-center justify-between gap-3 flex-wrap" style="background: var(--surface, #fff);">
                    <div class="flex items-center gap-3">
                        <span class="stat-icon stat-icon-sm text-warning" style="background: rgba(245, 158, 11, 0.15);">
                            <i class="fa-solid fa-hand-holding-dollar"></i>
                        </span>
                        <div>
                            <div class="font-semibold text-sm">
                                {{ $req->requester?->nama_lengkap ?: $req->requester?->username ?: 'Anggota' }}
                                <span class="text-xs text-muted font-normal">(@{{ $req->requester?->username }})</span>
                            </div>
                            <div class="text-xs text-muted mt-0.5">
                                Meminta Iuran: <strong class="text-brand font-bold">{{ \App\Support\Money::rupiah($req->amount) }}</strong>
                                @if ($req->description)
                                    &bull; <em>"{{ $req->description }}"</em>
                                @endif
                                &bull; <span title="{{ $req->created_at }}">{{ $req->created_at->diffForHumans() }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" class="btn btn-primary btn-sm btn-accept-fund-req"
                                data-req-id="{{ $req->id }}"
                                data-req-name="{{ $req->requester?->nama_lengkap ?: $req->requester?->username ?: 'Anggota' }}"
                                data-req-amount-formatted="{{ \App\Support\Money::rupiah($req->amount) }}"
                                data-req-amount="{{ (float) $req->amount }}"
                                data-req-desc="{{ $req->description ?? '' }}">
                            <i class="fa-solid fa-check" aria-hidden="true"></i> Terima
                        </button>

                        <form method="POST" action="{{ route('shared.fund-requests.reject', [$book, $req]) }}" onsubmit="return confirm('Apakah Anda yakin ingin menolak permintaan saldo ini?');">
                            @csrf
                            <button type="submit" class="btn btn-ghost btn-sm text-expense">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i> Tolak
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif

@if (isset($outgoingFundRequests) && $outgoingFundRequests->isNotEmpty())
    <div class="card card-pad mb-4" style="border-left: 4px solid var(--brand, #3b82f6); background: rgba(59, 130, 246, 0.04);">
        <div class="flex items-center justify-between mb-2">
            <h4 class="font-semibold text-sm flex items-center gap-2 text-brand m-0">
                <i class="fa-solid fa-clock-rotate-left"></i> Permintaan Saldo Terkirim ({{ $outgoingFundRequests->count() }})
            </h4>
        </div>
        <div class="flex flex-col gap-2">
            @foreach ($outgoingFundRequests as $outReq)
                <div class="flex items-center justify-between gap-3 text-xs py-1 flex-wrap">
                    <div>
                        Menunggu persetujuan dari <strong>{{ $outReq->targetUser?->nama_lengkap ?: $outReq->targetUser?->username }}</strong> sebesar <strong class="text-brand">{{ \App\Support\Money::rupiah($outReq->amount) }}</strong>
                        @if ($outReq->description)
                            &bull; <em>"{{ $outReq->description }}"</em>
                        @endif
                        &bull; <span class="text-muted">{{ $outReq->created_at->diffForHumans() }}</span>
                    </div>
                    <form method="POST" action="{{ route('shared.fund-requests.cancel', [$book, $outReq]) }}" onsubmit="return confirm('Batalkan permintaan saldo ini?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-ghost btn-xs text-muted hover:text-expense">
                            <i class="fa-solid fa-trash-can"></i> Batalkan
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
@endif

{{-- ---------- Modal Terima Permintaan Saldo (Root Level) ---------- --}}
<div class="modal-backdrop" id="modal-accept-fund-request" hidden>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-accept-fund-req-title">
        <div class="modal-head">
            <div class="flex items-center gap-2">
                <span class="stat-icon stat-icon-sm stat-icon-brand">
                    <i class="fa-solid fa-hand-holding-dollar" aria-hidden="true"></i>
                </span>
                <div>
                    <h2 class="font-semibold text-base m-0 leading-tight" id="modal-accept-fund-req-title">Terima Permintaan Saldo</h2>
                    <p class="text-xs text-muted m-0 mt-0.5">Pilih aset pribadi untuk pembayaran</p>
                </div>
            </div>
            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        <form method="POST" action="" id="form-accept-fund-request">
            @csrf
            <div class="modal-body">
                {{-- Detail Permintaan Box --}}
                <div class="p-3 rounded-lg border border-border mb-3" style="background: rgba(59, 130, 246, 0.06); border: 1px solid rgba(59, 130, 246, 0.2);">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <span class="text-xs text-muted">Peminta Dana:</span>
                        <strong id="accept_modal_requester_name" class="text-sm font-semibold text-foreground">-</strong>
                    </div>
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <span class="text-xs text-muted">Nominal Iuran:</span>
                        <strong id="accept_modal_amount_formatted" class="text-base font-bold text-brand">-</strong>
                    </div>
                    <div id="accept_modal_desc_wrapper" class="text-xs text-muted pt-1 border-t border-border mt-1" style="display: none;">
                        <span>Keperluan: </span><em id="accept_modal_desc" class="text-foreground font-medium">-</em>
                    </div>
                </div>

                {{-- Pilih Aset Pribadi --}}
                <div class="field mb-3">
                    <label class="label font-semibold" for="accept_personal_asset_id">
                        Pilih Aset Pribadi Anda (Yang Mau Dikurangi) <span class="text-expense">*</span>
                    </label>
                    <select id="accept_personal_asset_id" name="asset_id" class="select font-medium" required>
                        @if (isset($personalAssets) && $personalAssets->isNotEmpty())
                            @foreach ($personalAssets as $pa)
                                <option value="personal:{{ $pa->id }}" data-balance="{{ (float) $pa->balance }}">
                                    {{ $pa->name }} (Saldo: {{ \App\Support\Money::rupiah($pa->balance) }})
                                </option>
                            @endforeach
                        @else
                            <option value="" disabled selected>Belum ada aset pribadi terdaftar</option>
                        @endif
                    </select>
                    <div id="accept_asset_warning" class="text-xs text-expense mt-1 font-medium" style="display: none;">
                        <i class="fa-solid fa-triangle-exclamation"></i> Saldo aset ini tidak mencukupi untuk nominal permintaan.
                    </div>
                    <p class="text-xs text-muted mt-1 m-0 leading-relaxed">
                        Saldo aset pribadi yang Anda pilih akan langsung berkurang dan otomatis masuk ke saldo <strong>Kas Bersama ({{ $book->name }})</strong>.
                    </p>
                </div>
            </div>

            <div class="modal-foot">
                <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary" id="btn_submit_accept_fund">
                    <i class="fa-solid fa-check" aria-hidden="true"></i> Konfirmasi & Bayar
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
document.addEventListener('DOMContentLoaded', function() {
    let acceptCurrentReqAmount = 0;
    const form = document.getElementById('form-accept-fund-request');
    const select = document.getElementById('accept_personal_asset_id');
    const warning = document.getElementById('accept_asset_warning');
    const submitBtn = document.getElementById('btn_submit_accept_fund');
    const modalEl = document.getElementById('modal-accept-fund-request');

    function checkAcceptAssetBalance() {
        if (!select || select.options.length === 0) return;
        const selectedOption = select.options[select.selectedIndex];
        if (!selectedOption) return;

        const balance = parseFloat(selectedOption.getAttribute('data-balance') || '0');
        if (balance < acceptCurrentReqAmount) {
            warning.style.display = 'block';
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.5';
            submitBtn.style.cursor = 'not-allowed';
        } else {
            warning.style.display = 'none';
            submitBtn.disabled = false;
            submitBtn.style.opacity = '1';
            submitBtn.style.cursor = 'pointer';
        }
    }

    if (select) {
        select.addEventListener('change', checkAcceptAssetBalance);
    }

    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-accept-fund-req');
        if (!btn) return;

        const reqId = btn.getAttribute('data-req-id');
        const reqName = btn.getAttribute('data-req-name');
        const reqAmountFormatted = btn.getAttribute('data-req-amount-formatted');
        const reqAmount = parseFloat(btn.getAttribute('data-req-amount') || '0');
        const reqDesc = btn.getAttribute('data-req-desc');

        acceptCurrentReqAmount = reqAmount;

        if (form) {
            form.action = "{{ url('shared/' . $book->id . '/fund-requests') }}/" + reqId + "/accept";
        }

        const elName = document.getElementById('accept_modal_requester_name');
        const elAmount = document.getElementById('accept_modal_amount_formatted');
        const descWrapper = document.getElementById('accept_modal_desc_wrapper');
        const descText = document.getElementById('accept_modal_desc');

        if (elName) elName.textContent = reqName;
        if (elAmount) elAmount.textContent = reqAmountFormatted;

        if (descWrapper && descText) {
            if (reqDesc && reqDesc.trim() !== '') {
                descText.textContent = reqDesc;
                descWrapper.style.display = 'block';
            } else {
                descWrapper.style.display = 'none';
            }
        }

        checkAcceptAssetBalance();

        if (modalEl) {
            if (window.App && typeof window.App.openModal === 'function') {
                window.App.openModal(modalEl);
            } else {
                modalEl.hidden = false;
            }
        }
    });
});
</script>
@endpush
