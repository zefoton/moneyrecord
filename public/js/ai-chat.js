/**
 * AI assistant sidebar.
 *
 * Desktop: docked drawer that pushes the content column (body.ai-open).
 * Mobile : full-screen sheet opened from the floating action button.
 *
 * All rendering uses textContent / createElement — the AI's answer is never
 * injected as raw HTML from this file. Markdown is rendered server-side by
 * MarkdownSanitizer.
 */
(function () {
    'use strict';

    const App = window.MoneyRecord;
    if (!App) return;

    const panel = document.getElementById('ai-panel');
    const fab = document.getElementById('ai-fab');
    const navToggle = document.getElementById('ai-toggle');
    const closeBtn = document.getElementById('ai-close');
    const resetBtn = document.getElementById('ai-reset');
    const form = document.getElementById('ai-form');
    const input = document.getElementById('ai-input');
    const sendBtn = document.getElementById('ai-send');
    const log = document.getElementById('ai-log');
    const chips = document.getElementById('ai-chips');

    let busy = false;

    function isOpen() {
        const p = panel || document.getElementById('ai-panel');
        return p?.classList.contains('is-open');
    }

    function open() {
        const p = panel || document.getElementById('ai-panel');
        if (!p) return;
        p.classList.add('is-open');
        p.setAttribute('aria-hidden', 'false');
        document.body.classList.add('ai-open');
        document.getElementById('ai-toggle')?.setAttribute('aria-expanded', 'true');
        document.getElementById('ai-fab')?.setAttribute('aria-expanded', 'true');
        if (window.innerWidth < 1024) (input || document.getElementById('ai-input'))?.focus();
        scrollDown();
    }

    function close() {
        const p = panel || document.getElementById('ai-panel');
        if (!p) return;
        p.classList.remove('is-open');
        p.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('ai-open');
        document.getElementById('ai-toggle')?.setAttribute('aria-expanded', 'false');
        document.getElementById('ai-fab')?.setAttribute('aria-expanded', 'false');
    }

    function scrollDown() {
        const l = log || document.getElementById('ai-log');
        if (l) l.scrollTop = l.scrollHeight;
    }

    const SAFE_TAGS = new Set(['P', 'STRONG', 'EM', 'B', 'I', 'CODE', 'PRE', 'UL', 'OL', 'LI', 'BR', 'A']);

    /** Escape user text or safely reconstruct sanitized server HTML. */
    function appendSafeContent(target, content, isSanitizedHtml) {
        if (!isSanitizedHtml) {
            target.textContent = String(content || '');
            return;
        }
        const doc = new DOMParser().parseFromString(String(content || ''), 'text/html');
        function cleanNode(node) {
            if (node.nodeType === Node.TEXT_NODE) {
                return document.createTextNode(node.textContent || '');
            }
            if (node.nodeType !== Node.ELEMENT_NODE) {
                return null;
            }
            const tag = node.tagName.toUpperCase();
            if (!SAFE_TAGS.has(tag)) {
                const frag = document.createDocumentFragment();
                node.childNodes.forEach((child) => {
                    const c = cleanNode(child);
                    if (c) frag.appendChild(c);
                });
                return frag;
            }
            const el = document.createElement(tag.toLowerCase());
            if (tag === 'A') {
                const href = node.getAttribute('href') || '';
                if (/^https?:\/\//i.test(href)) {
                    el.setAttribute('href', href);
                    el.setAttribute('target', '_blank');
                    el.setAttribute('rel', 'noopener noreferrer');
                }
            }
            node.childNodes.forEach((child) => {
                const c = cleanNode(child);
                if (c) el.appendChild(c);
            });
            return el;
        }
        doc.body.childNodes.forEach((child) => {
            const c = cleanNode(child);
            if (c) target.appendChild(c);
        });
    }

    function addMessage(role, text, isSanitizedHtml = false) {
        const l = log || document.getElementById('ai-log');
        if (!l) return null;

        const wrap = document.createElement('div');
        wrap.className = 'ai-msg is-' + role;

        const avatar = document.createElement('span');
        avatar.className = 'ai-msg-avatar';
        avatar.setAttribute('aria-hidden', 'true');
        avatar.innerHTML = role === 'user'
            ? '<i class="fa-solid fa-user"></i>'
            : '<i class="fa-solid fa-wand-magic-sparkles"></i>';

        const bubble = document.createElement('div');
        bubble.className = 'ai-msg-bubble';
        appendSafeContent(bubble, text, isSanitizedHtml);

        wrap.append(avatar, bubble);
        l.append(wrap);
        scrollDown();
        return wrap;
    }

    function showTyping() {
        const l = log || document.getElementById('ai-log');
        const wrap = document.createElement('div');
        wrap.className = 'ai-msg is-assistant';
        wrap.id = 'ai-typing';
        wrap.innerHTML =
            '<span class="ai-msg-avatar" aria-hidden="true"><i class="fa-solid fa-wand-magic-sparkles"></i></span>' +
            '<div class="ai-msg-bubble"><span class="ai-typing">' +
            '<span></span><span></span><span></span></span></div>';
        l?.append(wrap);
        scrollDown();
        return wrap;
    }

    function hideTyping() {
        document.getElementById('ai-typing')?.remove();
    }

    async function send(text) {
        const message = (text ?? input?.value ?? '').trim();
        if (!message || busy) return;

        busy = true;
        if (sendBtn) sendBtn.disabled = true;
        if (input) input.value = '';

        addMessage('user', message, false);
        const typing = showTyping();

        const { ok, data } = await App.request('/api/ai/chat', {
            method: 'POST',
            body: { message },
        });

        hideTyping();
        typing?.remove();

        if (!data) {
            addMessage('assistant',
                'Maaf, pesan gagal dikirim. Periksa koneksi internetmu lalu coba lagi.', false);
        } else if (data.ok) {
            addMessage('assistant', data.content, true);
        } else {
            // Server already returns a plain-language, actionable explanation.
            const wrap = addMessage('assistant', data.message || 'Terjadi kendala pada asisten AI.', false);
            if (data.status && data.status !== 'unknown') {
                const link = document.createElement('a');
                link.href = '/pengaturan/ai';
                link.textContent = 'Buka Pengaturan AI →';
                link.className = 'ai-settings-link';
                wrap?.querySelector('.ai-msg-bubble')?.append(link);
            }
            App.toast(data.message || 'Terjadi kendala pada asisten AI.', 'error');
        }

        busy = false;
        if (sendBtn) sendBtn.disabled = false;
        input?.focus();
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (!panel) return;

        // Resizer (drag to resize panel width, discrete CSP-safe data-width)
        const resizer = document.getElementById('ai-resizer');
        if (resizer) {
            let startX = 0;
            let startW = 0;
            let isResizing = false;

            resizer.addEventListener('mousedown', (e) => {
                if (e.button !== 0) return;
                isResizing = true;
                startX = e.clientX;
                startW = panel.getBoundingClientRect().width;
                resizer.classList.add('is-active');
                document.body.classList.add('ai-resizing');

                const onMouseMove = (moveEv) => {
                    if (!isResizing) return;
                    const delta = startX - moveEv.clientX; // dragging leftwards increases width
                    const targetW = Math.max(320, Math.min(window.innerWidth * 0.85, startW + delta));
                    const step = Math.round(targetW / 20) * 20;
                    const clamped = Math.max(320, Math.min(800, step));
                    panel.setAttribute('data-width', String(clamped));
                    try {
                        localStorage.setItem('mr_ai_panel_w', String(clamped));
                    } catch (_) {}
                };

                const onMouseUp = () => {
                    if (!isResizing) return;
                    isResizing = false;
                    resizer.classList.remove('is-active');
                    document.body.classList.remove('ai-resizing');
                    document.removeEventListener('mousemove', onMouseMove);
                    document.removeEventListener('mouseup', onMouseUp);
                };

                document.addEventListener('mousemove', onMouseMove);
                document.addEventListener('mouseup', onMouseUp);
                e.preventDefault();
            });

            try {
                const savedW = localStorage.getItem('mr_ai_panel_w');
                if (savedW && !isNaN(Number(savedW))) {
                    panel.setAttribute('data-width', savedW);
                }
            } catch (_) {}
        }

        // Delegated clicks so the toggle and close buttons ALWAYS work regardless of render timing
        document.addEventListener('click', (e) => {
            if (e.target.closest('#ai-toggle, .header-ai-btn, #ai-fab, .ai-fab')) {
                e.preventDefault();
                isOpen() ? close() : open();
                return;
            }
            if (e.target.closest('#ai-close')) {
                e.preventDefault();
                close();
                return;
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && isOpen()) close();
        });

        resetBtn?.addEventListener('click', async () => {
            const ok = await App.confirm({
                title: 'Mulai percakapan baru?',
                message: 'Semua pesan di percakapan ini akan dihapus. Tindakan ini tidak bisa dibatalkan.',
                confirmText: 'Ya, mulai baru',
                danger: true,
            });
            if (!ok) return;

            await App.request('/api/ai/reset', { method: 'POST', body: {} });
            if (log) log.innerHTML = '';
            App.toast('Percakapan baru dimulai.', 'success');
        });

        form?.addEventListener('submit', (e) => {
            e.preventDefault();
            send();
        });

        input?.addEventListener('keydown', (e) => {
            // Enter sends; Shift+Enter makes a new line.
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                send();
            }
        });

        input?.addEventListener('input', () => {
            // Auto-grow is handled in CSS (field-sizing: content) — writing
            // el.style.height here is blocked by the nonce-only style-src.
        });

        chips?.addEventListener('click', (e) => {
            const chip = e.target.closest('.ai-chip');
            if (chip) send(chip.dataset.prompt || '');
        });


    // ------------------------------------------------------- receipt scan

    const scanBtn = document.getElementById('ai-scan-btn');
    const scanFile = document.getElementById('ai-scan-file');
    const scanStatus = document.getElementById('ai-scan-status');
    const scanModal = document.getElementById('ai-scan-result');
    const scanRows = document.getElementById('scan-rows');
    const scanForm = document.getElementById('scan-form');
    const scanSave = document.getElementById('scan-save');

    function rupiah(v) {
        return 'Rp ' + Math.round(Number(v) || 0).toLocaleString('id-ID');
    }

    function parseScanAmount(v) {
        if (typeof v === 'number') return Math.round(v);
        let s = String(v || '').trim().replace(/^(Rp|IDR)\s*/i, '').trim();
        s = s.replace(/[.,]\d{1,2}$/, function (m) {
            return m.length === 3 ? '' : m;
        });
        return Number(s.replace(/\D/g, '')) || 0;
    }

    function updateScanTotal() {
        const totalEl = document.getElementById('scan-total-amount');
        const infoEl = document.getElementById('scan-selected-info');
        const breakdownEl = document.getElementById('scan-total-breakdown');
        if (!scanRows) return;

        const allRows = Array.from(scanRows.querySelectorAll('.ai-scan-row'));
        let selectedCount = 0;
        let totalExpense = 0;
        let totalIncome = 0;

        allRows.forEach(function (r) {
            const check = r.querySelector('.scan-check');
            if (!check || !check.checked) return;
            selectedCount += 1;
            const amt = parseScanAmount(r.querySelector('.scan-amount')?.value);
            const type = r.querySelector('.scan-type')?.value || 'expense';
            if (type === 'income') {
                totalIncome += amt;
            } else {
                totalExpense += amt;
            }
        });

        const grandTotal = totalExpense + totalIncome;

        if (totalEl) {
            totalEl.textContent = rupiah(grandTotal);
        }
        if (infoEl) {
            infoEl.textContent = selectedCount + ' dari ' + allRows.length + ' item dipilih';
        }
        if (breakdownEl) {
            if (totalExpense > 0 && totalIncome > 0) {
                breakdownEl.textContent = 'Pengeluaran: ' + rupiah(totalExpense) + ' · Pemasukan: ' + rupiah(totalIncome);
                breakdownEl.hidden = false;
            } else {
                breakdownEl.textContent = '';
                breakdownEl.hidden = true;
            }
        }
    }

    function setScanStatus(text, tone) {
        if (!scanStatus) return;
        scanStatus.textContent = text;
        scanStatus.className = 'ai-scan-status text-xs' + (tone ? ' is-' + tone : '');
    }

    /** Render the editable review rows for the detected items. */
    function renderScanRows(items) {
        if (!scanRows) return;
        scanRows.innerHTML = '';

        const today = new Date().toISOString().slice(0, 10);

        items.forEach(function (item, i) {
            const row = document.createElement('div');
            row.className = 'ai-scan-row is-selected';
            row.dataset.index = i;

            row.innerHTML =
                '<div class="ai-scan-row-head">' +
                    '<input type="checkbox" class="scan-check" checked aria-label="Pilih baris ini">' +
                    '<select class="select select-compact scan-type">' +
                        '<option value="expense">Pengeluaran</option>' +
                        '<option value="income">Pemasukan</option>' +
                    '</select>' +
                    '<button type="button" class="btn btn-ghost btn-icon btn-sm ml-auto" data-drop aria-label="Hapus baris">' +
                        '<i class="fa-solid fa-xmark"></i>' +
                    '</button>' +
                '</div>' +
                '<div class="grid-2 gap-1-5">' +
                    '<input type="text" inputmode="numeric" class="input input-compact scan-amount" aria-label="Nominal">' +
                    '<input type="date" class="input input-compact scan-date" aria-label="Tanggal">' +
                '</div>' +
                '<input type="text" class="input input-compact scan-desc" aria-label="Keterangan" placeholder="Keterangan">' +
                '<input type="hidden" class="scan-hint" value="">';

            const typeSelect = row.querySelector('.scan-type');
            const amountInput = row.querySelector('.scan-amount');
            const dateInput = row.querySelector('.scan-date');
            const descInput = row.querySelector('.scan-desc');
            const hintInput = row.querySelector('.scan-hint');
            const check = row.querySelector('.scan-check');

            typeSelect.value = item.type === 'income' ? 'income' : 'expense';
            amountInput.value = Math.round(Number(item.amount) || 0);
            dateInput.value = item.date || today;
            descInput.value = item.description || '';
            hintInput.value = item.category_hint || '';

            check.addEventListener('change', function () {
                row.classList.toggle('is-selected', check.checked);
                updateScanTotal();
            });

            amountInput.addEventListener('input', updateScanTotal);
            amountInput.addEventListener('change', updateScanTotal);
            typeSelect.addEventListener('change', updateScanTotal);

            row.querySelector('[data-drop]').addEventListener('click', function () {
                row.remove();
                updateScanTotal();
            });

            scanRows.appendChild(row);
        });

        updateScanTotal();
    }

    scanBtn?.addEventListener('click', function () { scanFile?.click(); });

    scanFile?.addEventListener('change', async function () {
        const file = scanFile.files[0];
        if (!file) return;

        if (file.size > 8 * 1024 * 1024) {
            setScanStatus('Gambar terlalu besar (maks 8 MB).', 'error');
            scanFile.value = '';
            return;
        }

        setScanStatus('Membaca struk… biasanya 5–20 detik.', 'busy');
        scanBtn.disabled = true;

        const body = new FormData();
        body.append('image', file);
        body.append('_token', App.config.csrf);

        try {
            const res = await fetch('/api/ai/scan-struk', {
                method: 'POST',
                body,
                headers: {
                    'X-CSRF-TOKEN': App.config.csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                credentials: 'same-origin',
            });

            const data = await res.json().catch(function () { return null; });

            if (!data) {
                setScanStatus('Gagal memproses gambar. Coba lagi.', 'error');
            } else if (!data.ok) {
                setScanStatus(data.message || 'Pindai struk gagal.', 'error');
                App.toast(data.message || 'Pindai struk gagal.', 'error', 8000);
            } else {
                setScanStatus('', '');
                renderScanRows(data.items || []);
                App.openModal(scanModal);
                if (!(data.items || []).length) {
                    App.toast('Tidak ada transaksi yang terbaca dari gambar ini.', 'warning');
                }
            }
        } catch (_) {
            setScanStatus('Tidak bisa menghubungi server. Cek koneksimu.', 'error');
        } finally {
            scanBtn.disabled = false;
            scanFile.value = '';
        }
    });

    // Save only the ticked rows, through the standard transaction endpoint.
    scanForm?.addEventListener('submit', function (e) {
        e.preventDefault();

        const assetSelect = scanForm.querySelector('#scan-asset');
        const assetId = assetSelect ? assetSelect.value : '';
        if (!assetId) {
            App.toast('Pilih aset dulu.', 'error');
            return;
        }

        const today = new Date().toISOString().slice(0, 10);

        const rows = Array.from(scanForm.querySelectorAll('.ai-scan-row'))
            .filter(function (r) { return r.querySelector('.scan-check')?.checked; })
            .map(function (r) {
                const amount = parseScanAmount(r.querySelector('.scan-amount')?.value);
                return {
                    type: r.querySelector('.scan-type')?.value || 'expense',
                    date: r.querySelector('.scan-date')?.value || today,
                    amount: amount > 0 ? amount : 0,
                    asset_id: assetId,
                    description: r.querySelector('.scan-desc')?.value || 'Dari struk',
                };
            })
            .filter(function (r) { return r.amount > 0; });

        if (!rows.length) {
            App.toast('Centang minimal satu transaksi dengan nominal lebih dari 0.', 'warning');
            return;
        }

        if (scanSave) {
            scanSave.disabled = true;
            scanSave.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan…';
        }

        App.request('/transaksi', { method: 'POST', body: { rows: rows } }).then(function (res) {
            if (scanSave) {
                scanSave.disabled = false;
                scanSave.innerHTML = '<i class="fa-solid fa-check"></i> Simpan Terpilih';
            }

            if (res.ok && res.data && (res.data.success || res.data.ok)) {
                App.closeModal(scanModal);
                App.toast(res.data.message || 'Transaksi tersimpan.', 'success');
                window.location.href = res.data.redirect || '/transaksi';
            } else {
                let msg = (res.data && res.data.message) || '';
                if (res.data && res.data.errors) {
                    const firstErr = Object.values(res.data.errors)[0];
                    if (Array.isArray(firstErr) && firstErr[0]) {
                        msg = firstErr[0];
                    }
                }
                App.toast(msg || 'Gagal menyimpan. Periksa kembali isianmu.', 'error', 7000);
            }
        });
    });
        // Do not auto-open chatbot on page load to respect user preferences.
    });
})();
