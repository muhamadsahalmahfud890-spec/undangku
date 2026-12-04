<?php

declare(strict_types=1);

namespace Controllers;

use Core\App;
use Core\Database;
use Core\Flash;
use Core\View;
use Models\Admin;
use Models\Template;
use Models\TemplateCategory;
use Models\TemplatePreview;
use Models\TemplateTag;
use Services\AuditService;

/**
 * Controller admin untuk CRUD template, status template, dan gambar preview.
 */
final class AdminTemplateController
{
    private Template $templateModel;
    private TemplateCategory $categoryModel;
    private TemplateTag $tagModel;
    private TemplatePreview $previewModel;
    private AuditService $audit;

    public function __construct()
    {
        $this->templateModel = new Template();
        $this->categoryModel = new TemplateCategory();
        $this->tagModel = new TemplateTag();
        $this->previewModel = new TemplatePreview();
        $this->audit = new AuditService();
    }

    public function index(): void
    {
        $admin = $this->requireAdmin();
        $templates = Database::query(
            'SELECT t.*, c.name_id AS category_name_id,
                    (SELECT COUNT(*) FROM template_previews tp WHERE tp.template_id = t.id) AS preview_count
             FROM templates t
             INNER JOIN template_categories c ON c.id = t.category_id
             WHERE t.deleted_at IS NULL
             ORDER BY t.id DESC'
        )->fetchAll();

        View::render('admin/templates/index', [
            'pageTitle' => 'Kelola Template — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'templates' => $templates,
        ]);
    }

    public function create(): void
    {
        $admin = $this->requireAdmin();
        $categories = $this->categoryModel->findAllActiveAlphabetical('id');
        $tags = $this->tagModel->findAll([], 'name_id ASC', 200);

        View::render('admin/templates/form', [
            'pageTitle' => 'Tambah Template — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'template' => null,
            'categories' => $categories,
            'tags' => $tags,
            'selectedTagIds' => [],
            'previews' => [],
        ]);
    }

    public function store(): void
    {
        $admin = $this->requireAdmin();
        $adminId = (int) $admin['id'];

        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
        $nameId = trim((string) ($_POST['name_id'] ?? ''));
        $nameEn = trim((string) ($_POST['name_en'] ?? ''));
        $slug = $this->slugify((string) ($_POST['slug'] ?? '') ?: $nameId);
        $basePrice = max(0, (float) ($_POST['base_price'] ?? 0));
        $descId = trim((string) ($_POST['description_id'] ?? ''));
        $descEn = trim((string) ($_POST['description_en'] ?? ''));
        $viewPath = trim((string) ($_POST['view_path'] ?? 'invitations/themes/default'));
        $status = in_array($_POST['status'] ?? 'draft', ['draft', 'active', 'archived'], true) ? (string) $_POST['status'] : 'draft';
        $thumbnailUrl = trim((string) ($_POST['thumbnail_url'] ?? ''));

        Flash::setOld($_POST);

        if ($categoryId <= 0 || $code === '' || $nameId === '' || $nameEn === '' || $slug === '') {
            Flash::set('error', 'Kategori, kode, nama (ID/EN), dan slug template wajib diisi.');
            redirect('/admin/templates/create');
        }

        if ($this->templateModel->findOneBy('code', $code) !== null || $this->templateModel->findOneBy('slug', $slug) !== null) {
            Flash::set('error', 'Kode atau slug template sudah digunakan.');
            redirect('/admin/templates/create');
        }

        $uploadedThumb = $this->handleImageUpload('thumbnail_file');
        if ($uploadedThumb !== null) {
            $thumbnailUrl = $uploadedThumb;
        }

        $templateId = $this->templateModel->create([
            'category_id' => $categoryId,
            'code' => $code,
            'name_id' => $nameId,
            'name_en' => $nameEn,
            'slug' => $slug,
            'base_price' => number_format($basePrice, 2, '.', ''),
            'description_id' => $descId !== '' ? $descId : null,
            'description_en' => $descEn !== '' ? $descEn : null,
            'thumbnail_url' => $thumbnailUrl !== '' ? $thumbnailUrl : null,
            'view_path' => $viewPath,
            'status' => $status,
        ]);

        $tagIds = is_array($_POST['tag_ids'] ?? null) ? $_POST['tag_ids'] : [];
        $this->templateModel->syncTags($templateId, $tagIds);

        Flash::clearOld();
        $this->audit->log('admin', $adminId, 'template_created', 'templates', $templateId, null, [
            'code' => $code,
            'slug' => $slug,
            'status' => $status,
        ]);

        Flash::set('success', 'Template berhasil ditambahkan.');
        redirect('/admin/templates/' . $templateId . '/edit');
    }

