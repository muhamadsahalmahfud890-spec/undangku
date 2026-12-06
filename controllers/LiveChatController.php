<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Services\LiveChatService;
use Services\SupportScheduleService;

/**
 * Controller API & SSE real-time untuk Live Chat pelanggan dan pengunjung.
 * Kompatibel dengan Apache/XAMPP dan Shared Hosting (SSE + adapter opsional Pusher).
 */
final class LiveChatController
{
    private const GUEST_COOKIE = 'undangku_chat_token';

    private LiveChatService $chat;
    private SupportScheduleService $schedule;

    public function __construct()
    {
        $this->chat = new LiveChatService();
        $this->schedule = new SupportScheduleService();
    }

    public function status(): void
    {
        $lang = current_lang();
        $st = $this->schedule->getStatus();
        $wa = $this->schedule->getWhatsappConfig($lang);

        $this->json([
            'ok' => true,
            'status' => $st,
            'whatsapp' => $wa,
            'pusher' => [
                'enabled' => $this->chat->isPusherConfigured(),
                'key' => (string) config('services.pusher.key', ''),
                'cluster' => (string) config('services.pusher.cluster', 'ap1'),
            ],
        ]);
    }

    public function conversations(): void
    {
        $userId = $this->currentUserId();
        $guestToken = $this->getGuestToken(false);
        $list = $this->chat->getCustomerConversations($userId, $guestToken);

        $this->json([
            'ok' => true,
            'conversations' => $list,
            'status' => $this->schedule->getStatus(),
        ]);
    }

    public function messages(): void
    {
        $convId = (int) ($_GET['conversation_id'] ?? 0);
        $afterId = max(0, (int) ($_GET['after_id'] ?? 0));
        $userId = $this->currentUserId();
        $guestToken = $this->getGuestToken(false);

        $conv = $this->chat->findOwnedConversation($convId, $userId, $guestToken);
        if ($conv === null) {
            $this->json(['ok' => false, 'error' => 'Percakapan tidak ditemukan.'], 404);
            return;
        }

        $messages = $this->chat->getMessages($convId, $afterId);
        $adminReplies = (int) (Database::query(
            "SELECT COUNT(*) FROM live_chat_messages WHERE conversation_id = :cid AND sender_type = 'admin'",
            ['cid' => $convId]
        )->fetchColumn() ?: 0);

        $this->json([
            'ok' => true,
            'conversation' => $conv,
            'messages' => $messages,
            'can_customer_close' => $adminReplies > 0 && ($conv['status'] ?? '') !== 'closed',
        ]);
    }

    public function send(): void
    {
        $userId = $this->currentUserId();
        $guestToken = $userId === null ? $this->getGuestToken(true) : $this->getGuestToken(false);

        $convId = (int) ($_POST['conversation_id'] ?? 0);
        $guestName = trim((string) ($_POST['guest_name'] ?? ''));
        $guestEmail = trim((string) ($_POST['guest_email'] ?? ''));
        $message = (string) ($_POST['message'] ?? '');

        if ($userId === null && $convId <= 0 && $guestName === '') {
            $guestName = 'Pengunjung';
        }

        $res = $this->chat->sendCustomerMessage(
            $userId,
            $guestToken,
            $guestName,
            $guestEmail,
            $convId > 0 ? $convId : null,
            $message
        );

        if (!$res['ok']) {
            $this->json(['ok' => false, 'error' => $res['error'] ?? 'Gagal mengirim pesan.'], 422);
            return;
        }

        $this->json($res);
    }

    public function close(): void
    {
        $convId = (int) ($_POST['conversation_id'] ?? 0);
        $userId = $this->currentUserId();
        $guestToken = $this->getGuestToken(false);

        $res = $this->chat->closeByCustomer($convId, $userId, $guestToken);
        if (!$res['ok']) {
            $this->json(['ok' => false, 'error' => $res['error'] ?? 'Gagal mengakhiri percakapan.'], 422);
            return;
        }

        $this->json($res);
    }

    public function reopen(): void
    {
        $convId = (int) ($_POST['conversation_id'] ?? 0);
        $userId = $this->currentUserId();
        $guestToken = $this->getGuestToken(false);

        $res = $this->chat->reopenByCustomer($convId, $userId, $guestToken);
        if (!$res['ok']) {
            $this->json(['ok' => false, 'error' => $res['error'] ?? 'Gagal membuka kembali percakapan.'], 422);
            return;
        }

        $this->json($res);
    }

    /**
     * Endpoint Server-Sent Events (SSE) real-time tanpa refresh halaman.
     */
    public function stream(): void
    {
        $convId = (int) ($_GET['conversation_id'] ?? 0);
        $lastId = max(0, (int) ($_GET['last_id'] ?? 0));
        $once = (string) ($_GET['once'] ?? '') === '1';

        $userId = $this->currentUserId();
        $guestToken = $this->getGuestToken(false);

        // Lepaskan lock session PHP segera agar request lain tidak terblokir
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        header('Content-Type: text/event-stream; charset=utf-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('X-Accel-Buffering: no');

        $conv = $this->chat->findOwnedConversation($convId, $userId, $guestToken);
        if ($conv === null) {
            echo "event: error\n";
            echo 'data: ' . json_encode(['error' => 'Percakapan tidak ditemukan']) . "\n\n";
            @flush();
            return;
        }

        $iterations = $once ? 1 : 30;
        $lastStatus = (string) ($conv['status'] ?? '');

        for ($i = 0; $i < $iterations; $i++) {
            $newMsgs = $this->chat->getMessages($convId, $lastId);
            foreach ($newMsgs as $msg) {
                $lastId = max($lastId, (int) ($msg['id'] ?? 0));
                echo "event: message\n";
                echo 'data: ' . json_encode($msg, JSON_UNESCAPED_UNICODE) . "\n\n";
            }

            $freshConv = $this->chat->findOwnedConversation($convId, $userId, $guestToken);
            $newStatus = (string) ($freshConv['status'] ?? $lastStatus);
            if ($newStatus !== $lastStatus || $i === 0) {
                $lastStatus = $newStatus;
                $adminReplies = (int) (Database::query(
                    "SELECT COUNT(*) FROM live_chat_messages WHERE conversation_id = :cid AND sender_type = 'admin'",
                    ['cid' => $convId]
                )->fetchColumn() ?: 0);
                echo "event: conv_status\n";
                echo 'data: ' . json_encode([
                    'status' => $newStatus,
                    'can_customer_close' => $adminReplies > 0 && $newStatus !== 'closed',
                ]) . "\n\n";
            }

            if (ob_get_level() > 0) {
                @ob_flush();
            }
            @flush();

            if ($once || connection_aborted() !== 0) {
                break;
            }
            usleep(600000);
        }
    }

    private function currentUserId(): ?int
    {
        $id = (int) ($_SESSION['auth_user_id'] ?? 0);
        return $id > 0 ? $id : null;
    }

    private function getGuestToken(bool $createIfMissing): ?string
    {
        $tok = trim((string) ($_COOKIE[self::GUEST_COOKIE] ?? ''));
        if ($tok !== '' && preg_match('/^[a-f0-9]{32,64}$/', $tok) === 1) {
            return $tok;
        }

        if (!$createIfMissing) {
            return null;
        }

        $tok = bin2hex(random_bytes(24));
        setcookie(self::GUEST_COOKIE, $tok, [
            'expires' => time() + (30 * 86400),
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::GUEST_COOKIE] = $tok;
        return $tok;
    }

    /** @param array<string, mixed> $data */
    private function json(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
