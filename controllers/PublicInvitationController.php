<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\Flash;
use Core\View;
use Models\DigitalEnvelope;
use Models\GuestbookEntry;
use Models\Invitation;
use Models\InvitationEvent;
use Models\InvitationPhoto;
use Models\MusicCatalog;
use Models\Template;
use Services\InvitationEditorService;
use Services\RateLimiter;
use Services\RecaptchaService;
use Services\RsvpService;

/**
 * Controller halaman undangan digital publik berdasarkan slug unik.
 * Tamu dapat mengakses tanpa login setelah pembayaran disetujui.
 */
final class PublicInvitationController
{
    private Invitation $invitationModel;
    private RsvpService $rsvpService;
    private RecaptchaService $recaptcha;
    private RateLimiter $rateLimiter;

    public function __construct()
    {
        $this->invitationModel = new Invitation();
        $this->rsvpService = new RsvpService();
        $this->recaptcha = new RecaptchaService();
        $this->rateLimiter = new RateLimiter();
    }

    /** @param array<string, string> $params */
    public function show(array $params): void
    {
        $slug = trim((string) ($params['slug'] ?? ''));
        $invitation = $this->invitationModel->findBySlug($slug);

        if ($invitation === null || ($invitation['status'] ?? '') === 'draft') {
            (new ErrorController())->notFound();
            return;
        }

        if ($this->isInvitationExpired($invitation)) {
            if (($invitation['status'] ?? '') === 'published') {
                $this->invitationModel->update((int) $invitation['id'], ['status' => 'expired']);
            }
            View::render('public/expired', [
                'invitation' => $invitation,
            ], null);
            return;
        }

        if (($invitation['status'] ?? '') !== 'published') {
            (new ErrorController())->notFound();
            return;
        }

        $invitationId = (int) $invitation['id'];
        Database::query('UPDATE invitations SET view_count = view_count + 1 WHERE id = :id', ['id' => $invitationId]);

        $lang = strtolower(trim((string) ($_GET['lang'] ?? $invitation['default_lang'] ?? 'id')));
        if (!in_array($lang, ['id', 'en'], true)) {
            $lang = 'id';
        }

        $template = (new Template())->find((int) $invitation['template_id']);
        $events = (new InvitationEvent())->findAll(['invitation_id' => $invitationId], 'sort_order ASC', 20);
        $photos = (new InvitationPhoto())->findAll(['invitation_id' => $invitationId], 'sort_order ASC', 10);
        $envelopes = (new DigitalEnvelope())->findAll(['invitation_id' => $invitationId, 'is_active' => 1], 'sort_order ASC', 20);
        $guestbook = (new GuestbookEntry())->findAll(['invitation_id' => $invitationId, 'is_approved' => 1], 'id DESC', 100);
        $music = !empty($invitation['music_id']) ? (new MusicCatalog())->find((int) $invitation['music_id']) : null;

        $caps = (new InvitationEditorService())->resolvePackageCapabilities(
            $invitation['package_id'] !== null ? (int) $invitation['package_id'] : null
        );
        $features = $caps['features'];

        $stories = json_decode((string) ($invitation['love_story_json'] ?? '[]'), true);
        $contact = json_decode((string) ($invitation['contact_info_json'] ?? '{}'), true);
        $translations = json_decode((string) ($invitation['translations_json'] ?? '{}'), true);

        $maxGuests = $invitation['rsvp_max_guests'] !== null ? (int) $invitation['rsvp_max_guests'] : null;
        $quota = $this->rsvpService->getQuotaSummary($invitationId, $maxGuests);

        $rsvpToken = trim((string) ($_GET['rsvp_token'] ?? ($_SESSION['rsvp_tokens'][$invitationId] ?? '')));
        $existingRsvp = null;
        if ($rsvpToken !== '') {
            $existingRsvp = Database::query(
                'SELECT * FROM rsvps WHERE invitation_id = :inv_id AND verification_token_hash = :th LIMIT 1',
                ['inv_id' => $invitationId, 'th' => hash('sha256', $rsvpToken)]
            )->fetch();
            if (!is_array($existingRsvp)) {
                $existingRsvp = null;
                $rsvpToken = '';
            }
        }

        View::render('public/invitation', [
            'invitation' => $invitation,
            'template' => $template,
            'events' => $events,
            'photos' => $photos,
            'envelopes' => $envelopes,
            'guestbook' => $guestbook,
            'music' => ($music !== null && (int) ($music['is_active'] ?? 0) === 1) ? $music : null,
            'features' => $features,
            'stories' => is_array($stories) ? $stories : [],
            'contact' => is_array($contact) ? $contact : [],
            'translations' => is_array($translations) ? $translations : [],
            'lang' => $lang,
            'quota' => $quota,
            'rsvpDeadlinePassed' => !empty($invitation['rsvp_deadline']) && strtotime((string) $invitation['rsvp_deadline']) < time(),
            'rsvpToken' => $rsvpToken,
            'existingRsvp' => $existingRsvp,
            'recaptchaConfigured' => $this->recaptcha->isConfigured(),
            'recaptchaSiteKey' => $this->recaptcha->siteKey(),
        ], null);
    }

