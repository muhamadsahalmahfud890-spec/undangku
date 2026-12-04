<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\Flash;
use Core\View;
use Models\DigitalEnvelope;
use Models\Invitation;
use Models\InvitationEvent;
use Models\InvitationPhoto;
use Models\MusicCatalog;
use Models\Package;
use Models\Template;
use Services\AuditService;
use Services\InvitationEditorService;
use Services\TranslationService;

/**
 * Controller Editor Undangan Digital & Live Preview.
 * Mendukung penyimpanan draft, Auto Save, multiple event sessions, upload & urutan foto,
 * pemilihan musik, penggantian paket sebelum checkout, dan terjemahan server-side ID->EN.
 */
final class InvitationEditorController
{
    private Invitation $invitationModel;
    private InvitationEvent $eventModel;
    private InvitationPhoto $photoModel;
    private Template $templateModel;
    private Package $packageModel;
    private InvitationEditorService $editorService;
    private TranslationService $translationService;
    private AuditService $audit;

    public function __construct()
    {
        $this->invitationModel = new Invitation();
        $this->eventModel = new InvitationEvent();
        $this->photoModel = new InvitationPhoto();
        $this->templateModel = new Template();
        $this->packageModel = new Package();
        $this->editorService = new InvitationEditorService();
        $this->translationService = new TranslationService();
        $this->audit = new AuditService();
    }

    public function createFromTemplate(): void
    {
        $userId = (int) ($_SESSION['auth_user_id'] ?? 0);
        $templateId = (int) ($_POST['template_id'] ?? 0);
        $packageId = (int) ($_POST['package_id'] ?? 0);

        $template = $this->templateModel->find($templateId);
        if ($template === null || ($template['status'] ?? '') !== 'active') {
            Flash::set('error', 'Template tidak aktif atau tidak ditemukan.');
            redirect('/templates');
        }

        if ($packageId <= 0) {
            $activePackages = $this->packageModel->findAll(['status' => 'active'], 'sort_order ASC', 1);
            $packageId = !empty($activePackages[0]['id']) ? (int) $activePackages[0]['id'] : 0;
        } else {
            $pkg = $this->packageModel->find($packageId);
            if ($pkg === null || ($pkg['status'] ?? '') !== 'active') {
                $packageId = 0;
            }
        }

        $slug = 'undangan-' . bin2hex(random_bytes(4));
        $invitationId = $this->invitationModel->create([
            'package_id' => $packageId > 0 ? $packageId : null,
            'user_id' => $userId,
            'template_id' => $templateId,
            'slug' => $slug,
            'title' => 'Undangan Pernikahan',
            'groom_name' => 'Mempelai Pria',
            'bride_name' => 'Mempelai Wanita',
            'opening_quote' => 'Dengan memohon rahmat Tuhan Yang Maha Esa, kami bermaksud menyelenggarakan pernikahan kami.',
            'love_story_json' => json_encode([], JSON_UNESCAPED_UNICODE),
            'contact_info_json' => json_encode(['whatsapp' => '', 'email' => '', 'instagram' => ''], JSON_UNESCAPED_UNICODE),
            'default_lang' => 'id',
            'status' => 'draft',
        ]);

        // Sesi acara awal default
        $this->eventModel->create([
            'invitation_id' => $invitationId,
            'event_type' => 'akad',
            'event_title' => 'Akad Nikah',
            'event_date' => date('Y-m-d', strtotime('+30 days')),
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
            'timezone_label' => 'WIB',
            'venue_name' => 'Lokasi Acara',
            'venue_address' => 'Alamat Lengkap Acara',
            'sort_order' => 1,
        ]);

        $this->audit->log('user', $userId, 'invitation_draft_created', 'invitations', $invitationId, null, [
            'template_id' => $templateId,
            'package_id' => $packageId > 0 ? $packageId : null,
        ]);

        Flash::set('success', 'Draft undangan berhasil dibuat. Silakan lengkapi data Anda di editor.');
        redirect('/editor/' . $invitationId);
    }

