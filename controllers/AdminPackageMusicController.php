<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\Flash;
use Core\View;
use Models\Admin;
use Models\MusicCatalog;
use Models\Package;
use Models\PackageFeature;
use Services\AuditService;

/**
 * Controller admin untuk CRUD paket, fasilitas paket, harga/durasi, serta katalog musik.
 */
final class AdminPackageMusicController
{
    private Package $packageModel;
    private PackageFeature $featureModel;
    private MusicCatalog $musicModel;
    private AuditService $audit;

    public function __construct()
    {
        $this->packageModel = new Package();
        $this->featureModel = new PackageFeature();
        $this->musicModel = new MusicCatalog();
        $this->audit = new AuditService();
    }

    public function packages(): void
    {
        $admin = $this->requireAdmin();
        $packages = Database::query(
            'SELECT p.*,
                    (SELECT COUNT(*) FROM package_features pf WHERE pf.package_id = p.id) AS feature_count
             FROM packages p
             WHERE p.deleted_at IS NULL
             ORDER BY p.sort_order ASC, p.id DESC'
        )->fetchAll();

        View::render('admin/packages/index', [
            'pageTitle' => 'Kelola Paket — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'packages' => $packages,
        ]);
    }

    public function storePackage(): void
    {
        $admin = $this->requireAdmin();

        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
        $nameId = trim((string) ($_POST['name_id'] ?? ''));
        $nameEn = trim((string) ($_POST['name_en'] ?? ''));
        $slug = $this->slugify((string) ($_POST['slug'] ?? '') ?: $nameId);
        $price = max(0, (float) ($_POST['price'] ?? 0));
        $discountRaw = trim((string) ($_POST['discount_price'] ?? ''));
        $discountPrice = $discountRaw !== '' ? max(0, (float) $discountRaw) : null;
        $durationRaw = trim((string) ($_POST['duration_days'] ?? ''));
        $durationDays = $durationRaw !== '' ? max(1, (int) $durationRaw) : null;
        $maxInv = max(1, (int) ($_POST['max_invitations'] ?? 1));
        $maxPhotos = max(1, (int) ($_POST['max_photos'] ?? 10));
        $status = in_array($_POST['status'] ?? 'draft', ['draft', 'active', 'archived'], true) ? (string) $_POST['status'] : 'draft';

        if ($code === '' || $nameId === '' || $nameEn === '' || $slug === '') {
            Flash::set('error', 'Kode, nama (ID/EN), dan slug paket wajib diisi.');
            redirect('/admin/packages');
        }

        if ($this->packageModel->findOneBy('code', $code) !== null || $this->packageModel->findOneBy('slug', $slug) !== null) {
            Flash::set('error', 'Kode atau slug paket sudah digunakan.');
            redirect('/admin/packages');
        }

        $id = $this->packageModel->create([
            'code' => $code,
            'name_id' => $nameId,
            'name_en' => $nameEn,
            'slug' => $slug,
            'description_id' => trim((string) ($_POST['description_id'] ?? '')) ?: null,
            'description_en' => trim((string) ($_POST['description_en'] ?? '')) ?: null,
            'price' => number_format($price, 2, '.', ''),
            'discount_price' => $discountPrice !== null ? number_format($discountPrice, 2, '.', '') : null,
            'currency' => 'IDR',
            'duration_days' => $durationDays,
            'max_invitations' => $maxInv,
            'max_photos' => $maxPhotos,
            'sort_order' => (int) ($_POST['sort_order'] ?? 0),
            'is_recommended' => isset($_POST['is_recommended']) ? 1 : 0,
            'status' => $status,
        ]);

        $this->audit->log('admin', (int) $admin['id'], 'package_created', 'packages', $id, null, ['code' => $code, 'price' => $price]);
        Flash::set('success', 'Paket berhasil ditambahkan.');
        redirect('/admin/packages/' . $id . '/edit');
    }

