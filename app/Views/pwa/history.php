<?= $this->extend('pwa/layout') ?>

<?= $this->section('content') ?>

<?php
$leaves      = $leaves ?? [];
$hrisLetters = $hrisLetters ?? [];
$quota       = $quota ?? [];
$activeTab   = ($activeTab ?? 'app') === 'hris' ? 'hris' : 'app';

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

$hrisTypeLabels = [
    'T'         => 'Cuti Tahunan (T)',
    'SI'        => 'Surat Izin Sakit (SI)',
    'S2'        => 'Surat Dokter (S2)',
    'MI'        => 'Izin (MI)',
    'PI'        => 'Izin Khusus (PI)',
    'M'         => 'Mangkir (M)',
    'H2'        => 'Cuti Hamil/Melahirkan (H2)',
    'H3'        => 'Cuti Keguguran (H3)',
    'Lain-lain' => 'Lain-lain (Izin Jam/Tugas)',
];

$hrisGroupFor = static function (string $code): string {
    return match ($code) {
        'T'                  => 'cuti',
        'M'                  => 'mangkir',
        'SI', 'S2'           => 'sakit',
        'MI', 'PI', 'H2', 'H3' => 'izin',
        default              => 'other',
    };
};

$hrisCounts  = ['all' => count($hrisLetters), 'cuti' => 0, 'mangkir' => 0, 'sakit' => 0, 'izin' => 0, 'other' => 0];
$hrisYears   = [];
$lastSynced  = null;
$periodStart = (string) ($quota['period_start'] ?? '');
$periodEnd   = (string) ($quota['period_end'] ?? '');

foreach ($hrisLetters as $hl) {
    $code = trim((string) ($hl['letter_type'] ?? ''));
    $grp  = $hrisGroupFor($code);
    $hrisCounts[$grp]++;

    $yr = substr((string) ($hl['date_from'] ?? ''), 0, 4);
    if ($yr !== '') {
        $hrisYears[$yr] = true;
    }

    $synced = (string) ($hl['synced_at'] ?? '');
    if ($synced !== '' && ($lastSynced === null || $synced > $lastSynced)) {
        $lastSynced = $synced;
    }
}
krsort($hrisYears);
?>

<div class="pwa-section-title">
    Riwayat cuti &amp; absensi
    <a href="<?= site_url('cuti/ajukan') ?>">+ Ajukan</a>
</div>

<div class="pwa-tabs" role="tablist" aria-label="Sumber riwayat">
    <button type="button"
            role="tab"
            class="pwa-tab <?= $activeTab === 'app' ? 'is-active' : '' ?>"
            data-tab-target="app"
            aria-selected="<?= $activeTab === 'app' ? 'true' : 'false' ?>">
        Pengajuan (<?= $counts['all'] ?>)
    </button>
    <button type="button"
            role="tab"
            class="pwa-tab <?= $activeTab === 'hris' ? 'is-active' : '' ?>"
            data-tab-target="hris"
            aria-selected="<?= $activeTab === 'hris' ? 'true' : 'false' ?>">
        Absensi HRIS (<?= $hrisCounts['all'] ?>)
    </button>
</div>

<div data-tab-panel="app" class="<?= $activeTab === 'app' ? '' : 'd-none' ?>">
    <?php if (empty($leaves)) : ?>
        <div class="pwa-empty">
            Belum ada riwayat pengajuan cuti di aplikasi.
            <div class="mt-2"><a class="pwa-link-button" href="<?= site_url('cuti/ajukan') ?>">Ajukan cuti sekarang</a></div>
        </div>
    <?php else : ?>
        <div class="pwa-filter-bar" id="appFilterBar" role="region" aria-label="Filter pengajuan">
            <button type="button" class="pwa-chip is-active" data-status-filter="all">Semua (<?= $counts['all'] ?>)</button>
            <button type="button" class="pwa-chip" data-status-filter="pending">Menunggu (<?= $counts['pending'] ?>)</button>
            <button type="button" class="pwa-chip" data-status-filter="approved">Disetujui (<?= $counts['approved'] ?>)</button>
            <button type="button" class="pwa-chip" data-status-filter="rejected">Ditolak (<?= $counts['rejected'] ?>)</button>
            <button type="button" class="pwa-chip" data-status-filter="cancelled">Dibatalkan (<?= $counts['cancelled'] ?>)</button>

            <?php if (count($years) > 1) : ?>
                <select id="historyYearFilter" class="pwa-year-select" aria-label="Filter tahun pengajuan">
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
                   data-filter-value="<?= esc($leave['status']) ?>"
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
</div>

