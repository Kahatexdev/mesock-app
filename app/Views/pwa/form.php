<?= $this->extend('pwa/layout') ?>

<?= $this->section('content') ?>

<?php
$errors         = session()->getFlashdata('errors');
$cutiConfig     = config('Cuti');
$weeklyOffDay   = $employee['weekly_off_day'] !== null ? (int) $employee['weekly_off_day'] : null;
$afterDays      = (int) $cutiConfig->attachmentRequiredAfterDays;
?>

<div class="pwa-card">
    <h2>Ajukan cuti</h2>
    <div class="pwa-form-quota">
        <span>Sisa cuti (<?= esc(leave_date_range_id($quota['period_start'] ?? ($quota['year'] . '-01-01'), $quota['period_end'] ?? ($quota['year'] . '-12-31'))) ?>)</span>
        <strong><?= (int) $quota['remaining'] ?> hari</strong>
    </div>

    <?php if (! empty($errors)) : ?>
        <div class="alert alert-danger" role="alert" aria-live="polite">
            <ul class="mb-0 ps-3">
                <?php foreach ((array) $errors as $error) : ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="<?= site_url('cuti/ajukan') ?>" method="post" enctype="multipart/form-data" class="pwa-form" id="pwaLeaveForm" data-submit-once>
        <?= csrf_field() ?>

        <div class="mb-3">
            <label class="form-label" for="leave_type_id">Jenis Cuti</label>
            <select name="leave_type_id" id="leave_type_id" class="form-control" required>
                <option value="">-- Pilih jenis --</option>
                <?php foreach ($types as $type) : ?>
                    <option
                        value="<?= (int) $type['id'] ?>"
                        data-deducts-quota="<?= (int) ($type['deducts_quota'] ?? 1) ?>"
                        data-requires-attachment="<?= (int) ($type['requires_attachment'] ?? 0) ?>"
                        data-max-days="<?= $type['max_days'] !== null ? (int) $type['max_days'] : '' ?>"
                        <?= (string) old('leave_type_id') === (string) $type['id'] ? 'selected' : '' ?>>
                        <?= esc($type['name']) ?><?= ! (int) ($type['deducts_quota'] ?? 1) ? ' (tidak potong kuota)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="row g-2 mb-3">
            <div class="col-6">
                <label class="form-label" for="start_date">Tanggal Mulai</label>
                <input type="date" name="start_date" id="start_date" class="form-control" value="<?= esc(old('start_date') ?? date('Y-m-d')) ?>" required>
            </div>
            <div class="col-6">
                <label class="form-label" for="end_date">Tanggal Selesai</label>
                <input type="date" name="end_date" id="end_date" class="form-control" value="<?= esc(old('end_date') ?? date('Y-m-d')) ?>" required>
            </div>
        </div>

        <div id="pwaPreviewBox" class="pwa-preview-box" aria-live="polite">
            <div class="pwa-preview-grid">
                <div>
                    <span class="label">Hari efektif</span>
                    <strong id="pvEffective">-</strong>
                </div>
                <div>
                    <span class="label">Libur dilewati</span>
                    <strong id="pvSkipped">-</strong>
                </div>
                <div>
                    <span class="label">Sisa setelah ini</span>
                    <strong id="pvRemaining">-</strong>
                </div>
            </div>
            <p class="pwa-preview-note mb-0" id="pvNote">Menghitung hari efektif...</p>
        </div>

        <div class="mb-3">
            <label class="form-label" for="attachment">
                Lampiran <span id="attReqPill" class="pwa-req-pill">Opsional</span>
            </label>
            <input type="file" name="attachment" id="attachment" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
            <div class="form-text" id="attHelp">PDF, JPG, atau PNG, maksimal <?= (int) $cutiConfig->maxAttachmentSizeMb ?> MB.</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="reason">Alasan</label>
            <textarea name="reason" id="reason" class="form-control" rows="3" placeholder="Tulis alasan singkat..."><?= esc(old('reason') ?? '') ?></textarea>
        </div>

        <button type="submit" class="pwa-cta w-100" data-loading-label="Mengirim pengajuan...">Kirim pengajuan</button>
    </form>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/cuti-preview.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/cuti-preview.js') ?: '1' ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var box = document.getElementById('pwaPreviewBox');
    var pvEffective = document.getElementById('pvEffective');
    var pvSkipped = document.getElementById('pvSkipped');
    var pvRemaining = document.getElementById('pvRemaining');
    var pvNote = document.getElementById('pvNote');
    var attPill = document.getElementById('attReqPill');
    var attHelp = document.getElementById('attHelp');
    var attInput = document.getElementById('attachment');

    CutiPreview.init({
        form: document.getElementById('pwaLeaveForm'),
        startInput: document.getElementById('start_date'),
        endInput: document.getElementById('end_date'),
        typeSelect: document.getElementById('leave_type_id'),
        weeklyOffDay: <?= json_encode($weeklyOffDay) ?>,
        remaining: <?= (int) $quota['remaining'] ?>,
        total: <?= (int) $quota['total'] ?>,
        periodEnd: <?= json_encode($quota['period_end'] ?? null) ?>,
        holidays: <?= json_encode($holidays ?? []) ?>,
        attachmentRequiredAfterDays: <?= $afterDays ?>,
        onUpdate: function (state) {
            box.classList.remove('is-warn', 'is-danger');

            if (!state.result.valid) {
                pvEffective.textContent = '-';
                pvSkipped.textContent = '-';
                pvRemaining.textContent = state.employee.remaining + ' hr';
                pvNote.textContent = state.result.error;
                box.classList.add('is-danger');
                return;
            }

            var eff = state.result.effectiveDays;
            var rem = state.employee.remaining;
            var afterRem = state.type.deductsQuota ? (rem - eff) : rem;

            pvEffective.textContent = eff + ' hr';
            pvSkipped.textContent = state.result.skippedTotal + ' hr';
            pvRemaining.textContent = state.type.deductsQuota ? (afterRem + ' hr') : (rem + ' hr');

            var needAttachment = state.type.requiresAttachment && eff > state.attachmentRequiredAfterDays;
            attPill.textContent = needAttachment ? 'Wajib' : 'Opsional';
            attPill.classList.toggle('is-required', needAttachment);
            if (attInput) {
                attInput.required = needAttachment;
            }
            if (attHelp) {
                attHelp.textContent = needAttachment
                    ? 'Wajib unggah surat pendukung (PDF/JPG/PNG, maks <?= (int) $cutiConfig->maxAttachmentSizeMb ?> MB) karena durasi lebih dari ' + state.attachmentRequiredAfterDays + ' hari.'
                    : 'PDF, JPG, atau PNG, maksimal <?= (int) $cutiConfig->maxAttachmentSizeMb ?> MB.';
            }

            if (eff === 0) {
                pvNote.textContent = 'Semua tanggal yang dipilih adalah hari libur (' + state.offDayLabel + ' / libur nasional).';
                box.classList.add('is-danger');
            } else if (state.type.maxDays !== null && eff > state.type.maxDays) {
                pvNote.textContent = 'Melebihi batas maksimum jenis cuti ini (' + state.type.maxDays + ' hari efektif).';
                box.classList.add('is-danger');
            } else if (state.type.deductsQuota && afterRem < 0) {
                pvNote.textContent = 'Sisa kuota tidak mencukupi. Hubungi HRD untuk penyesuaian.';
                box.classList.add('is-danger');
            } else if (!state.type.deductsQuota) {
                pvNote.textContent = 'Jenis ini tidak memotong kuota tahunan. Libur rutin: ' + state.offDayLabel + '.';
            } else {
                pvNote.textContent = 'Libur rutin (' + state.offDayLabel + ') & libur nasional otomatis tidak dihitung.';
                if (afterRem <= 1) {
                    box.classList.add('is-warn');
                }
            }
        }
    });
});
</script>
<?= $this->endSection() ?>