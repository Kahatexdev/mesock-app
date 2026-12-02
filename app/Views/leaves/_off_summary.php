<?php
// vars: $offList, $date, $teamSizes, $showDatePicker
$byTeam = [];

foreach ($offList as $row) {
    $key = $row['team_id'] ?? 0;

    $byTeam[$key]['name']     = $row['team_name'] ?? 'Tanpa Tim';
    $byTeam[$key]['max']      = $row['max_leave_per_day'] ?? null;
    $byTeam[$key]['people'][] = $row;
}
?>
<div class="cuti-card">
    <div class="cuti-card-header">
        <div>
            <h2 class="cuti-card-title">Cuti &amp; Sakit Harian</h2>
            <p class="mb-0" style="font-size: 0.78rem; color: var(--cuti-muted);"><?= esc(leave_date_id($date)) ?></p>
        </div>
        <div class="cuti-actions">
            <?php if (! empty($showDatePicker)) : ?>
                <form method="get" class="m-0">
                    <input type="date" name="date" value="<?= esc($date) ?>" class="form-control form-control-sm" aria-label="Pilih tanggal ringkasan" onchange="this.form.submit()">
                </form>
            <?php endif; ?>
            <span class="cuti-stamp <?= empty($offList) ? 'is-approved' : 'is-pending' ?>">
                <?= count($offList) ?> orang off
            </span>
        </div>
    </div>
    <div class="cuti-card-body">
        <?php if (empty($offList)) : ?>
            <p class="mb-0" style="font-size: 0.84rem; color: var(--cuti-muted);">Tidak ada karyawan yang cuti atau sakit pada tanggal ini.</p>
        <?php else : ?>
            <?php foreach ($byTeam as $teamId => $team) :
                $size = (int) ($teamSizes[$teamId] ?? 0);
                $off  = count($team['people']);
                $over = $team['max'] !== null && $off > (int) $team['max'];
            ?>
                <div class="mb-3 pb-2" style="border-bottom: 1px dashed var(--cuti-line);">
                    <div class="cuti-team-bar">
                        <strong style="font-size: 0.82rem;"><?= esc($team['name']) ?></strong>
                        <span style="font-size: 0.76rem; font-weight: 600; color: <?= $over ? 'var(--cuti-danger)' : 'var(--cuti-muted)' ?>;">
                            <?= $off ?><?= $size ? ' / ' . $size : '' ?> anggota
                            <?= $over ? ' &middot; melebihi batas (' . (int) $team['max'] . ')' : '' ?>
                        </span>
                    </div>
                    <div class="d-flex flex-wrap gap-1">
                        <?php foreach ($team['people'] as $p) : ?>
                            <a href="<?= site_url('leaves/' . $p['id']) ?>" class="cuti-type-pill text-decoration-none">
                                <span class="cuti-type-dot" style="background-color: <?= esc($p['type_color'] ?? '#8392AB') ?>;"></span>
                                <?= esc($p['fullname'] ?? '-') ?> &middot; <?= esc($p['type_name'] ?? '-') ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>