<div data-tab-panel="hris" class="<?= $activeTab === 'hris' ? '' : 'd-none' ?>">
    <div class="pwa-evidence-note">
        <strong>Evidence Catatan Absensi HRIS</strong>
        <?php if (! empty($employee['nik'])) : ?>
            untuk NIK <strong><?= esc($employee['nik']) ?></strong>.
        <?php endif; ?>
        Hanya jenis <strong>T</strong> dalam periode aktif
        <?php if ($periodStart !== '' && $periodEnd !== '') : ?>
            (<?= esc(leave_date_range_id($periodStart, $periodEnd)) ?>: terpakai <strong><?= (int) ($quota['used_hris'] ?? 0) ?> hari</strong>)
        <?php endif; ?>
        yang memotong kuota cuti. Bila ada salah input absensi, catat <strong>ID HRIS</strong> &amp; tanggal di bawah untuk komplain ke Staff/Admin.
        <?php if ($lastSynced !== null) : ?>
            <div class="pwa-evidence-ref">Terakhir sinkron: <?= esc(leave_date_id($lastSynced)) ?> <?= esc(date('H:i', strtotime($lastSynced))) ?></div>
        <?php endif; ?>
    </div>

    <?php if (empty($hrisLetters)) : ?>
        <div class="pwa-empty">
            Belum ada data catatan absensi HRIS untuk NIK Anda.
        </div>
    <?php else : ?>
        <div class="pwa-filter-bar" id="hrisFilterBar" role="region" aria-label="Filter absensi HRIS">
            <button type="button" class="pwa-chip is-active" data-hris-filter="all">Semua (<?= $hrisCounts['all'] ?>)</button>
            <?php if ($hrisCounts['cuti'] > 0) : ?>
                <button type="button" class="pwa-chip" data-hris-filter="cuti">Cuti T (<?= $hrisCounts['cuti'] ?>)</button>
            <?php endif; ?>
            <?php if ($hrisCounts['mangkir'] > 0) : ?>
                <button type="button" class="pwa-chip" data-hris-filter="mangkir">Mangkir M (<?= $hrisCounts['mangkir'] ?>)</button>
            <?php endif; ?>
            <?php if ($hrisCounts['sakit'] > 0) : ?>
                <button type="button" class="pwa-chip" data-hris-filter="sakit">Sakit (<?= $hrisCounts['sakit'] ?>)</button>
            <?php endif; ?>
            <?php if ($hrisCounts['izin'] > 0) : ?>
                <button type="button" class="pwa-chip" data-hris-filter="izin">Izin (<?= $hrisCounts['izin'] ?>)</button>
            <?php endif; ?>
            <?php if ($hrisCounts['other'] > 0) : ?>
                <button type="button" class="pwa-chip" data-hris-filter="other">Lain-lain (<?= $hrisCounts['other'] ?>)</button>
            <?php endif; ?>

            <?php if (count($hrisYears) > 1) : ?>
                <select id="hrisYearFilter" class="pwa-year-select" aria-label="Filter tahun HRIS">
                    <option value="all">Semua tahun</option>
                    <?php foreach (array_keys($hrisYears) as $y) : ?>
                        <option value="<?= esc($y) ?>"><?= esc($y) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </div>

        <div class="pwa-ledger" id="hrisLedger">
            <?php foreach ($hrisLetters as $hl) : ?>
                <?php
                $code      = trim((string) ($hl['letter_type'] ?? ''));
                $grp       = $hrisGroupFor($code);
                $label     = $hrisTypeLabels[$code] ?? ('Surat ' . $code);
                $dateFrom  = (string) ($hl['date_from'] ?? '');
                $dateTo    = (string) ($hl['date_to'] ?? $dateFrom);
                $yearVal   = substr($dateFrom, 0, 4);
                $reason    = trim((string) ($hl['reason'] ?? ''));
                $inPeriod  = $periodStart !== '' && $periodEnd !== '' && $dateFrom >= $periodStart && $dateFrom <= $periodEnd;

                if ($code === 'T' && $inPeriod) {
                    $badgeHtml = '<span class="badge bg-gradient-warning">Potong kuota</span>';
                } elseif ($code === 'M') {
                    $badgeHtml = '<span class="badge bg-gradient-danger">Mangkir</span>';
                } elseif ($code === 'T') {
                    $badgeHtml = '<span class="badge bg-gradient-secondary">Periode lalu</span>';
                } else {
                    $badgeHtml = '<span class="badge bg-gradient-info">Non-kuota</span>';
                }
                ?>
                <div class="pwa-ledger-row"
                     data-filter-value="<?= esc($grp) ?>"
                     data-year="<?= esc($yearVal) ?>">
                    <span class="pwa-date-block">
                        <span class="pwa-date-day"><?= date('d', strtotime($dateFrom)) ?></span>
                        <span class="pwa-date-month"><?= leave_month_short($dateFrom) ?></span>
                    </span>
                    <span class="pwa-list-main">
                        <span class="pwa-list-title"><?= esc($label) ?></span>
                        <span class="pwa-list-meta">
                            <?= esc(leave_date_range_id($dateFrom, $dateTo)) ?>
                            &middot; <?= (int) ($hl['total_days'] ?? 0) ?> hari
                        </span>
                        <?php if ($reason !== '') : ?>
                            <span class="pwa-list-meta"><?= esc($reason) ?></span>
                        <?php endif; ?>
                        <span class="pwa-evidence-ref">
                            ID HRIS #<?= (int) ($hl['hrs_letter_id'] ?? 0) ?>
                            <?php if (! empty($hl['synced_at'])) : ?>
                                &middot; Sync <?= esc(leave_date_id($hl['synced_at'])) ?>
                            <?php endif; ?>
                        </span>
                    </span>
                    <span class="pwa-list-side"><?= $badgeHtml ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <div id="hrisFilteredEmpty" class="pwa-empty d-none mt-2">
            Tidak ada catatan absensi HRIS untuk filter ini.
        </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var tabs = document.querySelectorAll('[data-tab-target]');
    var panels = document.querySelectorAll('[data-tab-panel]');

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            var target = tab.getAttribute('data-tab-target');
            tabs.forEach(function (t) {
                var active = t === tab;
                t.classList.toggle('is-active', active);
                t.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            panels.forEach(function (p) {
                p.classList.toggle('d-none', p.getAttribute('data-tab-panel') !== target);
            });
            if (window.history && window.history.replaceState) {
                var url = new URL(window.location.href);
                if (target === 'hris') {
                    url.searchParams.set('tab', 'hris');
                } else {
                    url.searchParams.delete('tab');
                }
                window.history.replaceState(null, '', url.toString());
            }
        });
    });

    function initLedgerFilter(chipSelector, chipAttr, yearSelectId, rowSelector, emptyId) {
        var chips = document.querySelectorAll(chipSelector);
        var yearSelect = document.getElementById(yearSelectId);
        var rows = document.querySelectorAll(rowSelector);
        var emptyBox = document.getElementById(emptyId);

        if (!chips.length || !rows.length) {
            return;
        }

        var activeFilter = 'all';

        function applyFilter() {
            var activeYear = yearSelect ? yearSelect.value : 'all';
            var visibleCount = 0;

            rows.forEach(function (row) {
                var matchType = activeFilter === 'all' || row.getAttribute('data-filter-value') === activeFilter;
                var matchYear = activeYear === 'all' || row.getAttribute('data-year') === activeYear;
                var show = matchType && matchYear;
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
                activeFilter = chip.getAttribute(chipAttr) || 'all';
                chips.forEach(function (c) {
                    c.classList.toggle('is-active', c === chip);
                });
                applyFilter();
            });
        });

        if (yearSelect) {
            yearSelect.addEventListener('change', applyFilter);
        }
    }

    initLedgerFilter('[data-status-filter]', 'data-status-filter', 'historyYearFilter', '#historyLedger .pwa-ledger-row', 'historyFilteredEmpty');
    initLedgerFilter('[data-hris-filter]', 'data-hris-filter', 'hrisYearFilter', '#hrisLedger .pwa-ledger-row', 'hrisFilteredEmpty');
});
</script>
<?= $this->endSection() ?>