    /**
     * @param array<string, string> $params
     */
    public function edit(array $params): void
    {
        $invitation = $this->requireOwnedInvitation((int) ($params['id'] ?? 0));
        $invitationId = (int) $invitation['id'];

        $template = $this->templateModel->find((int) $invitation['template_id']);
        $packages = $this->packageModel->findAllActiveWithFeatures();
        $capabilities = $this->editorService->resolvePackageCapabilities(
            $invitation['package_id'] !== null ? (int) $invitation['package_id'] : null
        );
        $events = $this->eventModel->findAll(['invitation_id' => $invitationId], 'sort_order ASC', 20);
        $photos = $this->photoModel->findAll(['invitation_id' => $invitationId], 'sort_order ASC', 10);
        $envelopes = (new DigitalEnvelope())->findAll(['invitation_id' => $invitationId], 'sort_order ASC', 20);
        $musicTracks = (new MusicCatalog())->findAll(['is_active' => 1], 'title ASC', 100);

        $stories = json_decode((string) ($invitation['love_story_json'] ?? '[]'), true);
        $contact = json_decode((string) ($invitation['contact_info_json'] ?? '{}'), true);
        $translations = json_decode((string) ($invitation['translations_json'] ?? '{}'), true);

        $totalPhotoBytes = 0;
        foreach ($photos as $p) {
            $totalPhotoBytes += (int) ($p['file_size_bytes'] ?? 0);
        }

        View::render('editor/edit', [
            'pageTitle' => 'Editor Undangan — ' . config('app.name', 'UndangKu'),
            'invitation' => $invitation,
            'template' => $template,
            'packages' => $packages,
            'capabilities' => $capabilities,
            'events' => $events,
            'photos' => $photos,
            'envelopes' => $envelopes,
            'totalPhotoBytes' => $totalPhotoBytes,
            'musicTracks' => $musicTracks,
            'stories' => is_array($stories) ? $stories : [],
            'contact' => is_array($contact) ? $contact : [],
            'translations' => is_array($translations) ? $translations : [],
            'translationConfigured' => $this->translationService->isConfigured(),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function saveDraft(array $params): void
    {
        $invitation = $this->requireOwnedInvitation((int) ($params['id'] ?? 0));
        $result = $this->persistDraftPayload($invitation, $_POST);

        if (!$result['ok']) {
            Flash::set('error', $result['message']);
        } else {
            Flash::set('success', 'Draft undangan dan terjemahan berhasil disimpan.');
        }

        redirect('/editor/' . (int) $invitation['id']);
    }

    /**
     * @param array<string, string> $params
     */
    public function autosave(array $params): void
    {
        $invitation = $this->requireOwnedInvitation((int) ($params['id'] ?? 0));
        $rawBody = file_get_contents('php://input');
        $json = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : null;
        $payload = is_array($json) ? $json : $_POST;

        $result = $this->persistDraftPayload($invitation, $payload);
        if (!$result['ok']) {
            json_response(['ok' => false, 'message' => $result['message']], 422);
            return;
        }

        json_response([
            'ok' => true,
            'message' => 'Tersimpan',
            'saved_at' => date('H:i:s'),
            'translations' => $result['translations'] ?? null,
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function changePackage(array $params): void
    {
        $invitation = $this->requireOwnedInvitation((int) ($params['id'] ?? 0));
        $invitationId = (int) $invitation['id'];
        $userId = (int) $invitation['user_id'];

        if ($invitation['order_id'] !== null) {
            Flash::set('error', 'Paket tidak dapat diganti setelah pesanan dibuat.');
            redirect('/editor/' . $invitationId);
        }

        $newPackageId = (int) ($_POST['package_id'] ?? 0);
        $pkg = $this->packageModel->find($newPackageId);
        if ($pkg === null || ($pkg['status'] ?? '') !== 'active') {
            Flash::set('error', 'Paket yang dipilih tidak valid atau tidak aktif.');
            redirect('/editor/' . $invitationId);
        }

        $oldPackageId = $invitation['package_id'];
        $this->invitationModel->update($invitationId, ['package_id' => $newPackageId]);

        $this->audit->log('user', $userId, 'invitation_package_changed', 'invitations', $invitationId, [
            'package_id' => $oldPackageId,
        ], [
            'package_id' => $newPackageId,
        ]);

        Flash::set('success', 'Paket berhasil diganti. Fasilitas editor disesuaikan dan data lama tetap tersimpan.');
        redirect('/editor/' . $invitationId);
    }

    /**
     * @param array<string, string> $params
     */
    public function uploadPhoto(array $params): void
    {
        $invitation = $this->requireOwnedInvitation((int) ($params['id'] ?? 0));
        $invitationId = (int) $invitation['id'];
        $caps = $this->editorService->resolvePackageCapabilities(
            $invitation['package_id'] !== null ? (int) $invitation['package_id'] : null
        );

        if (empty($caps['features']['photo_gallery_module'])) {
            $this->respondPhotoAction($invitationId, false, 'Fasilitas galeri foto tidak tersedia pada paket ini.', 403);
            return;
        }

        $file = $_FILES['photo'] ?? [];
        $res = $this->editorService->validateAndStorePhoto($invitationId, $file, (int) $caps['max_photos']);
        if (!$res['ok']) {
            $this->respondPhotoAction($invitationId, false, $res['message'], 422);
            return;
        }

        $maxOrder = (int) (Database::query(
            'SELECT COALESCE(MAX(sort_order), 0) FROM invitation_photos WHERE invitation_id = :id',
            ['id' => $invitationId]
        )->fetchColumn() ?: 0);

        $photoId = $this->photoModel->create([
            'invitation_id' => $invitationId,
            'photo_type' => 'gallery',
            'file_path' => $res['path'],
            'file_size_bytes' => $res['size'],
            'caption' => trim((string) ($_POST['caption'] ?? '')) ?: null,
            'sort_order' => $maxOrder + 1,
        ]);

        $this->respondPhotoAction($invitationId, true, 'Foto berhasil diunggah.', 200, ['photo_id' => $photoId, 'file_path' => $res['path']]);
    }

    /**
     * @param array<string, string> $params
     */
    public function replacePhoto(array $params): void
    {
        $invitation = $this->requireOwnedInvitation((int) ($params['id'] ?? 0));
        $invitationId = (int) $invitation['id'];
        $photoId = (int) ($params['photoId'] ?? 0);

        $existing = $this->photoModel->find($photoId);
        if ($existing === null || (int) $existing['invitation_id'] !== $invitationId) {
            $this->respondPhotoAction($invitationId, false, 'Foto tidak ditemukan.', 404);
            return;
        }

        $caps = $this->editorService->resolvePackageCapabilities(
            $invitation['package_id'] !== null ? (int) $invitation['package_id'] : null
        );

        $file = $_FILES['photo'] ?? [];
        $res = $this->editorService->validateAndStorePhoto($invitationId, $file, (int) $caps['max_photos'], $photoId);
        if (!$res['ok']) {
            $this->respondPhotoAction($invitationId, false, $res['message'], 422);
            return;
        }

        $this->editorService->deleteLocalPhotoFile((string) $existing['file_path']);
        $this->photoModel->update($photoId, [
            'file_path' => $res['path'],
            'file_size_bytes' => $res['size'],
        ]);

        $this->respondPhotoAction($invitationId, true, 'Foto berhasil diganti.', 200, ['file_path' => $res['path']]);
    }

    /**
     * @param array<string, string> $params
     */
    public function deletePhoto(array $params): void
    {
        $invitation = $this->requireOwnedInvitation((int) ($params['id'] ?? 0));
        $invitationId = (int) $invitation['id'];
        $photoId = (int) ($params['photoId'] ?? 0);

        $existing = $this->photoModel->find($photoId);
        if ($existing !== null && (int) $existing['invitation_id'] === $invitationId) {
            $this->editorService->deleteLocalPhotoFile((string) $existing['file_path']);
            $this->photoModel->delete($photoId);
            $this->respondPhotoAction($invitationId, true, 'Foto berhasil dihapus.');
            return;
        }

        $this->respondPhotoAction($invitationId, false, 'Foto tidak ditemukan.', 404);
    }

    /**
     * @param array<string, string> $params
     */
    public function reorderPhotos(array $params): void
    {
        $invitation = $this->requireOwnedInvitation((int) ($params['id'] ?? 0));
        $invitationId = (int) $invitation['id'];

        $raw = file_get_contents('php://input');
        $json = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        $orderIds = is_array($json['order'] ?? null) ? $json['order'] : ($_POST['order'] ?? []);

        if (!is_array($orderIds) || $orderIds === []) {
            json_response(['ok' => false, 'message' => 'Urutan foto tidak valid.'], 422);
            return;
        }

        Database::beginTransaction();
        try {
            $pos = 1;
            foreach ($orderIds as $pid) {
                $photoId = (int) $pid;
                if ($photoId <= 0) {
                    continue;
                }
                Database::query(
                    'UPDATE invitation_photos SET sort_order = :sort WHERE id = :id AND invitation_id = :inv_id',
                    ['sort' => $pos++, 'id' => $photoId, 'inv_id' => $invitationId]
                );
            }
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }

        json_response(['ok' => true, 'message' => 'Urutan foto disimpan.']);
    }

    /**
     * @param array<string, mixed> $invitation
     * @param array<string, mixed> $payload
     * @return array{ok: bool, message: string, translations?: array<string, mixed>}
     */
    private function persistDraftPayload(array $invitation, array $payload): array
    {
        $invitationId = (int) $invitation['id'];
        $caps = $this->editorService->resolvePackageCapabilities(
            $invitation['package_id'] !== null ? (int) $invitation['package_id'] : null
        );
        $features = $caps['features'];

        $title = trim((string) ($payload['title'] ?? $invitation['title']));
        $groomName = trim((string) ($payload['groom_name'] ?? $invitation['groom_name']));
        $brideName = trim((string) ($payload['bride_name'] ?? $invitation['bride_name']));

        if ($title === '' || $groomName === '' || $brideName === '') {
            return ['ok' => false, 'message' => 'Judul undangan, nama mempelai pria, dan nama mempelai wanita wajib diisi.'];
        }

        $contactInfo = [
            'whatsapp' => trim((string) ($payload['contact_whatsapp'] ?? '')),
            'phone' => trim((string) ($payload['contact_phone'] ?? '')),
            'email' => trim((string) ($payload['contact_email'] ?? '')),
            'instagram' => trim((string) ($payload['contact_instagram'] ?? '')),
        ];

        $updateData = [
            'title' => $title,
            'groom_name' => $groomName,
            'groom_father' => trim((string) ($payload['groom_father'] ?? '')) ?: null,
            'groom_mother' => trim((string) ($payload['groom_mother'] ?? '')) ?: null,
            'bride_name' => $brideName,
            'bride_father' => trim((string) ($payload['bride_father'] ?? '')) ?: null,
            'bride_mother' => trim((string) ($payload['bride_mother'] ?? '')) ?: null,
            'opening_quote' => trim((string) ($payload['opening_quote'] ?? '')) ?: null,
            'contact_info_json' => json_encode($contactInfo, JSON_UNESCAPED_UNICODE),
        ];

        // Fasilitas musik hanya diperbarui jika paket mengizinkan (data lama tetap aman disimpan)
        if (!empty($features['music_module']) && array_key_exists('music_id', $payload)) {
            $musicId = (int) $payload['music_id'];
            $updateData['music_id'] = $musicId > 0 ? $musicId : null;
        }

        // Fasilitas cerita pasangan hanya diperbarui jika paket mengizinkan (data lama tetap aman disimpan)
        if (!empty($features['love_story_module']) && isset($payload['stories']) && is_array($payload['stories'])) {
            $stories = [];
            foreach ($payload['stories'] as $st) {
                if (!is_array($st)) {
                    continue;
                }
                $stTitle = trim((string) ($st['title'] ?? ''));
                $stBody = trim((string) ($st['story'] ?? ''));
                $stYear = trim((string) ($st['year'] ?? ''));
                if ($stTitle === '' && $stBody === '' && $stYear === '') {
                    continue;
                }
                $stories[] = ['year' => $stYear, 'title' => $stTitle, 'story' => $stBody];
            }
            $updateData['love_story_json'] = json_encode($stories, JSON_UNESCAPED_UNICODE);
        }

        Database::beginTransaction();
        try {
            $this->invitationModel->update($invitationId, $updateData);

            // Sesi acara (multiple event sessions)
            if (isset($payload['events']) && is_array($payload['events'])) {
                $existingEvents = $this->eventModel->findAll(['invitation_id' => $invitationId], 'sort_order ASC', 20);
                $allowMulti = !empty($features['multi_event_module']);
                $allowMaps = !empty($features['maps_module']);

                $incomingEvents = array_values(array_filter($payload['events'], static fn ($e): bool => is_array($e)));
                if (!$allowMulti && count($incomingEvents) > 1) {
                    $incomingEvents = [$incomingEvents[0]];
                }

                if ($allowMulti) {
                    Database::query('DELETE FROM invitation_events WHERE invitation_id = :id', ['id' => $invitationId]);
                } elseif (!empty($existingEvents[0]['id'])) {
                    Database::query(
                        'DELETE FROM invitation_events WHERE invitation_id = :inv_id AND id = :id',
                        ['inv_id' => $invitationId, 'id' => (int) $existingEvents[0]['id']]
                    );
                }

                $sort = 1;
                foreach ($incomingEvents as $idx => $ev) {
                    $evTitle = trim((string) ($ev['event_title'] ?? ''));
                    $evDate = trim((string) ($ev['event_date'] ?? ''));
                    $evStart = trim((string) ($ev['start_time'] ?? ''));
                    $venueName = trim((string) ($ev['venue_name'] ?? ''));
                    $venueAddr = trim((string) ($ev['venue_address'] ?? ''));

                    if ($evTitle === '' || $evDate === '' || $evStart === '' || $venueName === '') {
                        continue;
                    }

                    $evType = in_array($ev['event_type'] ?? 'other', ['akad', 'resepsi', 'pemberkatan', 'ngunduh_mantu', 'other'], true)
                        ? (string) $ev['event_type']
                        : 'other';

                    $rawMap = trim((string) ($ev['map_url'] ?? ''));
                    $safeMap = null;
                    if ($allowMaps) {
                        if ($rawMap !== '' && filter_var($rawMap, FILTER_VALIDATE_URL) !== false && preg_match('/^https?:\/\//i', $rawMap) === 1) {
                            $safeMap = $rawMap;
                        }
                    } elseif (isset($existingEvents[$idx]['map_url'])) {
                        $safeMap = $existingEvents[$idx]['map_url'];
                    }

                    $this->eventModel->create([
                        'invitation_id' => $invitationId,
                        'event_type' => $evType,
                        'event_title' => $evTitle,
                        'event_date' => $evDate,
                        'start_time' => strlen($evStart) === 5 ? $evStart . ':00' : $evStart,
                        'end_time' => !empty($ev['end_time']) ? (strlen((string) $ev['end_time']) === 5 ? $ev['end_time'] . ':00' : (string) $ev['end_time']) : null,
                        'timezone_label' => in_array($ev['timezone_label'] ?? 'WIB', ['WIB', 'WITA', 'WIT'], true) ? (string) $ev['timezone_label'] : 'WIB',
                        'venue_name' => $venueName,
                        'venue_address' => $venueAddr !== '' ? $venueAddr : $venueName,
                        'map_url' => $safeMap,
                        'sort_order' => $sort++,
                    ]);
                }
            }

            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }

        // Sinkronisasi terjemahan Bahasa Inggris di server jika konten Indonesia berubah
        $freshInvitation = $this->invitationModel->find($invitationId) ?? $invitation;
        $freshEvents = $this->eventModel->findAll(['invitation_id' => $invitationId], 'sort_order ASC', 20);
        $translations = $this->translationService->syncInvitationTranslations($invitationId, $freshInvitation, $freshEvents);

        return ['ok' => true, 'message' => 'OK', 'translations' => $translations];
    }

    /**
     * @return array<string, mixed>
     */
    private function requireOwnedInvitation(int $invitationId): array
    {
        $userId = (int) ($_SESSION['auth_user_id'] ?? 0);
        $invitation = $invitationId > 0 ? $this->invitationModel->find($invitationId) : null;

        if ($invitation === null || (int) $invitation['user_id'] !== $userId) {
            if ($this->wantsJson()) {
                json_response(['ok' => false, 'message' => 'Undangan tidak ditemukan atau akses ditolak.'], 403);
                exit;
            }
            http_response_code(403);
            Flash::set('error', 'Undangan tidak ditemukan atau bukan milik Anda.');
            redirect('/dashboard/invitations');
        }

        return $invitation;
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function respondPhotoAction(int $invitationId, bool $ok, string $message, int $code = 200, array $extra = []): void
    {
        if ($this->wantsJson()) {
            json_response(array_merge(['ok' => $ok, 'message' => $message], $extra), $code);
            return;
        }

        Flash::set($ok ? 'success' : 'error', $message);
        redirect('/editor/' . $invitationId);
    }

    private function wantsJson(): bool
    {
        $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
        $xhr = (string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
        return str_contains($accept, 'application/json') || strtolower($xhr) === 'xmlhttprequest';
    }
}
