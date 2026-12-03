<?php if (! empty($leave['attachment_path'])) : ?>
    <?php
    $url      = site_url('cuti/lampiran/' . (int) $leave['id']);
    $mime     = strtolower((string) ($leave['attachment_mime'] ?? ''));
    $ext      = strtolower(pathinfo((string) ($leave['attachment_path'] ?? ''), PATHINFO_EXTENSION));
    $isImage  = str_starts_with($mime, 'image/')
        || in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
    $label    = (string) ($leave['attachment_name'] ?? 'Lampiran');
    $rowClass = (string) ($rowClass ?? 'cuti-ledger-row');
    $imgClass = (string) ($imgClass ?? 'cuti-attachment-preview');
    ?>
    <div class="<?= esc($rowClass) ?>">
        <span class="label">Lampiran</span>
        <span class="value">
            <?php if ($isImage) : ?>
                <a href="<?= $url ?>" target="_blank" rel="noopener" class="cuti-attachment-link" title="<?= esc($label) ?>">
                    <img src="<?= $url ?>" alt="<?= esc($label) ?>" class="<?= esc($imgClass) ?>" loading="lazy">
                </a>
            <?php else : ?>
                <a href="<?= $url ?>" target="_blank" rel="noopener"><?= esc($label) ?></a>
            <?php endif; ?>
        </span>
    </div>
<?php endif; ?>
