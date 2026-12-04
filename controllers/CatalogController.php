<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\Flash;
use Core\View;
use Models\Favorite;
use Models\MusicCatalog;
use Models\Package;
use Models\Template;
use Models\TemplateCategory;
use Models\TemplatePreview;
use Models\TemplateTag;

/**
 * Controller katalog template publik, detail template, demo interaktif, pemilihan paket, dan favorit.
 */
final class CatalogController
{
    private Template $templateModel;
    private TemplateCategory $categoryModel;
    private TemplateTag $tagModel;
    private TemplatePreview $previewModel;
    private Package $packageModel;

    public function __construct()
    {
        $this->templateModel = new Template();
        $this->categoryModel = new TemplateCategory();
        $this->tagModel = new TemplateTag();
        $this->previewModel = new TemplatePreview();
        $this->packageModel = new Package();
    }

    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $categorySlug = trim((string) ($_GET['category'] ?? ''));
        $sort = (string) ($_GET['sort'] ?? 'newest');
        if (!in_array($sort, ['newest', 'price_asc', 'price_desc'], true)) {
            $sort = 'newest';
        }

        $categories = $this->categoryModel->findAllActiveAlphabetical(current_lang());
        $templates = $this->templateModel->searchCatalog($search, $categorySlug, $sort, 100);

        foreach ($templates as &$tpl) {
            $tpl['tags'] = $this->tagModel->findByTemplateId((int) $tpl['id']);
        }
        unset($tpl);

        $favoriteIds = $this->currentUserFavoriteTemplateIds();

