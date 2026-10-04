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
        return panel?.classList.contains('is-open');
    }

    function open() {
        if (!panel) return;
        panel.classList.add('is-open');
        panel.setAttribute('aria-hidden', 'false');
        document.body.classList.add('ai-open');
        navToggle?.setAttribute('aria-expanded', 'true');
        fab?.setAttribute('aria-expanded', 'true');
        if (window.innerWidth < 1024) input?.focus();
        scrollDown();
    }

    function close() {
        if (!panel) return;
        panel.classList.remove('is-open');
        panel.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('ai-open');
        navToggle?.setAttribute('aria-expanded', 'false');
        fab?.setAttribute('aria-expanded', 'false');
    }

    function scrollDown() {
        if (log) log.scrollTop = log.scrollHeight;
    }

    /** Escape user/AI text, then allow a tiny, fixed set of markdown tags. */
    function renderMarkdown(md) {
        const box = document.createElement('div');
        box.textContent = String(md || '');
        // Only escape; the server already sanitised the stored copy.
        return box.innerHTML;
    }

    function addMessage(role, text) {
        if (!log) return null;

        const wrap = document.createElement('div');
        wrap.className = 'ai-msg is-' + role;

        const avatar = document.createElement('span');
        avatar.className = 'ai-msg-avatar';
        avatar.setAttribute('aria-hidden', 'true');
        avatar.innerHTML = role === 'user'
            ? '<i class="fa-solid fa-user"></i>'
            : '<i class="fa-solid fa-sparkles"></i>';

        const bubble = document.createElement('div');
        bubble.className = 'ai-msg-bubble';
        bubble.innerHTML = renderMarkdown(text);

        wrap.append(avatar, bubble);
        log.append(wrap);
        scrollDown();
        return wrap;
    }

    function showTyping() {
        const wrap = document.createElement('div');
        wrap.className = 'ai-msg is-assistant';
        wrap.id = 'ai-typing';
        wrap.innerHTML =
            '<span class="ai-msg-avatar" aria-hidden="true"><i class="fa-solid fa-sparkles"></i></span>' +
            '<div class="ai-msg-bubble"><span class="ai-typing">' +
            '<span></span><span></span><span></span></span></div>';
        log?.append(wrap);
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
        if (input) { input.value = ''; input.style.height = 'auto'; }

        addMessage('user', message);
        const typing = showTyping();

        const { ok, data } = await App.request('/api/ai/chat', {
            method: 'POST',
            body: { message },
        });

        hideTyping();
        typing?.remove();

        if (!ok || !data) {
            addMessage('assistant',
                'Maaf, couldn’t send the message. Please check your connection and try again.');
        } else if (data.ok) {
            addMessage('assistant', data.content);
        } else {
            // Server already returns a plain-language, actionable explanation.
            const wrap = addMessage('assistant', data.message || 'There was a problem.');
            if (data.status && data.status !== 'unknown') {
                const link = document.createElement('a');
                link.href = '/settings/ai';
                link.textContent = 'Open AI Settings →';
                link.style.display = 'block';
                link.style.marginTop = '8px';
                link.style.fontWeight = '600';
                wrap?.querySelector('.ai-msg-bubble')?.append(link);
            }
            App.toast(data.message || 'There was a problem with the AI.', 'error');
        }

        busy = false;
        if (sendBtn) sendBtn.disabled = false;
        input?.focus();
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (!panel) return;

        fab?.addEventListener('click', () => (isOpen() ? close() : open()));
        navToggle?.addEventListener('click', () => (isOpen() ? close() : open()));
        closeBtn?.addEventListener('click', close);

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && isOpen()) close();
        });

        resetBtn?.addEventListener('click', async () => {
            const ok = await App.confirm({
                title: 'Start a new conversation?',
                message: 'All messages in this conversation will be deleted. This action cannot be undone.',
                confirmText: 'Yes, start new',
                danger: true,
            });
            if (!ok) return;

            await App.request('/api/ai/reset', { method: 'POST', body: {} });
            if (log) log.innerHTML = '';
            App.toast('Started a new conversation.', 'success');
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
            input.style.height = 'auto';
            input.style.height = Math.min(input.scrollHeight, 140) + 'px';
        });

        chips?.addEventListener('click', (e) => {
            const chip = e.target.closest('.ai-chip');
            if (chip) send(chip.dataset.prompt || '');
        });

        // Open automatically the first time, once, so the feature is discoverable.
        if (!sessionStorage.getItem('mr_ai_seen')) {
            sessionStorage.setItem('mr_ai_seen', '1');
            setTimeout(open, 700);
        }
    });
})();
