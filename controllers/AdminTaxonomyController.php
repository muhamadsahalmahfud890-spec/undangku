<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\Flash;
use Core\View;
use Models\Admin;
use Models\TemplateCategory;
use Models\TemplateTag;
use Services\AuditService;

/**
 * Controller admin untuk CRUD kategori template dan tag template.
 */
final class AdminTaxonomyController
{
    private TemplateCategory $categoryModel;
    private TemplateTag $tagModel;
    private AuditService $audit;

    public function __construct()
    {
        $this->categoryModel = new TemplateCategory();
        $this->tagModel = new TemplateTag();
        $this->audit = new AuditService();
    }

    public function index(): void
    {
        $admin = $this->requireAdmin();
        $categories = Database::query(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM templates t WHERE t.category_id = c.id AND t.deleted_at IS NULL) AS template_count
             FROM template_categories c
             WHERE c.deleted_at IS NULL
             ORDER BY c.name_id ASC'
        )->fetchAll();

        $tags = $this->tagModel->findAll([], 'name_id ASC', 200);

        View::render('admin/categories-tags', [
            'pageTitle' => 'Kategori & Tag Template — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'categories' => $categories,
            'tags' => $tags,
        ]);
    }

    public function storeCategory(): void
    {
        $admin = $this->requireAdmin();
        $nameId = trim((string) ($_POST['name_id'] ?? ''));
        $nameEn = trim((string) ($_POST['name_en'] ?? ''));
        $slug = $this->slugify((string) ($_POST['slug'] ?? '') ?: $nameId);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($nameId === '' || $nameEn === '' || $slug === '') {
            Flash::set('error', 'Nama kategori (ID/EN) dan slug wajib diisi.');
            redirect('/admin/categories-tags');
        }

        if ($this->categoryModel->findOneBy('slug', $slug) !== null) {
            Flash::set('error', 'Slug kategori sudah digunakan.');
            redirect('/admin/categories-tags');
        }

        $id = $this->categoryModel->create([
            'name_id' => $nameId,
            'name_en' => $nameEn,
            'slug' => $slug,
            'is_active' => $isActive,
        ]);

        $this->audit->log('admin', (int) $admin['id'], 'category_created', 'template_categories', $id, null, ['slug' => $slug]);
        Flash::set('success', 'Kategori template berhasil ditambahkan.');
        redirect('/admin/categories-tags');
    }

    /** @param array<string, string> $params */
    public function updateCategory(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        if ($this->categoryModel->find($id) === null) {
            redirect('/admin/categories-tags');
        }

        $nameId = trim((string) ($_POST['name_id'] ?? ''));
        $nameEn = trim((string) ($_POST['name_en'] ?? ''));
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($nameId === '' || $nameEn === '') {
            Flash::set('error', 'Nama kategori tidak boleh kosong.');
            redirect('/admin/categories-tags');
        }

        $this->categoryModel->update($id, [
            'name_id' => $nameId,
            'name_en' => $nameEn,
            'is_active' => $isActive,
        ]);

        $this->audit->log('admin', (int) $admin['id'], 'category_updated', 'template_categories', $id);
        Flash::set('success', 'Kategori berhasil diperbarui.');
        redirect('/admin/categories-tags');
    }

    /** @param array<string, string> $params */
    public function deleteCategory(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);

        $usedCount = (int) (Database::query(
            'SELECT COUNT(*) FROM templates WHERE category_id = :id AND deleted_at IS NULL',
            ['id' => $id]
        )->fetchColumn() ?: 0);

        if ($usedCount > 0) {
            Flash::set('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh template.');
            redirect('/admin/categories-tags');
        }

        if ($this->categoryModel->softDelete($id)) {
            $this->audit->log('admin', (int) $admin['id'], 'category_deleted', 'template_categories', $id);
            Flash::set('success', 'Kategori berhasil dihapus.');
        }

        redirect('/admin/categories-tags');
    }

    public function storeTag(): void
    {
        $admin = $this->requireAdmin();
        $nameId = trim((string) ($_POST['name_id'] ?? ''));
        $nameEn = trim((string) ($_POST['name_en'] ?? ''));
        $slug = $this->slugify((string) ($_POST['slug'] ?? '') ?: $nameId);

        if ($nameId === '' || $nameEn === '' || $slug === '') {
            Flash::set('error', 'Nama tag (ID/EN) wajib diisi.');
            redirect('/admin/categories-tags');
        }

        if ($this->tagModel->findOneBy('slug', $slug) !== null) {
            Flash::set('error', 'Slug tag sudah ada.');
            redirect('/admin/categories-tags');
        }

        $id = $this->tagModel->create([
            'name_id' => $nameId,
            'name_en' => $nameEn,
            'slug' => $slug,
        ]);

        $this->audit->log('admin', (int) $admin['id'], 'tag_created', 'template_tags', $id, null, ['slug' => $slug]);
        Flash::set('success', 'Tag berhasil ditambahkan.');
        redirect('/admin/categories-tags');
    }

    /** @param array<string, string> $params */
    public function deleteTag(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        if ($this->tagModel->delete($id)) {
            $this->audit->log('admin', (int) $admin['id'], 'tag_deleted', 'template_tags', $id);
            Flash::set('success', 'Tag berhasil dihapus.');
        }
        redirect('/admin/categories-tags');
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
