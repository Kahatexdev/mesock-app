<?= $this->extend('pwa/layout') ?>

<?= $this->section('content') ?>

<?php
$areas      = $areas ?? [];
$sessions   = $sessions ?? [];
$filters     = $filters ?? ['area_code' => '', 'status' => '', 'date_from' => '', 'date_to' => ''];
$exportDate  = $exportDate ?? date('Y-m-d');
$exportMonth = $exportMonth ?? date('Y-m');
?>

<div class="pwa-identity">
    <h1>Riwayat Audit MC</h1>
    <p>Telusuri hasil audit area &amp; unduh workbook Excel (.xlsx).</p>
</div>

<div class="pwa-card">
    <h2>Download Excel Per Tanggal (Multi-Sheet)</h2>
    <form action="<?= site_url('audit-mc/export') ?>" method="get" class="pwa-form">
        <label class="form-label" for="export_date">Pilih Tanggal Audit</label>
        <div class="pwa-inline-action">
            <input type="date" name="date" id="export_date" class="form-control pwa-control-contrast" value="<?= esc($exportDate) ?>" required>
            <button type="submit" class="btn pwa-btn-primary">Download .xlsx</button>
        </div>
    </form>
</div>

<div class="pwa-card">
    <h2>Export Summary Audit Tension (Bulanan .xlsx)</h2>
    <form action="<?= site_url('audit-mc/summary-export') ?>" method="get" class="pwa-form">
        <div class="row g-2 mb-2">
            <div class="col-12">
                <label class="form-label" for="summary_month">Bulan Laporan</label>
                <input type="month" name="month" id="summary_month" class="form-control pwa-control-contrast" value="<?= esc($exportMonth) ?>" required>
            </div>
            <div class="col-6">
                <label class="form-label" for="summary_area">Area</label>
                <select name="area_code" id="summary_area" class="form-select pwa-control-contrast">
                    <option value="">Semua area</option>
                    <?php foreach ($areas as $area) : ?>
                        <?php $code = (string) ($area['code'] ?? ''); ?>
                        <option value="<?= esc($code) ?>" <?= ($filters['area_code'] ?? '') === $code ? 'selected' : '' ?>>
                            <?= esc($code) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6">
                <label class="form-label" for="summary_status">Status Sesi</label>
                <select name="status" id="summary_status" class="form-select pwa-control-contrast">
                    <option value="">Semua status</option>
                    <option value="SUBMITTED" <?= ($filters['status'] ?? '') === 'SUBMITTED' ? 'selected' : '' ?>>SUBMITTED</option>
                    <option value="DRAFT" <?= ($filters['status'] ?? '') === 'DRAFT' ? 'selected' : '' ?>>DRAFT</option>
                </select>
            </div>
        </div>
        <button type="submit" class="btn btn-outline-secondary pwa-btn-contrast w-100">Download Summary Bulanan (.xlsx)</button>
    </form>
</div>

<div class="pwa-card">
    <h2>Filter Riwayat Sesi</h2>
    <form action="<?= site_url('audit-mc/riwayat') ?>" method="get" class="pwa-form">
        <div class="row g-2 mb-2">
            <div class="col-6">
                <label class="form-label" for="filter_area">Area</label>
                <select name="area_code" id="filter_area" class="form-select pwa-control-contrast">
                    <option value="">Semua area</option>
                    <?php foreach ($areas as $area) : ?>
                        <?php $code = (string) ($area['code'] ?? ''); ?>
                        <option value="<?= esc($code) ?>" <?= ($filters['area_code'] ?? '') === $code ? 'selected' : '' ?>>
                            <?= esc($code) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6">
                <label class="form-label" for="filter_status">Status</label>
                <select name="status" id="filter_status" class="form-select pwa-control-contrast">
                    <option value="">Semua status</option>
                    <option value="DRAFT" <?= ($filters['status'] ?? '') === 'DRAFT' ? 'selected' : '' ?>>DRAFT</option>
                    <option value="SUBMITTED" <?= ($filters['status'] ?? '') === 'SUBMITTED' ? 'selected' : '' ?>>SUBMITTED</option>
                </select>
            </div>
        </div>

        <div class="row g-2 mb-3">
            <div class="col-6">
                <label class="form-label" for="filter_date_from">Dari Tanggal</label>
                <input type="date" name="date_from" id="filter_date_from" class="form-control pwa-control-contrast" value="<?= esc($filters['date_from'] ?? '') ?>">
            </div>
            <div class="col-6">
                <label class="form-label" for="filter_date_to">Sampai Tanggal</label>
                <input type="date" name="date_to" id="filter_date_to" class="form-control pwa-control-contrast" value="<?= esc($filters['date_to'] ?? '') ?>">
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn pwa-btn-primary flex-grow-1">Terapkan Filter</button>
            <a href="<?= site_url('audit-mc/riwayat') ?>" class="btn btn-outline-secondary pwa-btn-contrast">Reset</a>
        </div>
    </form>
</div>

<div class="pwa-section-title">
    Hasil sesi (<?= count($sessions) ?>)
</div>

<?php if ($sessions === []) : ?>
    <div class="pwa-empty">Belum ada riwayat sesi audit sesuai filter.</div>
<?php else : ?>
    <div class="pwa-audit-entries">
        <?php foreach ($sessions as $s) : ?>
            <?php
            $status      = strtoupper((string) ($s['status'] ?? 'DRAFT'));
            $isSubmitted = $status === 'SUBMITTED';
            $sid         = (int) $s['id'];
            ?>
            <div class="pwa-card pwa-machine-card">
                <div class="pwa-detail-head mb-2">
                    <div>
                        <strong class="pwa-machine-title">Area <?= esc($s['area_code']) ?></strong>
                        <span class="pwa-list-meta">
                            <?= esc(leave_date_id((string) $s['audit_date'])) ?>
                            &middot; <?= esc($s['auditor_name'] ?? 'Auditor') ?>
                        </span>
                    </div>
                    <span class="pwa-audit-badge <?= $isSubmitted ? 'is-submitted' : 'is-draft' ?>"><?= esc($status) ?></span>
                </div>

                <div class="pwa-machine-summary mb-2">
                    <span><?= (int) ($s['machine_count'] ?? 0) ?> MC (<?= (int) ($s['running_count'] ?? 0) ?> RUN, <?= (int) ($s['co_count'] ?? 0) ?> CO, <?= (int) ($s['stop_count'] ?? 0) ?> STOP)</span>
                    <span>Temuan: <strong class="<?= (int) ($s['finding_count'] ?? 0) > 0 ? 'text-danger' : '' ?>"><?= (int) ($s['finding_count'] ?? 0) ?></strong></span>
                </div>

                <div class="pwa-machine-actions">
                    <a href="<?= site_url('audit-mc/sesi/' . $sid) ?>" class="btn btn-outline-secondary pwa-btn-contrast btn-sm">Buka Sesi</a>
                    <a href="<?= site_url('audit-mc/sesi/' . $sid . '/export') ?>" class="btn btn-outline-secondary pwa-btn-contrast btn-sm">Download .xlsx</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>
