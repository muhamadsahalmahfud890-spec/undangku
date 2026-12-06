<?php
$activeMenu = 'support_chat';
$conversations = $conversations ?? [];
$activeConv = $activeConv ?? null;
$messages = $messages ?? [];
$q = $q ?? '';
$status = $status ?? '';
$date = $date ?? '';
$csStatus = $csStatus ?? [];
$statusLabelMap = [
    'waiting_admin' => 'Menunggu Balasan',
    'waiting_user' => 'Dibalas Admin',
    'open' => 'Terbuka',
    'closed' => 'Selesai',
];
?>
<div class="dashboard-layout">
    <?php include __DIR__ . '/../_sidebar.php'; ?>
    <div class="dash-main">
        <div class="dash-header">
            <div>
                <h1>Live Chat Customer Service</h1>
                <p>Semua admin dapat melihat dan membalas seluruh percakapan (tanpa penugasan dan tanpa penghapusan riwayat).</p>
            </div>
            <span class="badge-status"><?= e($csStatus['status_label_id'] ?? 'Online') ?></span>
        </div>

        <form method="GET" action="<?= e(url('/admin/chat')) ?>" class="card" style="display:flex;gap:0.75rem;flex-wrap:wrap;align-items:end;margin-bottom:1rem;">
            <div class="form-group" style="flex:1;min-width:200px;margin:0;">
                <label for="chatSearch">Cari Nama / Isi Pesan</label>
                <input id="chatSearch" type="text" name="q" value="<?= e($q) ?>" placeholder="Nama pelanggan, kode chat, atau isi pesan...">
            </div>
            <div class="form-group" style="min-width:170px;margin:0;">
                <label for="chatStatus">Status</label>
                <select id="chatStatus" name="status">
                    <option value="">Semua Status</option>
                    <?php foreach ($statusLabelMap as $stKey => $stLbl): ?>
                        <option value="<?= e($stKey) ?>" <?= $status === $stKey ? 'selected' : '' ?>><?= e($stLbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="min-width:160px;margin:0;">
                <label for="chatDate">Tanggal</label>
                <input id="chatDate" type="date" name="date" value="<?= e($date) ?>">
            </div>
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="<?= e(url('/admin/chat')) ?>" class="btn btn-outline">Reset</a>
        </form>

        <div class="admin-chat-grid">
            <div class="card admin-chat-list">
                <h3>Daftar Percakapan (<?= count($conversations) ?>)</h3>
                <?php if ($conversations === []): ?>
                    <p class="text-muted">Belum ada percakapan yang cocok.</p>
                <?php else: ?>
                    <div class="chat-conv-items">
                        <?php foreach ($conversations as $c): ?>
                            <?php
                            $cid = (int) $c['id'];
                            $displayName = trim((string) ($c['user_name'] ?? $c['guest_name'] ?? 'Pengunjung'));
                            $st = (string) ($c['status'] ?? 'open');
                            $isSelected = $activeConv !== null && (int) $activeConv['id'] === $cid;
                            ?>
                            <a href="<?= e(url('/admin/chat?id=' . $cid . '&q=' . urlencode($q) . '&status=' . urlencode($status) . '&date=' . urlencode($date))) ?>"
                               class="chat-conv-item <?= $isSelected ? 'active' : '' ?>">
                                <div style="display:flex;justify-content:space-between;gap:0.5rem;">
                                    <strong><?= e($displayName) ?></strong>
                                    <span class="badge-status"><?= e($statusLabelMap[$st] ?? $st) ?></span>
                                </div>
                                <div class="text-muted" style="font-size:0.82rem;">
                                    <?= e($c['conversation_code']) ?> • <?= e((string) ($c['last_message_at'] ?? $c['created_at'])) ?>
                                </div>
                                <div style="font-size:0.86rem;margin-top:0.25rem;color:var(--text);">
                                    <?= e(mb_substr((string) ($c['last_message_preview'] ?? ''), 0, 70)) ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card admin-chat-thread" id="adminChatThread"
                 data-conv-id="<?= $activeConv !== null ? (int) $activeConv['id'] : 0 ?>"
                 data-base-url="<?= e(url('/')) ?>"
                 data-csrf="<?= e(\Core\Csrf::token()) ?>">
                <?php if ($activeConv === null): ?>
                    <p class="text-muted">Pilih percakapan di sebelah kiri untuk membaca dan membalas pesan.</p>
                <?php else: ?>
                    <?php
                    $activeName = trim((string) ($activeConv['user_name'] ?? $activeConv['guest_name'] ?? 'Pengunjung'));
                    $activeEmail = trim((string) ($activeConv['user_email'] ?? $activeConv['guest_email'] ?? '-'));
                    $activeSt = (string) ($activeConv['status'] ?? 'open');
                    ?>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:0.75rem;border-bottom:1px solid var(--border);padding-bottom:0.75rem;margin-bottom:0.75rem;">
                        <div>
                            <h3 style="margin:0;"><?= e($activeName) ?> (<?= e($activeConv['conversation_code']) ?>)</h3>
                            <small class="text-muted">Email: <?= e($activeEmail) ?> • Status: <span id="adminActiveStatus"><?= e($statusLabelMap[$activeSt] ?? $activeSt) ?></span></small>
                        </div>
                        <form method="POST" action="<?= e(url('/admin/chat/' . (int) $activeConv['id'] . '/close')) ?>" id="adminCloseChatForm">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline btn-sm">Akhiri Percakapan</button>
                        </form>
                    </div>

                    <div id="adminChatMessages" class="lc-messages" style="height:340px;margin-bottom:0.75rem;">
                        <?php foreach ($messages as $m): ?>
                            <div class="lc-msg <?= ($m['sender_type'] ?? '') === 'admin' ? 'lc-msg-admin' : 'lc-msg-user' ?>" data-msg-id="<?= (int) $m['id'] ?>">
                                <div class="lc-msg-meta">
                                    <?= e(($m['sender_type'] ?? '') === 'admin' ? ($m['admin_name'] ?? 'Admin') : $activeName) ?> • <?= e((string) ($m['created_at'] ?? '')) ?>
                                </div>
                                <div class="lc-msg-text"><?= nl2br(e((string) ($m['message'] ?? ''))) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <form method="POST" action="<?= e(url('/admin/chat/' . (int) $activeConv['id'] . '/reply')) ?>" id="adminReplyForm" style="display:flex;gap:0.5rem;">
                        <?= csrf_field() ?>
                        <input type="text" name="message" id="adminReplyInput" placeholder="Tulis balasan untuk pelanggan..." required style="flex:1;">
                        <button type="submit" class="btn btn-primary">Kirim Balasan</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const thread = document.getElementById('adminChatThread');
    const msgBox = document.getElementById('adminChatMessages');
    const replyForm = document.getElementById('adminReplyForm');
    const replyInput = document.getElementById('adminReplyInput');
    if (!thread || !msgBox) return;

    const convId = Number(thread.dataset.convId || 0);
    const baseUrl = (thread.dataset.baseUrl || '').replace(/\/$/, '');
    const csrfToken = thread.dataset.csrf || '';
    if (!convId) return;

    let lastId = 0;
    msgBox.querySelectorAll('[data-msg-id]').forEach(function (el) {
        lastId = Math.max(lastId, Number(el.getAttribute('data-msg-id') || 0));
    });
    msgBox.scrollTop = msgBox.scrollHeight;

    function appendAdminMsg(m) {
        if (!m || !m.id || msgBox.querySelector('[data-msg-id="' + m.id + '"]')) return;
        lastId = Math.max(lastId, Number(m.id));
        const div = document.createElement('div');
        const isAdmin = m.sender_type === 'admin';
        div.className = 'lc-msg ' + (isAdmin ? 'lc-msg-admin' : 'lc-msg-user');
        div.setAttribute('data-msg-id', String(m.id));
        div.innerHTML = '<div class="lc-msg-meta"></div><div class="lc-msg-text"></div>';
        div.querySelector('.lc-msg-meta').textContent = (isAdmin ? (m.admin_name || 'Admin') : (m.user_name || 'Pelanggan')) + ' • ' + (m.created_at || '');
        div.querySelector('.lc-msg-text').textContent = m.message || '';
        msgBox.appendChild(div);
        msgBox.scrollTop = msgBox.scrollHeight;
    }

    if (typeof EventSource !== 'undefined') {
        const es = new EventSource(baseUrl + '/admin/chat/stream?conversation_id=' + convId + '&last_id=' + lastId);
        es.addEventListener('message', function (e) {
            try { appendAdminMsg(JSON.parse(e.data)); } catch (_) {}
        });
    }

    if (replyForm) {
        replyForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            const text = (replyInput ? replyInput.value : '').trim();
            if (!text) return;
            const body = new URLSearchParams({ _csrf_token: csrfToken, message: text });
            const res = await fetch(replyForm.action, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' },
                body: body.toString(),
                credentials: 'same-origin'
            });
            const data = await res.json();
            if (data.ok) {
                if (replyInput) replyInput.value = '';
                appendAdminMsg(data.message);
                const stEl = document.getElementById('adminActiveStatus');
                if (stEl) stEl.textContent = 'Dibalas Admin';
            }
        });
    }
})();
</script>
