<?php

declare(strict_types=1);

namespace Services;

use Core\Database;
use DateTimeInterface;
use Models\LiveChatConversation;
use Models\LiveChatMessage;

/**
 * Layanan Live Chat real-time (SSE bawaan + adapter opsional Pusher Channels untuk Shared Hosting).
 * - Semua admin melihat semua percakapan (tanpa penugasan).
 * - Admin tidak dapat menghapus percakapan.
 * - Pelanggan dapat mengakhiri percakapan hanya setelah admin membalas.
 * - Percakapan yang dibuka kembali memakai riwayat yang sama.
 */
final class LiveChatService
{
    private LiveChatConversation $convModel;
    private LiveChatMessage $msgModel;
    private SupportScheduleService $scheduleService;

    public function __construct()
    {
        $this->convModel = new LiveChatConversation();
        $this->msgModel = new LiveChatMessage();
        $this->scheduleService = new SupportScheduleService();
    }

    public function isPusherConfigured(): bool
    {
        $cfg = (array) config('services.pusher', []);
        return trim((string) ($cfg['app_id'] ?? '')) !== ''
            && trim((string) ($cfg['key'] ?? '')) !== ''
            && trim((string) ($cfg['secret'] ?? '')) !== '';
    }

    /**
     * Mengambil riwayat percakapan pelanggan selama 30 hari terakhir.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCustomerConversations(?int $userId, ?string $guestToken): array
    {
        $tokenHash = $guestToken !== null && $guestToken !== '' ? hash('sha256', $guestToken) : null;

        if ($userId !== null && $userId > 0 && $tokenHash !== null) {
            $sql = 'SELECT c.*,
                           (SELECT COUNT(*) FROM live_chat_messages m WHERE m.conversation_id = c.id AND m.sender_type = "admin") AS admin_reply_count
                    FROM live_chat_conversations c
                    WHERE (c.user_id = :uid OR c.guest_token_hash = :th)
                      AND c.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                    ORDER BY COALESCE(c.last_message_at, c.created_at) DESC
                    LIMIT 50';
            return Database::query($sql, ['uid' => $userId, 'th' => $tokenHash])->fetchAll();
        }

        if ($userId !== null && $userId > 0) {
            $sql = 'SELECT c.*,
                           (SELECT COUNT(*) FROM live_chat_messages m WHERE m.conversation_id = c.id AND m.sender_type = "admin") AS admin_reply_count
                    FROM live_chat_conversations c
                    WHERE c.user_id = :uid
                      AND c.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                    ORDER BY COALESCE(c.last_message_at, c.created_at) DESC
                    LIMIT 50';
            return Database::query($sql, ['uid' => $userId])->fetchAll();
        }

        if ($tokenHash !== null) {
            $sql = 'SELECT c.*,
                           (SELECT COUNT(*) FROM live_chat_messages m WHERE m.conversation_id = c.id AND m.sender_type = "admin") AS admin_reply_count
                    FROM live_chat_conversations c
                    WHERE c.guest_token_hash = :th
                      AND c.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                    ORDER BY COALESCE(c.last_message_at, c.created_at) DESC
                    LIMIT 50';
            return Database::query($sql, ['th' => $tokenHash])->fetchAll();
        }

        return [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getMessages(int $conversationId, int $afterId = 0): array
    {
        return Database::query(
            'SELECT m.*, u.full_name AS user_name, a.name AS admin_name
             FROM live_chat_messages m
             LEFT JOIN users u ON u.id = m.sender_user_id
             LEFT JOIN admins a ON a.id = m.sender_admin_id
             WHERE m.conversation_id = :cid AND m.id > :after_id
             ORDER BY m.id ASC',
            ['cid' => $conversationId, 'after_id' => $afterId]
        )->fetchAll();
    }

    public function findOwnedConversation(int $conversationId, ?int $userId, ?string $guestToken): ?array
    {
        $conv = $this->convModel->find($conversationId);
        if ($conv === null) {
            return null;
        }

        if ($userId !== null && $userId > 0 && (int) ($conv['user_id'] ?? 0) === $userId) {
            return $conv;
        }

        $tokenHash = $guestToken !== null && $guestToken !== '' ? hash('sha256', $guestToken) : '';
        if ($tokenHash !== '' && hash_equals((string) ($conv['guest_token_hash'] ?? ''), $tokenHash)) {
            return $conv;
        }

        return null;
    }

    /**
     * @return array{ok: bool, error?: string, conversation?: array<string, mixed>, message?: array<string, mixed>}
     */
    public function sendCustomerMessage(
        ?int $userId,
        ?string $guestToken,
        string $guestName,
        string $guestEmail,
        ?int $conversationId,
        string $message,
        ?DateTimeInterface $now = null
    ): array {
        $status = $this->scheduleService->getStatus($now);
        if (!$status['is_online']) {
            return ['ok' => false, 'error' => $status['detail_id']];
        }

        $message = trim($message);
        if ($message === '') {
            return ['ok' => false, 'error' => 'Pesan tidak boleh kosong.'];
        }

        $nowStr = date('Y-m-d H:i:s');
        $conv = null;

        if ($conversationId !== null && $conversationId > 0) {
            $conv = $this->findOwnedConversation($conversationId, $userId, $guestToken);
            if ($conv === null) {
                return ['ok' => false, 'error' => 'Percakapan tidak ditemukan.'];
            }
        }

        if ($conv === null) {
            $code = 'CHAT-' . strtoupper(bin2hex(random_bytes(4)));
            $tokenHash = $guestToken !== null && $guestToken !== '' ? hash('sha256', $guestToken) : null;
            $newId = $this->convModel->create([
                'conversation_code' => $code,
                'user_id' => ($userId !== null && $userId > 0) ? $userId : null,
                'guest_name' => $guestName !== '' ? mb_substr($guestName, 0, 120) : null,
                'guest_email' => $guestEmail !== '' ? mb_substr($guestEmail, 0, 191) : null,
                'guest_token_hash' => $tokenHash,
                'assigned_admin_id' => null,
                'subject' => mb_substr($message, 0, 120),
                'status' => 'waiting_admin',
                'last_message_at' => $nowStr,
            ]);
            $conv = $this->convModel->find($newId);
        } else {
            $update = [
                'status' => 'waiting_admin',
                'last_message_at' => $nowStr,
                'closed_at' => null,
            ];
            if (($conv['status'] ?? '') === 'closed') {
                $update['reopened_at'] = $nowStr;
            }
            $this->convModel->update((int) $conv['id'], $update);
            $conv = $this->convModel->find((int) $conv['id']);
        }

        $convId = (int) ($conv['id'] ?? 0);
        $msgId = $this->msgModel->create([
            'conversation_id' => $convId,
            'sender_type' => ($userId !== null && $userId > 0) ? 'user' : 'guest',
            'sender_user_id' => ($userId !== null && $userId > 0) ? $userId : null,
            'sender_admin_id' => null,
            'message' => $message,
            'is_read' => 0,
        ]);

        $msgRow = $this->msgModel->find($msgId) ?? [];
        $this->triggerPusher('chat-' . $convId, 'message', $msgRow);

        return ['ok' => true, 'conversation' => $conv ?? [], 'message' => $msgRow];
    }