    /** @param array<string, string> $params */
    public function editPackage(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $package = $this->packageModel->findWithFeatures($id);
        if ($package === null) {
            Flash::set('error', 'Paket tidak ditemukan.');
            redirect('/admin/packages');
        }

        View::render('admin/packages/edit', [
            'pageTitle' => 'Edit Paket & Fasilitas — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'package' => $package,
        ]);
    }

    /** @param array<string, string> $params */
    public function updatePackage(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $existing = $this->packageModel->find($id);
        if ($existing === null) {
            redirect('/admin/packages');
        }

        $nameId = trim((string) ($_POST['name_id'] ?? ''));
        $nameEn = trim((string) ($_POST['name_en'] ?? ''));
        $price = max(0, (float) ($_POST['price'] ?? 0));
        $discountRaw = trim((string) ($_POST['discount_price'] ?? ''));
        $discountPrice = $discountRaw !== '' ? max(0, (float) $discountRaw) : null;
        $durationRaw = trim((string) ($_POST['duration_days'] ?? ''));
        $durationDays = $durationRaw !== '' ? max(1, (int) $durationRaw) : null;
        $status = in_array($_POST['status'] ?? 'draft', ['draft', 'active', 'archived'], true) ? (string) $_POST['status'] : 'draft';

        if ($nameId === '' || $nameEn === '') {
            Flash::set('error', 'Nama paket (ID/EN) wajib diisi.');
            redirect('/admin/packages/' . $id . '/edit');
        }

        $this->packageModel->update($id, [
            'name_id' => $nameId,
            'name_en' => $nameEn,
            'description_id' => trim((string) ($_POST['description_id'] ?? '')) ?: null,
            'description_en' => trim((string) ($_POST['description_en'] ?? '')) ?: null,
            'price' => number_format($price, 2, '.', ''),
            'discount_price' => $discountPrice !== null ? number_format($discountPrice, 2, '.', '') : null,
            'duration_days' => $durationDays,
            'max_invitations' => max(1, (int) ($_POST['max_invitations'] ?? 1)),
            'max_photos' => max(1, (int) ($_POST['max_photos'] ?? 10)),
            'sort_order' => (int) ($_POST['sort_order'] ?? 0),
            'is_recommended' => isset($_POST['is_recommended']) ? 1 : 0,
            'status' => $status,
        ]);

        $this->audit->log('admin', (int) $admin['id'], 'package_updated', 'packages', $id, ['price' => $existing['price']], ['price' => $price, 'status' => $status]);
        Flash::set('success', 'Paket berhasil diperbarui.');
        redirect('/admin/packages/' . $id . '/edit');
    }

    /** @param array<string, string> $params */
    public function deletePackage(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        if ($this->packageModel->softDelete($id)) {
            $this->audit->log('admin', (int) $admin['id'], 'package_deleted', 'packages', $id);
            Flash::set('success', 'Paket berhasil dihapus.');
        }
        redirect('/admin/packages');
    }

    /** @param array<string, string> $params */
    public function storeFeature(array $params): void
    {
        $admin = $this->requireAdmin();
        $packageId = (int) ($params['id'] ?? 0);
        if ($this->packageModel->find($packageId) === null) {
            redirect('/admin/packages');
        }

        $featureKey = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9_]+/', '_', (string) ($_POST['feature_key'] ?? '')), '_'));
        $labelId = trim((string) ($_POST['label_id'] ?? ''));
        $labelEn = trim((string) ($_POST['label_en'] ?? ''));
        $featureVal = trim((string) ($_POST['feature_value'] ?? ''));

        if ($featureKey === '' || $labelId === '' || $labelEn === '') {
            Flash::set('error', 'Kode fitur dan label (ID/EN) wajib diisi.');
            redirect('/admin/packages/' . $packageId . '/edit');
        }

        $dup = Database::query(
            'SELECT id FROM package_features WHERE package_id = :pid AND feature_key = :fkey LIMIT 1',
            ['pid' => $packageId, 'fkey' => $featureKey]
        )->fetch();

