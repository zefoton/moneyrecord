{{--
    Review sheet for scanned receipt rows.

    The AI proposes; the user decides. Every row can be edited, deselected, or
    dropped before anything is written. Saving goes through the normal
    transaction endpoint so balance rules stay in one place.
--}}
<div class="modal-backdrop" id="ai-scan-result" hidden>
    <div class="modal modal-lg" role="dialog" aria-modal="true" aria-labelledby="scan-result-title">
        <div class="modal-head">
            <h2 class="font-semibold" id="scan-result-title">Hasil Pindai Struk</h2>
            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        <div class="modal-body">
            <div class="alert alert-info mb-4">
                <i class="fa-solid fa-circle-info alert-icon" aria-hidden="true"></i>
                <div>
                    Periksa dulu hasil pembacaan AI. Centang transaksi yang mau disimpan,
                    ubah kalau ada yang keliru, baru tekan <strong>Simpan Terpilih</strong>.
                </div>
            </div>

            <form id="scan-form" action="{{ route('transactions.store') }}" method="POST">
                @csrf
                <div id="scan-rows" class="grid-2"></div>

                <div class="field mt-4">
                    <label class="label" for="scan-asset">Simpan ke Aset</label>
                    <select id="scan-asset" name="asset_id" class="select" required>
                        <option value="">— Pilih aset —</option>
                        @foreach ($scanAssets as $a)
                            <option value="{{ $a->id }}" @selected($loop->first)>{{ $a->name }}</option>
                        @endforeach
                    </select>
                </div>
            </form>
        </div>

        <div class="modal-foot">
            <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
            <button type="submit" form="scan-form" class="btn btn-primary" id="scan-save">
                <i class="fa-solid fa-check" aria-hidden="true"></i> Simpan Terpilih
            </button>
        </div>
    </div>
</div>