    /**
     * @return array{ok: bool, error?: string, conversation?: array<string, mixed>}
     */
    public function closeByCustomer(int $conversationId, ?int $userId, ?string $guestToken): array
    {
        $conv = $this->findOwnedConversation($conversationId, $userId, $guestToken);
        if ($conv === null) {
            return ['ok' => false, 'error' => 'Percakapan tidak ditemukan.'];
        }

        $adminReplies = (int) (Database::query(
            "SELECT COUNT(*) FROM live_chat_messages WHERE conversation_id = :cid AND sender_type = 'admin'",
            ['cid' => $conversationId]
        )->fetchColumn() ?: 0);

        if ($adminReplies <= 0) {
            return ['ok' => false, 'error' => 'Percakapan hanya dapat diakhiri setelah admin membalas.'];
        }

        $this->convModel->update($conversationId, [
            'status' => 'closed',
            'closed_at' => date('Y-m-d H:i:s'),
        ]);

        return ['ok' => true, 'conversation' => $this->convModel->find($conversationId) ?? []];
    }

    /**
     * @return array{ok: bool, error?: string, conversation?: array<string, mixed>}
     */
    public function reopenByCustomer(int $conversationId, ?int $userId, ?string $guestToken, ?DateTimeInterface $now = null): array
    {
        $status = $this->scheduleService->getStatus($now);
        if (!$status['is_online']) {
            return ['ok' => false, 'error' => $status['detail_id']];
        }

        $conv = $this->findOwnedConversation($conversationId, $userId, $guestToken);
        if ($conv === null) {
            return ['ok' => false, 'error' => 'Percakapan tidak ditemukan.'];
        }

        $this->convModel->update($conversationId, [
            'status' => 'waiting_admin',
            'closed_at' => null,
            'reopened_at' => date('Y-m-d H:i:s'),
        ]);

        return ['ok' => true, 'conversation' => $this->convModel->find($conversationId) ?? []];
    }