        if ($dup !== false) {
            Flash::set('error', 'Kode fitur sudah ada pada paket ini.');
            redirect('/admin/packages/' . $packageId . '/edit');
        }

        $fid = $this->featureModel->create([
            'package_id' => $packageId,
            'feature_key' => $featureKey,
            'label_id' => $labelId,
            'label_en' => $labelEn,
            'feature_value' => $featureVal !== '' ? $featureVal : null,
            'is_included' => isset($_POST['is_included']) ? 1 : 0,
            'sort_order' => (int) ($_POST['sort_order'] ?? 0),
        ]);

        $this->audit->log('admin', (int) $admin['id'], 'package_feature_added', 'package_features', $fid, null, ['package_id' => $packageId, 'feature_key' => $featureKey]);
        Flash::set('success', 'Fasilitas paket berhasil ditambahkan.');
        redirect('/admin/packages/' . $packageId . '/edit');
    }

    /** @param array<string, string> $params */
    public function deleteFeature(array $params): void
    {
        $admin = $this->requireAdmin();
        $packageId = (int) ($params['id'] ?? 0);
        $featureId = (int) ($params['featureId'] ?? 0);

        $feat = $this->featureModel->find($featureId);
        if ($feat !== null && (int) $feat['package_id'] === $packageId) {
            $this->featureModel->delete($featureId);
            $this->audit->log('admin', (int) $admin['id'], 'package_feature_deleted', 'package_features', $featureId);
            Flash::set('success', 'Fasilitas paket dihapus.');
        }

        redirect('/admin/packages/' . $packageId . '/edit');
    }

    public function music(): void
    {
        $admin = $this->requireAdmin();
        $tracks = $this->musicModel->findAll([], 'id DESC', 200);

        View::render('admin/music/index', [
            'pageTitle' => 'Katalog Musik — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'tracks' => $tracks,
        ]);
    }

    public function storeMusic(): void
    {
        $admin = $this->requireAdmin();
        $title = trim((string) ($_POST['title'] ?? ''));
        $artist = trim((string) ($_POST['artist'] ?? ''));
        $genre = trim((string) ($_POST['genre'] ?? ''));
        $audioUrl = trim((string) ($_POST['audio_url'] ?? ''));
        $duration = trim((string) ($_POST['duration_seconds'] ?? ''));

        if ($title === '' || $audioUrl === '') {
            Flash::set('error', 'Judul dan URL/path audio wajib diisi.');
            redirect('/admin/music');
        }

        $id = $this->musicModel->create([
            'title' => $title,
            'artist' => $artist !== '' ? $artist : null,
            'genre' => $genre !== '' ? $genre : null,
            'audio_url' => $audioUrl,
            'duration_seconds' => $duration !== '' ? max(1, (int) $duration) : null,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ]);

        $this->audit->log('admin', (int) $admin['id'], 'music_created', 'music_catalog', $id, null, ['title' => $title]);
        Flash::set('success', 'Musik berhasil ditambahkan ke katalog.');
        redirect('/admin/music');
    }

    /** @param array<string, string> $params */
    public function toggleMusic(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $track = $this->musicModel->find($id);
        if ($track !== null) {
            $next = (int) $track['is_active'] === 1 ? 0 : 1;
            $this->musicModel->update($id, ['is_active' => $next]);
            $this->audit->log('admin', (int) $admin['id'], 'music_status_changed', 'music_catalog', $id, null, ['is_active' => $next]);
            Flash::set('success', 'Status musik diperbarui.');
        }
        redirect('/admin/music');
    }

    /** @param array<string, string> $params */
    public function deleteMusic(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        if ($this->musicModel->softDelete($id)) {
            $this->audit->log('admin', (int) $admin['id'], 'music_deleted', 'music_catalog', $id);
            Flash::set('success', 'Musik dihapus dari katalog.');
        }
        redirect('/admin/music');
    }

    private function slugify(string $text): string
    {
        $slug = strtolower(trim($text));
        $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $slug);
        return trim($slug, '-');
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
