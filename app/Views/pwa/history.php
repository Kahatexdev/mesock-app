<?= $this->extend('pwa/layout') ?>

<?= $this->section('content') ?>

<?php
$leaves = $leaves ?? [];
$counts = ['all' => count($leaves), 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'cancelled' => 0];
$years  = [];

foreach ($leaves as $item) {
    $st = (string) ($item['status'] ?? '');
    if (isset($counts[$st])) {
        $counts[$st]++;
    }
    $yr = substr((string) ($item['start_date'] ?? ''), 0, 4);
    if ($yr !== '') {
        $years[$yr] = true;
    }
}
krsort($years);
?>

<div class="pwa-section-title">
    Riwayat cuti
    <a href="<?= site_url('cuti/ajukan') ?>">+ Ajukan</a>
</div>

<?php if (empty($leaves)) : ?>
    <div class="pwa-empty">
        Belum ada riwayat pengajuan cuti.
        <div class="mt-2"><a class="pwa-link-button" href="<?= site_url('cuti/ajukan') ?>">Ajukan cuti sekarang</a></div>
    </div>
<?php else : ?>
    <div class="pwa-filter-bar" role="region" aria-label="Filter riwayat">
        <button type="button" class="pwa-chip is-active" data-status-filter="all">Semua (<?= $counts['all'] ?>)</button>
        <button type="button" class="pwa-chip" data-status-filter="pending">Menunggu (<?= $counts['pending'] ?>)</button>
        <button type="button" class="pwa-chip" data-status-filter="approved">Disetujui (<?= $counts['approved'] ?>)</button>
        <button type="button" class="pwa-chip" data-status-filter="rejected">Ditolak (<?= $counts['rejected'] ?>)</button>
        <button type="button" class="pwa-chip" data-status-filter="cancelled">Dibatalkan (<?= $counts['cancelled'] ?>)</button>

        <?php if (count($years) > 1) : ?>
            <select id="historyYearFilter" class="pwa-year-select" aria-label="Filter tahun">
                <option value="all">Semua tahun</option>
                <?php foreach (array_keys($years) as $y) : ?>
                    <option value="<?= esc($y) ?>"><?= esc($y) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
    </div>

    <div class="pwa-ledger" id="historyLedger">
        <?php foreach ($leaves as $leave) : ?>
            <?php $yearVal = substr((string) $leave['start_date'], 0, 4); ?>
            <a class="pwa-ledger-row"
               href="<?= site_url('cuti/riwayat/' . $leave['id']) ?>"
               data-status="<?= esc($leave['status']) ?>"
               data-year="<?= esc($yearVal) ?>">
                <span class="pwa-date-block">
                    <span class="pwa-date-day"><?= date('d', strtotime($leave['start_date'])) ?></span>
                    <span class="pwa-date-month"><?= leave_month_short($leave['start_date']) ?></span>
                </span>
                <span class="pwa-list-main">
                    <span class="pwa-list-title"><?= esc($leave['type_name'] ?? 'Cuti') ?></span>
                    <span class="pwa-list-meta">
                        <?= esc(leave_date_range_id($leave['start_date'], $leave['end_date'])) ?>
                    </span>
                    <span class="pwa-list-meta">
                        <?= (int) ($leave['effective_days'] ?? leave_days($leave['start_date'], $leave['end_date'])) ?> hari efektif
                    </span>
                </span>
                <span class="pwa-list-side"><?= leave_status_badge($leave['status']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <div id="historyFilteredEmpty" class="pwa-empty d-none mt-2">
        Tidak ada pengajuan untuk filter ini.
    </div>
<?php endif; ?>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var chips = document.querySelectorAll('[data-status-filter]');
    var yearSelect = document.getElementById('historyYearFilter');
    var rows = document.querySelectorAll('#historyLedger .pwa-ledger-row');
    var emptyBox = document.getElementById('historyFilteredEmpty');

    if (!chips.length || !rows.length) {
        return;
    }

    var activeStatus = 'all';

    function applyFilter() {
        var activeYear = yearSelect ? yearSelect.value : 'all';
        var visibleCount = 0;

        rows.forEach(function (row) {
            var matchStatus = activeStatus === 'all' || row.getAttribute('data-status') === activeStatus;
            var matchYear = activeYear === 'all' || row.getAttribute('data-year') === activeYear;
            var show = matchStatus && matchYear;
            row.classList.toggle('d-none', !show);
            if (show) {
                visibleCount++;
            }
        });

        if (emptyBox) {
            emptyBox.classList.toggle('d-none', visibleCount > 0);
        }
    }

    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            activeStatus = chip.getAttribute('data-status-filter') || 'all';
            chips.forEach(function (c) {
                c.classList.toggle('is-active', c === chip);
            });
            applyFilter();
        });
    });

    if (yearSelect) {
        yearSelect.addEventListener('change', applyFilter);
    }
});
</script>
<?= $this->endSection() ?>