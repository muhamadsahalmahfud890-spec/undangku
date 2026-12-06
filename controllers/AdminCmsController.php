<?php

declare(strict_types=1);

namespace Controllers;

use Core\App;
use Core\Database;
use Core\Flash;
use Core\View;
use Models\Admin;
use Models\AnnouncementBanner;
use Models\BlogArticle;
use Models\BlogCategory;
use Models\ContactInformation;
use Models\HowToOrderStep;
use Models\Review;
use Models\WebsiteContent;
use Services\AuditService;

/**
 * Controller admin untuk CMS halaman statis-dinamis, informasi kontak,
 * langkah cara pemesanan, banner pengumuman, blog & SEO, serta moderasi review.
 */
final class AdminCmsController
{
    private AuditService $audit;

    public function __construct()
    {
        $this->audit = new AuditService();
    }

    public function pages(): void
    {
        $admin = $this->requireAdmin();
        $sections = ['about_us', 'terms_conditions', 'privacy_policy'];
        $contentMap = [];

        foreach ($sections as $sec) {
            $rows = (new WebsiteContent())->findBySection($sec);
            foreach ($rows as $row) {
                $contentMap[$sec][(string) $row['content_key']] = $row;
            }
        }

        $contacts = (new ContactInformation())->findAll([], 'sort_order ASC', 100);
        $steps = (new HowToOrderStep())->findAll([], 'sort_order ASC', 100);

        View::render('admin/cms/pages', [
            'pageTitle' => 'Kelola Konten CMS — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'contentMap' => $contentMap,
            'contacts' => $contacts,
            'steps' => $steps,
        ]);
    }

    public function savePageContent(): void
    {
        $admin = $this->requireAdmin();
        $adminId = (int) $admin['id'];
        $section = (string) ($_POST['section_key'] ?? '');
        if (!in_array($section, ['about_us', 'terms_conditions', 'privacy_policy'], true)) {
            Flash::set('error', 'Section CMS tidak valid.');
            redirect('/admin/cms');
        }

        $titleId = trim((string) ($_POST['title_id'] ?? ''));
        $titleEn = trim((string) ($_POST['title_en'] ?? ''));
        $bodyId = trim((string) ($_POST['body_id'] ?? ''));
        $bodyEn = trim((string) ($_POST['body_en'] ?? ''));

        $this->upsertContent($section, 'title', $titleId, $titleEn, 'text', $adminId);
        $this->upsertContent($section, 'body', $bodyId, $bodyEn, 'html', $adminId);

        $this->audit->log('admin', $adminId, 'cms_page_updated', 'website_contents', null, null, ['section' => $section]);
        Flash::set('success', 'Konten halaman ' . $section . ' berhasil disimpan.');
        redirect('/admin/cms');
    }

    public function storeContact(): void
    {
        $admin = $this->requireAdmin();
        $type = in_array($_POST['contact_type'] ?? '', ['email', 'whatsapp', 'phone', 'address', 'social'], true)
            ? (string) $_POST['contact_type']
            : 'whatsapp';
        $labelId = trim((string) ($_POST['label_id'] ?? ''));
        $labelEn = trim((string) ($_POST['label_en'] ?? ''));
        $value = trim((string) ($_POST['value'] ?? ''));

        if ($labelId === '' || $labelEn === '' || $value === '') {
            Flash::set('error', 'Label (ID/EN) dan nilai kontak wajib diisi.');
            redirect('/admin/cms');
        }

        $id = (new ContactInformation())->create([
            'contact_type' => $type,
            'label_id' => $labelId,
            'label_en' => $labelEn,
            'value' => $value,
            'link_url' => trim((string) ($_POST['link_url'] ?? '')) ?: null,
            'sort_order' => (int) ($_POST['sort_order'] ?? 0),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ]);

        $this->audit->log('admin', (int) $admin['id'], 'contact_info_created', 'contact_information', $id);
        Flash::set('success', 'Informasi kontak ditambahkan.');
        redirect('/admin/cms');
    }

    /** @param array<string, string> $params */
    public function deleteContact(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        if ((new ContactInformation())->delete($id)) {
            $this->audit->log('admin', (int) $admin['id'], 'contact_info_deleted', 'contact_information', $id);
            Flash::set('success', 'Informasi kontak dihapus.');
        }
        redirect('/admin/cms');
    }

