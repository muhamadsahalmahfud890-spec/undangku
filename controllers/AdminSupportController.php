<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\Flash;
use Core\View;
use Models\Admin;
use Models\Holiday;
use Services\AuditService;
use Services\LiveChatService;
use Services\SupportScheduleService;

/**
 * Controller admin untuk Live Chat (semua admin melihat semua percakapan tanpa penugasan & tanpa hapus),
 * pengaturan jadwal layanan CS, hari libur, nomor WhatsApp, dan log pengiriman email.
 */
final class AdminSupportController
{
    private LiveChatService $chat;
    private SupportScheduleService $schedule;
    private AuditService $audit;

    public function __construct()
    {
        $this->chat = new LiveChatService();
        $this->schedule = new SupportScheduleService();
        $this->audit = new AuditService();
    }

    public function chatIndex(): void
    {
        $admin = $this->requireAdmin();
        $q = trim((string) ($_GET['q'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));
        $date = trim((string) ($_GET['date'] ?? ''));
        $selectedId = (int) ($_GET['id'] ?? 0);

        $conversations = $this->chat->getAdminConversations($q, $status, $date);
        if ($selectedId <= 0 && $conversations !== []) {
            $selectedId = (int) ($conversations[0]['id'] ?? 0);
        }

        $activeConv = null;
        $messages = [];
        foreach ($conversations as $c) {
            if ((int) $c['id'] === $selectedId) {
                $activeConv = $c;
                break;
            }
        }
        if ($activeConv === null && $selectedId > 0) {
            $activeConv = Database::query(
                'SELECT c.*, u.full_name AS user_name, u.email AS user_email
                 FROM live_chat_conversations c
                 LEFT JOIN users u ON u.id = c.user_id
                 WHERE c.id = :id LIMIT 1',
                ['id' => $selectedId]
            )->fetch() ?: null;
        }
        if ($activeConv !== null) {
            $messages = $this->chat->getMessages((int) $activeConv['id']);
        }

        View::render('admin/support/chat', [
            'pageTitle' => 'Live Chat Pelanggan — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'conversations' => $conversations,
            'activeConv' => $activeConv,
            'messages' => $messages,
            'q' => $q,
            'status' => $status,
            'date' => $date,
            'csStatus' => $this->schedule->getStatus(),
        ]);
    }

    public function chatConversationsJson(): void
    {
        $this->requireAdmin();
        $q = trim((string) ($_GET['q'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));
        $date = trim((string) ($_GET['date'] ?? ''));

        $this->json([
            'ok' => true,
            'conversations' => $this->chat->getAdminConversations($q, $status, $date),
        ]);
    }

    /** @param array<string, string> $params */
    public function chatMessagesJson(array $params): void
    {
        $this->requireAdmin();
        $convId = (int) ($params['id'] ?? 0);
        $afterId = max(0, (int) ($_GET['after_id'] ?? 0));
        $conv = Database::query('SELECT * FROM live_chat_conversations WHERE id = :id LIMIT 1', ['id' => $convId])->fetch();
        if (!is_array($conv)) {
            $this->json(['ok' => false, 'error' => 'Percakapan tidak ditemukan.'], 404);
            return;
        }

        $this->json([
            'ok' => true,
            'conversation' => $conv,
            'messages' => $this->chat->getMessages($convId, $afterId),
        ]);
    }

    public function chatStream(): void
    {
        $this->requireAdmin();
        $convId = (int) ($_GET['conversation_id'] ?? 0);
        $lastId = max(0, (int) ($_GET['last_id'] ?? 0));
        $once = (string) ($_GET['once'] ?? '') === '1';

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        header('Content-Type: text/event-stream; charset=utf-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('X-Accel-Buffering: no');

        $iterations = $once ? 1 : 30;
        for ($i = 0; $i < $iterations; $i++) {
            if ($convId > 0) {
                $msgs = $this->chat->getMessages($convId, $lastId);
                foreach ($msgs as $msg) {
                    $lastId = max($lastId, (int) ($msg['id'] ?? 0));
                    echo "event: message\n";
                    echo 'data: ' . json_encode($msg, JSON_UNESCAPED_UNICODE) . "\n\n";
                }
            }

            if ($i % 3 === 0) {
                $waiting = (int) (Database::query("SELECT COUNT(*) FROM live_chat_conversations WHERE status = 'waiting_admin'")->fetchColumn() ?: 0);
                echo "event: summary\n";
                echo 'data: ' . json_encode(['waiting_admin_count' => $waiting]) . "\n\n";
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

    /** @param array<string, string> $params */
    public function chatReply(array $params): void
    {
        $admin = $this->requireAdmin();
        $convId = (int) ($params['id'] ?? 0);
        $message = (string) ($_POST['message'] ?? '');

        $res = $this->chat->sendAdminReply($convId, (int) $admin['id'], $message);
        if ($this->wantsJson()) {
            $this->json($res, $res['ok'] ? 200 : 422);
            return;
        }

        Flash::set($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Balasan terkirim.' : ($res['error'] ?? 'Gagal membalas.'));
        redirect('/admin/chat?id=' . $convId);
    }

    /** @param array<string, string> $params */
    public function chatClose(array $params): void
    {
        $admin = $this->requireAdmin();
        $convId = (int) ($params['id'] ?? 0);

        $res = $this->chat->closeByAdmin($convId, (int) $admin['id']);
        if ($this->wantsJson()) {
            $this->json($res, $res['ok'] ? 200 : 422);
            return;
        }

        Flash::set($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Percakapan diakhiri.' : ($res['error'] ?? 'Gagal menutup percakapan.'));
        redirect('/admin/chat?id=' . $convId);
    }

    // --- JADWAL LAYANAN, HARI LIBUR, WHATSAPP, & LOG EMAIL ---
    public function supportIndex(): void
    {
        $admin = $this->requireAdmin();
        $schedules = Database::query('SELECT * FROM customer_service_schedules ORDER BY day_of_week ASC')->fetchAll();
        $holidays = Database::query('SELECT * FROM holidays ORDER BY holiday_date DESC LIMIT 100')->fetchAll();
        $emailLogs = Database::query('SELECT * FROM email_logs ORDER BY id DESC LIMIT 50')->fetchAll();
        $waConfig = $this->schedule->getWhatsappConfig('id');

        View::render('admin/support/settings', [
            'pageTitle' => 'Jadwal CS, Libur & WhatsApp — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'schedules' => $schedules,
            'holidays' => $holidays,
            'emailLogs' => $emailLogs,
            'waConfig' => $waConfig,
            'csStatus' => $this->schedule->getStatus(),
        ]);
    }

    public function saveSchedules(): void
    {
        $admin = $this->requireAdmin();
        $openDays = (array) ($_POST['is_open'] ?? []);
        $openTimes = (array) ($_POST['open_time'] ?? []);
        $closeTimes = (array) ($_POST['close_time'] ?? []);

        for ($dow = 0; $dow <= 6; $dow++) {
            // Sesuai PRD: Hari Minggu selalu Offline dan Live Chat ditutup sepenuhnya
            $isOpen = $dow === 0 ? 0 : (isset($openDays[$dow]) ? 1 : 0);
            $openT = trim((string) ($openTimes[$dow] ?? '08:00'));
            $closeT = trim((string) ($closeTimes[$dow] ?? '20:00'));

            if (preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $openT) !== 1) {
                $openT = '08:00:00';
            } elseif (strlen($openT) === 5) {
                $openT .= ':00';
            }

            if (preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $closeT) !== 1) {
                $closeT = '20:00:00';
            } elseif (strlen($closeT) === 5) {
                $closeT .= ':00';
            }

            Database::query(
                'UPDATE customer_service_schedules
                 SET is_open = :open, open_time = :ot, close_time = :ct
                 WHERE day_of_week = :dow',
                [
                    'open' => $isOpen,
                    'ot' => $isOpen === 1 ? $openT : null,
                    'ct' => $isOpen === 1 ? $closeT : null,
                    'dow' => $dow,
                ]
            );
        }

        $this->audit->log('admin', (int) $admin['id'], 'cs_schedule_updated', 'customer_service_schedules');
        Flash::set('success', 'Jadwal layanan Customer Service berhasil diperbarui.');
        redirect('/admin/support');
    }

    public function storeHoliday(): void
    {
        $admin = $this->requireAdmin();
        $date = trim((string) ($_POST['holiday_date'] ?? ''));
        $nameId = trim((string) ($_POST['name_id'] ?? ''));
        $nameEn = trim((string) ($_POST['name_en'] ?? ''));
        $notes = trim((string) ($_POST['notes'] ?? ''));

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1 || $nameId === '' || $nameEn === '') {
            Flash::set('error', 'Tanggal libur (YYYY-MM-DD) dan nama libur (ID/EN) wajib diisi.');
            redirect('/admin/support');
        }

        $model = new Holiday();
        if ($model->findOneBy('holiday_date', $date) !== null) {
            Flash::set('error', 'Tanggal libur tersebut sudah terdaftar.');
            redirect('/admin/support');
        }

        $id = $model->create([
            'holiday_date' => $date,
            'name_id' => $nameId,
            'name_en' => $nameEn,
            'is_cs_closed' => 1,
            'notes' => $notes !== '' ? $notes : null,
        ]);

        $this->audit->log('admin', (int) $admin['id'], 'holiday_created', 'holidays', $id, null, ['date' => $date]);
        Flash::set('success', 'Hari libur berhasil ditambahkan.');
        redirect('/admin/support');
    }

    /** @param array<string, string> $params */
    public function deleteHoliday(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        if ((new Holiday())->delete($id)) {
            $this->audit->log('admin', (int) $admin['id'], 'holiday_deleted', 'holidays', $id);
            Flash::set('success', 'Hari libur berhasil dihapus.');
        }
        redirect('/admin/support');
    }

    public function saveWhatsapp(): void
    {
        $admin = $this->requireAdmin();
        $number = trim((string) ($_POST['whatsapp_number'] ?? ''));
        $msgId = trim((string) ($_POST['message_id'] ?? ''));
        $msgEn = trim((string) ($_POST['message_en'] ?? ''));

        if ($number === '') {
            Flash::set('error', 'Nomor WhatsApp wajib diisi.');
            redirect('/admin/support');
        }

        $existing = Database::query("SELECT id FROM contact_information WHERE contact_type = 'whatsapp' ORDER BY sort_order ASC, id ASC LIMIT 1")->fetch();
        $digits = preg_replace('/\D+/', '', $number) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }
        $linkUrl = $digits !== '' ? 'https://wa.me/' . $digits : null;

        if (is_array($existing)) {
            Database::query(
                'UPDATE contact_information SET value = :v, link_url = :u, is_active = 1 WHERE id = :id',
                ['v' => $number, 'u' => $linkUrl, 'id' => (int) $existing['id']]
            );
        } else {
            Database::query(
                "INSERT INTO contact_information (contact_type, label_id, label_en, value, link_url, sort_order, is_active)
                 VALUES ('whatsapp', 'WhatsApp Customer Service', 'WhatsApp Customer Service', :v, :u, 1, 1)",
                ['v' => $number, 'u' => $linkUrl]
            );
        }

        $wc = Database::query("SELECT id FROM website_contents WHERE section_key = 'whatsapp_support' AND content_key = 'default_message' LIMIT 1")->fetch();
        if (is_array($wc)) {
            Database::query(
                'UPDATE website_contents SET value_id = :vi, value_en = :ve, updated_by_admin_id = :aid WHERE id = :id',
                ['vi' => $msgId, 've' => $msgEn, 'aid' => (int) $admin['id'], 'id' => (int) $wc['id']]
            );
        } else {
            Database::query(
                "INSERT INTO website_contents (section_key, content_key, value_id, value_en, content_type, is_active, updated_by_admin_id)
                 VALUES ('whatsapp_support', 'default_message', :vi, :ve, 'text', 1, :aid)",
                ['vi' => $msgId, 've' => $msgEn, 'aid' => (int) $admin['id']]
            );
        }

        $this->audit->log('admin', (int) $admin['id'], 'whatsapp_config_updated', 'contact_information');
        Flash::set('success', 'Pengaturan WhatsApp berhasil diperbarui.');
        redirect('/admin/support');
    }

    private function wantsJson(): bool
    {
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        $xhr = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
        return str_contains($accept, 'application/json') || $xhr === 'xmlhttprequest';
    }

    /** @param array<string, mixed> $data */
    private function json(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    /** @return array<string, mixed> */
    private function requireAdmin(): array
    {
        $adminId = (int) ($_SESSION['auth_admin_id'] ?? 0);
        $admin = $adminId > 0 ? (new Admin())->find($adminId) : null;
        if ($admin === null) {
            redirect('/admin/login');
        }
        return $admin;
    }
}
