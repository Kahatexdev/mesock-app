<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/cuti-admin.css') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="cuti-admin">
    <?php
    $errors   = session()->getFlashdata('errors');
    $quotaMap = $quotaMap ?? [];
    $holidays = $holidays ?? [];
    ?>

    <a href="<?= site_url('leaves') ?>" class="cuti-back-link">&larr; Kembali ke daftar cuti</a>

    <div class="cuti-page-head">
        <div>
            <h1 class="cuti-page-title"><?= esc($title) ?></h1>
            <p class="cuti-page-sub">Pencatatan melewati validasi kuota, libur rutin, dan overlap tanggal.</p>
        </div>
    </div>

    <?php if (! empty($errors)) : ?>
        <div class="cuti-notice is-danger" role="alert">
            <ul class="mb-0 ps-3">
                <?php foreach ((array) $errors as $error) : ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="cuti-card">
                <div class="cuti-card-header">
                    <h2 class="cuti-card-title">Formulir Pencatatan</h2>
                </div>
                <div class="cuti-card-body">
                    <form action="<?= site_url('leaves/store') ?>" method="post" class="row g-3" id="adminLeaveForm">
                        <?= csrf_field() ?>

                        <div class="col-md-6">
                            <label for="employeeId" class="cuti-form-label">Nama Karyawan</label>
                            <select name="employee_id" id="employeeId" class="form-select" required>
                                <option value="">-- Pilih karyawan --</option>
                                <?php foreach ($employees as $e) : ?>
                                    <?php
                                    $empId = (int) $e['id'];
                                    $q     = $quotaMap[$empId] ?? ['remaining' => 0, 'total' => 0];
                                    ?>
                                    <option
                                        value="<?= $empId ?>"
                                        data-weekly-off="<?= $e['weekly_off_day'] !== null ? (int) $e['weekly_off_day'] : '' ?>"
                                        data-remaining="<?= (int) $q['remaining'] ?>"
                                        data-total="<?= (int) $q['total'] ?>"
                                        <?= (string) old('employee_id') === (string) $empId ? 'selected' : '' ?>>
                                        <?= esc($e['name']) ?><?= ! empty($e['team_name']) ? ' (' . esc($e['team_name']) . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small style="color: var(--cuti-muted);">Belum ada namanya? <a href="<?= site_url('master/employees/create') ?>">Tambah karyawan baru</a></small>
                        </div>

                        <div class="col-md-6">
                            <label for="leaveTypeId" class="cuti-form-label">Jenis Cuti</label>
                            <select name="leave_type_id" id="leaveTypeId" class="form-select" required>
                                <?php foreach ($types as $t) : ?>
                                    <option
                                        value="<?= (int) $t['id'] ?>"
                                        data-deducts-quota="<?= (int) ($t['deducts_quota'] ?? 1) ?>"
                                        data-requires-attachment="<?= (int) ($t['requires_attachment'] ?? 0) ?>"
                                        data-max-days="<?= $t['max_days'] !== null ? (int) $t['max_days'] : '' ?>"
                                        <?= (string) old('leave_type_id') === (string) $t['id'] ? 'selected' : '' ?>>
                                        <?= esc($t['name']) ?><?= ! (int) ($t['deducts_quota'] ?? 1) ? ' (tidak potong kuota)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="startDate" class="cuti-form-label">Tanggal Mulai</label>
                            <input type="date" name="start_date" id="startDate" class="form-control" value="<?= esc(old('start_date') ?? date('Y-m-d')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="endDate" class="cuti-form-label">Tanggal Selesai</label>
                            <input type="date" name="end_date" id="endDate" class="form-control" value="<?= esc(old('end_date') ?? date('Y-m-d')) ?>" required>
                        </div>

                        <div class="col-md-12">
                            <label for="reasonInput" class="cuti-form-label">Alasan (opsional)</label>
                            <textarea name="reason" id="reasonInput" class="form-control" rows="3" placeholder="Catatan singkat atau keterangan cuti/izin..."><?= esc(old('reason') ?? '') ?></textarea>
                        </div>

                        <div class="col-md-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="auto_approve" id="auto_approve" value="1" <?= old('auto_approve') ? 'checked' : '' ?>>
                                <label class="form-check-label fw-bold" for="auto_approve" style="font-size: 0.84rem;">Langsung setujui saat menyimpan</label>
                            </div>
                            <small style="color: var(--cuti-muted);">Jika tidak dicentang, pengajuan disimpan sebagai Menunggu agar Anda dapat memeriksa dampak ke tim sebelum menyetujui.</small>
                        </div>

                        <div class="col-md-12 d-flex gap-2">
                            <button type="submit" class="cuti-btn-ink">Simpan pengajuan</button>
                            <a href="<?= site_url('leaves') ?>" class="cuti-btn-outline">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="cuti-card">
                <div class="cuti-card-header">
                    <h2 class="cuti-card-title">Pratinjau Hari Efektif &amp; Kuota</h2>
                </div>
                <div class="cuti-card-body">
                    <div id="adminPreviewPanel" class="cuti-preview-panel">
                        <div class="cuti-ledger-row">
                            <span class="label">Libur rutin</span>
                            <span class="value" id="admOffDay">-</span>
                        </div>
                        <div class="cuti-ledger-row">
                            <span class="label">Hari efektif</span>
                            <span class="value" id="admEffective">-</span>
                        </div>
                        <div class="cuti-ledger-row">
                            <span class="label">Libur dilewati</span>
                            <span class="value" id="admSkipped">-</span>
                        </div>
                        <div class="cuti-ledger-row">
                            <span class="label">Sisa kuota saat ini</span>
                            <span class="value" id="admCurrentRem">-</span>
                        </div>
                        <div class="cuti-ledger-row">
                            <span class="label">Estimasi setelah simpan</span>
                            <span class="value" id="admAfterRem">-</span>
                        </div>
                        <p class="mt-2 mb-0" style="font-size: 0.78rem; color: var(--cuti-muted);" id="admPreviewNote">
                            Pilih karyawan dan rentang tanggal untuk melihat hitungan hari efektif.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/cuti-preview.js') ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var panel = document.getElementById('adminPreviewPanel');
    var admOffDay = document.getElementById('admOffDay');
    var admEffective = document.getElementById('admEffective');
    var admSkipped = document.getElementById('admSkipped');
    var admCurrentRem = document.getElementById('admCurrentRem');
    var admAfterRem = document.getElementById('admAfterRem');
    var admPreviewNote = document.getElementById('admPreviewNote');

    CutiPreview.init({
        form: document.getElementById('adminLeaveForm'),
        employeeSelect: document.getElementById('employeeId'),
        typeSelect: document.getElementById('leaveTypeId'),
        startInput: document.getElementById('startDate'),
        endInput: document.getElementById('endDate'),
        holidays: <?= json_encode($holidays) ?>,
        onUpdate: function (state) {
            panel.classList.remove('is-warn', 'is-danger');

            if (!state.employee) {
                admOffDay.textContent = '-';
                admEffective.textContent = '-';
                admSkipped.textContent = '-';
                admCurrentRem.textContent = '-';
                admAfterRem.textContent = '-';
                admPreviewNote.textContent = 'Pilih karyawan dan rentang tanggal untuk melihat hitungan hari efektif.';
                return;
            }

            admOffDay.textContent = state.offDayLabel;
            admCurrentRem.textContent = state.employee.remaining + ' dari ' + state.employee.total + ' hari';

            if (!state.result.valid) {
                admEffective.textContent = '-';
                admSkipped.textContent = '-';
                admAfterRem.textContent = '-';
                admPreviewNote.textContent = state.result.error;
                panel.classList.add('is-danger');
                return;
            }

            var eff = state.result.effectiveDays;
            var rem = state.employee.remaining;
            var afterRem = state.type.deductsQuota ? (rem - eff) : rem;

            admEffective.textContent = eff + ' hari';
            admSkipped.textContent = state.result.skippedTotal + ' hari';
            admAfterRem.textContent = afterRem + ' hari';

            if (eff === 0) {
                admPreviewNote.textContent = 'Seluruh tanggal yang dipilih merupakan hari libur.';
                panel.classList.add('is-danger');
            } else if (state.type.maxDays !== null && eff > state.type.maxDays) {
                admPreviewNote.textContent = 'Melebihi batas maksimum jenis cuti ini (' + state.type.maxDays + ' hari).';
                panel.classList.add('is-danger');
            } else if (state.type.deductsQuota && afterRem < 0) {
                admPreviewNote.textContent = 'Sisa kuota tidak mencukupi. Sesuaikan kuota di menu Kuota atau pilih jenis lain.';
                panel.classList.add('is-danger');
            } else if (!state.type.deductsQuota) {
                admPreviewNote.textContent = 'Jenis cuti ini tidak memotong kuota tahunan.';
            } else {
                admPreviewNote.textContent = 'Hitungan sudah memotong hari libur rutin dan libur nasional aktif.';
                if (afterRem <= 1) {
                    panel.classList.add('is-warn');
                }
            }
        }
    });
});
</script>
<?= $this->endSection() ?>