    public function storeStep(): void
    {
        $admin = $this->requireAdmin();
        $stepNum = max(1, (int) ($_POST['step_number'] ?? 1));
        $titleId = trim((string) ($_POST['title_id'] ?? ''));
        $titleEn = trim((string) ($_POST['title_en'] ?? ''));
        $descId = trim((string) ($_POST['description_id'] ?? ''));
        $descEn = trim((string) ($_POST['description_en'] ?? ''));
        $imagePath = trim((string) ($_POST['image_path'] ?? ''));

        if ($titleId === '' || $titleEn === '' || $descId === '' || $descEn === '') {
            Flash::set('error', 'Judul dan deskripsi langkah (ID/EN) wajib diisi.');
            redirect('/admin/cms');
        }

        $uploaded = $this->handleImageUpload('step_image', 'cms');
        if ($uploaded !== null) {
            $imagePath = $uploaded;
        }

        $id = (new HowToOrderStep())->create([
            'step_number' => $stepNum,
            'title_id' => $titleId,
            'title_en' => $titleEn,
            'description_id' => $descId,
            'description_en' => $descEn,
            'image_path' => $imagePath !== '' ? $imagePath : null,
            'sort_order' => (int) ($_POST['sort_order'] ?? $stepNum),
            'is_active' => 1,
        ]);

        $this->audit->log('admin', (int) $admin['id'], 'how_to_order_step_created', 'how_to_order_steps', $id);
        Flash::set('success', 'Langkah cara pemesanan ditambahkan.');
        redirect('/admin/cms');
    }

    /** @param array<string, string> $params */
    public function deleteStep(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        if ((new HowToOrderStep())->delete($id)) {
            $this->audit->log('admin', (int) $admin['id'], 'how_to_order_step_deleted', 'how_to_order_steps', $id);
            Flash::set('success', 'Langkah cara pemesanan dihapus.');
        }
        redirect('/admin/cms');
    }

    // --- BANNER PENGUMUMAN ---
    public function banners(): void
    {
        $admin = $this->requireAdmin();
        $banners = (new AnnouncementBanner())->findAll([], 'id DESC', 100);

        View::render('admin/cms/banners', [
            'pageTitle' => 'Banner Pengumuman — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'banners' => $banners,
        ]);
    }

    public function storeBanner(): void
    {
        $admin = $this->requireAdmin();
        $titleId = trim((string) ($_POST['title_id'] ?? ''));
        $titleEn = trim((string) ($_POST['title_en'] ?? ''));
        $contentId = trim((string) ($_POST['content_id'] ?? ''));
        $contentEn = trim((string) ($_POST['content_en'] ?? ''));
        $startsAt = str_replace('T', ' ', trim((string) ($_POST['starts_at'] ?? '')));
        $endsAt = str_replace('T', ' ', trim((string) ($_POST['ends_at'] ?? '')));

        if ($titleId === '' || $titleEn === '' || $contentId === '' || $contentEn === '' || $startsAt === '' || $endsAt === '') {
            Flash::set('error', 'Judul, isi (ID/EN), dan periode tanggal wajib diisi.');
            redirect('/admin/banners');
        }

        $id = (new AnnouncementBanner())->create([
            'title_id' => $titleId,
            'title_en' => $titleEn,
            'content_id' => $contentId,
            'content_en' => $contentEn,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'created_by_admin_id' => (int) $admin['id'],
        ]);

        $this->audit->log('admin', (int) $admin['id'], 'banner_created', 'announcement_banners', $id);
        Flash::set('success', 'Banner pengumuman berhasil disimpan.');
        redirect('/admin/banners');
    }

    /** @param array<string, string> $params */
    public function toggleBanner(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $model = new AnnouncementBanner();
        $row = $model->find($id);
        if ($row !== null) {
            $next = (int) $row['is_active'] === 1 ? 0 : 1;
            $model->update($id, ['is_active' => $next]);
            $this->audit->log('admin', (int) $admin['id'], 'banner_toggled', 'announcement_banners', $id, null, ['is_active' => $next]);
            Flash::set('success', 'Status banner diperbarui.');
        }
        redirect('/admin/banners');
    }

    /** @param array<string, string> $params */
    public function deleteBanner(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        if ((new AnnouncementBanner())->delete($id)) {
            $this->audit->log('admin', (int) $admin['id'], 'banner_deleted', 'announcement_banners', $id);
            Flash::set('success', 'Banner dihapus.');
        }
        redirect('/admin/banners');
    }

