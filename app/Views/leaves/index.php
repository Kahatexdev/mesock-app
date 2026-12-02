<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/cuti-admin.css') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="cuti-admin">
    <?php if (session()->getFlashdata('success')) : ?>
        <div class="cuti-notice is-success" role="status"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>

    <div class="cuti-page-head">
        <div>
            <h1 class="cuti-page-title">Cuti &amp; Izin</h1>
            <p class="cuti-page-sub">Buku kerja pengajuan cuti, kuota tahunan, dan ketersediaan tim.</p>
        </div>
        <div class="cuti-actions">
            <a href="<?= site_url('leaves/kuota') ?>" class="cuti-btn-outline">
                <i class="ni ni-credit-card" aria-hidden="true"></i> Kuota
            </a>
            <a href="<?= site_url('leaves/off-days') ?>" class="cuti-btn-outline">
                <i class="ni ni-calendar-grid-58" aria-hidden="true"></i> Jadwal Libur
            </a>
            <a href="<?= site_url('leaves/calendar') ?>" class="cuti-btn-outline">
                <i class="ni ni-calendar-grid-58" aria-hidden="true"></i> Kalender
            </a>
            <a href="<?= site_url('leaves/create') ?>" class="cuti-btn-ink">
                <i class="ni ni-fat-add" aria-hidden="true"></i> <?= $isSuperTeam ? 'Catat / Ajukan' : 'Ajukan Cuti' ?>
            </a>
        </div>
    </div>

    <?php if ($pendingCount > 0 && ($filters['status'] ?? '') !== 'pending') : ?>
        <div class="cuti-notice is-pending">
            <span><strong><?= (int) $pendingCount ?> pengajuan</strong> menunggu persetujuan.</span>
            <a href="<?= site_url('leaves?status=pending') ?>" class="cuti-btn-ink">Tinjau antrean</a>
        </div>
    <?php endif; ?>

    <div class="mb-3">
        <?= view('leaves/_off_summary', ['offList' => $offList, 'date' => $summaryDate, 'teamSizes' => $teamSizes, 'showDatePicker' => true]) ?>
    </div>

    <form method="get" class="cuti-filter-bar row g-2 align-items-end">
        <?php if ($isSuperTeam) : ?>
            <div class="col-md-3">
                <label for="filterEmployee">Karyawan</label>
                <select name="employee_id" id="filterEmployee" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Semua karyawan</option>
                    <?php foreach ($employees as $e) : ?>
                        <option value="<?= (int) $e['id'] ?>" <?= (string) $filters['employee_id'] === (string) $e['id'] ? 'selected' : '' ?>>
                            <?= esc($e['name']) ?><?= ! empty($e['nik']) ? ' (' . esc($e['nik']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="col-6 col-md-2">
            <label for="filterStatus">Status</label>
            <select name="status" id="filterStatus" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua status</option>
                <?php foreach (['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'] as $val => $label) : ?>
                    <option value="<?= $val ?>" <?= ($filters['status'] ?? '') === $val ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="filterType">Jenis cuti</label>
            <select name="leave_type_id" id="filterType" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua jenis</option>
                <?php foreach ($types as $t) : ?>
                    <option value="<?= (int) $t['id'] ?>" <?= (string) $filters['leave_type_id'] === (string) $t['id'] ? 'selected' : '' ?>><?= esc($t['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="filterFrom">Dari tanggal</label>
            <input type="date" name="date_from" id="filterFrom" class="form-control form-control-sm" value="<?= esc($filters['date_from'] ?? '') ?>" onchange="this.form.submit()">
        </div>
        <div class="col-6 col-md-2">
            <label for="filterTo">Sampai tanggal</label>
            <input type="date" name="date_to" id="filterTo" class="form-control form-control-sm" value="<?= esc($filters['date_to'] ?? '') ?>" onchange="this.form.submit()">
        </div>
        <div class="col-md-1">
            <a href="<?= site_url('leaves') ?>" class="cuti-btn-outline w-100" style="min-height: 31px;">Reset</a>
        </div>
    </form>

    <div class="cuti-card">
        <div class="table-responsive">
            <table class="table cuti-table">
                <thead>
                    <tr>
                        <th style="width: 64px;">Mulai</th>
                        <th>Karyawan</th>
                        <th>Jenis</th>
                        <th>Rentang tanggal</th>
                        <th>Durasi</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($leaves)) : ?>
                        <tr>
                            <td colspan="7" class="text-center py-4" style="color: var(--cuti-muted);">
                                Tidak ada data pengajuan yang sesuai filter ini.
                            </td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($leaves as $l) : ?>
                            <?php
                            $eff = (int) ($l['effective_days'] ?? leave_days($l['start_date'], $l['end_date']));
                            $cal = leave_days($l['start_date'], $l['end_date']);
                            ?>
                            <tr>
                                <td>
                                    <span class="cuti-date-block">
                                        <span class="cuti-date-day"><?= date('d', strtotime($l['start_date'])) ?></span>
                                        <span class="cuti-date-month"><?= leave_month_short($l['start_date']) ?></span>
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-bold"><?= esc($l['fullname'] ?? '-') ?></div>
                                    <div style="font-size: 0.75rem; color: var(--cuti-muted);">
                                        <?= esc($l['team_name'] ?? 'Tanpa tim') ?><?= ! empty($l['employee_nik']) ? ' &middot; ' . esc($l['employee_nik']) : '' ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="cuti-type-pill">
                                        <span class="cuti-type-dot" style="background-color: <?= esc($l['type_color'] ?? '#8392AB') ?>;"></span>
                                        <?= esc($l['type_name'] ?? '-') ?>
                                    </span>
                                </td>
                                <td class="text-nowrap"><?= esc(leave_date_range_id($l['start_date'], $l['end_date'])) ?></td>
                                <td>
                                    <div class="fw-bold"><?= $eff ?> hari efektif</div>
                                    <?php if ($cal !== $eff) : ?>
                                        <div style="font-size: 0.73rem; color: var(--cuti-muted);"><?= $cal ?> hari kalender</div>
                                    <?php endif; ?>
                                </td>
                                <td><?= leave_status_badge($l['status'], true) ?></td>
                                <td class="text-end">
                                    <a href="<?= site_url('leaves/' . $l['id']) ?>" class="cuti-btn-outline" style="min-height: 32px;">Detail</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?= $pager->links() ?>
</div>
<?= $this->endSection() ?>