    /**
     * @param array<string, string> $params
     */
    public function edit(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $template = $this->templateModel->find($id);
        if ($template === null) {
            Flash::set('error', 'Template tidak ditemukan.');
            redirect('/admin/templates');
        }

        $categories = $this->categoryModel->findAllActiveAlphabetical('id');
        $tags = $this->tagModel->findAll([], 'name_id ASC', 200);
        $assignedTags = $this->tagModel->findByTemplateId($id);
        $selectedTagIds = array_map(static fn (array $t): int => (int) $t['id'], $assignedTags);
        $previews = $this->previewModel->findAll(['template_id' => $id], 'sort_order ASC', 50);

        View::render('admin/templates/form', [
            'pageTitle' => 'Edit Template — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'template' => $template,
            'categories' => $categories,
            'tags' => $tags,
            'selectedTagIds' => $selectedTagIds,
            'previews' => $previews,
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function update(array $params): void
    {
        $admin = $this->requireAdmin();
        $adminId = (int) $admin['id'];
        $id = (int) ($params['id'] ?? 0);

        $existing = $this->templateModel->find($id);
        if ($existing === null) {
            Flash::set('error', 'Template tidak ditemukan.');
            redirect('/admin/templates');
        }

        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
        $nameId = trim((string) ($_POST['name_id'] ?? ''));
        $nameEn = trim((string) ($_POST['name_en'] ?? ''));
        $slug = $this->slugify((string) ($_POST['slug'] ?? '') ?: $nameId);
        $basePrice = max(0, (float) ($_POST['base_price'] ?? 0));
        $descId = trim((string) ($_POST['description_id'] ?? ''));
        $descEn = trim((string) ($_POST['description_en'] ?? ''));
        $viewPath = trim((string) ($_POST['view_path'] ?? 'invitations/themes/default'));
        $status = in_array($_POST['status'] ?? 'draft', ['draft', 'active', 'archived'], true) ? (string) $_POST['status'] : 'draft';
        $thumbnailUrl = trim((string) ($_POST['thumbnail_url'] ?? ''));

        if ($categoryId <= 0 || $code === '' || $nameId === '' || $nameEn === '' || $slug === '') {
            Flash::set('error', 'Kategori, kode, nama (ID/EN), dan slug wajib diisi.');
            redirect('/admin/templates/' . $id . '/edit');
        }

        $dupCode = $this->templateModel->findOneBy('code', $code);
        if ($dupCode !== null && (int) $dupCode['id'] !== $id) {
            Flash::set('error', 'Kode template sudah digunakan oleh template lain.');
            redirect('/admin/templates/' . $id . '/edit');
        }

        $dupSlug = $this->templateModel->findOneBy('slug', $slug);
        if ($dupSlug !== null && (int) $dupSlug['id'] !== $id) {
            Flash::set('error', 'Slug template sudah digunakan oleh template lain.');
            redirect('/admin/templates/' . $id . '/edit');
        }

        $uploadedThumb = $this->handleImageUpload('thumbnail_file');
        if ($uploadedThumb !== null) {
            $thumbnailUrl = $uploadedThumb;
        }

        $this->templateModel->update($id, [
            'category_id' => $categoryId,
            'code' => $code,
            'name_id' => $nameId,
            'name_en' => $nameEn,
            'slug' => $slug,
            'base_price' => number_format($basePrice, 2, '.', ''),
            'description_id' => $descId !== '' ? $descId : null,
            'description_en' => $descEn !== '' ? $descEn : null,
            'thumbnail_url' => $thumbnailUrl !== '' ? $thumbnailUrl : null,
            'view_path' => $viewPath,
            'status' => $status,
        ]);

        $tagIds = is_array($_POST['tag_ids'] ?? null) ? $_POST['tag_ids'] : [];
        $this->templateModel->syncTags($id, $tagIds);

        $this->audit->log('admin', $adminId, 'template_updated', 'templates', $id, ['status' => $existing['status']], ['status' => $status, 'base_price' => $basePrice]);
        Flash::set('success', 'Template berhasil diperbarui.');
        redirect('/admin/templates/' . $id . '/edit');
    }

    /**
     * @param array<string, string> $params
     */
    public function updateStatus(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $template = $this->templateModel->find($id);
        if ($template === null) {
            Flash::set('error', 'Template tidak ditemukan.');
            redirect('/admin/templates');
        }

        $newStatus = (string) ($_POST['status'] ?? '');
        if (!in_array($newStatus, ['active', 'draft', 'archived'], true)) {
            $newStatus = ($template['status'] === 'active') ? 'draft' : 'active';
        }

        $this->templateModel->update($id, ['status' => $newStatus]);
        $this->audit->log('admin', (int) $admin['id'], 'template_status_changed', 'templates', $id, ['status' => $template['status']], ['status' => $newStatus]);

        Flash::set('success', 'Status template diperbarui menjadi ' . $newStatus . '.');
        redirect('/admin/templates');
    }

    /**
     * @param array<string, string> $params
     */
    public function destroy(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        if ($this->templateModel->softDelete($id)) {
            $this->audit->log('admin', (int) $admin['id'], 'template_deleted', 'templates', $id);
            Flash::set('success', 'Template berhasil dihapus.');
        }

        redirect('/admin/templates');
    }

    /**
     * @param array<string, string> $params
     */
    public function addPreview(array $params): void
    {
        $admin = $this->requireAdmin();
        $templateId = (int) ($params['id'] ?? 0);
        if ($this->templateModel->find($templateId) === null) {
            redirect('/admin/templates');
        }

        $imagePath = trim((string) ($_POST['image_path'] ?? ''));
        $caption = trim((string) ($_POST['caption'] ?? ''));
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);

        $uploaded = $this->handleImageUpload('preview_file');
        if ($uploaded !== null) {
            $imagePath = $uploaded;
        }

        if ($imagePath === '') {
            Flash::set('error', 'Unggah file gambar atau masukkan URL gambar preview.');
            redirect('/admin/templates/' . $templateId . '/edit');
        }

        $previewId = $this->previewModel->create([
            'template_id' => $templateId,
            'image_path' => $imagePath,
            'caption' => $caption !== '' ? $caption : null,
            'sort_order' => $sortOrder,
        ]);

        $this->audit->log('admin', (int) $admin['id'], 'template_preview_added', 'template_previews', $previewId, null, ['template_id' => $templateId]);
        Flash::set('success', 'Gambar preview ditambahkan.');
        redirect('/admin/templates/' . $templateId . '/edit');
    }

    /**
     * @param array<string, string> $params
     */
    public function deletePreview(array $params): void
    {
        $admin = $this->requireAdmin();
        $templateId = (int) ($params['id'] ?? 0);
        $previewId = (int) ($params['previewId'] ?? 0);

        $preview = $this->previewModel->find($previewId);
        if ($preview !== null && (int) $preview['template_id'] === $templateId) {
            $path = (string) $preview['image_path'];
            if (str_starts_with($path, '/uploads/previews/')) {
                $full = App::rootPath() . str_replace('/', DIRECTORY_SEPARATOR, $path);
                if (is_file($full)) {
                    @unlink($full);
                }
            }
            $this->previewModel->delete($previewId);
            $this->audit->log('admin', (int) $admin['id'], 'template_preview_deleted', 'template_previews', $previewId);
            Flash::set('success', 'Gambar preview dihapus.');
        }

        redirect('/admin/templates/' . $templateId . '/edit');
    }

    private function handleImageUpload(string $field): ?string
    {
        if (empty($_FILES[$field]['tmp_name']) || (int) ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }

        $tmp = (string) $_FILES[$field]['tmp_name'];
        $size = (int) ($_FILES[$field]['size'] ?? 0);
        if ($size <= 0 || $size > 2 * 1024 * 1024) {
            Flash::set('error', 'Ukuran gambar maksimal 2 MB.');
            return null;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp);
        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if (!is_string($mime) || !isset($extMap[$mime])) {
            Flash::set('error', 'Format gambar harus JPG, PNG, atau WEBP.');
            return null;
        }

        $dir = App::rootPath() . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'previews';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $filename = 'tpl_' . bin2hex(random_bytes(10)) . '.' . $extMap[$mime];
        if (!move_uploaded_file($tmp, $dir . DIRECTORY_SEPARATOR . $filename)) {
            return null;
        }

        return '/uploads/previews/' . $filename;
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