    // --- BLOG & KATEGORI ---
    public function blog(): void
    {
        $admin = $this->requireAdmin();
        $articles = Database::query(
            'SELECT a.*, c.name_id AS category_name_id
             FROM blog_articles a
             INNER JOIN blog_categories c ON c.id = a.category_id
             WHERE a.deleted_at IS NULL
             ORDER BY a.id DESC'
        )->fetchAll();
        $categories = (new BlogCategory())->findAll([], 'name_id ASC', 100);

        View::render('admin/cms/blog', [
            'pageTitle' => 'Kelola Blog & SEO — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'articles' => $articles,
            'categories' => $categories,
        ]);
    }

    public function storeBlogCategory(): void
    {
        $admin = $this->requireAdmin();
        $nameId = trim((string) ($_POST['name_id'] ?? ''));
        $nameEn = trim((string) ($_POST['name_en'] ?? ''));
        $slug = $this->slugify((string) ($_POST['slug'] ?? '') ?: $nameId);

        if ($nameId === '' || $nameEn === '' || $slug === '') {
            Flash::set('error', 'Nama kategori blog (ID/EN) wajib diisi.');
            redirect('/admin/blog');
        }

        $model = new BlogCategory();
        if ($model->findOneBy('slug', $slug) !== null) {
            Flash::set('error', 'Slug kategori blog sudah digunakan.');
            redirect('/admin/blog');
        }

        $id = $model->create([
            'name_id' => $nameId,
            'name_en' => $nameEn,
            'slug' => $slug,
            'is_active' => 1,
        ]);

        $this->audit->log('admin', (int) $admin['id'], 'blog_category_created', 'blog_categories', $id);
        Flash::set('success', 'Kategori blog ditambahkan.');
        redirect('/admin/blog');
    }

    /** @param array<string, string> $params */
    public function deleteBlogCategory(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $used = (int) (Database::query('SELECT COUNT(*) FROM blog_articles WHERE category_id = :id AND deleted_at IS NULL', ['id' => $id])->fetchColumn() ?: 0);
        if ($used > 0) {
            Flash::set('error', 'Kategori masih digunakan oleh artikel.');
            redirect('/admin/blog');
        }
        if ((new BlogCategory())->softDelete($id)) {
            $this->audit->log('admin', (int) $admin['id'], 'blog_category_deleted', 'blog_categories', $id);
            Flash::set('success', 'Kategori blog dihapus.');
        }
        redirect('/admin/blog');
    }

    public function storeBlogArticle(): void
    {
        $admin = $this->requireAdmin();
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $titleId = trim((string) ($_POST['title_id'] ?? ''));
        $titleEn = trim((string) ($_POST['title_en'] ?? ''));
        $slug = $this->slugify((string) ($_POST['slug'] ?? '') ?: $titleId);
        $contentId = trim((string) ($_POST['content_id'] ?? ''));
        $contentEn = trim((string) ($_POST['content_en'] ?? ''));
        $status = in_array($_POST['status'] ?? 'draft', ['draft', 'published'], true) ? (string) $_POST['status'] : 'draft';
        $thumbUrl = trim((string) ($_POST['thumbnail_url'] ?? ''));

        if ($categoryId <= 0 || $titleId === '' || $slug === '' || $contentId === '') {
            Flash::set('error', 'Kategori, judul (ID), slug, dan konten (ID) wajib diisi.');
            redirect('/admin/blog');
        }

        $model = new BlogArticle();
        if ($model->findOneBy('slug', $slug) !== null) {
            Flash::set('error', 'Slug artikel sudah digunakan.');
            redirect('/admin/blog');
        }

        $uploadedThumb = $this->handleImageUpload('thumbnail_file', 'blog');
        if ($uploadedThumb !== null) {
            $thumbUrl = $uploadedThumb;
        }

        $id = $model->create([
            'category_id' => $categoryId,
            'author_admin_id' => (int) $admin['id'],
            'slug' => $slug,
            'seo_title_id' => trim((string) ($_POST['seo_title_id'] ?? '')) ?: null,
            'seo_title_en' => trim((string) ($_POST['seo_title_en'] ?? '')) ?: null,
            'title_id' => $titleId,
            'title_en' => $titleEn !== '' ? $titleEn : null,
            'excerpt_id' => trim((string) ($_POST['excerpt_id'] ?? '')) ?: null,
            'excerpt_en' => trim((string) ($_POST['excerpt_en'] ?? '')) ?: null,
            'meta_description_id' => trim((string) ($_POST['meta_description_id'] ?? '')) ?: null,
            'meta_description_en' => trim((string) ($_POST['meta_description_en'] ?? '')) ?: null,
            'content_id' => $contentId,
            'content_en' => $contentEn !== '' ? $contentEn : null,
            'thumbnail_url' => $thumbUrl !== '' ? $thumbUrl : null,
            'status' => $status,
            'published_at' => $status === 'published' ? date('Y-m-d H:i:s') : null,
        ]);

        $this->audit->log('admin', (int) $admin['id'], 'blog_article_created', 'blog_articles', $id, null, ['slug' => $slug, 'status' => $status]);
        Flash::set('success', 'Artikel blog berhasil disimpan.');
        redirect('/admin/blog');
    }

