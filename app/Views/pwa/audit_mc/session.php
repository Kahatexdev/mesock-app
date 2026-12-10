<?= $this->extend('pwa/layout') ?>

<?= $this->section('content') ?>

<?php
$session            = $session ?? [];
$entries            = $entries ?? [];
$attachmentsByEntry = $attachmentsByEntry ?? [];
$stats              = $stats ?? ['machine_count' => 0, 'running_count' => 0, 'co_count' => 0, 'stop_count' => 0, 'finding_count' => 0];
$entryDetails = $entryDetails ?? [];
$status       = strtoupper((string) ($session['status'] ?? 'DRAFT'));
$isDraft      = $status === 'DRAFT';
$sessionId    = (int) ($session['id'] ?? 0);
?>

<a href="<?= site_url('audit-mc') ?>" class="pwa-link-button mb-2">&larr; Kembali ke Audit MC</a>

<div class="pwa-card">
    <div class="pwa-detail-head">
        <div>
            <h1 class="pwa-detail-title">Sesi <?= esc($session['area_code'] ?? '') ?></h1>
            <span class="pwa-muted">
                <?= esc(leave_date_id((string) ($session['audit_date'] ?? ''))) ?>
                &middot; Auditor: <?= esc($session['auditor_name'] ?? 'Auditor') ?>
                &middot; MC Jalan: <?= (int) ($session['running_machine_total'] ?? 0) ?>
            </span>
        </div>
        <span class="pwa-audit-badge <?= $isDraft ? 'is-draft' : 'is-submitted' ?>"><?= esc($status) ?></span>
    </div>

    <?php if (! $isDraft) : ?>
        <div class="pwa-evidence-note" role="status">
            Sesi ini sudah di-submit dan bersifat read-only. Jika perlu koreksi, minta Staff/Admin menekan <strong>Buka Kembali ke DRAFT</strong> di panel admin.
        </div>
    <?php endif; ?>

    <div class="pwa-audit-kpi">
        <div>
            <span class="label">Total MC</span>
            <strong><?= (int) $stats['machine_count'] ?></strong>
        </div>
        <div>
            <span class="label">RUNNING</span>
            <strong><?= (int) $stats['running_count'] ?></strong>
        </div>
        <div>
            <span class="label">CO / STOP</span>
            <strong><?= (int) $stats['co_count'] + (int) $stats['stop_count'] ?></strong>
        </div>
        <div>
            <span class="label">Temuan (x)</span>
            <strong class="<?= (int) $stats['finding_count'] > 0 ? 'text-danger' : '' ?>"><?= (int) $stats['finding_count'] ?></strong>
        </div>
    </div>

    <div class="pwa-audit-actions mt-3">
        <?php if ($isDraft) : ?>
            <a href="<?= site_url('audit-mc/sesi/' . $sessionId . '/mesin') ?>" class="pwa-cta mb-0">+ Tambah Mesin</a>
        <?php endif; ?>
        <a href="<?= site_url('audit-mc/sesi/' . $sessionId . '/export') ?>" class="btn btn-outline-secondary pwa-btn-contrast w-100">
            Download Excel (.xlsx)
        </a>
    </div>
</div>

<div class="pwa-section-title">
    Daftar mesin (<?= count($entries) ?>)
</div>

<?php if ($entries === []) : ?>
    <div class="pwa-empty mb-3">
        Belum ada mesin dicatat pada sesi ini.<?= $isDraft ? ' Ketuk "+ Tambah Mesin" untuk mulai input.' : '' ?>
    </div>
