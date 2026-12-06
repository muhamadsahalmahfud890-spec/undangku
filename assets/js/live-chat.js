(function () {
    const widget = document.getElementById('lcWidget');
    const toggleBtn = document.getElementById('lcToggleBtn');
    const minBtn = document.getElementById('lcMinimizeBtn');
    const convSelect = document.getElementById('lcConvSelect');
    const msgBox = document.getElementById('lcMessages');
    const form = document.getElementById('lcForm');
    const msgInput = document.getElementById('lcMessageInput');
    const endBtn = document.getElementById('lcEndBtn');
    const reopenBtn = document.getElementById('lcReopenBtn');
    const guestFields = document.getElementById('lcGuestFields');

    if (!widget || !toggleBtn) return;

    const baseUrl = (widget.dataset.baseUrl || '').replace(/\/$/, '');
    const csrfToken = widget.dataset.csrf || '';
    let activeConvId = 0;
    let lastMsgId = 0;
    let sseSource = null;

    function statusLabel(st) {
        if (st === 'waiting_admin') return 'Menunggu Balasan';
        if (st === 'waiting_user') return 'Dibalas Admin';
        if (st === 'closed') return 'Selesai';
        return 'Terbuka';
    }

    function appendMessage(m) {
        if (!msgBox || !m || !m.id) return;
        if (msgBox.querySelector('[data-msg-id="' + m.id + '"]')) return;
        lastMsgId = Math.max(lastMsgId, Number(m.id));
        const div = document.createElement('div');
        const isAdmin = m.sender_type === 'admin';
        div.className = 'lc-msg ' + (isAdmin ? 'lc-msg-admin' : 'lc-msg-user');
        div.setAttribute('data-msg-id', String(m.id));
        const who = isAdmin ? (m.admin_name || 'Admin CS') : 'Anda';
        div.innerHTML = '<div class="lc-msg-meta"></div><div class="lc-msg-text"></div>';
        div.querySelector('.lc-msg-meta').textContent = who + ' • ' + (m.created_at || '');
        div.querySelector('.lc-msg-text').textContent = m.message || '';
        msgBox.appendChild(div);
        msgBox.scrollTop = msgBox.scrollHeight;
    }

    function updateButtons(convStatus, canClose) {
        if (endBtn) endBtn.hidden = !canClose;
        if (reopenBtn) reopenBtn.hidden = convStatus !== 'closed';
        if (msgInput) msgInput.disabled = convStatus === 'closed';
    }

    function startSse(convId) {
        if (sseSource) {
            sseSource.close();
            sseSource = null;
        }
        if (!convId || typeof EventSource === 'undefined') return;
        sseSource = new EventSource(baseUrl + '/chat/stream?conversation_id=' + convId + '&last_id=' + lastMsgId);
        sseSource.addEventListener('message', function (e) {
            try {
                appendMessage(JSON.parse(e.data));
            } catch (_) {}
        });
        sseSource.addEventListener('conv_status', function (e) {
            try {
                const d = JSON.parse(e.data);
                updateButtons(d.status, !!d.can_customer_close);
            } catch (_) {}
        });
    }

    async function loadConversations() {
        const res = await fetch(baseUrl + '/chat/conversations', { credentials: 'same-origin' });
        const data = await res.json();
        if (!data.ok || !convSelect) return;

        const prev = Number(convSelect.value || activeConvId || 0);
        convSelect.innerHTML = '<option value="0">+ Percakapan Baru</option>';
        (data.conversations || []).forEach(function (c) {
            const opt = document.createElement('option');
            opt.value = String(c.id);
            opt.textContent = c.conversation_code + ' (' + statusLabel(c.status) + ')';
            convSelect.appendChild(opt);
        });

        if (prev > 0 && convSelect.querySelector('option[value="' + prev + '"]')) {
            convSelect.value = String(prev);
        } else if ((data.conversations || []).length > 0 && activeConvId === 0) {
            activeConvId = Number(data.conversations[0].id);
            convSelect.value = String(activeConvId);
            await loadMessages(activeConvId);
        }
    }

    async function loadMessages(convId) {
        if (!msgBox) return;
        msgBox.innerHTML = '';
        lastMsgId = 0;
        if (!convId) {
            if (guestFields) guestFields.hidden = false;
            updateButtons('open', false);
            if (sseSource) { sseSource.close(); sseSource = null; }
            return;
        }
        if (guestFields) guestFields.hidden = true;
        const res = await fetch(baseUrl + '/chat/messages?conversation_id=' + convId, { credentials: 'same-origin' });
        const data = await res.json();
        if (!data.ok) return;
        (data.messages || []).forEach(appendMessage);
        updateButtons(data.conversation.status, !!data.can_customer_close);
        startSse(convId);
    }

    toggleBtn.addEventListener('click', async function () {
        widget.hidden = !widget.hidden;
        if (!widget.hidden) {
            await loadConversations();
        }
    });

    if (minBtn) {
        minBtn.addEventListener('click', function () {
            widget.hidden = true;
            if (sseSource) { sseSource.close(); sseSource = null; }
        });
    }

    if (convSelect) {
        convSelect.addEventListener('change', async function () {
            activeConvId = Number(convSelect.value || 0);
            await loadMessages(activeConvId);
        });
    }

    if (form) {
        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            const text = (msgInput ? msgInput.value : '').trim();
            if (!text) return;

            const body = new URLSearchParams();
            body.set('_csrf_token', csrfToken);
            body.set('conversation_id', String(activeConvId));
            body.set('message', text);
            const gn = document.getElementById('lcGuestName');
            const ge = document.getElementById('lcGuestEmail');
            if (gn) body.set('guest_name', gn.value);
            if (ge) body.set('guest_email', ge.value);

            const res = await fetch(baseUrl + '/chat/send', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' },
                body: body.toString(),
                credentials: 'same-origin'
            });
            const data = await res.json();
            if (!data.ok) {
                alert(data.error || 'Gagal mengirim pesan.');
                return;
            }
            if (msgInput) msgInput.value = '';
            const isNew = activeConvId !== Number(data.conversation.id);
            activeConvId = Number(data.conversation.id);
            appendMessage(data.message);
            if (isNew) {
                await loadConversations();
                if (convSelect) convSelect.value = String(activeConvId);
                startSse(activeConvId);
            }
        });
    }

    if (endBtn) {
        endBtn.addEventListener('click', async function () {
            if (!activeConvId) return;
            const body = new URLSearchParams({ _csrf_token: csrfToken, conversation_id: String(activeConvId) });
            const res = await fetch(baseUrl + '/chat/close', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' },
                body: body.toString(),
                credentials: 'same-origin'
            });
            const data = await res.json();
            if (!data.ok) {
                alert(data.error || 'Gagal mengakhiri percakapan.');
                return;
            }
            updateButtons('closed', false);
            await loadConversations();
        });
    }

    if (reopenBtn) {
        reopenBtn.addEventListener('click', async function () {
            if (!activeConvId) return;
            const body = new URLSearchParams({ _csrf_token: csrfToken, conversation_id: String(activeConvId) });
            const res = await fetch(baseUrl + '/chat/reopen', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' },
                body: body.toString(),
                credentials: 'same-origin'
            });
            const data = await res.json();
            if (!data.ok) {
                alert(data.error || 'Gagal membuka kembali percakapan.');
                return;
            }
            updateButtons('waiting_admin', false);
            await loadConversations();
            startSse(activeConvId);
        });
    }
})();
