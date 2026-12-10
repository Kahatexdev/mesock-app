<?= $this->extend('pwa/layout') ?>

<?= $this->section('content') ?>

<?php
$areas          = $areas ?? [];
$recentSessions = $recentSessions ?? [];
$today            = $today ?? date('Y-m-d');
$selectedArea     = old('area_code') ?? '';
$selectedDate     = old('audit_date') ?? $today;
$runningMcTotal   = old('running_machine_total') ?? '0';
?>

<div class="pwa-identity">
    <h1>Audit Checklist MC</h1>
    <p>Pilih area &amp; tanggal untuk membuka sesi audit mesin knitting.</p>
</div>

<div class="pwa-card">
    <h2>Buka / Mulai Sesi Audit</h2>

    <?php if ($areas === []) : ?>
        <div class="pwa-empty">
            Belum ada area knitting dengan konfigurasi checklist aktif. Hubungi Staff/Admin untuk mengatur di menu Konfigurasi Checklist MC.
        </div>
    <?php else : ?>
        <form action="<?= site_url('audit-mc/buka') ?>" method="post" class="pwa-form" data-submit-once>
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label" for="audit_area_code">Area Knitting</label>
                <select name="area_code" id="audit_area_code" class="form-select pwa-control-contrast" required>
                    <option value="">-- Pilih area --</option>
                    <?php foreach ($areas as $area) : ?>
                        <?php $code = (string) ($area['code'] ?? ''); ?>
                        <option value="<?= esc($code) ?>" <?= $selectedArea === $code ? 'selected' : '' ?>>
                            <?= esc($code) ?><?= ! empty($area['name']) && $area['name'] !== $code ? ' — ' . esc($area['name']) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label" for="audit_date">Tanggal Audit</label>
                <input type="date" name="audit_date" id="audit_date" class="form-control pwa-control-contrast" value="<?= esc($selectedDate) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label" for="running_machine_total">Jumlah MC Jalan (Area Hari Ini)</label>
                <input type="number" name="running_machine_total" id="running_machine_total" class="form-control pwa-control-contrast" min="0" step="1" inputmode="numeric" value="<?= esc((string) $runningMcTotal) ?>">
                <div class="form-text">Opsional (default 0). Dipakai menghitung % cakupan audit pada Summary Bulanan.</div>
            </div>

            <button type="submit" class="pwa-cta w-100" data-loading-label="Membuka sesi...">Buka / Mulai Audit</button>
        </form>
    <?php endif; ?>
</div>

<div class="pwa-section-title">
    Sesi audit terbaru
    <a href="<?= site_url('audit-mc/riwayat') ?>">Lihat semua</a>
</div>

<?php if ($recentSessions === []) : ?>
    <div class="pwa-empty">Belum ada sesi audit tercatat.</div>
<?php else : ?>
    <div class="pwa-audit-list">
        <?php foreach ($recentSessions as $s) : ?>
            <?php
            $status      = strtoupper((string) ($s['status'] ?? 'DRAFT'));
            $isSubmitted = $status === 'SUBMITTED';
            $mcCount     = (int) ($s['machine_count'] ?? 0);
            $findCount   = (int) ($s['finding_count'] ?? 0);
            ?>
            <a class="pwa-audit-row" href="<?= site_url('audit-mc/sesi/' . (int) $s['id']) ?>">
                <span class="pwa-date-block">
                    <span class="pwa-date-day"><?= date('d', strtotime((string) $s['audit_date'])) ?></span>
                    <span class="pwa-date-month"><?= esc(leave_month_short((string) $s['audit_date'])) ?></span>
                </span>
                <span class="pwa-list-main">
                    <span class="pwa-list-title">Area <?= esc($s['area_code']) ?></span>
                    <span class="pwa-list-meta">
                        <?= esc(leave_date_id((string) $s['audit_date'])) ?>
                        &middot; <?= $mcCount ?> mesin
                        &middot; <?= $findCount ?> temuan
                    </span>
                </span>
                <span class="pwa-list-side">
                    <span class="pwa-audit-badge <?= $isSubmitted ? 'is-submitted' : 'is-draft' ?>">
                        <?= esc($status) ?>
                    </span>
                </span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>
