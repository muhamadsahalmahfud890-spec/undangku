<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\Flash;
use Core\View;
use Models\BlogArticle;
use Models\BlogCategory;
use Models\ContactInformation;
use Models\HowToOrderStep;
use Models\WebsiteContent;
use Services\MailService;
use Services\RateLimiter;
use Services\RecaptchaService;

/**
 * Controller halaman CMS publik:
 * About Us, FAQ (statis), Contact Us, Terms & Conditions, Privacy Policy,
 * How to Order, Blog + SEO, dan Review Pelanggan yang disetujui.
 */
final class CmsPublicController
{
    public function about(): void
    {
        $contents = $this->sectionMap('about_us');
        View::render('cms/page', [
            'pageTitle' => (current_lang() === 'en' ? 'About Us' : 'Tentang Kami') . ' — ' . config('app.name', 'UndangKu'),
            'heading' => current_lang() === 'en' ? 'About Us' : 'Tentang Kami',
            'contents' => $contents,
            'defaultBody' => current_lang() === 'en'
                ? 'UndangKu is a digital wedding invitation platform built to help couples create modern, elegant website invitations.'
                : 'UndangKu adalah platform undangan pernikahan digital berbasis website yang modern, elegan, dan mudah dikelola.',
        ]);
    }

    public function terms(): void
    {
        $contents = $this->sectionMap('terms_conditions');
        View::render('cms/page', [
            'pageTitle' => (current_lang() === 'en' ? 'Terms & Conditions' : 'Syarat & Ketentuan') . ' — ' . config('app.name', 'UndangKu'),
            'heading' => current_lang() === 'en' ? 'Terms & Conditions' : 'Syarat & Ketentuan',
            'contents' => $contents,
            'defaultBody' => current_lang() === 'en'
                ? 'By using this platform, you agree to provide accurate event information and comply with applicable payment terms.'
                : 'Dengan menggunakan layanan ini, Anda menyetujui ketentuan pemesanan, batas pembayaran, dan masa aktif undangan yang berlaku.',
        ]);
    }

    public function privacy(): void
    {
        $contents = $this->sectionMap('privacy_policy');
        View::render('cms/page', [
            'pageTitle' => (current_lang() === 'en' ? 'Privacy Policy' : 'Kebijakan Privasi') . ' — ' . config('app.name', 'UndangKu'),
            'heading' => current_lang() === 'en' ? 'Privacy Policy' : 'Kebijakan Privasi',
            'contents' => $contents,
            'defaultBody' => current_lang() === 'en'
                ? 'We protect your account data, invitation media, and private payment proofs securely.'
                : 'Kami menjaga kerahasiaan data akun, informasi acara, serta bukti pembayaran Anda secara aman.',
        ]);
    }

    public function faq(): void
    {
        // FAQ bersifat statis dari developer dan tidak dikelola admin
        $faqs = [
            [
                'q_id' => 'Bagaimana cara memesan undangan digital?',
                'q_en' => 'How do I order a digital invitation?',
                'a_id' => 'Pilih template dari katalog, isi data undangan di editor, lalu lanjutkan ke checkout dan unggah bukti pembayaran.',
                'a_en' => 'Choose a template from the catalog, fill in your event details in the editor, proceed to checkout, and upload your payment proof.',
            ],
            [
                'q_id' => 'Kapan URL undangan publik saya mulai aktif?',
                'q_en' => 'When does my public invitation URL become active?',
                'a_id' => 'URL undangan langsung aktif setelah pembayaran Anda diperiksa dan disetujui oleh admin.',
                'a_en' => 'Your invitation URL becomes active immediately after an administrator verifies and approves your payment.',
            ],
            [
                'q_id' => 'Apakah saya bisa memperpanjang masa aktif undangan?',
                'q_en' => 'Can I extend the active period of my invitation?',
                'a_id' => 'Ya, Anda dapat mengajukan perpanjangan masa aktif melalui menu Daftar Undangan di dashboard pelanggan.',
                'a_en' => 'Yes, you can request an active period renewal from the Invitations menu in your customer dashboard.',
            ],
        ];

        View::render('cms/faq', [
            'pageTitle' => 'FAQ — ' . config('app.name', 'UndangKu'),
            'faqs' => $faqs,
        ]);
    }

    public function howToOrder(): void
    {
        $steps = (new HowToOrderStep())->findAll(['is_active' => 1], 'sort_order ASC', 50);

        View::render('cms/how-to-order', [
            'pageTitle' => (current_lang() === 'en' ? 'How to Order' : 'Cara Pemesanan') . ' — ' . config('app.name', 'UndangKu'),
            'steps' => $steps,
        ]);
    }

    public function contact(): void
    {
        $contacts = (new ContactInformation())->findAll(['is_active' => 1], 'sort_order ASC', 50);
        $recaptcha = new RecaptchaService();

        View::render('cms/contact', [
            'pageTitle' => (current_lang() === 'en' ? 'Contact Us' : 'Hubungi Kami') . ' — ' . config('app.name', 'UndangKu'),
            'contacts' => $contacts,
            'recaptchaConfigured' => $recaptcha->isConfigured(),
            'recaptchaSiteKey' => $recaptcha->siteKey(),
        ]);
    }

