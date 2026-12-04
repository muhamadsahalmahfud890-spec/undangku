document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('editorMainForm');
    if (!form) return;

    const statusBadge = document.getElementById('saveStatusBadge');
    const autosaveUrl = form.getAttribute('data-autosave-url');
    const csrfToken = form.getAttribute('data-csrf') || '';

    const setStatus = (text, ok = true) => {
        if (!statusBadge) return;
        statusBadge.textContent = text;
        statusBadge.className = 'badge-status ' + (ok ? 'badge-active' : 'badge-danger');
    };

    // Live Preview rendering
    const valOf = (id) => {
        const el = document.getElementById(id);
        return el ? el.value.trim() : '';
    };

    const renderPreview = () => {
        const setTxt = (id, txt) => {
            const el = document.getElementById(id);
            if (el) el.textContent = txt;
        };

        setTxt('lpTitle', valOf('title') || 'Undangan Pernikahan');
        setTxt('lpGroom', valOf('groom_name') || 'Mempelai Pria');
        setTxt('lpBride', valOf('bride_name') || 'Mempelai Wanita');
        setTxt('lpQuote', '"' + (valOf('opening_quote') || '') + '"');

        const gf = valOf('groom_father');
        const gm = valOf('groom_mother');
        const bf = valOf('bride_father');
        const bm = valOf('bride_mother');
        const gParents = [gf, gm].filter(Boolean).join(' & ');
        const bParents = [bf, bm].filter(Boolean).join(' & ');
        setTxt('lpParents', [gParents, bParents].filter(Boolean).join(' • '));

        const contactParts = [
            valOf('contact_whatsapp') ? 'WA: ' + valOf('contact_whatsapp') : '',
            valOf('contact_phone') ? 'Telp: ' + valOf('contact_phone') : '',
            valOf('contact_email') ? 'Email: ' + valOf('contact_email') : '',
            valOf('contact_instagram') ? 'IG: ' + valOf('contact_instagram') : '',
        ].filter(Boolean);
        setTxt('lpContact', contactParts.join(' | ') || '-');

        // Events
        const evListEl = document.getElementById('lpEventsList');
        if (evListEl) {
            evListEl.innerHTML = '';
            document.querySelectorAll('.event-row').forEach((row) => {
                const t = row.querySelector('[name*="[event_title]"]')?.value || '';
                const d = row.querySelector('[name*="[event_date]"]')?.value || '';
                const st = row.querySelector('[name*="[start_time]"]')?.value || '';
                const tz = row.querySelector('[name*="[timezone_label]"]')?.value || 'WIB';
                const vn = row.querySelector('[name*="[venue_name]"]')?.value || '';
                const va = row.querySelector('[name*="[venue_address]"]')?.value || '';
                const card = document.createElement('div');
                card.className = 'sub-card';
                card.innerHTML = `<strong>${escapeHtml(t)}</strong><div>${escapeHtml(d)} • ${escapeHtml(st)} ${escapeHtml(tz)}</div><div>${escapeHtml(vn)}</div><small>${escapeHtml(va)}</small>`;
                evListEl.appendChild(card);
            });
        }

        // Stories
        const stListEl = document.getElementById('lpStoriesList');
        if (stListEl) {
            stListEl.innerHTML = '';
            document.querySelectorAll('.story-row').forEach((row) => {
                const yr = row.querySelector('[name*="[year]"]')?.value || '';
                const tt = row.querySelector('[name*="[title]"]')?.value || '';
                const bd = row.querySelector('[name*="[story]"]')?.value || '';
                if (!yr && !tt && !bd) return;
                const card = document.createElement('div');
                card.className = 'sub-card';
                card.innerHTML = `<strong>${escapeHtml(yr)} — ${escapeHtml(tt)}</strong><p style="margin:0.25rem 0 0;">${escapeHtml(bd)}</p>`;
                stListEl.appendChild(card);
            });
        }
    };

    const escapeHtml = (str) => String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    // Debounced Auto Save
    let timer = null;
    const triggerAutosave = () => {
        renderPreview();
        setStatus('Menyimpan...');
        if (timer) clearTimeout(timer);
        timer = setTimeout(async () => {
            if (!autosaveUrl) return;
            const formData = new FormData(form);
            try {
                const res = await fetch(autosaveUrl, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: formData,
                });
                const data = await res.json();
                if (data && data.ok) {
                    setStatus('Tersimpan (' + (data.saved_at || '') + ')', true);
                    if (data.translations) {
                        const enTitle = document.getElementById('enTitleOut');
                        const enQuote = document.getElementById('enQuoteOut');
                        if (enTitle) enTitle.textContent = data.translations.title_en || '-';
                        if (enQuote) enQuote.textContent = data.translations.opening_quote_en || '-';
                    }
                } else {
                    setStatus(data?.message || 'Gagal menyimpan', false);
                }
            } catch {
                setStatus('Gagal terhubung', false);
            }
        }, 1200);
    };

    form.addEventListener('input', triggerAutosave);
    form.addEventListener('change', triggerAutosave);

    // Desktop / Mobile preview toggle
    const viewport = document.getElementById('previewViewport');
    const deskBtn = document.getElementById('previewDesktopBtn');
    const mobBtn = document.getElementById('previewMobileBtn');
    if (viewport && deskBtn && mobBtn) {
        deskBtn.addEventListener('click', () => {
            viewport.classList.remove('preview-mobile');
            viewport.classList.add('preview-desktop');
            deskBtn.className = 'btn btn-primary btn-sm';
            mobBtn.className = 'btn btn-outline btn-sm';
        });
        mobBtn.addEventListener('click', () => {
            viewport.classList.remove('preview-desktop');
            viewport.classList.add('preview-mobile');
            mobBtn.className = 'btn btn-primary btn-sm';
            deskBtn.className = 'btn btn-outline btn-sm';
        });
    }

    // Multiple Event Sessions add/remove
    const eventsContainer = document.getElementById('eventsContainer');
    const addEventBtn = document.getElementById('addEventBtn');
    if (addEventBtn && eventsContainer) {
        addEventBtn.addEventListener('click', () => {
            const idx = eventsContainer.querySelectorAll('.event-row').length;
            const div = document.createElement('div');
            div.className = 'sub-card event-row';
            div.innerHTML = `
                <div class="dash-header" style="margin-bottom: 0.6rem;">
                    <strong>Sesi #${idx + 1}</strong>
                    <button type="button" class="btn btn-outline btn-sm remove-event-btn">Hapus Sesi</button>
                </div>
                <div class="grid-2">
                    <div class="form-group"><label class="form-label">Jenis Acara</label>
                        <select class="form-control ev-input" name="events[${idx}][event_type]">
                            <option value="resepsi">Resepsi</option><option value="akad">Akad Nikah</option><option value="other">Lainnya</option>
                        </select>
                    </div>
                    <div class="form-group"><label class="form-label">Judul Sesi</label>
                        <input class="form-control ev-input" type="text" name="events[${idx}][event_title]" value="Resepsi Pernikahan" required>
                    </div>
                    <div class="form-group"><label class="form-label">Tanggal Acara</label>
                        <input class="form-control ev-input" type="date" name="events[${idx}][event_date]" required>
                    </div>
                    <div class="form-group"><label class="form-label">Zona Waktu</label>
                        <select class="form-control ev-input" name="events[${idx}][timezone_label]">
                            <option value="WIB">WIB</option><option value="WITA">WITA</option><option value="WIT">WIT</option>
                        </select>
                    </div>
                    <div class="form-group"><label class="form-label">Jam Mulai</label>
                        <input class="form-control ev-input" type="time" name="events[${idx}][start_time]" value="11:00" required>
                    </div>
                    <div class="form-group"><label class="form-label">Jam Selesai</label>
                        <input class="form-control ev-input" type="time" name="events[${idx}][end_time]" value="14:00">
                    </div>
                </div>
                <div class="form-group"><label class="form-label">Nama Lokasi / Gedung</label>
                    <input class="form-control ev-input" type="text" name="events[${idx}][venue_name]" required>
                </div>
                <div class="form-group"><label class="form-label">Alamat Lengkap</label>
                    <textarea class="form-control ev-input" name="events[${idx}][venue_address]" rows="2"></textarea>
                </div>
                <div class="form-group"><label class="form-label">Link Google Maps</label>
                    <input class="form-control ev-input" type="url" name="events[${idx}][map_url]" placeholder="https://maps.google.com/...">
                </div>`;
            eventsContainer.appendChild(div);
            renderPreview();
        });

        eventsContainer.addEventListener('click', (e) => {
            if (e.target.classList.contains('remove-event-btn')) {
                e.target.closest('.event-row')?.remove();
                triggerAutosave();
            }
        });
    }

    // Love Story add/remove
    const storiesContainer = document.getElementById('storiesContainer');
    const addStoryBtn = document.getElementById('addStoryBtn');
    if (addStoryBtn && storiesContainer) {
        addStoryBtn.addEventListener('click', () => {
            const idx = storiesContainer.querySelectorAll('.story-row').length;
            const div = document.createElement('div');
            div.className = 'sub-card story-row';
            div.innerHTML = `
                <div class="grid-2">
                    <div class="form-group"><label class="form-label">Tahun / Momen</label>
                        <input class="form-control story-input" type="text" name="stories[${idx}][year]">
                    </div>
                    <div class="form-group"><label class="form-label">Judul Cerita</label>
                        <input class="form-control story-input" type="text" name="stories[${idx}][title]">
                    </div>
                </div>
                <div class="form-group"><label class="form-label">Isi Cerita</label>
                    <textarea class="form-control story-input" name="stories[${idx}][story]" rows="2"></textarea>
                </div>
                <button type="button" class="btn btn-outline btn-sm remove-story-btn">Hapus Momen</button>`;
            storiesContainer.appendChild(div);
        });

        storiesContainer.addEventListener('click', (e) => {
            if (e.target.classList.contains('remove-story-btn')) {
                e.target.closest('.story-row')?.remove();
                triggerAutosave();
            }
        });
    }

    // Music Play/Pause Preview
    const musicSelect = document.getElementById('musicSelect');
    const musicPlayBtn = document.getElementById('musicPlayBtn');
    const audioPlayer = document.getElementById('editorAudioPlayer');
    const musicLabel = document.getElementById('musicStatusLabel');
    if (musicSelect && musicPlayBtn && audioPlayer) {
        const syncTrack = () => {
            const opt = musicSelect.options[musicSelect.selectedIndex];
            const src = opt?.getAttribute('data-audio') || '';
            if (src && audioPlayer.getAttribute('src') !== src) {
                audioPlayer.pause();
                audioPlayer.setAttribute('src', src);
                if (musicLabel) musicLabel.textContent = src ? 'Siap: ' + (opt.getAttribute('data-title') || '') : 'Tanpa musik';
            }
        };
        syncTrack();
        musicSelect.addEventListener('change', syncTrack);
        musicPlayBtn.addEventListener('click', () => {
            const src = audioPlayer.getAttribute('src');
            if (!src) {
                if (musicLabel) musicLabel.textContent = 'Pilih musik terlebih dahulu';
                return;
            }
            if (audioPlayer.paused) {
                audioPlayer.play().then(() => {
                    if (musicLabel) musicLabel.textContent = 'Sedang diputar...';
                }).catch(() => {
                    if (musicLabel) musicLabel.textContent = 'File audio tidak tersedia untuk diputar di browser';
                });
            } else {
                audioPlayer.pause();
                if (musicLabel) musicLabel.textContent = 'Dijeda';
            }
        });
    }

    // Photo reorder up/down
    const photoGallery = document.getElementById('photoGalleryEditor');
    if (photoGallery) {
        const reorderUrl = photoGallery.getAttribute('data-reorder-url');
        const sendReorder = async () => {
            const ids = Array.from(photoGallery.querySelectorAll('[data-photo-id]'))
                .map((el) => Number(el.getAttribute('data-photo-id')))
                .filter((id) => id > 0);
            if (!reorderUrl || ids.length === 0) return;
            await fetch(reorderUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ order: ids }),
            });
        };

        photoGallery.addEventListener('click', (e) => {
            const item = e.target.closest('[data-photo-id]');
            if (!item) return;
            if (e.target.classList.contains('move-photo-up') && item.previousElementSibling) {
                photoGallery.insertBefore(item, item.previousElementSibling);
                sendReorder();
            } else if (e.target.classList.contains('move-photo-down') && item.nextElementSibling) {
                photoGallery.insertBefore(item.nextElementSibling, item);
                sendReorder();
            }
        });
    }

    renderPreview();
});
