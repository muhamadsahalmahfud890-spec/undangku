<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masa Aktif Undangan Berakhir — <?= e(config('app.name', 'UndangKu')) ?></title>
    <link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
</head>
<body>
    <section class="error-page">
        <div class="container">
            <div class="error-card">
                <div class="error-code">Expired</div>
                <h1>Masa Aktif Undangan Telah Berakhir</h1>
                <p>
                    Undangan digital <strong><?= e($invitation['title'] ?? '') ?></strong> telah melewati masa aktifnya.
                    Pemilik undangan dapat memperpanjang masa aktif melalui dashboard pelanggan untuk mengaktifkan kembali URL ini.
                </p>
                <a href="<?= e(url('/')) ?>" class="btn btn-primary">Kembali ke Beranda</a>
            </div>
        </div>
    </section>
</body>
</html>
