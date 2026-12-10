<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/cuti-admin.css') ?>">
<style>
    .audit-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 12px;
        margin-bottom: 16px;
    }

    .audit-kpi-card {
        background: var(--cuti-paper);
        border: 1px solid var(--cuti-line);
        border-radius: 12px;
        padding: 14px 16px;
    }

    .audit-kpi-label {
        color: var(--cuti-muted);
        font-size: 0.74rem;
        font-weight: 600;
        margin-bottom: 4px;
    }

    .audit-kpi-value {
        color: var(--cuti-ink);
        font-size: 1.45rem;
        font-weight: 700;
        line-height: 1.1;
    }

    .audit-kpi-card.is-danger .audit-kpi-value {
        color: var(--cuti-danger);
    }

    .audit-kpi-card.is-success .audit-kpi-value {
        color: var(--cuti-success);
    }

    .audit-admin-btn {
        min-height: 44px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 0 14px;
    }

    .audit-admin-control {
        min-height: 44px;
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="cuti-admin">
    <?php if (session()->getFlashdata('success')) : ?>
        <div class="cuti-notice is-success" role="status"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')) : ?>
        <div class="cuti-notice is-danger" role="alert"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <div class="cuti-page-head">
        <div>
            <h1 class="cuti-page-title">Audit Knitting (MC)</h1>
            <p class="cuti-page-sub">Rekap temuan mesin, pengelolaan status sesi audit, dan export laporan Excel.</p>
        </div>
        <div class="cuti-actions">
            <a href="<?= site_url('audit-mc') ?>" class="cuti-btn-outline audit-admin-btn">
                <i class="ni ni-mobile-button" aria-hidden="true"></i> Buka Form PWA
            </a>
            <a href="<?= site_url('audit-mc/admin/config') ?>" class="cuti-btn-ink audit-admin-btn">
                <i class="ni ni-settings-gear-65" aria-hidden="true"></i> Konfigurasi Checklist
            </a>
        </div>
    </div>

    <form method="get" action="<?= site_url('audit-mc/admin') ?>" class="cuti-filter-bar row g-2 align-items-end">
        <div class="col-6 col-md-2">
            <label for="filterDateFrom">Dari Tanggal</label>
            <input type="date" name="date_from" id="filterDateFrom" class="form-control audit-admin-control" value="<?= esc($filters['date_from'] ?? '') ?>">
        </div>
        <div class="col-6 col-md-2">
            <label for="filterDateTo">Sampai Tanggal</label>
            <input type="date" name="date_to" id="filterDateTo" class="form-control audit-admin-control" value="<?= esc($filters['date_to'] ?? '') ?>">
        </div>
        <div class="col-6 col-md-2">
            <label for="filterArea">Area</label>
            <select name="area_code" id="filterArea" class="form-select audit-admin-control">
                <option value="">Semua Area</option>
                <?php foreach ($areas as $areaCode) : ?>
                    <option value="<?= esc($areaCode) ?>" <?= ($filters['area_code'] ?? '') === $areaCode ? 'selected' : '' ?>>
                        <?= esc($areaCode) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="filterStatus">Status</label>
            <select name="status" id="filterStatus" class="form-select audit-admin-control">
                <option value="">Semua Status</option>
                <option value="DRAFT" <?= ($filters['status'] ?? '') === 'DRAFT' ? 'selected' : '' ?>>DRAFT</option>
                <option value="SUBMITTED" <?= ($filters['status'] ?? '') === 'SUBMITTED' ? 'selected' : '' ?>>SUBMITTED</option>
            </select>
        </div>
        <div class="col-12 col-md-4 d-flex gap-2">
            <button type="submit" class="cuti-btn-ink audit-admin-btn flex-grow-1">Terapkan Filter</button>
            <a href="<?= site_url('audit-mc/admin') ?>" class="cuti-btn-outline audit-admin-btn">Reset</a>
        </div>
    </form>

    <div class="audit-kpi-grid">
        <div class="audit-kpi-card">
            <div class="audit-kpi-label">Total Sesi</div>
            <div class="audit-kpi-value"><?= (int) ($summary['total_sessions'] ?? 0) ?></div>
        </div>
        <div class="audit-kpi-card is-success">
            <div class="audit-kpi-label">Mesin RUNNING</div>
            <div class="audit-kpi-value"><?= (int) ($summary['total_running'] ?? 0) ?></div>
        </div>
        <div class="audit-kpi-card">
            <div class="audit-kpi-label">Mesin CO</div>
            <div class="audit-kpi-value"><?= (int) ($summary['total_co'] ?? 0) ?></div>
        </div>
        <div class="audit-kpi-card">
            <div class="audit-kpi-label">Mesin STOP</div>
            <div class="audit-kpi-value"><?= (int) ($summary['total_stop'] ?? 0) ?></div>
        </div>
        <div class="audit-kpi-card is-danger">
            <div class="audit-kpi-label">Total Temuan (x)</div>
            <div class="audit-kpi-value"><?= (int) ($summary['total_findings'] ?? 0) ?></div>
        </div>
    </div>

    <div class="cuti-card">
        <div class="cuti-card-header">
            <h2 class="cuti-card-title">Export Harian &amp; Summary Bulanan (.xlsx)</h2>
        </div>
        <div class="cuti-card-body">
            <div class="row g-3">
                <div class="col-12 col-lg-5">
                    <form method="get" action="<?= site_url('audit-mc/export') ?>" class="row g-2 align-items-end">
                        <div class="col-12 col-sm-7">
                            <label for="bulkExportDate" class="cuti-form-label">Export Harian (Multi-Sheet per Tanggal)</label>
                            <input type="date" name="date" id="bulkExportDate" class="form-control audit-admin-control" value="<?= esc($exportDate) ?>" required>
                        </div>
                        <div class="col-12 col-sm-auto">
                            <button type="submit" class="cuti-btn-ink audit-admin-btn">
                                <i class="ni ni-cloud-download-95" aria-hidden="true"></i> Export .xlsx
                            </button>
                        </div>
                    </form>
                </div>
                <div class="col-12 col-lg-7">
                    <form method="get" action="<?= site_url('audit-mc/admin/summary-export') ?>" class="row g-2 align-items-end">
                        <div class="col-6 col-sm-3">
                            <label for="adminSummaryMonth" class="cuti-form-label">Summary Bulan</label>
                            <input type="month" name="month" id="adminSummaryMonth" class="form-control audit-admin-control" value="<?= esc($exportMonth ?? date('Y-m')) ?>" required>
                        </div>
                        <div class="col-6 col-sm-3">
                            <label for="adminSummaryArea" class="cuti-form-label">Area</label>
                            <select name="area_code" id="adminSummaryArea" class="form-select audit-admin-control">
                                <option value="">Semua Area</option>
                                <?php foreach ($areas as $areaCode) : ?>
                                    <option value="<?= esc($areaCode) ?>" <?= ($filters['area_code'] ?? '') === $areaCode ? 'selected' : '' ?>>
                                        <?= esc($areaCode) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 col-sm-3">
                            <label for="adminSummaryStatus" class="cuti-form-label">Status</label>
                            <select name="status" id="adminSummaryStatus" class="form-select audit-admin-control">
                                <option value="">Semua Status</option>
                                <option value="SUBMITTED" <?= ($filters['status'] ?? '') === 'SUBMITTED' ? 'selected' : '' ?>>SUBMITTED</option>
                                <option value="DRAFT" <?= ($filters['status'] ?? '') === 'DRAFT' ? 'selected' : '' ?>>DRAFT</option>
                            </select>
                        </div>
                        <div class="col-6 col-sm-auto">
                            <button type="submit" class="cuti-btn-outline audit-admin-btn">
                                <i class="ni ni-chart-bar-32" aria-hidden="true"></i> Export Summary
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="cuti-card">
        <div class="cuti-card-header">
            <h2 class="cuti-card-title">Rekap Temuan (x) per Parameter</h2>
            <span style="font-size: 0.78rem; color: var(--cuti-muted);">Diurutkan dari temuan terbanyak</span>
        </div>
        <div class="table-responsive">
            <table class="table cuti-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Kategori</th>
                        <th>Parameter Pemeriksaan</th>
                        <th class="text-end">Jumlah Temuan (x)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($findingsRecap)) : ?>
                        <tr>
                            <td colspan="4" class="text-center py-4" style="color: var(--cuti-muted);">
                                Tidak ada temuan (x) pada rentang filter saat ini.
                            </td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($findingsRecap as $recap) : ?>
                            <?php $findingsCount = (int) ($recap['total_temuan'] ?? $recap['findings_count'] ?? 0); ?>
                            <tr>
                                <td><code><?= esc($recap['code'] ?? '') ?></code></td>
                                <td><?= esc($recap['category'] ?? '') ?></td>
                                <td class="fw-semibold"><?= esc($recap['label'] ?? '') ?></td>
                                <td class="text-end">
                                    <span class="cuti-stamp is-rejected"><?= $findingsCount ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="cuti-card">
        <div class="cuti-card-header">
            <h2 class="cuti-card-title">Daftar Sesi Audit</h2>
            <span style="font-size: 0.78rem; color: var(--cuti-muted);"><?= count($sessions) ?> sesi ditampilkan</span>
        </div>
        <div class="table-responsive">
            <table class="table cuti-table">
                <thead>
                    <tr>
                        <th>Area</th>
                        <th>Tanggal</th>
                        <th>Auditor</th>
                        <th>MC Jalan</th>
                        <th>Total Mesin (RUN / CO / STOP)</th>
                        <th class="text-end">Temuan (x)</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sessions)) : ?>
                        <tr>
                            <td colspan="8" class="text-center py-4" style="color: var(--cuti-muted);">
                                Belum ada sesi audit yang sesuai filter.
                            </td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($sessions as $session) : ?>
                            <?php
                            $sid         = (int) $session['id'];
                            $isSubmitted = ($session['status'] ?? '') === 'SUBMITTED';
                            $stampClass  = $isSubmitted ? 'is-approved' : 'is-pending';
                            ?>
                            <tr>
                                <td class="fw-bold"><?= esc($session['area_code'] ?? '') ?></td>
                                <td><?= esc($session['audit_date'] ?? '') ?></td>
                                <td><?= esc($session['auditor_name'] ?? '-') ?></td>
                                <td><?= (int) ($session['running_machine_total'] ?? 0) ?></td>
                                <td>
                                    <strong><?= (int) ($session['machine_count'] ?? 0) ?></strong>
                                    <span style="color: var(--cuti-muted); font-size: 0.78rem;">
                                        (<?= (int) ($session['running_count'] ?? 0) ?> / <?= (int) ($session['co_count'] ?? 0) ?> / <?= (int) ($session['stop_count'] ?? 0) ?>)
                                    </span>
                                </td>
                                <td class="text-end fw-bold" style="color: <?= (int) ($session['finding_count'] ?? 0) > 0 ? 'var(--cuti-danger)' : 'var(--cuti-ink)' ?>;">
                                    <?= (int) ($session['finding_count'] ?? 0) ?>
                                </td>
                                <td>
                                    <span class="cuti-stamp <?= $stampClass ?>"><?= esc($session['status'] ?? 'DRAFT') ?></span>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                        <a href="<?= site_url('audit-mc/sesi/' . $sid) ?>" class="cuti-btn-outline audit-admin-btn">
                                            Lihat di PWA
                                        </a>
                                        <a href="<?= site_url('audit-mc/sesi/' . $sid . '/export') ?>" class="cuti-btn-outline audit-admin-btn">
                                            Export .xlsx
                                        </a>
                                        <?php if ($isSubmitted) : ?>
                                            <form method="post" action="<?= site_url('audit-mc/admin/sesi/' . $sid . '/reopen') ?>" class="d-inline" onsubmit="return confirm('Buka kembali sesi <?= esc($session['area_code'] ?? '', 'js') ?> (<?= esc($session['audit_date'] ?? '', 'js') ?>) ke status DRAFT?')">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="cuti-btn-danger-outline audit-admin-btn">
                                                    Buka Kembali ke DRAFT
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