    public function sendContact(): void
    {
        $ip = client_ip();
        if (trim((string) ($_POST['website_hp'] ?? '')) !== '') {
            Flash::set('error', 'Permintaan terdeteksi sebagai spam.');
            redirect('/contact');
        }

        $limiter = new RateLimiter();
        $limit = $limiter->check('contact_form', $ip);
        if (!$limit['allowed']) {
            Flash::set('error', 'Terlalu banyak pengiriman pesan. Tunggu ' . $limit['retry_after'] . ' detik.');
            redirect('/contact');
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $whatsapp = trim((string) ($_POST['whatsapp'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));

        Flash::setOld($_POST);

        if ($name === '' || $whatsapp === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || $message === '') {
            Flash::set('error', current_lang() === 'en'
                ? 'Name, WhatsApp number, valid email, and message are all required.'
                : 'Nama, nomor WhatsApp, email valid, dan pesan wajib diisi semua.');
            redirect('/contact');
        }

        $recaptcha = new RecaptchaService();
        if (!$recaptcha->verify($_POST, $ip)) {
            $limiter->hit('contact_form', $ip);
            Flash::set('error', current_lang() === 'en'
                ? 'Please complete the reCAPTCHA verification.'
                : 'Silakan selesaikan verifikasi reCAPTCHA terlebih dahulu.');
            redirect('/contact');
        }

        $limiter->hit('contact_form', $ip);

        // Kirim pesan hanya ke email admin aktif (tidak mengirim konfirmasi ke pengunjung)
        $admins = Database::query(
            'SELECT email FROM admins WHERE is_active = 1 AND deleted_at IS NULL ORDER BY id ASC'
        )->fetchAll(\PDO::FETCH_COLUMN);

        $mail = new MailService();
        $subject = '[' . config('app.name', 'UndangKu') . '] Pesan Contact Us dari ' . $name;
        $body = '<p><strong>Nama:</strong> ' . e($name) . '</p>'
            . '<p><strong>WhatsApp:</strong> ' . e($whatsapp) . '</p>'
            . '<p><strong>Email:</strong> ' . e($email) . '</p>'
            . '<p><strong>Pesan:</strong><br>' . nl2br(e($message)) . '</p>';

        foreach (is_array($admins) ? $admins : [] as $adminEmail) {
            $mail->send((string) $adminEmail, $subject, $body);
        }

        Flash::clearOld();
        Flash::set('success', current_lang() === 'en'
            ? 'Your message has been sent to our team. Thank you!'
            : 'Pesan Anda berhasil dikirim ke tim admin. Terima kasih!');
        redirect('/contact');
    }

    public function blog(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $catSlug = trim((string) ($_GET['category'] ?? ''));

        $where = ["a.status = 'published'", 'a.deleted_at IS NULL', 'c.deleted_at IS NULL', 'c.is_active = 1'];
        $params = [];

        if ($q !== '') {
            $where[] = '(a.title_id LIKE :q1 OR a.title_en LIKE :q2)';
            $params['q1'] = '%' . $q . '%';
            $params['q2'] = '%' . $q . '%';
        }
        if ($catSlug !== '') {
            $where[] = 'c.slug = :cat_slug';
            $params['cat_slug'] = $catSlug;
        }

        $articles = Database::query(
            'SELECT a.*, c.name_id AS category_name_id, c.name_en AS category_name_en, c.slug AS category_slug
             FROM blog_articles a
             INNER JOIN blog_categories c ON c.id = a.category_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY a.published_at DESC, a.id DESC
             LIMIT 100',
            $params
        )->fetchAll();

        $categories = (new BlogCategory())->findAll(['is_active' => 1], 'name_id ASC', 100);

        View::render('cms/blog-index', [
            'pageTitle' => 'Blog — ' . config('app.name', 'UndangKu'),
            'articles' => $articles,
            'categories' => $categories,
            'filters' => ['q' => $q, 'category' => $catSlug],
        ]);
    }

    /** @param array<string, string> $params */
    public function blogDetail(array $params): void
    {
        $slug = trim((string) ($params['slug'] ?? ''));
        $article = (new BlogArticle())->findPublishedBySlug($slug);
        if ($article === null) {
            (new ErrorController())->notFound();
            return;
        }

        Database::query('UPDATE blog_articles SET view_count = view_count + 1 WHERE id = :id', ['id' => (int) $article['id']]);

        $isEn = current_lang() === 'en';
        $title = $isEn && !empty($article['title_en']) ? $article['title_en'] : $article['title_id'];
        $seoTitle = $isEn && !empty($article['seo_title_en'])
            ? $article['seo_title_en']
            : (!empty($article['seo_title_id']) ? $article['seo_title_id'] : $title);
        $metaDesc = $isEn && !empty($article['meta_description_en'])
            ? $article['meta_description_en']
            : (!empty($article['meta_description_id']) ? $article['meta_description_id'] : ($article['excerpt_id'] ?? ''));

        View::render('cms/blog-show', [
            'pageTitle' => $seoTitle,
            'pageDescription' => $metaDesc,
            'article' => $article,
        ]);
    }

    public function reviews(): void
    {
        $reviews = Database::query(
            'SELECT r.*, u.full_name AS customer_name, t.name_id AS template_name_id
             FROM reviews r
             INNER JOIN users u ON u.id = r.user_id
             LEFT JOIN templates t ON t.id = r.template_id
             WHERE r.is_published = 1 AND r.deleted_at IS NULL
             ORDER BY r.id DESC
             LIMIT 100'
        )->fetchAll();

        View::render('cms/reviews', [
            'pageTitle' => (current_lang() === 'en' ? 'Customer Reviews' : 'Ulasan Pelanggan') . ' — ' . config('app.name', 'UndangKu'),
            'reviews' => $reviews,
        ]);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function sectionMap(string $sectionKey): array
    {
        $rows = (new WebsiteContent())->findBySection($sectionKey);
        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['content_key']] = $row;
        }
        return $map;
    }
}