        View::render('catalog/index', [
            'pageTitle' => (current_lang() === 'en' ? 'Template Catalog' : 'Katalog Template') . ' — ' . config('app.name', 'UndangKu'),
            'templates' => $templates,
            'categories' => $categories,
            'favoriteIds' => $favoriteIds,
            'filters' => [
                'q' => $search,
                'category' => $categorySlug,
                'sort' => $sort,
            ],
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function show(array $params): void
    {
        $slug = trim((string) ($params['slug'] ?? ''));
        $template = $this->templateModel->findBySlugWithCategory($slug);

        if ($template === null) {
            (new ErrorController())->notFound();
            return;
        }

        $templateId = (int) $template['id'];
        $tags = $this->tagModel->findByTemplateId($templateId);
        $previews = $this->previewModel->findAll(['template_id' => $templateId], 'sort_order ASC', 50);
        $favoriteIds = $this->currentUserFavoriteTemplateIds();

        View::render('catalog/show', [
            'pageTitle' => (current_lang() === 'en' ? $template['name_en'] : $template['name_id']) . ' — ' . config('app.name', 'UndangKu'),
            'template' => $template,
            'tags' => $tags,
            'previews' => $previews,
            'isFavorited' => in_array($templateId, $favoriteIds, true),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function demo(array $params): void
    {
        $slug = trim((string) ($params['slug'] ?? ''));
        $template = $this->templateModel->findActiveBySlug($slug);

        if ($template === null) {
            (new ErrorController())->notFound();
            return;
        }

        $musicList = (new MusicCatalog())->findAll(['is_active' => 1], 'id ASC', 1);
        $sampleMusic = $musicList[0] ?? null;
        $previews = $this->previewModel->findAll(['template_id' => (int) $template['id']], 'sort_order ASC', 10);

        $sampleInvitation = [
            'couple_title' => 'Raka Pratama & Nadia Kusuma',
            'groom_name' => 'Raka Pratama',
            'groom_parents' => 'Putra dari Bpk. Hendra & Ibu Sari',
            'bride_name' => 'Nadia Kusuma',
            'bride_parents' => 'Putri dari Bpk. Budi & Ibu Ratna',
            'quote' => 'Dan di antara tanda-tanda kekuasaan-Nya ialah Dia menciptakan untukmu pasangan hidup agar kamu merasa tenteram.',
            'target_datetime' => date('Y-m-d\TH:i:s', strtotime('+30 days 09:00:00')),
            'events' => [
                [
                    'title' => 'Akad Nikah',
                    'date' => date('d M Y', strtotime('+30 days')),
                    'time' => '08:00 - 10:00 WIB',
                    'venue' => 'Masjid Agung Contoh',
                    'address' => 'Jl. Melati Indah No. 12, Jakarta',
                ],
                [
                    'title' => 'Resepsi Pernikahan',
                    'date' => date('d M Y', strtotime('+30 days')),
                    'time' => '11:00 - 14:00 WIB',
                    'venue' => 'Gedung Serbaguna Harmoni',
                    'address' => 'Jl. Cendana Raya No. 88, Jakarta',
                ],
            ],
            'guestbook' => [
                ['sender' => 'Dimas & Ayu', 'relation' => 'Sahabat', 'message' => 'Selamat menempuh hidup baru, semoga samawa selamanya!'],
                ['sender' => 'Keluarga Besar Wijaya', 'relation' => 'Keluarga', 'message' => 'Doa terbaik untuk kebahagiaan Raka dan Nadia.'],
            ],
        ];

        View::render('catalog/demo', [
            'template' => $template,
            'sample' => $sampleInvitation,
            'sampleMusic' => $sampleMusic,
            'previews' => $previews,
        ], null);
    }

    public function packages(): void
    {
        $packages = $this->packageModel->findAllActiveWithFeatures();
        $selectedCode = trim((string) ($_GET['selected'] ?? ''));
        $templateSlug = trim((string) ($_GET['template'] ?? ''));
        $selectedTemplate = $templateSlug !== '' ? $this->templateModel->findActiveBySlug($templateSlug) : null;

        View::render('catalog/packages', [
            'pageTitle' => (current_lang() === 'en' ? 'Invitation Packages' : 'Pilih Paket Undangan') . ' — ' . config('app.name', 'UndangKu'),
            'packages' => $packages,
            'selectedCode' => $selectedCode,
            'selectedTemplate' => $selectedTemplate,
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function toggleFavorite(array $params): void
    {
        $userId = (int) ($_SESSION['auth_user_id'] ?? 0);
        $templateId = (int) ($params['id'] ?? 0);

        $template = $this->templateModel->find($templateId);
        if ($template === null || ($template['status'] ?? '') !== 'active') {
            Flash::set('error', current_lang() === 'en' ? 'Template not available.' : 'Template tidak tersedia.');
            redirect('/templates');
        }

        $favModel = new Favorite();
        $existing = Database::query(
            'SELECT id FROM favorites WHERE user_id = :uid AND template_id = :tid LIMIT 1',
            ['uid' => $userId, 'tid' => $templateId]
        )->fetch();

        if (is_array($existing)) {
            $favModel->delete((int) $existing['id']);
            Flash::set('info', current_lang() === 'en' ? 'Removed from favorites.' : 'Template dihapus dari favorit.');
        } else {
            $favModel->create([
                'user_id' => $userId,
                'template_id' => $templateId,
            ]);
            Flash::set('success', current_lang() === 'en' ? 'Added to favorites.' : 'Template ditambahkan ke favorit.');
        }

        $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $refHost = (string) (parse_url($referer, PHP_URL_HOST) ?? '');
        $appHost = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if ($referer !== '' && $refHost === $appHost) {
            header('Location: ' . $referer);
            exit;
        }

        redirect('/templates/' . (string) $template['slug']);
    }

    /**
     * @return array<int, int>
     */
    private function currentUserFavoriteTemplateIds(): array
    {
        $userId = (int) ($_SESSION['auth_user_id'] ?? 0);
        if ($userId <= 0) {
            return [];
        }

        $rows = Database::query(
            'SELECT template_id FROM favorites WHERE user_id = :uid',
            ['uid' => $userId]
        )->fetchAll(\PDO::FETCH_COLUMN);

        return array_map('intval', is_array($rows) ? $rows : []);
    }
}
