{{-- Shared create/edit modal for a contact. --}}
<div class="modal-backdrop" id="{{ $id }}" hidden>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title">
        <div class="modal-head">
            <h2 class="font-semibold" id="{{ $id }}-title">{{ $title }}</h2>
            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <form method="POST" action="{{ $action }}">
            @csrf
            <div class="modal-body">
                <div class="field">
                    <label class="label" for="{{ $id }}-name">Nama <span class="req">*</span></label>
                    <input type="text" id="{{ $id }}-name" name="name" class="input" required maxlength="100"
                           placeholder="Contoh: Budi Santoso">
                </div>
                <div class="field">
                    <label class="label" for="{{ $id }}-phone">Telepon / WhatsApp</label>
                    <input type="tel" id="{{ $id }}-phone" name="phone" class="input" maxlength="20"
                           placeholder="0812xxxxxxxx">
                </div>
                <div class="field">
                    <label class="label" for="{{ $id }}-email">Email</label>
                    <input type="email" id="{{ $id }}-email" name="email" class="input" maxlength="100">
                </div>
                <div class="field" style="margin-bottom:0">
                    <label class="label" for="{{ $id }}-notes">Catatan</label>
                    <textarea id="{{ $id }}-notes" name="notes" class="textarea" rows="3" maxlength="1000"
                              placeholder="Opsional"></textarea>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
