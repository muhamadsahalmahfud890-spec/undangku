<?php
$invId = (int) $invitation['id'];
$features = (array) ($capabilities['features'] ?? []);
$maxPhotos = (int) ($capabilities['max_photos'] ?? 5);
$currentPkg = $capabilities['package'] ?? null;
$canChangePkg = $invitation['order_id'] === null;

$allowMusic = !empty($features['music_module']);
$allowStory = !empty($features['love_story_module']);
$allowMultiEvent = !empty($features['multi_event_module']);
$allowMaps = !empty($features['maps_module']);
$allowPhotos = !empty($features['photo_gallery_module']) && $maxPhotos > 0;
?>
<section class="editor-shell">
    <div class="container">
        <div class="editor-topbar panel">
            <div>
                <a href="<?= e(url('/dashboard/invitations')) ?>" class="auth-sub">&larr; Daftar Undangan</a>
                <h1 style="font-family: Georgia, serif; font-weight: 500; margin: 0.25rem 0 0; font-size: 1.45rem;">
                    Editor Undangan • <code><?= e($template['name_id'] ?? 'Template') ?></code>
                </h1>
            </div>

            <div class="editor-topbar-actions">
                <span id="saveStatusBadge" class="badge-status badge-active">Tersimpan</span>

                <?php if ($canChangePkg && !empty($packages)): ?>
                    <form method="post" action="<?= e(url('/editor/' . $invId . '/package')) ?>" class="inline-form" style="display: flex; gap: 0.4rem; align-items: center;">
                        <?= csrf_field() ?>
                        <select name="package_id" class="form-control" style="padding: 0.35rem 0.65rem; font-size: 0.84rem; width: auto;" aria-label="Pilih Paket">
                            <?php foreach ($packages as $pkg): ?>
                                <option value="<?= (int) $pkg['id'] ?>" <?= ((int) ($invitation['package_id'] ?? 0) === (int) $pkg['id']) ? 'selected' : '' ?>>
                                    <?= e($pkg['name_id']) ?> (Rp <?= e(number_format((float) $pkg['price'], 0, ',', '.')) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-outline btn-sm">Ganti Paket</button>
                    </form>
                <?php endif; ?>

                <button type="submit" form="editorMainForm" class="btn btn-primary btn-sm">Simpan Draft</button>
                <?php if ($canChangePkg): ?>
                    <a href="<?= e(url('/checkout/' . $invId)) ?>" class="btn btn-outline btn-sm">Checkout &rarr;</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="editor-split">
            <!-- KIRI: FORM PENGISIAN -->
            <div class="editor-form-pane">
                <form id="editorMainForm" method="post" action="<?= e(url('/editor/' . $invId . '/save')) ?>"
                      data-autosave-url="<?= e(url('/editor/' . $invId . '/autosave')) ?>"
                      data-csrf="<?= e(csrf_token()) ?>">
                    <?= csrf_field() ?>

                    <!-- 1. Nama Pasangan & Pembuka -->
                    <div class="panel editor-card">
                        <h2>1. Nama Pasangan &amp; Pembuka</h2>
                        <div class="form-group">
                            <label class="form-label" for="title">Judul Undangan</label>
                            <input class="form-control" type="text" id="title" name="title" value="<?= e($invitation['title'] ?? '') ?>" required data-preview-bind="title">
                        </div>
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label" for="groom_name">Nama Mempelai Pria</label>
                                <input class="form-control" type="text" id="groom_name" name="groom_name" value="<?= e($invitation['groom_name'] ?? '') ?>" required data-preview-bind="groom_name">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="bride_name">Nama Mempelai Wanita</label>
                                <input class="form-control" type="text" id="bride_name" name="bride_name" value="<?= e($invitation['bride_name'] ?? '') ?>" required data-preview-bind="bride_name">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="groom_father">Ayah Mempelai Pria</label>
                                <input class="form-control" type="text" id="groom_father" name="groom_father" value="<?= e($invitation['groom_father'] ?? '') ?>" data-preview-bind="groom_father">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="bride_father">Ayah Mempelai Wanita</label>
                                <input class="form-control" type="text" id="bride_father" name="bride_father" value="<?= e($invitation['bride_father'] ?? '') ?>" data-preview-bind="bride_father">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="groom_mother">Ibu Mempelai Pria</label>
                                <input class="form-control" type="text" id="groom_mother" name="groom_mother" value="<?= e($invitation['groom_mother'] ?? '') ?>" data-preview-bind="groom_mother">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="bride_mother">Ibu Mempelai Wanita</label>
                                <input class="form-control" type="text" id="bride_mother" name="bride_mother" value="<?= e($invitation['bride_mother'] ?? '') ?>" data-preview-bind="bride_mother">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="opening_quote">Kutipan Pembuka (Bahasa Indonesia)</label>
                            <textarea class="form-control" id="opening_quote" name="opening_quote" rows="2" data-preview-bind="opening_quote"><?= e($invitation['opening_quote'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <!-- 2. Sesi Acara (Multiple Event Sessions) -->
                    <div class="panel editor-card">
                        <div class="dash-header" style="margin-bottom: 0.75rem;">
                            <h2 style="margin: 0;">2. Informasi &amp; Sesi Acara</h2>
                            <?php if ($allowMultiEvent): ?>
                                <button type="button" id="addEventBtn" class="btn btn-outline btn-sm">+ Tambah Sesi Acara</button>
                            <?php else: ?>
                                <span class="badge-status badge-danger">Multi-Sesi Nonaktif pada Paket Ini</span>
                            <?php endif; ?>
                        </div>

                        <div id="eventsContainer" class="stack-list">
                            <?php $evList = !empty($events) ? $events : [[
                                'event_type' => 'akad',
                                'event_title' => 'Akad Nikah',
                                'event_date' => date('Y-m-d', strtotime('+30 days')),
                                'start_time' => '08:00',
                                'end_time' => '10:00',
                                'timezone_label' => 'WIB',
                                'venue_name' => '',
                                'venue_address' => '',
                                'map_url' => '',
                            ]]; ?>
                            <?php foreach ($evList as $idx => $ev): ?>
                                <?php $lockedExtra = !$allowMultiEvent && $idx > 0; ?>
                                <div class="sub-card event-row <?= $lockedExtra ? 'feature-disabled' : '' ?>">
                                    <div class="dash-header" style="margin-bottom: 0.6rem;">
                                        <strong>Sesi #<?= (int) ($idx + 1) ?></strong>
                                        <?php if ($allowMultiEvent && $idx > 0): ?>
                                            <button type="button" class="btn btn-outline btn-sm remove-event-btn">Hapus Sesi</button>
                                        <?php endif; ?>
                                    </div>
                                    <div class="grid-2">
                                        <div class="form-group">
                                            <label class="form-label">Jenis Acara</label>
                                            <select class="form-control ev-input" name="events[<?= $idx ?>][event_type]" <?= $lockedExtra ? 'disabled' : '' ?>>
                                                <?php foreach (['akad' => 'Akad Nikah', 'resepsi' => 'Resepsi', 'pemberkatan' => 'Pemberkatan', 'ngunduh_mantu' => 'Ngunduh Mantu', 'other' => 'Lainnya'] as $k => $lbl): ?>
                                                    <option value="<?= e($k) ?>" <?= ($ev['event_type'] ?? 'other') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label">Judul Sesi</label>
                                            <input class="form-control ev-input" type="text" name="events[<?= $idx ?>][event_title]" value="<?= e($ev['event_title'] ?? '') ?>" required <?= $lockedExtra ? 'disabled' : '' ?>>
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label">Tanggal Acara</label>
                                            <input class="form-control ev-input" type="date" name="events[<?= $idx ?>][event_date]" value="<?= e($ev['event_date'] ?? '') ?>" required <?= $lockedExtra ? 'disabled' : '' ?>>
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label">Zona Waktu</label>
                                            <select class="form-control ev-input" name="events[<?= $idx ?>][timezone_label]" <?= $lockedExtra ? 'disabled' : '' ?>>
                                                <?php foreach (['WIB', 'WITA', 'WIT'] as $tz): ?>
                                                    <option value="<?= e($tz) ?>" <?= ($ev['timezone_label'] ?? 'WIB') === $tz ? 'selected' : '' ?>><?= e($tz) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label">Jam Mulai</label>
                                            <input class="form-control ev-input" type="time" name="events[<?= $idx ?>][start_time]" value="<?= e(substr((string) ($ev['start_time'] ?? '08:00'), 0, 5)) ?>" required <?= $lockedExtra ? 'disabled' : '' ?>>
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label">Jam Selesai</label>
                                            <input class="form-control ev-input" type="time" name="events[<?= $idx ?>][end_time]" value="<?= e(substr((string) ($ev['end_time'] ?? ''), 0, 5)) ?>" <?= $lockedExtra ? 'disabled' : '' ?>>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Nama Lokasi / Gedung</label>
                                        <input class="form-control ev-input" type="text" name="events[<?= $idx ?>][venue_name]" value="<?= e($ev['venue_name'] ?? '') ?>" required <?= $lockedExtra ? 'disabled' : '' ?>>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Alamat Lengkap</label>
                                        <textarea class="form-control ev-input" name="events[<?= $idx ?>][venue_address]" rows="2" <?= $lockedExtra ? 'disabled' : '' ?>><?= e($ev['venue_address'] ?? '') ?></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">
                                            Link Google Maps
                                            <?php if (!$allowMaps): ?>
                                                <span class="badge-status badge-danger">Nonaktif di Paket Ini (Data lama tersimpan)</span>
                                            <?php endif; ?>
                                        </label>
                                        <input class="form-control ev-input" type="url" name="events[<?= $idx ?>][map_url]" value="<?= e($ev['map_url'] ?? '') ?>" placeholder="https://maps.google.com/..." <?= (!$allowMaps || $lockedExtra) ? 'disabled' : '' ?>>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- 3. Cerita Pasangan -->
                    <div class="panel editor-card <?= !$allowStory ? 'feature-disabled' : '' ?>">
                        <div class="dash-header" style="margin-bottom: 0.75rem;">
                            <h2 style="margin: 0;">3. Cerita Pasangan</h2>
                            <?php if ($allowStory): ?>
                                <button type="button" id="addStoryBtn" class="btn btn-outline btn-sm">+ Tambah Momen</button>
                            <?php else: ?>
                                <span class="badge-status badge-danger">Nonaktif di Paket Ini (Data lama tersimpan)</span>
                            <?php endif; ?>
                        </div>
                        <div id="storiesContainer" class="stack-list">
                            <?php foreach ($stories as $sIdx => $st): ?>
                                <div class="sub-card story-row">
                                    <div class="grid-2">
                                        <div class="form-group">
                                            <label class="form-label">Tahun / Momen</label>
                                            <input class="form-control story-input" type="text" name="stories[<?= $sIdx ?>][year]" value="<?= e($st['year'] ?? '') ?>" <?= !$allowStory ? 'disabled' : '' ?>>
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label">Judul Cerita</label>
                                            <input class="form-control story-input" type="text" name="stories[<?= $sIdx ?>][title]" value="<?= e($st['title'] ?? '') ?>" <?= !$allowStory ? 'disabled' : '' ?>>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Isi Cerita</label>
                                        <textarea class="form-control story-input" name="stories[<?= $sIdx ?>][story]" rows="2" <?= !$allowStory ? 'disabled' : '' ?>><?= e($st['story'] ?? '') ?></textarea>
                                    </div>
                                    <?php if ($allowStory): ?>
                                        <button type="button" class="btn btn-outline btn-sm remove-story-btn">Hapus Momen</button>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- 4. Informasi Kontak -->
                    <div class="panel editor-card">
                        <h2>4. Informasi Kontak</h2>
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label" for="contact_whatsapp">WhatsApp</label>
                                <input class="form-control" type="text" id="contact_whatsapp" name="contact_whatsapp" value="<?= e($contact['whatsapp'] ?? '') ?>" data-preview-bind="contact_whatsapp">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="contact_phone">Telepon</label>
                                <input class="form-control" type="text" id="contact_phone" name="contact_phone" value="<?= e($contact['phone'] ?? '') ?>" data-preview-bind="contact_phone">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="contact_email">Email Kontak</label>
                                <input class="form-control" type="email" id="contact_email" name="contact_email" value="<?= e($contact['email'] ?? '') ?>" data-preview-bind="contact_email">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="contact_instagram">Instagram</label>
                                <input class="form-control" type="text" id="contact_instagram" name="contact_instagram" value="<?= e($contact['instagram'] ?? '') ?>" data-preview-bind="contact_instagram">
                            </div>
                        </div>
                    </div>

                    <!-- 5. Musik Latar -->
                    <div class="panel editor-card <?= !$allowMusic ? 'feature-disabled' : '' ?>">
                        <div class="dash-header" style="margin-bottom: 0.75rem;">
                            <h2 style="margin: 0;">5. Musik Latar Undangan</h2>
                            <?php if (!$allowMusic): ?>
                                <span class="badge-status badge-danger">Nonaktif di Paket Ini (Data lama tersimpan)</span>
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="musicSelect">Pilih Musik dari Katalog</label>
                            <select class="form-control" id="musicSelect" name="music_id" <?= !$allowMusic ? 'disabled' : '' ?>>
                                <option value="0" data-audio="">-- Tanpa Musik --</option>
                                <?php foreach ($musicTracks as $track): ?>
                                    <option value="<?= (int) $track['id'] ?>"
                                            data-audio="<?= e(url($track['audio_url'])) ?>"
                                            data-title="<?= e($track['title']) ?>"
                                            <?= ((int) ($invitation['music_id'] ?? 0) === (int) $track['id']) ? 'selected' : '' ?>>
                                        <?= e($track['title']) ?><?= !empty($track['artist']) ? ' — ' . e($track['artist']) : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                            <button type="button" id="musicPlayBtn" class="btn btn-outline btn-sm" <?= !$allowMusic ? 'disabled' : '' ?>>
                                &#9654; Putar / Jeda Musik
                            </button>
                            <span id="musicStatusLabel" class="auth-sub" style="margin: 0;">Siap diputar</span>
                            <audio id="editorAudioPlayer" preload="none"></audio>
                        </div>
                    </div>
                </form>

                <!-- 6. Upload & Pengelolaan Foto -->
                <div class="panel editor-card <?= !$allowPhotos ? 'feature-disabled' : '' ?>">
                    <div class="dash-header" style="margin-bottom: 0.75rem;">
                        <h2 style="margin: 0;">6. Galeri Foto (Maks. <?= (int) $maxPhotos ?> Foto • 2 MB/foto • Total 10 MB)</h2>
                        <span class="badge-status"><?= count($photos) ?>/<?= (int) $maxPhotos ?> • <?= e(number_format($totalPhotoBytes / 1048576, 2)) ?> MB</span>
                    </div>

                    <?php if ($allowPhotos && count($photos) < $maxPhotos): ?>
                        <form method="post" action="<?= e(url('/editor/' . $invId . '/photos')) ?>" enctype="multipart/form-data" class="grid-2" style="margin-bottom: 1rem;">
                            <?= csrf_field() ?>
                            <div class="form-group">
                                <label class="form-label" for="photoUpload">Pilih Foto (JPG, JPEG, PNG, WebP)</label>
                                <input class="form-control" type="file" id="photoUpload" name="photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
                            </div>
                            <div class="form-group" style="display: flex; align-items: flex-end;">
                                <button type="submit" class="btn btn-primary btn-sm">+ Unggah Foto</button>
                            </div>
                        </form>
                    <?php endif; ?>

                    <div id="photoGalleryEditor" class="preview-strip" data-reorder-url="<?= e(url('/editor/' . $invId . '/photos/reorder')) ?>">
                        <?php foreach ($photos as $pIdx => $photo): ?>
                            <div class="preview-item" data-photo-id="<?= (int) $photo['id'] ?>">
                                <img src="<?= e(url($photo['file_path'])) ?>" alt="Foto Undangan">
                                <div style="padding: 0.45rem; display: flex; flex-direction: column; gap: 0.35rem;">
                                    <div style="display: flex; gap: 0.25rem;">
                                        <button type="button" class="btn btn-outline btn-sm move-photo-up" title="Geser Naik">&uarr;</button>
                                        <button type="button" class="btn btn-outline btn-sm move-photo-down" title="Geser Turun">&darr;</button>
                                        <form method="post" action="<?= e(url('/editor/' . $invId . '/photos/' . (int) $photo['id'] . '/delete')) ?>" class="inline-form">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                    <form method="post" action="<?= e(url('/editor/' . $invId . '/photos/' . (int) $photo['id'] . '/replace')) ?>" enctype="multipart/form-data" style="display: flex; gap: 0.25rem;">
                                        <?= csrf_field() ?>
                                        <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" required style="font-size: 0.72rem; width: 100%;">
                                        <button type="submit" class="btn btn-outline btn-sm">Ganti</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- 7. Status Terjemahan Server-Side -->
                <div class="panel editor-card">
                    <div class="dash-header" style="margin-bottom: 0.6rem;">
                        <h2 style="margin: 0;">7. Terjemahan Otomatis Server (ID &rarr; EN)</h2>
                        <span class="badge-status">
                            <?= !empty($translationConfigured) ? 'Google Cloud Translation API' : 'Mode Simulasi Terjemahan' ?>
                        </span>
                    </div>
                    <p class="auth-sub" style="margin-bottom: 0.75rem;">
                        Konten asli Bahasa Indonesia tetap disimpan. Terjemahan Bahasa Inggris diperbarui di server saat konten sumber berubah.
                    </p>
                    <div id="translationPreviewBox" class="sub-card" style="font-size: 0.86rem;">
                        <div><strong>EN Title:</strong> <span id="enTitleOut"><?= e($translations['title_en'] ?? '-') ?></span></div>
                        <div><strong>EN Quote:</strong> <span id="enQuoteOut"><?= e($translations['opening_quote_en'] ?? '-') ?></span></div>
                    </div>
                </div>

                <!-- 8. Pengaturan RSVP & Amplop Digital -->
                <div class="panel editor-card">
                    <h2>8. Pengaturan RSVP (Batas Waktu &amp; Kuota)</h2>
                    <form method="post" action="<?= e(url('/editor/' . $invId . '/rsvp-settings')) ?>" class="grid-2">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label class="form-label" for="rsvp_deadline">Batas Waktu RSVP</label>
                            <input class="form-control" type="datetime-local" id="rsvp_deadline" name="rsvp_deadline"
                                   value="<?= !empty($invitation['rsvp_deadline']) ? e(str_replace(' ', 'T', substr((string) $invitation['rsvp_deadline'], 0, 16))) : '' ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="rsvp_max_guests">Kuota Maks. Tamu Hadir</label>
                            <input class="form-control" type="number" min="1" id="rsvp_max_guests" name="rsvp_max_guests"
                                   value="<?= e((string) ($invitation['rsvp_max_guests'] ?? '')) ?>">
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-outline btn-sm">Simpan Pengaturan RSVP</button>
                        </div>
                    </form>
                </div>

                <div class="panel editor-card">
                    <h2>9. Amplop Digital Undangan</h2>
                    <form method="post" action="<?= e(url('/editor/' . $invId . '/envelopes')) ?>" class="grid-2" style="margin-bottom: 1rem;">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label class="form-label" for="env_type">Jenis</label>
                            <select class="form-control" id="env_type" name="channel_type">
                                <option value="bank">Bank</option>
                                <option value="ewallet">E-Wallet</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="provider_name">Nama Bank / E-Wallet</label>
                            <input class="form-control" type="text" id="provider_name" name="provider_name" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="account_number">Nomor Rekening / HP</label>
                            <input class="form-control" type="text" id="account_number" name="account_number" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="account_holder_name">Nama Pemilik</label>
                            <input class="form-control" type="text" id="account_holder_name" name="account_holder_name" required>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-outline btn-sm">+ Tambah Amplop Digital</button>
                        </div>
                    </form>

                    <?php if (!empty($envelopes)): ?>
                        <div class="stack-list">
                            <?php foreach ($envelopes as $env): ?>
                                <div class="sub-card" style="display: flex; justify-content: space-between; align-items: center;">
                                    <div>
                                        <strong><?= e($env['provider_name']) ?></strong> — <code><?= e($env['account_number']) ?></code> (<?= e($env['account_holder_name']) ?>)
                                    </div>
                                    <form method="post" action="<?= e(url('/editor/' . $invId . '/envelopes/' . (int) $env['id'] . '/delete')) ?>" class="inline-form">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline btn-sm">Hapus</button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- KANAN: LIVE PREVIEW -->
            <aside class="editor-preview-pane">
                <div class="panel preview-shell">
                    <div class="dash-header" style="margin-bottom: 0.9rem;">
                        <strong>Live Preview</strong>
                        <div style="display: flex; gap: 0.35rem;">
                            <button type="button" id="previewDesktopBtn" class="btn btn-primary btn-sm">Desktop</button>
                            <button type="button" id="previewMobileBtn" class="btn btn-outline btn-sm">Mobile</button>
                        </div>
                    </div>

                    <div id="previewViewport" class="preview-viewport preview-desktop">
                        <div class="lp-cover">
                            <div class="lp-badge"><?= e($template['name_id'] ?? 'Template') ?></div>
                            <h3 id="lpTitle"><?= e($invitation['title'] ?? 'Undangan Pernikahan') ?></h3>
                            <div class="lp-couple">
                                <span id="lpGroom"><?= e($invitation['groom_name'] ?? '') ?></span>
                                &amp;
                                <span id="lpBride"><?= e($invitation['bride_name'] ?? '') ?></span>
                            </div>
                            <p id="lpParents" class="lp-muted">
                                <?= e(trim(($invitation['groom_father'] ?? '') . ' / ' . ($invitation['groom_mother'] ?? ''), ' /')) ?>
                                &bull;
                                <?= e(trim(($invitation['bride_father'] ?? '') . ' / ' . ($invitation['bride_mother'] ?? ''), ' /')) ?>
                            </p>
                            <p id="lpQuote" class="lp-quote">"<?= e($invitation['opening_quote'] ?? '') ?>"</p>
                        </div>

                        <div class="lp-section">
                            <h4>Sesi Acara</h4>
                            <div id="lpEventsList" class="stack-list"></div>
                        </div>

                        <?php if ($allowStory): ?>
                            <div class="lp-section" id="lpStorySection">
                                <h4>Cerita Pasangan</h4>
                                <div id="lpStoriesList" class="stack-list"></div>
                            </div>
                        <?php endif; ?>

                        <?php if ($allowPhotos && !empty($photos)): ?>
                            <div class="lp-section">
                                <h4>Galeri Foto</h4>
                                <div class="preview-strip">
                                    <?php foreach ($photos as $ph): ?>
                                        <div class="preview-item">
                                            <img src="<?= e(url($ph['file_path'])) ?>" alt="Preview">
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="lp-section">
                            <h4>Kontak</h4>
                            <p id="lpContact" class="lp-muted"></p>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</section>

<script src="<?= e(asset_url('js/editor.js')) ?>" defer></script>