<?php else : ?>
    <div class="pwa-audit-entries mb-3">
        <?php foreach ($entries as $entry) : ?>
            <?php
            $eid           = (int) $entry['id'];
            $mcStatus      = strtoupper((string) ($entry['machine_status'] ?? 'RUNNING'));
            $detail        = $entryDetails[$eid] ?? ['ok_count' => 0, 'finding_labels' => [], 'text_notes' => []];
            $findingLabels = $detail['finding_labels'];
            $textNotes     = $detail['text_notes'];
            $statusBadgeClass = match ($mcStatus) {
                'RUNNING' => 'bg-gradient-success',
                'CO'      => 'bg-gradient-warning',
                'STOP'    => 'bg-gradient-danger',
                default   => 'bg-gradient-secondary',
            };
            ?>
            <div class="pwa-card pwa-machine-card">
                <div class="pwa-detail-head mb-2">
                    <div>
                        <strong class="pwa-machine-title">No Mc <?= esc($entry['machine_no']) ?></strong>
                        <span class="pwa-list-meta">
                            Jarum <?= $entry['needle'] !== '' ? esc($entry['needle']) : '-' ?>
                            &middot; Jenis <?= $entry['machine_type'] !== '' ? esc($entry['machine_type']) : '-' ?><?= ! empty($entry['machine_brand']) ? ' &middot; ' . esc($entry['machine_brand']) : '' ?>
                        </span>
                    </div>
                    <span class="badge <?= $statusBadgeClass ?>"><?= esc($mcStatus) ?></span>
                </div>

                <div class="pwa-machine-summary">
                    <span>v OK: <strong><?= (int) $detail['ok_count'] ?></strong></span>
                    <span>x Temuan: <strong class="<?= $findingLabels !== [] ? 'text-danger' : '' ?>"><?= count($findingLabels) ?></strong></span>
                </div>

                <?php if ($findingLabels !== []) : ?>
                    <div class="pwa-finding-box">
                        Temuan: <?= esc(implode(', ', $findingLabels)) ?>
                    </div>
                <?php endif; ?>

                <?php if ($textNotes !== []) : ?>
                    <div class="pwa-muted mt-1"><?= esc(implode(' · ', $textNotes)) ?></div>
                <?php endif; ?>

                <?php if (! empty($entry['keterangan'])) : ?>
                    <div class="pwa-muted mt-1">Ket: <?= esc($entry['keterangan']) ?></div>
                <?php endif; ?>

                <?php $entryAtts = $attachmentsByEntry[$eid] ?? []; ?>
                <?php if ($entryAtts !== []) : ?>
                    <div class="pwa-session-att-strip mt-2">
                        <span class="pwa-muted d-block mb-1">Lampiran (<?= count($entryAtts) ?>):</span>
                        <div class="pwa-session-att-thumbs">
                            <?php foreach ($entryAtts as $att) : ?>
                                <?php
                                $attUrl = site_url('audit-mc/lampiran/' . (int) $att['id']);
                                $isImg  = str_starts_with(strtolower((string) ($att['mime_type'] ?? '')), 'image/');
                                ?>
                                <a href="<?= $attUrl ?>" target="_blank" rel="noopener" class="pwa-session-att-link" title="<?= esc($att['original_name'] ?? 'Lampiran') ?>">
                                    <?php if ($isImg) : ?>
                                        <img src="<?= $attUrl ?>" alt="<?= esc($att['original_name'] ?? 'Foto mesin') ?>" class="pwa-session-att-img" loading="lazy">
                                    <?php else : ?>
                                        <span class="pwa-session-att-pdf">PDF: <?= esc($att['original_name'] ?? 'Dokumen') ?></span>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($isDraft) : ?>
                    <div class="pwa-machine-actions mt-2">
                        <a href="<?= site_url('audit-mc/sesi/' . $sessionId . '/mesin/' . $eid) ?>" class="btn btn-outline-secondary pwa-btn-contrast btn-sm">Edit</a>
                        <form action="<?= site_url('audit-mc/sesi/' . $sessionId . '/mesin/' . $eid . '/hapus') ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus entri mesin No Mc <?= esc($entry['machine_no'], 'js') ?>?');">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-danger pwa-btn-danger-contrast btn-sm">Hapus</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="pwa-card">
    <h2>Informasi &amp; Catatan Sesi</h2>

    <?php if ($isDraft) : ?>
        <form action="<?= site_url('audit-mc/sesi/' . $sessionId . '/catatan') ?>" method="post" class="pwa-form">
            <?= csrf_field() ?>
            <div class="mb-2">
                <label class="form-label" for="running_machine_total">Jumlah MC Jalan (default 0)</label>
                <input type="number" name="running_machine_total" id="running_machine_total" class="form-control pwa-control-contrast" min="0" step="1" inputmode="numeric" value="<?= esc((string) (old('running_machine_total') ?? (int) ($session['running_machine_total'] ?? 0))) ?>">
            </div>
            <div class="mb-2">
                <label class="form-label" for="session_notes">Catatan tambahan (muncul di footer Note &amp; Summary Excel)</label>
                <textarea name="notes" id="session_notes" class="form-control pwa-control-contrast" rows="3" placeholder="Tulis catatan area bila ada..."><?= esc(old('notes') ?? ($session['notes'] ?? '')) ?></textarea>
            </div>
            <button type="submit" class="btn btn-outline-secondary pwa-btn-contrast w-100">Simpan Info &amp; Catatan</button>
        </form>
    <?php else : ?>
        <p class="mb-1 pwa-muted">Jumlah MC Jalan: <strong><?= (int) ($session['running_machine_total'] ?? 0) ?></strong></p>
        <p class="mb-0 pwa-muted"><?= ! empty($session['notes']) ? nl2br(esc($session['notes'])) : 'Tidak ada catatan tambahan.' ?></p>
    <?php endif; ?>
</div>

<?php if ($isDraft) : ?>
    <div class="pwa-card">
        <h2>Selesaikan Audit</h2>
        <p class="pwa-muted mb-3">Setelah di-submit, daftar parameter dibekukan dan sesi menjadi read-only.</p>
        <form action="<?= site_url('audit-mc/sesi/' . $sessionId . '/submit') ?>" method="post" onsubmit="return confirm('Submit dan kunci sesi audit ini? Data tidak dapat diubah setelah submit.');" data-submit-once>
            <?= csrf_field() ?>
            <button type="submit" class="btn pwa-btn-success w-100" data-loading-label="Menyimpan submit...">Selesaikan &amp; Submit Audit</button>
        </form>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>