    /**
     * Semua admin melihat semua percakapan (tanpa penugasan).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAdminConversations(string $q = '', string $status = '', string $date = ''): array
    {
        $where = ['1=1'];
        $params = [];

        $q = trim($q);
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = '(COALESCE(u.full_name, c.guest_name, "") LIKE :q1
                         OR COALESCE(u.email, c.guest_email, "") LIKE :q2
                         OR c.conversation_code LIKE :q3
                         OR EXISTS (SELECT 1 FROM live_chat_messages m WHERE m.conversation_id = c.id AND m.message LIKE :q4))';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }

        $status = trim($status);
        if (in_array($status, ['open', 'waiting_admin', 'waiting_user', 'closed'], true)) {
            $where[] = 'c.status = :status';
            $params['status'] = $status;
        }

        $date = trim($date);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            $where[] = 'DATE(COALESCE(c.last_message_at, c.created_at)) = :cdate';
            $params['cdate'] = $date;
        }

        $sql = 'SELECT c.*,
                       u.full_name AS user_name,
                       u.email AS user_email,
                       (SELECT m.message FROM live_chat_messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_message_preview,
                       (SELECT COUNT(*) FROM live_chat_messages m WHERE m.conversation_id = c.id AND m.sender_type IN ("user","guest") AND m.is_read = 0) AS unread_count
                FROM live_chat_conversations c
                LEFT JOIN users u ON u.id = c.user_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY FIELD(c.status, "waiting_admin", "open", "waiting_user", "closed"), COALESCE(c.last_message_at, c.created_at) DESC
                LIMIT 100';

        return Database::query($sql, $params)->fetchAll();
    }

    /**
     * @return array{ok: bool, error?: string, conversation?: array<string, mixed>, message?: array<string, mixed>}
     */
    public function sendAdminReply(int $conversationId, int $adminId, string $message): array
    {
        $conv = $this->convModel->find($conversationId);
        if ($conv === null) {
            return ['ok' => false, 'error' => 'Percakapan tidak ditemukan.'];
        }

        $message = trim($message);
        if ($message === '') {
            return ['ok' => false, 'error' => 'Balasan tidak boleh kosong.'];
        }

        $nowStr = date('Y-m-d H:i:s');
        $msgId = $this->msgModel->create([
            'conversation_id' => $conversationId,
            'sender_type' => 'admin',
            'sender_user_id' => null,
            'sender_admin_id' => $adminId,
            'message' => $message,
            'is_read' => 0,
        ]);

        Database::query(
            "UPDATE live_chat_messages SET is_read = 1, read_at = :now WHERE conversation_id = :cid AND sender_type IN ('user', 'guest') AND is_read = 0",
            ['now' => $nowStr, 'cid' => $conversationId]
        );

        $this->convModel->update($conversationId, [
            'status' => 'waiting_user',
            'last_message_at' => $nowStr,
            'closed_at' => null,
        ]);

        $msgRow = $this->msgModel->find($msgId) ?? [];
        $this->triggerPusher('chat-' . $conversationId, 'message', $msgRow);

        return [
            'ok' => true,
            'conversation' => $this->convModel->find($conversationId) ?? [],
            'message' => $msgRow,
        ];
    }

    /**
     * @return array{ok: bool, error?: string, conversation?: array<string, mixed>}
     */
    public function closeByAdmin(int $conversationId, int $adminId): array
    {
        $conv = $this->convModel->find($conversationId);
        if ($conv === null) {
            return ['ok' => false, 'error' => 'Percakapan tidak ditemukan.'];
        }

        $this->convModel->update($conversationId, [
            'status' => 'closed',
            'closed_at' => date('Y-m-d H:i:s'),
        ]);

        (new AuditService())->log('admin', $adminId, 'live_chat_closed', 'live_chat_conversations', $conversationId);

        return ['ok' => true, 'conversation' => $this->convModel->find($conversationId) ?? []];
    }

    /**
     * Adapter trigger real-time opsional untuk Pusher Channels (Shared Hosting).
     * Jika tidak dikonfigurasi, SSE (/chat/stream & /admin/chat/stream) menangani push real-time.
     *
     * @param array<string, mixed> $payload
     */
    private function triggerPusher(string $channel, string $event, array $payload): void
    {
        if (!$this->isPusherConfigured()) {
            return;
        }

        $cfg = (array) config('services.pusher', []);
        $appId = (string) ($cfg['app_id'] ?? '');
        $key = (string) ($cfg['key'] ?? '');
        $secret = (string) ($cfg['secret'] ?? '');
        $cluster = (string) ($cfg['cluster'] ?? 'ap1');

        $body = json_encode([
            'name' => $event,
            'channels' => [$channel],
            'data' => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ], JSON_UNESCAPED_UNICODE);

        if (!is_string($body)) {
            return;
        }

        $path = "/apps/{$appId}/events";
        $query = [
            'auth_key' => $key,
            'auth_timestamp' => (string) time(),
            'auth_version' => '1.0',
            'body_md5' => md5($body),
        ];
        ksort($query);
        $queryString = http_build_query($query);
        $sig = hash_hmac('sha256', "POST\n{$path}\n{$queryString}", $secret);

        $url = "https://api-{$cluster}.pusher.com{$path}?{$queryString}&auth_signature={$sig}";
        $ch = curl_init($url);
        if ($ch !== false) {
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 3,
            ]);
            @curl_exec($ch);
            curl_close($ch);
        }
    }
}
