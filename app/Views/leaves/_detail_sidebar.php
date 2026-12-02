<?php
// Shared sidebar panels for leaves/detail.php and approvals/detail.php:
// Expects $quota, $logs, $conflicts, $leave, $teamSize
$actionLabels = [
    'submitted' => 'Diajukan',
    'approved'  => 'Disetujui',
    'rejected'  => 'Ditolak',
    'cancelled' => 'Dibatalkan',
];
$hari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$totalQuota = max(1, (int) ($quota['total'] ?? 0));
$usedPct    = min(100, round(((int) ($quota['used'] ?? 0) / $totalQuota) * 100, 1));
$pendingPct = min(100 - $usedPct, round(((int) ($quota['pending'] ?? 0) / $totalQuota) * 100, 1));
?>

<div class="cuti-card">
    <div class="cuti-card-header">
        <div>
            <h2 class="cuti-card-title">Kuota Periode</h2>
            <p class="mb-0" style="font-size: 0.74rem; color: var(--cuti-muted);">
                <?= esc(leave_date_range_id($quota['period_start'] ?? ($quota['year'] . '-01-01'), $quota['period_end'] ?? ($quota['year'] . '-12-31'))) ?>
            </p>
        </div>
        <span class="cuti-stamp <?= (int) $quota['remaining'] <= 1 ? 'is-pending' : 'is-approved' ?>">
            Sisa <?= (int) $quota['remaining'] ?> hari
        </span>
    </div>
    <div class="cuti-card-body">
        <div class="cuti-quota-meter mb-3" aria-hidden="true">
            <span class="bar-used" style="width: <?= $usedPct ?>%;"></span>
            <span class="bar-pending" style="width: <?= $pendingPct ?>%;"></span>
        </div>
        <div class="cuti-ledger-row">
            <span class="label">Total kuota</span>
            <span class="value"><?= (int) $quota['total'] ?> hari</span>
        </div>
        <div class="cuti-ledger-row">
            <span class="label">Terpakai</span>
            <span class="value">
                <?= (int) $quota['used'] ?> hari
                <?php if ((int) ($quota['used_hris'] ?? 0) > 0) : ?>
                    (HRIS <?= (int) $quota['used_hris'] ?> &middot; App <?= (int) ($quota['used_app'] ?? 0) ?>)
                <?php endif; ?>
            </span>
        </div>
        <div class="cuti-ledger-row">
            <span class="label">Menunggu</span>
            <span class="value"><?= (int) $quota['pending'] ?> hari</span>
        </div>
        <?php if (! empty($quota['reset_date'])) : ?>
            <div class="cuti-ledger-row">
                <span class="label">Reset berikutnya</span>
                <span class="value"><?= esc(leave_date_id($quota['reset_date'])) ?></span>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (! empty($conflicts)) : ?>
    <div class="cuti-card">
        <div class="cuti-card-header">
            <div>
                <h2 class="cuti-card-title">Kondisi Tim di Tanggal Ini</h2>
                <p class="mb-0" style="font-size: 0.76rem; color: var(--cuti-muted);">
                    <?= esc($leave['team_name'] ?? 'Tanpa tim') ?> &middot; <?= (int) $teamSize ?> anggota aktif
                    <?= $leave['max_leave_per_day'] !== null ? ' &middot; batas ' . (int) $leave['max_leave_per_day'] . '/hari' : '' ?>
                </p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table cuti-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Tim off</th>
                        <th>Yang sudah cuti</th>
                        <th>Semua tim</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($conflicts as $c) :
                        $rowClass = ($c['over_limit'] || $c['all_off'])
                            ? 'cuti-conflict-row is-over'
                            : ($c['team_off'] > 0 ? 'cuti-conflict-row is-team' : 'cuti-conflict-row');
                        $ts = strtotime($c['date']);
                    ?>
                        <tr class="<?= $rowClass ?>">
                            <td class="text-nowrap"><?= $hari[(int) date('w', $ts)] ?>, <?= esc(leave_date_id($c['date'])) ?></td>
                            <td>
                                <strong><?= (int) $c['team_total'] ?></strong><?= $teamSize ? ' / ' . (int) $teamSize : '' ?>
                                <?php if ($c['over_limit']) : ?><span class="cuti-stamp is-rejected ms-1">Melebihi batas</span><?php endif; ?>
                                <?php if ($c['all_off']) : ?><span class="cuti-stamp is-rejected ms-1">Semua off</span><?php endif; ?>
                            </td>
                            <td style="font-size: 0.78rem;"><?= $c['team_names'] ? esc(implode(', ', $c['team_names'])) : '-' ?></td>
                            <td><?= (int) $c['total_off'] ?> orang</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="cuti-card">
    <div class="cuti-card-header">
        <h2 class="cuti-card-title">Riwayat Proses</h2>
    </div>
    <div class="cuti-card-body">
        <?php if (empty($logs)) : ?>
            <p class="mb-0" style="font-size: 0.82rem; color: var(--cuti-muted);">Belum ada catatan proses.</p>
        <?php else : ?>
            <ul class="cuti-timeline">
                <?php foreach ($logs as $log) : ?>
                    <li>
                        <span class="title"><?= esc($actionLabels[$log['action']] ?? $log['action']) ?></span>
                        <span class="meta">
                            <?= esc($log['actor_name'] ?? 'Sistem') ?> &middot; <?= esc(leave_date_id($log['created_at'])) ?> <?= date('H:i', strtotime($log['created_at'])) ?>
                        </span>
                        <?php if (! empty($log['note'])) : ?>
                            <span class="note"><?= nl2br(esc($log['note'])) ?></span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>