/**
 * Money Record — front-end runtime.
 *
 * Plain ES2020, no framework, no build step. Every handler is delegated from
 * document so pages can add markup without re-registering listeners.
 */
(function () {
    'use strict';

    const App = window.MoneyRecord = window.MoneyRecord || {};

    App.config = {
        csrf: document.querySelector('meta[name="csrf-token"]')?.content || '',
        locale: 'id-ID',
    };

    // ---------------------------------------------------------------- helpers

    /** POST/PATCH/DELETE with CSRF header, JSON in, JSON out. */
    App.request = async function (url, options = {}) {
        const opts = {
            method: options.method || 'GET',
            headers: {
                'X-CSRF-TOKEN': App.config.csrf,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            credentials: 'same-origin',
        };

        if (options.body !== undefined) {
            opts.headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(options.body);
        }

        const res = await fetch(url, opts);
        let data = null;
        try { data = await res.json(); } catch (_) { data = null; }

        return { ok: res.ok, status: res.status, data };
    };

    App.formatRupiah = function (value, withPrefix = true) {
        const n = Number(value) || 0;
        const formatted = Math.abs(n).toLocaleString('id-ID', { maximumFractionDigits: 0 });
        const sign = n < 0 ? '-' : '';
        return withPrefix ? sign + 'Rp ' + formatted : sign + formatted;
    };

    /** Safe text insertion. Never uses innerHTML with user data. */
    App.escape = function (str) {
        const d = document.createElement('div');
        d.textContent = str == null ? '' : String(str);
        return d.innerHTML;
    };

    App.debounce = function (fn, wait) {
        let t;
        return function (...args) {
            clearTimeout(t);
            t = setTimeout(() => fn.apply(this, args), wait);
        };
    };
    // ------------------------------------------------------------------ toast

    const ICONS = {
        success: 'fa-circle-check',
        error: 'fa-circle-exclamation',
        warning: 'fa-triangle-exclamation',
        info: 'fa-circle-info',
    };

    App.toast = function (message, type = 'info', ms = 5000) {
        const stack = document.getElementById('toast-stack');
        if (!stack) return;

        const el = document.createElement('div');
        el.className = 'toast toast-' + type;
        el.setAttribute('role', type === 'error' ? 'alert' : 'status');

        const icon = document.createElement('i');
        icon.className = 'fa-solid ' + (ICONS[type] || ICONS.info);
        icon.setAttribute('aria-hidden', 'true');

        const text = document.createElement('div');
        text.textContent = message;   // textContent: never inject HTML here

        el.append(icon, text);
        stack.append(el);

        setTimeout(() => {
            el.classList.add('is-leaving');
            el.addEventListener('animationend', () => el.remove(), { once: true });
        }, ms);
    };

    // ------------------------------------------------------------------ modal

    let lastFocused = null;

    App.openModal = function (el) {
        if (!el) return;
        lastFocused = document.activeElement;
        el.hidden = false;
        document.body.style.overflow = 'hidden';
        el.querySelector('input, select, textarea, button')?.focus();
    };

    App.closeModal = function (el) {
        if (!el) return;
        el.hidden = true;
        if (!document.querySelector('.modal-backdrop:not([hidden])')) {
            document.body.style.overflow = '';
        }
        lastFocused?.focus();
    };

    App.confirm = function (opts) {
        const { title, message, confirmText = 'Ya, lanjutkan', danger = false } = opts;
        const host = document.getElementById('modal-host');
        if (!host) return Promise.resolve(false);

        return new Promise((resolve) => {
            host.innerHTML = '';

            const backdrop = document.createElement('div');
            backdrop.className = 'modal-backdrop';

            const box = document.createElement('div');
            box.className = 'modal';
            box.setAttribute('role', 'dialog');
            box.setAttribute('aria-modal', 'true');

            box.innerHTML =
                '<div class="modal-head"><h2 class="font-semibold"></h2>' +
                '<button type="button" class="btn btn-ghost btn-icon btn-sm" data-cancel aria-label="Tutup">' +
                '<i class="fa-solid fa-xmark" aria-hidden="true"></i></button></div>' +
                '<div class="modal-body"><p class="text-muted"></p></div>' +
                '<div class="modal-foot">' +
                '<button type="button" class="btn btn-secondary" data-cancel>Batal</button>' +
                '<button type="button" class="btn ' + (danger ? 'btn-danger' : 'btn-primary') + '" data-ok></button>' +
                '</div>';

            box.querySelector('h2').textContent = title;
            box.querySelector('.modal-body p').textContent = message;
            box.querySelector('[data-ok]').textContent = confirmText;

            backdrop.append(box);
            host.append(backdrop);

            const done = (value) => {
                host.innerHTML = '';
                document.body.style.overflow = '';
                resolve(value);
            };

            box.querySelectorAll('[data-cancel]').forEach((b) => b.addEventListener('click', () => done(false)));
            backdrop.addEventListener('click', (e) => { if (e.target === backdrop) done(false); });
            box.querySelector('[data-ok]').addEventListener('click', () => done(true));

            document.addEventListener('keydown', function esc(e) {
                if (e.key === 'Escape') { done(false); document.removeEventListener('keydown', esc); }
            });
        });
    };

    // -------------------------------------------------------------------- nav

    function initSidebar() {
        const sidebar = document.getElementById('app-sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        const toggle = document.getElementById('sidebar-toggle');
        const close = document.getElementById('sidebar-close');

        const open = () => {
            sidebar?.classList.add('is-open');
            overlay && (overlay.hidden = false);
            toggle?.setAttribute('aria-expanded', 'true');
            document.body.style.overflow = 'hidden';
        };

        const shut = () => {
            sidebar?.classList.remove('is-open');
            if (overlay) overlay.hidden = true;
            toggle?.setAttribute('aria-expanded', 'false');
            document.body.style.overflow = '';
        };

        toggle?.addEventListener('click', open);
        close?.addEventListener('click', shut);
        overlay?.addEventListener('click', shut);
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') shut(); });

        // Desktop: return to the docked state when crossing the breakpoint.
        const mq = window.matchMedia('(min-width: 1024px)');
        mq.addEventListener('change', (e) => { if (e.matches) shut(); });
    }

    function initModalTriggers() {
        document.addEventListener('click', (e) => {
            const opener = e.target.closest('[data-open-modal]');
            if (opener) {
                App.openModal(document.getElementById(opener.dataset.openModal));
                return;
            }

            const closer = e.target.closest('[data-close-modal]');
            if (closer) {
                App.closeModal(closer.closest('.modal-backdrop'));
                return;
            }

            // Click on the dimmed area closes the dialog.
            if (e.target.classList.contains('modal-backdrop')) {
                App.closeModal(e.target);
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key !== 'Escape') return;
            document.querySelectorAll('.modal-backdrop:not([hidden])').forEach(App.closeModal);
        });
    }

    // ------------------------------------------------------------------ charts

    let chartLoader = null;

    /**
     * Shared by every page that draws charts, including the admin dashboard,
     * so there is exactly one URL and one SRI hash to keep verified.
     */
    App.loadChartJs = loadChartJs;

    /** Load Chart.js from a trusted CDN exactly once, only when needed. */
    function loadChartJs() {
        if (window.Chart) return Promise.resolve(window.Chart);
        if (chartLoader) return chartLoader;

        chartLoader = new Promise((resolve, reject) => {
            const s = document.createElement('script');
            s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js';
            // Subresource Integrity for chart.js@4.4.1 (umd build), verified with
            // `openssl dgst -sha384` against the file served by jsDelivr. A wrong
            // hash does not degrade gracefully: the browser blocks the resource
            // and every chart on the page silently disappears.
            s.integrity = 'sha384-9nhczxUqK87bcKHh20fSQcTGD4qq5GhayNYSYWqwBkINBhOfQLg/P5HG5lF1urn4';
            s.crossOrigin = 'anonymous';
            s.onload = () => resolve(window.Chart);
            s.onerror = () => reject(new Error('Gagal memuat pustaka grafik.'));
            document.head.append(s);
        });

        return chartLoader;
    }

    const CHART_COLORS = ['#6366f1', '#059669', '#d97706', '#dc2626', '#0284c7',
                          '#8b5cf6', '#0891b2', '#65a30d', '#db2777', '#ca8a04'];

    async function initCharts() {
        const comparison = document.getElementById('chart-comparison');
        const categories = document.getElementById('chart-categories');
        if (!comparison && !categories) return;

        try {
            await loadChartJs();
        } catch (_) {
            return;   // charts are decorative; the page still works without them
        }

        Chart.defaults.font.family = "'Rubik', system-ui, sans-serif";
        Chart.defaults.font.size = 12;
        Chart.defaults.color = '#6b7280';

        if (comparison) {
            const income = Number(comparison.dataset.income || 0);
            const expense = Number(comparison.dataset.expense || 0);

            new Chart(comparison, {
                type: 'bar',
                data: {
                    labels: ['Pemasukan', 'Pengeluaran'],
                    datasets: [{
                        data: [income, expense],
                        backgroundColor: ['#059669', '#dc2626'],
                        borderRadius: 8,
                        maxBarThickness: 90,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => App.formatRupiah(ctx.parsed.y),
                            },
                        },
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: (v) => App.formatRupiah(v, false),
                            },
                            grid: { color: '#eef0f4' },
                        },
                        x: { grid: { display: false } },
                    },
                },
            });
        }

        if (categories) {
            let items = [];
            try { items = JSON.parse(categories.dataset.items || '[]'); } catch (_) { items = []; }
            if (!items.length) return;

            const total = items.reduce((s, i) => s + Number(i.total), 0);

            new Chart(categories, {
                type: 'doughnut',
                data: {
                    labels: items.map((i) => i.name),
                    datasets: [{
                        data: items.map((i) => Number(i.total)),
                        backgroundColor: CHART_COLORS,
                        borderWidth: 2,
                        borderColor: '#fff',
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { boxWidth: 10, boxHeight: 10, padding: 12, usePointStyle: true },
                        },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => {
                                    const pct = total > 0 ? ((ctx.parsed / total) * 100).toFixed(1) : '0.0';
                                    return App.formatRupiah(ctx.parsed) + ' (' + pct + '%)';
                                },
                            },
                        },
                    },
                },
            });
        }
    }

    // ------------------------------------------------------------- data-width
    /**
     * Progress bars whose width depends on the record (budget usage, category
     * share, repayment progress).
     *
     * The width used to be an inline style="width:N%" attribute. The CSP sets
     * style-src with a nonce and no 'unsafe-inline'; per spec the browser then
     * ignores 'unsafe-inline' altogether and blocks every style attribute. The
     * markup therefore carries data-width, and the value is written through the
     * CSSOM here — element.style is not governed by style-src.
     */
    function applyDataWidths(root = document) {
        root.querySelectorAll('[data-width]').forEach((el) => {
            const raw = parseFloat(el.dataset.width);
            if (!Number.isFinite(raw)) return;

            // Clamp rather than trust the value: a stray >100 or negative number
            // would otherwise overflow the track or render an empty bar.
            const pct = Math.max(0, Math.min(100, raw));
            el.style.width = pct + '%';
        });
    }

    App.applyDataWidths = applyDataWidths;

    // ------------------------------------------------------------------- boot

    document.addEventListener('DOMContentLoaded', () => {
        applyDataWidths();
        initSidebar();
        initModalTriggers();
        initCharts();

        // Confirm destructive forms declared with data-confirm.
        document.addEventListener('submit', async (e) => {
            const form = e.target;
            const message = form.dataset?.confirm;
            if (!message) return;

            e.preventDefault();
            const ok = await App.confirm({
                title: form.dataset.confirmTitle || 'Konfirmasi',
                message,
                confirmText: form.dataset.confirmText || 'Ya, lanjutkan',
                danger: form.dataset.confirmDanger === 'true',
            });
            if (ok) form.submit();
        });
    });
})();