    /** @param array<string, string> $params */
    public function toggleBlogStatus(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $model = new BlogArticle();
        $row = $model->find($id);
        if ($row !== null) {
            $next = $row['status'] === 'published' ? 'draft' : 'published';
            $model->update($id, [
                'status' => $next,
                'published_at' => $next === 'published' ? ($row['published_at'] ?? date('Y-m-d H:i:s')) : $row['published_at'],
            ]);
            $this->audit->log('admin', (int) $admin['id'], 'blog_article_status_changed', 'blog_articles', $id, null, ['status' => $next]);
            Flash::set('success', 'Status artikel diubah menjadi ' . $next . '.');
        }
        redirect('/admin/blog');
    }

    /** @param array<string, string> $params */
    public function deleteBlogArticle(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        if ((new BlogArticle())->softDelete($id)) {
            $this->audit->log('admin', (int) $admin['id'], 'blog_article_deleted', 'blog_articles', $id);
            Flash::set('success', 'Artikel dihapus.');
        }
        redirect('/admin/blog');
    }

    // --- MODERASI REVIEW ---
    public function reviews(): void
    {
        $admin = $this->requireAdmin();
        $reviews = Database::query(
            'SELECT r.*, u.full_name AS customer_name, o.order_number, t.name_id AS template_name_id
             FROM reviews r
             INNER JOIN users u ON u.id = r.user_id
             LEFT JOIN orders o ON o.id = r.order_id
             LEFT JOIN templates t ON t.id = r.template_id
             WHERE r.deleted_at IS NULL
             ORDER BY r.id DESC'
        )->fetchAll();

        View::render('admin/cms/reviews', [
            'pageTitle' => 'Moderasi Review Pelanggan — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'reviews' => $reviews,
        ]);
    }

    /** @param array<string, string> $params */
    public function toggleReviewPublish(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $model = new Review();
        $row = $model->find($id);
        if ($row !== null) {
            $next = (int) $row['is_published'] === 1 ? 0 : 1;
            $model->update($id, [
                'is_published' => $next,
                'moderated_by_admin_id' => (int) $admin['id'],
            ]);
            $this->audit->log('admin', (int) $admin['id'], $next === 1 ? 'review_approved' : 'review_hidden', 'reviews', $id);
            Flash::set('success', $next === 1 ? 'Review disetujui untuk tampil publik.' : 'Review disembunyikan.');
        }
        redirect('/admin/reviews');
    }

    private function upsertContent(string $section, string $key, string $valId, string $valEn, string $type, int $adminId): void
    {
        $existing = Database::query(
            'SELECT id FROM website_contents WHERE section_key = :sec AND content_key = :ck LIMIT 1',
            ['sec' => $section, 'ck' => $key]
        )->fetch();

        if (is_array($existing)) {
            (new WebsiteContent())->update((int) $existing['id'], [
                'value_id' => $valId,
                'value_en' => $valEn,
                'content_type' => $type,
                'is_active' => 1,
                'updated_by_admin_id' => $adminId,
            ]);
        } else {
            (new WebsiteContent())->create([
                'section_key' => $section,
                'content_key' => $key,
                'value_id' => $valId,
                'value_en' => $valEn,
                'content_type' => $type,
                'is_active' => 1,
                'updated_by_admin_id' => $adminId,
            ]);
        }
    }

    private function handleImageUpload(string $field, string $subdir): ?string
    {
        if (empty($_FILES[$field]['tmp_name']) || (int) ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        $tmp = (string) $_FILES[$field]['tmp_name'];
        $size = (int) ($_FILES[$field]['size'] ?? 0);
        if ($size <= 0 || $size > 2097152) {
            return null;
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp);
        $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!is_string($mime) || !isset($extMap[$mime]) || @getimagesize($tmp) === false) {
            return null;
        }
        $dir = App::rootPath() . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $subdir;
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $name = $subdir . '_' . bin2hex(random_bytes(8)) . '.' . $extMap[$mime];
        if (!move_uploaded_file($tmp, $dir . DIRECTORY_SEPARATOR . $name)) {
            return null;
        }
        return '/uploads/' . $subdir . '/' . $name;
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
