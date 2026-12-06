<?php
$isEn = current_lang() === 'en';
$titleRow = $contents['title'] ?? null;
$bodyRow = $contents['body'] ?? null;
$displayTitle = $titleRow !== null ? ($isEn ? $titleRow['value_en'] : $titleRow['value_id']) : ($heading ?? '');
$displayBody = $bodyRow !== null ? ($isEn ? $bodyRow['value_en'] : $bodyRow['value_id']) : ($defaultBody ?? '');
?>
<section class="dash-section">
    <div class="container">
        <div class="panel" style="max-width: 820px; margin: 0 auto;">
            <h1 style="font-family: Georgia, serif; font-weight: 500; margin-top: 0;"><?= e($displayTitle) ?></h1>
            <div style="color: var(--text-muted); line-height: 1.75; white-space: pre-line;">
                <?= e($displayBody) ?>
            </div>
        </div>
    </div>
</section>
