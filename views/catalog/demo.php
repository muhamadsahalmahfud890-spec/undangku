<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demo: <?= e($template['name_id']) ?> — <?= e(config('app.name', 'UndangKu')) ?></title>
    <link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
    <style>
        .demo-banner {
            background: #1c1917;
            color: #faf8f5;
            padding: 0.65rem 1.25rem;
            font-size: 0.85rem;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 0.75rem;
        }
        .demo-cover {
            padding: 4.5rem 1.25rem;
            text-align: center;
            background: linear-gradient(180deg, #f3efe8 0%, #faf8f5 100%);
            border-bottom: 1px solid var(--border);
        }
        .demo-cover h1 {
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(2rem, 5vw, 3.3rem);
            font-weight: 500;
            margin: 0.5rem 0;
        }
        .countdown-grid {
            display: inline-grid;
            grid-template-columns: repeat(4, minmax(64px, 1fr));
            gap: 0.75rem;
            margin: 1.5rem 0;
        }
        .countdown-box {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 0.75rem 0.5rem;
        }
        .countdown-box strong {
            display: block;
            font-size: 1.35rem;
            font-family: Georgia, serif;
        }
        .countdown-box span {
            font-size: 0.75rem;
            color: var(--text-muted);
        }
    </style>
</head>
<body>
    <div class="demo-banner">
        <span><strong>MODE DEMO INTERAKTIF (<?= e($template['name_id']) ?>)</strong> — Data contoh bersifat read-only dan tidak dapat diubah.</span>
        <div style="display: flex; gap: 0.6rem;">
            <a href="<?= e(url('/templates/' . $template['slug'])) ?>" class="btn btn-outline btn-sm" style="color: #fff; border-color: #78716c;">Detail Template</a>
            <a href="<?= e(url('/packages?template=' . urlencode((string) $template['slug']))) ?>" class="btn btn-primary btn-sm" style="background: #9c7a4c;">Pilih Paket</a>
        </div>
    </div>

    <section class="demo-cover">
        <div class="container">
            <span class="badge">The Wedding Of</span>
            <h1><?= e($sample['couple_title']) ?></h1>
            <p style="max-width: 600px; margin: 0.75rem auto; color: var(--text-muted);">"<?= e($sample['quote']) ?>"</p>

            <div class="countdown-grid" id="demoCountdown" data-target="<?= e($sample['target_datetime']) ?>">
                <div class="countdown-box"><strong id="cdDays">00</strong><span>Hari</span></div>
                <div class="countdown-box"><strong id="cdHours">00</strong><span>Jam</span></div>
                <div class="countdown-box"><strong id="cdMins">00</strong><span>Menit</span></div>
                <div class="countdown-box"><strong id="cdSecs">00</strong><span>Detik</span></div>
            </div>

            <?php if ($sampleMusic !== null): ?>
                <div style="margin-top: 0.75rem; font-size: 0.85rem; color: var(--text-muted);">
                    Musik Latar Contoh: <strong><?= e($sampleMusic['title']) ?></strong>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="grid-2">
                <div class="card" style="text-align: center;">
                    <div class="card-index">MEMPELAI PRIA</div>
                    <h3><?= e($sample['groom_name']) ?></h3>
                    <p><?= e($sample['groom_parents']) ?></p>
                </div>
                <div class="card" style="text-align: center;">
                    <div class="card-index">MEMPELAI WANITA</div>
                    <h3><?= e($sample['bride_name']) ?></h3>
                    <p><?= e($sample['bride_parents']) ?></p>
                </div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section-head">
                <h2>Rangkaian Acara</h2>
            </div>
            <div class="grid-2">
                <?php foreach ($sample['events'] as $ev): ?>
                    <article class="card">
                        <div class="card-index"><?= e($ev['date']) ?> • <?= e($ev['time']) ?></div>
                        <h3><?= e($ev['title']) ?></h3>
                        <p><strong><?= e($ev['venue']) ?></strong><br><?= e($ev['address']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="panel">
                <h2>Ucapan &amp; Buku Tamu (Contoh Read-Only)</h2>
                <?php foreach ($sample['guestbook'] as $gb): ?>
                    <div style="padding: 0.75rem 0; border-bottom: 1px solid var(--border);">
                        <strong><?= e($gb['sender']) ?></strong> <span class="badge-status"><?= e($gb['relation']) ?></span>
                        <p style="margin: 0.35rem 0 0; color: var(--text-muted);"><?= e($gb['message']) ?></p>
                    </div>
                <?php endforeach; ?>
                <p class="auth-sub" style="margin: 1rem 0 0;">Pengiriman RSVP dan ucapan dinonaktifkan pada mode demo.</p>
            </div>
        </div>
    </section>

    <script>
        (function () {
            const box = document.getElementById('demoCountdown');
            if (!box) return;
            const target = new Date(box.getAttribute('data-target')).getTime();
            function tick() {
                const diff = Math.max(0, target - Date.now());
                const d = Math.floor(diff / 86400000);
                const h = Math.floor((diff % 86400000) / 3600000);
                const m = Math.floor((diff % 3600000) / 60000);
                const s = Math.floor((diff % 60000) / 1000);
                document.getElementById('cdDays').textContent = String(d).padStart(2, '0');
                document.getElementById('cdHours').textContent = String(h).padStart(2, '0');
                document.getElementById('cdMins').textContent = String(m).padStart(2, '0');
                document.getElementById('cdSecs').textContent = String(s).padStart(2, '0');
            }
            tick();
            setInterval(tick, 1000);
        })();
    </script>
</body>
</html>
