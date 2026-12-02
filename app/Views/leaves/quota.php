<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/cuti-admin.css') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="cuti-admin">
    <a href="<?= site_url('leaves') ?>" class="cuti-back-link">&larr; Kembali ke daftar cuti</a>

    <?php if (session()->getFlashdata('success')) : ?>
        <div class="cuti-notice is-success" role="status"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('errors')) : ?>
        <div class="cuti-notice is-danger" role="alert"><?= esc(implode(' ', (array) session()->getFlashdata('errors'))) ?></div>
    <?php endif; ?>

    <div class="cuti-page-head">
        <div>
            <h1 class="cuti-page-title">Ledger Kuota Cuti (Siklus 8 Bulan)</h1>
            <p class="cuti-page-sub"><?= count($rows) ?> karyawan aktif ditampilkan. Reset otomatis tiap 8 bulan sejak tanggal masuk (tidak akumulatif).</p>
        </div>
    </div>

    <form method="get" class="cuti-filter-bar row g-2 align-items-end">
        <div class="col-6 col-md-2">
            <label for="quotaYear">Tahun</label>
            <select name="year" id="quotaYear" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php for ($y = (int) date('Y') - 2; $y <= (int) date('Y') + 2; $y++) : ?>
                    <option value="<?= $y ?>" <?= $y === (int) $year ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label for="quotaTeam">Tim</label>
            <select name="team_id" id="quotaTeam" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="0">Semua tim</option>
                <?php foreach ($teams as $team) : ?>
                    <option value="<?= (int) $team['id'] ?>" <?= (int) $team['id'] === (int) $teamId ? 'selected' : '' ?>><?= esc($team['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label for="quotaSearch">Cari nama atau NIK</label>
            <input type="search" id="quotaSearch" class="form-control form-control-sm" placeholder="Ketik nama atau NIK...">
        </div>
        <div class="col-md-3 d-flex align-items-center" style="min-height: 31px;">
            <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" id="quotaLowOnly">
                <label class="form-check-label mb-0" for="quotaLowOnly" style="font-size: 0.8rem; font-weight: 600;">
                    Hanya sisa kritis (&le; 1 hari)
                </label>
            </div>
        </div>
    </form>

    <?php if (empty($rows)) : ?>
        <div class="cuti-card">
            <div class="cuti-card-body text-center py-4" style="color: var(--cuti-muted);">
                Belum ada karyawan aktif pada filter ini.
            </div>
        </div>
    <?php else : ?>
        <?php foreach ($rows as $row) : $employee = $row['employee']; $summary = $row['summary']; ?>
            <form id="quotaForm-<?= (int) $employee['id'] ?>" action="<?= site_url('leaves/kuota') ?>" method="post" class="d-none">
                <?= csrf_field() ?>
                <input type="hidden" name="employee_id" value="<?= (int) $employee['id'] ?>">
                <input type="hidden" name="year" value="<?= (int) $year ?>">
                <input type="hidden" name="period_start" value="<?= esc($summary['period_start']) ?>">
                <input type="hidden" name="period_end" value="<?= esc($summary['period_end']) ?>">
                <input type="hidden" name="team_id" value="<?= (int) $teamId ?>">
            </form>
        <?php endforeach; ?>

        <div class="cuti-card">
            <div class="table-responsive">
                <table class="table cuti-table" id="quotaLedgerTable">
                    <thead>
                        <tr>
                            <th>Karyawan</th>
                            <th>Periode Aktif</th>
                            <th style="min-width: 170px;">Pemakaian</th>
                            <th>Sisa</th>
                            <th style="width: 92px;">Kuota</th>
                            <th style="min-width: 160px;">Catatan</th>
                            <th class="text-end" style="width: 90px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row) :
                            $employee  = $row['employee'];
                            $summary   = $row['summary'];
                            $empId     = (int) $employee['id'];
                            $formId    = 'quotaForm-' . $empId;
                            $remaining = (int) $summary['remaining'];
                            $total     = max(1, (int) $summary['total']);
                            $usedPct   = min(100, round(((int) $summary['used'] / $total) * 100, 1));
                            $pendPct   = min(100 - $usedPct, round(((int) $summary['pending'] / $total) * 100, 1));
                            $searchKey = strtolower(trim(($employee['name'] ?? '') . ' ' . ($employee['nik'] ?? '') . ' ' . ($employee['team_name'] ?? '')));
                        ?>
                            <tr data-search="<?= esc($searchKey) ?>" data-remaining="<?= $remaining ?>">
                                <td>
                                    <div class="fw-bold"><?= esc($employee['name']) ?></div>
                                    <div style="font-size: 0.75rem; color: var(--cuti-muted);">
                                        <?= esc($employee['team_name'] ?? 'Tanpa tim') ?> &middot; NIK <?= esc($employee['nik'] ?? '-') ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-size: 0.78rem; font-weight: 600;">
                                        <?= esc(leave_date_range_id($summary['period_start'], $summary['period_end'])) ?>
                                    </div>
                                    <div style="font-size: 0.72rem; color: var(--cuti-muted);">
                                        <?= ! empty($employee['hire_date']) ? 'Masuk ' . esc(leave_date_id($employee['hire_date'])) : 'Tanpa tanggal masuk' ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="cuti-quota-meter mb-1" aria-hidden="true">
                                        <span class="bar-used" style="width: <?= $usedPct ?>%;"></span>
                                        <span class="bar-pending" style="width: <?= $pendPct ?>%;"></span>
                                    </div>
                                    <div style="font-size: 0.74rem; color: var(--cuti-muted);">
                                        HRIS <?= (int) ($summary['used_hris'] ?? 0) ?> &middot; App <?= (int) ($summary['used_app'] ?? 0) ?> &middot; Tunggu <?= (int) $summary['pending'] ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="cuti-stamp <?= $remaining <= 1 ? 'is-pending' : 'is-approved' ?>">
                                        <?= $remaining ?> hari
                                    </span>
                                </td>
                                <td>
                                    <input type="number" min="0" name="quota" form="<?= $formId ?>" class="form-control form-control-sm" aria-label="Kuota <?= esc($employee['name']) ?>" value="<?= (int) $summary['quota'] ?>">
                                    <input type="hidden" name="carry_over" form="<?= $formId ?>" value="0">
                                </td>
                                <td>
                                    <input type="text" name="note" form="<?= $formId ?>" class="form-control form-control-sm" placeholder="Opsional" aria-label="Catatan <?= esc($employee['name']) ?>" value="<?= esc($row['quota']['note'] ?? '') ?>">
                                </td>
                                <td class="text-end">
                                    <button type="submit" form="<?= $formId ?>" class="cuti-btn-ink" style="min-height: 32px; padding: 0 12px;">Simpan</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="quotaFilteredEmpty" class="cuti-card d-none">
            <div class="cuti-card-body text-center py-4" style="color: var(--cuti-muted);">
                Tidak ada karyawan yang cocok dengan pencarian atau filter ini.
            </div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('quotaSearch');
    var lowOnly = document.getElementById('quotaLowOnly');
    var rows = document.querySelectorAll('#quotaLedgerTable tbody tr');
    var emptyBox = document.getElementById('quotaFilteredEmpty');

    if (!rows.length) {
        return;
    }

    function filterRows() {
        var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
        var onlyLow = lowOnly ? lowOnly.checked : false;
        var visible = 0;

        rows.forEach(function (row) {
            var hay = row.getAttribute('data-search') || '';
            var rem = Number(row.getAttribute('data-remaining') || '0');
            var show = (!q || hay.indexOf(q) !== -1) && (!onlyLow || rem <= 1);
            row.classList.toggle('d-none', !show);
            if (show) {
                visible++;
            }
        });

        if (emptyBox) {
            emptyBox.classList.toggle('d-none', visible > 0);
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', filterRows);
    }
    if (lowOnly) {
        lowOnly.addEventListener('change', filterRows);
    }
});
</script>
<?= $this->endSection() ?>