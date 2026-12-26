// === Init Review System — replies to reviews (2.0.7) ===
// Works on the data-irs-* attributes of templates/review-replies.php and review-reply.php, for
// every review on the page and the ones added later (load more, tabs loaded with AJAX).
//
// Themes can listen on document:
// - 'init-review-system:login-required' (cancelable): a visitor pressed Reply. Call preventDefault()
//   to open your own login window instead of going to the login page.
// - 'init-review-system:reply-form' ({ detail: { form, textarea } }): a form has just been opened.
// - window.initReviewSystemConfirm(message): return a Promise of true / false to use your own dialog.
// - 'init-review-system:replies-updated' ({ detail: { box } }): replies were added, edited or removed.
(function () {
    const D = window.InitReviewSystemReplies;
    if (!D || window.initReviewSystemRepliesReady) return;
    window.initReviewSystemRepliesReady = true;

    const T = D.i18n || {};
    const boxOf = (el) => el.closest('[data-irs-replies]');
    const listOf = (box) => box.querySelector('[data-irs-list]');
    const itemById = (box, id) => box.querySelector(`[data-irs-reply-id="${id}"]`);
    const fire = (name, detail, cancelable) => document.dispatchEvent(new CustomEvent('init-review-system:' + name, { detail, cancelable: !!cancelable }));

    async function call(path, method, body) {
        const res = await fetch(D.rest_url + path, {
            method: method || 'GET',
            credentials: 'same-origin',
            headers: Object.assign({ 'X-WP-Nonce': D.nonce }, body ? { 'Content-Type': 'application/json' } : {}),
            body: body ? JSON.stringify(body) : undefined
        });
        const data = await res.json().catch(() => null);
        if (!res.ok || !data || !data.success) throw new Error((data && data.message) || T.error);
        return data;
    }

    function toNode(html) {
        const t = document.createElement('template');
        t.innerHTML = html.trim();
        return t.content.firstElementChild;
    }

    // Adds a reply in the right place, never twice
    function put(box, reply) {
        const node = toNode(reply.html);
        const old = itemById(box, reply.id);
        if (old) {
            if (old.hasAttribute('data-irs-new')) node.setAttribute('data-irs-new', '');
            old.replaceWith(node);
        } else listOf(box).appendChild(node);
        return node;
    }

    function setMore(box, left) {
        const btn = box.querySelector('[data-irs-more]');
        if (!btn) return;
        if (left > 0) {
            btn.dataset.irsMore = left;
            btn.textContent = String(T.more).replace('%s', left.toLocaleString());
        } else btn.remove();
    }

    function openForm(host, after, text, submitLabel, onSend) {
        const box = boxOf(host);
        document.querySelectorAll('.init-review-reply-form').forEach((f) => f.irsClose && f.irsClose());

        const form = document.createElement('form');
        form.className = 'init-review-reply-form';
        const area = document.createElement('textarea');
        area.name = 'content';
        area.maxLength = D.max_length;
        area.rows = 3;
        area.placeholder = T.placeholder;
        area.setAttribute('aria-label', T.placeholder);
        area.value = text;
        const row = document.createElement('div');
        row.className = 'init-review-reply-form-row';
        const msg = document.createElement('span');
        msg.className = 'init-review-reply-form-msg';
        msg.setAttribute('role', 'alert');
        const cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.textContent = T.cancel;
        const send = document.createElement('button');
        send.type = 'submit';
        send.textContent = submitLabel;
        row.append(msg, cancel, send);
        form.append(area, row);

        host.hidden = true;
        after.after(form);
        form.irsClose = () => { form.remove(); host.hidden = false; };
        cancel.addEventListener('click', () => { form.irsClose(); });
        form.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') { e.stopPropagation(); form.irsClose(); }
            if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); form.requestSubmit(); }
        });
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const value = area.value.trim();
            if (!value || send.disabled) return;
            send.disabled = true;
            msg.textContent = '';
            try {
                await onSend(value);
                form.irsClose();
                fire('replies-updated', { box });
            } catch (err) {
                msg.textContent = err.message || T.error;
                send.disabled = false;
            }
        });
        fire('reply-form', { form, textarea: area });
        area.focus();
    }

    async function more(btn) {
        const box = boxOf(btn);
        // New replies written on this page sit at the end: continue from the last one before the gap
        const shown = [...listOf(box).querySelectorAll('[data-irs-reply-id]:not([data-irs-new])')].pop();
        const after = box.dataset.irsAfter || (shown ? shown.dataset.irsReplyId : 0);
        btn.disabled = true;
        try {
            const data = await call(`${D.rest_url.includes('?') ? '&' : '?'}review_id=${box.dataset.irsReplies}&after=${after}`);
            const mine = [...listOf(box).querySelectorAll('[data-irs-new]')];
            data.replies.forEach((r) => {
                const old = itemById(box, r.id);
                if (old) old.remove();
                put(box, r);
            });
            mine.forEach((n) => { if (n.isConnected) listOf(box).appendChild(n); });
            if (data.replies.length) box.dataset.irsAfter = data.replies[data.replies.length - 1].id;
            setMore(box, data.has_more ? Math.max(1, data.total - listOf(box).children.length) : 0);
            fire('replies-updated', { box });
        } catch (e) {
            window.alert(e.message);
        }
        btn.disabled = false;
    }

    // Links to a reply: #review-reply-{review}-{reply}. Opens the hidden replies if needed, then scrolls to it.
    async function jump() {
        const m = /^#review-reply-(\d+)-(\d+)$/.exec(window.location.hash);
        const box = m && document.querySelector(`[data-irs-replies="${m[1]}"]`);
        if (!box) return;
        let item = itemById(box, m[2]);
        for (let i = 0; !item && i < 5 && box.querySelector('[data-irs-more]'); i++) {
            await more(box.querySelector('[data-irs-more]'));
            item = itemById(box, m[2]);
        }
        (item || box).scrollIntoView({ block: 'center' });
        if (item) item.classList.add('is-target');
    }
    document.addEventListener('init-review-system:criteria-loaded', jump);
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', jump);
    else jump();

    document.addEventListener('click', async (e) => {
        const el = e.target.closest ? e.target.closest('[data-irs-reply], [data-irs-more], [data-irs-edit], [data-irs-delete]') : null;
        const box = el && boxOf(el);
        if (!box) return;
        e.preventDefault();

        if ('irsMore' in el.dataset) return more(el);

        if ('irsReply' in el.dataset) {
            if (!D.is_logged_in) {
                if (fire('login-required', { button: el }, true)) window.location.href = D.login_url;
                return;
            }
            return openForm(el, el, '', T.send, async (content) => {
                const data = await call('', 'POST', { review_id: +box.dataset.irsReplies, content });
                const node = put(box, data.reply);
                if (box.querySelector('[data-irs-more]')) node.setAttribute('data-irs-new', '');
            });
        }

        const item = el.closest('[data-irs-reply-id]');
        if (!item) return;

        if ('irsEdit' in el.dataset) {
            const text = item.querySelector('[data-irs-text]');
            return openForm(text, text, text.dataset.irsText, T.save, async (content) => {
                put(box, (await call('/' + item.dataset.irsReplyId, 'POST', { content })).reply);
            });
        }

        const ok = typeof window.initReviewSystemConfirm === 'function' ? await window.initReviewSystemConfirm(T.confirm) : window.confirm(T.confirm);
        if (!ok) return;
        try {
            await call('/' + item.dataset.irsReplyId, 'DELETE');
            item.remove();
            fire('replies-updated', { box });
        } catch (err) {
            window.alert(err.message);
        }
    });
})();
