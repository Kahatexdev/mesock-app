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
<div class="card">
    <div class="card-header pb-0 d-flex justify-content-between align-items-center">
        <div>
            <h6 class="mb-0">Cuti & Sakit</h6>
            <p class="text-xs text-secondary mb-0"><?= date('d M Y', strtotime($date)) ?></p>
        </div>
        <div class="d-flex align-items-center">
            <?php if (! empty($showDatePicker)) : ?>
                <form method="get" class="me-2">
                    <input type="date" name="date" value="<?= esc($date) ?>" class="form-control form-control-sm" onchange="this.form.submit()">
                </form>
            <?php endif; ?>
            <span class="badge <?= empty($offList) ? 'bg-gradient-success' : 'bg-gradient-warning' ?>"><?= count($offList) ?> orang</span>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($offList)) : ?>
            <p class="text-sm text-secondary mb-0">Tidak ada yang cuti/sakit, semua masuk.</p>
        <?php else : ?>
            <?php foreach ($byTeam as $teamId => $team) :
                $size = (int) ($teamSizes[$teamId] ?? 0);
                $off  = count($team['people']);
                $over = $team['max'] !== null && $off > (int) $team['max'];
            ?>
                <div class="mb-3">
                    <p class="text-xs text-uppercase font-weight-bold mb-1">
                        <?= esc($team['name']) ?>
                        <span class="<?= $over ? 'text-danger' : 'text-secondary' ?>">
                            &middot; <?= $off ?><?= $size ? ' dari ' . $size : '' ?> anggota
                            <?= $over ? '(melebihi batas ' . (int) $team['max'] . ')' : '' ?>
                        </span>
                    </p>
                    <?php foreach ($team['people'] as $p) : ?>
                        <span class="badge me-1 mb-1" style="background-color: <?= esc($p['type_color'] ?? '#8392AB') ?>;">
                            <?= esc($p['fullname'] ?? '-') ?> &middot; <?= esc($p['type_name'] ?? '-') ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>