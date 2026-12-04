<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\Flash;
use Core\View;
use Models\DigitalEnvelope;
use Models\Invitation;
use Models\Package;
use Services\CheckoutService;
use Services\InvitationLifecycleService;

/**
 * Controller perpanjangan masa aktif undangan, soft delete oleh pelanggan,
 * serta pengelolaan amplop digital & pengaturan RSVP dari editor.
 */
final class RenewalController
{
    private Invitation $invitationModel;

    public function __construct()
    {
        $this->invitationModel = new Invitation();
    }

    /** @param array<string, string> $params */
    public function showRenew(array $params): void
    {
        $invitation = $this->requireOwned((int) ($params['id'] ?? 0));
        $packages = (new Package())->findAllActiveWithFeatures();
        $renewalOrders = Database::query(
            "SELECT * FROM orders
             WHERE renewal_invitation_id = :inv_id AND order_type = 'renewal' AND deleted_at IS NULL
             ORDER BY id DESC",
            ['inv_id' => (int) $invitation['id']]
        )->fetchAll();

        View::render('dashboard/renew', [
            'pageTitle' => 'Perpanjang Masa Aktif Undangan — ' . config('app.name', 'UndangKu'),
            'invitation' => $invitation,
            'packages' => $packages,
            'renewalOrders' => $renewalOrders,
        ]);
    }

    /** @param array<string, string> $params */
    public function storeRenew(array $params): void
    {
        $invitation = $this->requireOwned((int) ($params['id'] ?? 0));
        $userId = (int) ($_SESSION['auth_user_id'] ?? 0);

        $packageId = (int) ($_POST['package_id'] ?? 0);
        $method = trim((string) ($_POST['payment_method'] ?? 'bank_transfer'));

        $res = (new CheckoutService())->createRenewalOrder($invitation, $userId, $packageId, $method);
        if (!$res['ok']) {
            Flash::set('error', $res['message']);
            redirect('/invitations/' . (int) $invitation['id'] . '/renew');
        }

        Flash::set('success', 'Pesanan perpanjangan dibuat. Silakan selesaikan pembayaran dalam 1x24 jam.');
        redirect('/orders/' . (string) $res['order_number'] . '/pay');
    }

    /** @param array<string, string> $params */
    public function softDelete(array $params): void
    {
        $invitation = $this->requireOwned((int) ($params['id'] ?? 0));
        $userId = (int) ($_SESSION['auth_user_id'] ?? 0);

        if ((new InvitationLifecycleService())->softDeleteByOwner((int) $invitation['id'], $userId)) {
            Flash::set('success', 'Undangan telah dihapus (soft delete). URL publik langsung dinonaktifkan dan data disimpan selama 30 hari.');
        }

        redirect('/dashboard/invitations');
    }

    /** @param array<string, string> $params */
    public function updateRsvpSettings(array $params): void
    {
        $invitation = $this->requireOwned((int) ($params['id'] ?? 0));
        $invId = (int) $invitation['id'];

        $deadlineRaw = trim((string) ($_POST['rsvp_deadline'] ?? ''));
        $maxGuestsRaw = trim((string) ($_POST['rsvp_max_guests'] ?? ''));

        $this->invitationModel->update($invId, [
            'rsvp_deadline' => $deadlineRaw !== '' ? str_replace('T', ' ', $deadlineRaw) : null,
            'rsvp_max_guests' => $maxGuestsRaw !== '' ? max(1, (int) $maxGuestsRaw) : null,
        ]);

        Flash::set('success', 'Pengaturan batas waktu & kuota RSVP disimpan.');
        redirect('/editor/' . $invId);
    }

    /** @param array<string, string> $params */
    public function storeEnvelope(array $params): void
    {
        $invitation = $this->requireOwned((int) ($params['id'] ?? 0));
        $invId = (int) $invitation['id'];

        $channelType = in_array($_POST['channel_type'] ?? '', ['bank', 'ewallet'], true) ? (string) $_POST['channel_type'] : 'bank';
        $provider = trim((string) ($_POST['provider_name'] ?? ''));
        $accNum = trim((string) ($_POST['account_number'] ?? ''));
        $holder = trim((string) ($_POST['account_holder_name'] ?? ''));

        if ($provider === '' || $accNum === '' || $holder === '') {
            Flash::set('error', 'Nama bank/e-wallet, nomor rekening, dan nama pemilik wajib diisi.');
            redirect('/editor/' . $invId);
        }

        (new DigitalEnvelope())->create([
            'invitation_id' => $invId,
            'channel_type' => $channelType,
            'provider_name' => $provider,
            'account_number' => $accNum,
            'account_holder_name' => $holder,
            'is_active' => 1,
        ]);

        Flash::set('success', 'Amplop digital berhasil ditambahkan.');
        redirect('/editor/' . $invId);
    }

    /** @param array<string, string> $params */
    public function deleteEnvelope(array $params): void
    {
        $invitation = $this->requireOwned((int) ($params['id'] ?? 0));
        $invId = (int) $invitation['id'];
        $envId = (int) ($params['envId'] ?? 0);

        $envModel = new DigitalEnvelope();
        $env = $envModel->find($envId);
        if ($env !== null && (int) $env['invitation_id'] === $invId) {
            $envModel->delete($envId);
            Flash::set('success', 'Amplop digital dihapus.');
        }

        redirect('/editor/' . $invId);
    }

    /** @return array<string, mixed> */
    private function requireOwned(int $invitationId): array
    {
        $userId = (int) ($_SESSION['auth_user_id'] ?? 0);
        $inv = $invitationId > 0 ? $this->invitationModel->find($invitationId) : null;
        if ($inv === null || (int) $inv['user_id'] !== $userId) {
            Flash::set('error', 'Undangan tidak ditemukan.');
            redirect('/dashboard/invitations');
        }
        return $inv;
    }
}
