<?php
use Core\Flash;
$flashGroups = Flash::pullAll();
$isEn = ($lang ?? 'id') === 'en';
$slug = (string) ($invitation['slug'] ?? '');
$displayTitle = ($isEn && !empty($translations['title_en'])) ? $translations['title_en'] : ($invitation['title'] ?? '');
$displayQuote = ($isEn && !empty($translations['opening_quote_en'])) ? $translations['opening_quote_en'] : ($invitation['opening_quote'] ?? '');
$firstEvent = $events[0] ?? null;
$targetIso = $firstEvent !== null ? ($firstEvent['event_date'] . 'T' . substr((string) $firstEvent['start_time'], 0, 5) . ':00') : '';
$isQuotaFull = !empty($quota['is_full']);
?>
<!DOCTYPE html>
<html lang="<?= e($lang ?? 'id') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($displayTitle) ?> — <?= e($invitation['groom_name']) ?> &amp; <?= e($invitation['bride_name']) ?></title>
    <link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
    <?php if (!empty($recaptchaConfigured) && !empty($recaptchaSiteKey)): ?>
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <?php endif; ?>
    <style>
        .pub-topbar {
            background: rgba(250, 248, 245, 0.92);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 30;
            padding: 0.65rem 0;
        }
        .pub-hero {
            padding: 4.5rem 1.25rem;
            text-align: center;
            background: linear-gradient(180deg, #f3efe8 0%, #faf8f5 100%);
            border-bottom: 1px solid var(--border);
        }
        .pub-hero h1 {
            font-family: Georgia, serif;
            font-size: clamp(2.1rem, 5vw, 3.4rem);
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
        .countdown-box strong { display: block; font-size: 1.35rem; font-family: Georgia, serif; }
        .countdown-box span { font-size: 0.75rem; color: var(--text-muted); }
        .hp-field { position: absolute; left: -9999px; opacity: 0; height: 0; width: 0; }
    </style>
</head>
<body>
    <div class="pub-topbar">
        <div class="container" style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem;">
            <strong style="font-family: Georgia, serif;"><?= e($invitation['groom_name']) ?> &amp; <?= e($invitation['bride_name']) ?></strong>
            <div style="display: flex; align-items: center; gap: 0.6rem;">
                <?php if (!empty($music)): ?>
                    <button type="button" id="pubMusicBtn" class="btn btn-outline btn-sm">&#9654; <?= $isEn ? 'Music' : 'Musik' ?></button>
                    <audio id="pubAudio" src="<?= e(url($music['audio_url'])) ?>" preload="none" loop></audio>
                <?php endif; ?>
                <div class="lang-switch">
                    <a href="<?= e(url('/' . $slug . '?lang=id')) ?>" class="<?= !$isEn ? 'active' : '' ?>">ID</a>
                    <a href="<?= e(url('/' . $slug . '?lang=en')) ?>" class="<?= $isEn ? 'active' : '' ?>">EN</a>
                </div>
            </div>
        </div>
    </div>

    <?php if ($flashGroups !== []): ?>
        <div class="container flash-stack">
            <?php foreach ($flashGroups as $type => $messages): ?>
                <?php foreach ((array) $messages as $msg): ?>
                    <div class="alert alert-<?= e($type) ?>"><?= e($msg) ?></div>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <section class="pub-hero">
        <div class="container">
            <span class="badge"><?= e($displayTitle) ?></span>
            <h1><?= e($invitation['groom_name']) ?> &amp; <?= e($invitation['bride_name']) ?></h1>
            <?php if ($displayQuote !== ''): ?>
                <p style="max-width: 640px; margin: 0.75rem auto; color: var(--text-muted);">"<?= e($displayQuote) ?>"</p>
            <?php endif; ?>

            <?php if ($targetIso !== ''): ?>
                <div class="countdown-grid" id="pubCountdown" data-target="<?= e($targetIso) ?>">
                    <div class="countdown-box"><strong id="cdD">00</strong><span><?= $isEn ? 'Days' : 'Hari' ?></span></div>
                    <div class="countdown-box"><strong id="cdH">00</strong><span><?= $isEn ? 'Hours' : 'Jam' ?></span></div>
                    <div class="countdown-box"><strong id="cdM">00</strong><span><?= $isEn ? 'Mins' : 'Menit' ?></span></div>
                    <div class="countdown-box"><strong id="cdS">00</strong><span><?= $isEn ? 'Secs' : 'Detik' ?></span></div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Pasangan -->
    <section class="section">
        <div class="container">
            <div class="grid-2">
                <div class="card" style="text-align: center;">
                    <div class="card-index"><?= $isEn ? 'THE GROOM' : 'MEMPELAI PRIA' ?></div>
                    <h3><?= e($invitation['groom_name']) ?></h3>
                    <p><?= e(trim(($invitation['groom_father'] ?? '') . ' & ' . ($invitation['groom_mother'] ?? ''), ' &')) ?></p>
                </div>
                <div class="card" style="text-align: center;">
                    <div class="card-index"><?= $isEn ? 'THE BRIDE' : 'MEMPELAI WANITA' ?></div>
                    <h3><?= e($invitation['bride_name']) ?></h3>
                    <p><?= e(trim(($invitation['bride_father'] ?? '') . ' & ' . ($invitation['bride_mother'] ?? ''), ' &')) ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- Sesi Acara & Google Maps -->
    <?php if (!empty($events)): ?>
    <section class="section">
        <div class="container">
            <div class="section-head">
                <h2><?= $isEn ? 'Wedding Events' : 'Rangkaian Acara' ?></h2>
            </div>
            <div class="grid-2">
                <?php foreach ($events as $ev): ?>
                    <article class="card">
                        <div class="card-index"><?= e($ev['event_date']) ?> &bull; <?= e(substr((string) $ev['start_time'], 0, 5)) ?> <?= e($ev['timezone_label']) ?></div>
                        <h3><?= e($ev['event_title']) ?></h3>
                        <p><strong><?= e($ev['venue_name']) ?></strong><br><?= e($ev['venue_address']) ?></p>
                        <?php if (!empty($ev['map_url']) && !empty($features['maps_module'])): ?>
                            <div style="margin-top: 0.75rem;">
                                <a href="<?= e($ev['map_url']) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">
                                    <?= $isEn ? 'Open Google Maps' : 'Buka Google Maps' ?>
                                </a>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Cerita Pasangan -->
    <?php if (!empty($stories) && !empty($features['love_story_module'])): ?>
    <section class="section">
        <div class="container">
            <div class="section-head">
                <h2><?= $isEn ? 'Our Story' : 'Cerita Kami' ?></h2>
            </div>
            <div class="grid-2">
                <?php foreach ($stories as $st): ?>
                    <article class="card">
                        <div class="card-index"><?= e($st['year'] ?? '') ?></div>
                        <h3><?= e($st['title'] ?? '') ?></h3>
                        <p><?= e($st['story'] ?? '') ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Galeri Foto -->
    <?php if (!empty($photos) && !empty($features['photo_gallery_module'])): ?>
    <section class="section">
        <div class="container">
            <div class="section-head">
                <h2><?= $isEn ? 'Photo Gallery' : 'Galeri Foto' ?></h2>
            </div>
            <div class="grid-3">
                <?php foreach ($photos as $ph): ?>
                    <div class="tpl-card">
                        <div class="tpl-thumb">
                            <img src="<?= e(url($ph['file_path'])) ?>" alt="<?= e($ph['caption'] ?? 'Foto') ?>">
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Amplop Digital -->
    <?php if (!empty($envelopes)): ?>
    <section id="envelope" class="section">
        <div class="container">
            <div class="section-head">
                <h2><?= $isEn ? 'Digital Envelope' : 'Amplop Digital' ?></h2>
            </div>
            <div class="grid-2">
                <?php foreach ($envelopes as $env): ?>
                    <article class="card">
                        <div class="card-index"><?= e(strtoupper((string) $env['channel_type'])) ?></div>
                        <h3><?= e($env['provider_name']) ?></h3>
                        <p style="margin-bottom: 0.65rem;">
                            <strong id="accNum_<?= (int) $env['id'] ?>"><?= e($env['account_number'] ?? '-') ?></strong><br>
                            a.n. <?= e($env['account_holder_name']) ?>
                        </p>
                        <button type="button" class="btn btn-outline btn-sm copy-acc-btn" data-copy="<?= e($env['account_number'] ?? '') ?>">
                            <?= $isEn ? 'Copy Account Number' : 'Salin Nomor Rekening' ?>
                        </button>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- RSVP & Buku Tamu -->
    <section class="section">
        <div class="container grid-2">
            <!-- RSVP -->
            <div id="rsvp" class="panel">
                <h2><?= $isEn ? 'RSVP Confirmation' : 'Konfirmasi Kehadiran (RSVP)' ?></h2>
                <?php if ($quota['max_guests'] !== null): ?>
                    <p class="auth-sub">
                        <?= $isEn ? 'Attending Quota:' : 'Kuota Hadir:' ?>
                        <strong><?= (int) $quota['attending_guests'] ?> / <?= (int) $quota['max_guests'] ?></strong>
                        <?= $isQuotaFull ? ($isEn ? '(Full — Not Attending still available)' : '(Penuh — Pilihan Tidak Hadir tetap tersedia)') : '' ?>
                    </p>
                <?php endif; ?>

                <?php if (!empty($rsvpDeadlinePassed)): ?>
                    <div class="alert alert-warning"><?= $isEn ? 'RSVP deadline has passed.' : 'Batas waktu pengisian RSVP telah berakhir.' ?></div>
                <?php else: ?>
                    <form method="post" action="<?= e(url('/' . $slug . '/rsvp')) ?>">
                        <?= csrf_field() ?>
                        <?php if (!empty($rsvpToken)): ?>
                            <input type="hidden" name="rsvp_token" value="<?= e($rsvpToken) ?>">
                            <div class="alert alert-info" style="margin-bottom: 0.85rem;">
                                <?= $isEn ? 'Updating your existing RSVP.' : 'Memperbarui data RSVP Anda yang sudah tersimpan.' ?>
                            </div>
                        <?php endif; ?>

                        <div class="form-group">
                            <label class="form-label" for="rsvp_name"><?= $isEn ? 'Guest Name' : 'Nama Tamu' ?></label>
                            <input class="form-control" type="text" id="rsvp_name" name="guest_name" value="<?= e($existingRsvp['guest_name'] ?? '') ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="attendance_status"><?= $isEn ? 'Attendance' : 'Status Kehadiran' ?></label>
                            <select class="form-control" id="attendance_status" name="attendance_status">
                                <?php $curSt = $existingRsvp['attendance_status'] ?? ($isQuotaFull ? 'not_attending' : 'attending'); ?>
                                <?php if (!$isQuotaFull || ($existingRsvp !== null && $curSt === 'attending')): ?>
                                    <option value="attending" <?= $curSt === 'attending' ? 'selected' : '' ?>><?= $isEn ? 'Attending' : 'Hadir' ?></option>
                                <?php endif; ?>
                                <option value="not_attending" <?= $curSt === 'not_attending' ? 'selected' : '' ?>><?= $isEn ? 'Not Attending' : 'Tidak Hadir' ?></option>
                                <option value="maybe" <?= $curSt === 'maybe' ? 'selected' : '' ?>><?= $isEn ? 'Maybe' : 'Masih Ragu' ?></option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="guest_count"><?= $isEn ? 'Number of Guests' : 'Jumlah Tamu' ?></label>
                            <input class="form-control" type="number" id="guest_count" name="guest_count" min="1" max="20" value="<?= (int) ($existingRsvp['guest_count'] ?? 1) ?: 1 ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="rsvp_msg"><?= $isEn ? 'Note (Optional)' : 'Catatan (Opsional)' ?></label>
                            <textarea class="form-control" id="rsvp_msg" name="message" rows="2"><?= e($existingRsvp['message'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">
                            <?= !empty($rsvpToken) ? ($isEn ? 'Update RSVP' : 'Perbarui RSVP') : ($isEn ? 'Submit RSVP' : 'Kirim RSVP') ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <!-- Buku Tamu -->
            <div id="guestbook" class="panel">
                <h2><?= $isEn ? 'Guestbook & Wishes' : 'Buku Tamu & Ucapan' ?></h2>
                <form method="post" action="<?= e(url('/' . $slug . '/guestbook')) ?>" style="margin-bottom: 1.25rem;">
                    <?= csrf_field() ?>
                    <input type="text" name="website_hp" class="hp-field" tabindex="-1" autocomplete="off">

                    <div class="form-group">
                        <label class="form-label" for="sender_name"><?= $isEn ? 'Your Name' : 'Nama Anda' ?></label>
                        <input class="form-control" type="text" id="sender_name" name="sender_name" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sender_relation"><?= $isEn ? 'Relation (Optional)' : 'Hubungan (Opsional)' ?></label>
                        <input class="form-control" type="text" id="sender_relation" name="sender_relation">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="gb_message"><?= $isEn ? 'Wishes' : 'Ucapan & Doa' ?></label>
                        <textarea class="form-control" id="gb_message" name="message" rows="3" required></textarea>
                    </div>

                    <div class="form-group">
                        <?php if (!empty($recaptchaConfigured) && !empty($recaptchaSiteKey)): ?>
                            <div class="g-recaptcha" data-sitekey="<?= e($recaptchaSiteKey) ?>"></div>
                        <?php else: ?>
                            <label class="form-check" style="background: var(--bg); padding: 0.55rem 0.75rem; border-radius: 8px; border: 1px solid var(--border);">
                                <input type="checkbox" name="recaptcha_sim_check" value="1" required>
                                <span>[Mode Simulasi reCAPTCHA] Saya bukan robot</span>
                            </label>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-outline btn-block"><?= $isEn ? 'Send Wishes' : 'Kirim Ucapan' ?></button>
                </form>

                <div class="stack-list">
                    <?php foreach ($guestbook as $gb): ?>
                        <div class="sub-card">
                            <strong><?= e($gb['sender_name']) ?></strong>
                            <?php if (!empty($gb['sender_relation'])): ?>
                                <span class="badge-status"><?= e($gb['sender_relation']) ?></span>
                            <?php endif; ?>
                            <p style="margin: 0.35rem 0 0; color: var(--text-muted);"><?= e($gb['message']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Kontak -->
    <?php if (!empty($contact) && array_filter($contact) !== []): ?>
    <section class="section" style="padding-top: 0;">
        <div class="container" style="text-align: center;">
            <p class="auth-sub">
                <?= $isEn ? 'Contact:' : 'Informasi Kontak:' ?>
                <?= e(implode(' • ', array_filter([
                    !empty($contact['whatsapp']) ? 'WA: ' . $contact['whatsapp'] : '',
                    !empty($contact['phone']) ? 'Telp: ' . $contact['phone'] : '',
                    !empty($contact['email']) ? 'Email: ' . $contact['email'] : '',
                    !empty($contact['instagram']) ? 'IG: ' . $contact['instagram'] : '',
                ]))) ?>
            </p>
        </div>
    </section>
    <?php endif; ?>

    <script>
        (function () {
            const cd = document.getElementById('pubCountdown');
            if (cd) {
                const target = new Date(cd.getAttribute('data-target')).getTime();
                const tick = () => {
                    const diff = Math.max(0, target - Date.now());
                    document.getElementById('cdD').textContent = String(Math.floor(diff / 86400000)).padStart(2, '0');
                    document.getElementById('cdH').textContent = String(Math.floor((diff % 86400000) / 3600000)).padStart(2, '0');
                    document.getElementById('cdM').textContent = String(Math.floor((diff % 3600000) / 60000)).padStart(2, '0');
                    document.getElementById('cdS').textContent = String(Math.floor((diff % 60000) / 1000)).padStart(2, '0');
                };
                tick();
                setInterval(tick, 1000);
            }

            const btn = document.getElementById('pubMusicBtn');
            const audio = document.getElementById('pubAudio');
            if (btn && audio) {
                btn.addEventListener('click', () => {
                    if (audio.paused) {
                        audio.play().catch(() => {});
                        btn.textContent = '⏸ Pause';
                    } else {
                        audio.pause();
                        btn.textContent = '▶ Musik';
                    }
                });
            }

            document.querySelectorAll('.copy-acc-btn').forEach((b) => {
                b.addEventListener('click', async () => {
                    const text = b.getAttribute('data-copy') || '';
                    try {
                        await navigator.clipboard.writeText(text);
                        const orig = b.textContent;
                        b.textContent = 'Tersalin!';
                        setTimeout(() => { b.textContent = orig; }, 1500);
                    } catch {}
                });
            });
        })();
    </script>
</body>
</html>