    /** @param array<string, string> $params */
    public function submitRsvp(array $params): void
    {
        $slug = trim((string) ($params['slug'] ?? ''));
        $invitation = $this->invitationModel->findBySlug($slug);

        if ($invitation === null || ($invitation['status'] ?? '') !== 'published' || $this->isInvitationExpired($invitation)) {
            (new ErrorController())->notFound();
            return;
        }

        $res = $this->rsvpService->submitOrUpdate($invitation, $_POST, client_ip());
        if (!$res['ok']) {
            Flash::set('error', $res['message']);
            redirect('/' . $slug . '#rsvp');
        }

        $invId = (int) $invitation['id'];
        if (!empty($res['rsvp_token'])) {
            $_SESSION['rsvp_tokens'][$invId] = $res['rsvp_token'];
        }

        Flash::set('success', $res['message']);
        $tokenQuery = !empty($res['rsvp_token']) ? '?rsvp_token=' . urlencode((string) $res['rsvp_token']) : '';
        redirect('/' . $slug . $tokenQuery . '#rsvp');
    }

    /** @param array<string, string> $params */
    public function submitGuestbook(array $params): void
    {
        $slug = trim((string) ($params['slug'] ?? ''));
        $invitation = $this->invitationModel->findBySlug($slug);

        if ($invitation === null || ($invitation['status'] ?? '') !== 'published' || $this->isInvitationExpired($invitation)) {
            (new ErrorController())->notFound();
            return;
        }

        $ip = client_ip();
        $invId = (int) $invitation['id'];

        // Proteksi spam: honeypot field
        if (trim((string) ($_POST['website_hp'] ?? '')) !== '') {
            Flash::set('error', 'Permintaan terdeteksi sebagai spam.');
            redirect('/' . $slug . '#guestbook');
        }

        // Progressive rate limit per IP & slug
        $limit = $this->rateLimiter->check('guestbook_post', $ip, $slug);
        if (!$limit['allowed']) {
            Flash::set('error', 'Terlalu banyak pengiriman ucapan. Silakan tunggu ' . $limit['retry_after'] . ' detik.');
            redirect('/' . $slug . '#guestbook');
        }

        if (!$this->recaptcha->verify($_POST, $ip)) {
            $this->rateLimiter->hit('guestbook_post', $ip, $slug);
            Flash::set('error', 'Verifikasi reCAPTCHA gagal. Silakan centang verifikasi terlebih dahulu.');
            redirect('/' . $slug . '#guestbook');
        }

        $senderName = trim((string) ($_POST['sender_name'] ?? ''));
        $senderRelation = trim((string) ($_POST['sender_relation'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));

        if ($senderName === '' || mb_strlen($senderName) < 2 || $message === '' || mb_strlen($message) < 2) {
            Flash::set('error', 'Nama dan ucapan wajib diisi (minimal 2 karakter).');
            redirect('/' . $slug . '#guestbook');
        }

        if (mb_strlen($message) > 1000) {
            Flash::set('error', 'Ucapan maksimal 1000 karakter.');
            redirect('/' . $slug . '#guestbook');
        }

        $this->rateLimiter->hit('guestbook_post', $ip, $slug);

        (new GuestbookEntry())->create([
            'invitation_id' => $invId,
            'sender_name' => $senderName,
            'sender_relation' => $senderRelation !== '' ? $senderRelation : null,
            'message' => $message,
            'is_approved' => 1,
            'ip_address' => $ip,
        ]);

        Flash::set('success', 'Ucapan Anda telah ditambahkan ke buku tamu.');
        redirect('/' . $slug . '#guestbook');
    }

    /** @param array<string, mixed> $invitation */
    private function isInvitationExpired(array $invitation): bool
    {
        if (($invitation['status'] ?? '') === 'expired') {
            return true;
        }
        if (!empty($invitation['expires_at']) && strtotime((string) $invitation['expires_at']) <= time()) {
            return true;
        }
        return false;
    }
}
