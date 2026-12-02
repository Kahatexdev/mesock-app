<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/cuti-admin.css') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="cuti-admin">
    <?php $dayCols = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 0 => 'Minggu']; ?>

    <a href="<?= site_url('leaves') ?>" class="cuti-back-link">&larr; Kembali ke daftar cuti</a>

    <div class="cuti-page-head">
        <div>
            <h1 class="cuti-page-title">Jadwal Libur Mingguan</h1>
            <p class="cuti-page-sub">Pembagian hari libur rutin per tim. Ubah pada Konfigurasi Sistem &rarr; Karyawan.</p>
        </div>
        <a href="<?= site_url('master/employees') ?>" class="cuti-btn-outline">Atur Karyawan</a>
    </div>

    <div class="cuti-card">
        <div class="table-responsive">
            <table class="table cuti-table">
                <thead>
                    <tr>
                        <th>Tim</th>
                        <?php foreach ($dayCols as $label) : ?>
                            <th class="text-center"><?= $label ?></th>
                        <?php endforeach; ?>
                        <th class="text-center">Belum diatur</th>
                        <th class="text-center">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)) : ?>
                        <tr>
                            <td colspan="10" class="text-center py-4" style="color: var(--cuti-muted);">Belum ada karyawan aktif.</td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($rows as $r) : ?>
                        <tr>
                            <td class="fw-bold align-top"><?= esc($r['name']) ?></td>
                            <?php foreach (array_keys($dayCols) as $d) : $names = $r['days'][$d]; ?>
                                <td class="text-center align-top">
                                    <?php if ($names) : ?>
                                        <div class="fw-bold"><?= count($names) ?></div>
                                        <div style="font-size: 0.72rem; color: var(--cuti-muted);"><?= esc(implode(', ', $names)) ?></div>
                                    <?php else : ?>
                                        <span style="color: var(--cuti-muted);">-</span>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                            <td class="text-center align-top">
                                <?php if ($r['days']['none']) : ?>
                                    <span class="cuti-stamp is-pending mb-1"><?= count($r['days']['none']) ?></span>
                                    <div style="font-size: 0.72rem; color: var(--cuti-muted);"><?= esc(implode(', ', $r['days']['none'])) ?></div>
                                <?php else : ?>
                                    <span style="color: var(--cuti-muted);">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center align-top fw-bold"><?= (int) $r['total'] ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <tr style="background: #F7F8FA;">
                        <td class="fw-bold">Total orang libur</td>
                        <?php foreach (array_keys($dayCols) as $d) : ?>
                            <td class="text-center fw-bold"><?= (int) $dayTotals[$d] ?></td>
                        <?php endforeach; ?>
                        <td class="text-center fw-bold"><?= (int) $dayTotals['none'] ?></td>
                        <td class="text-center fw-bold"><?= (int) $grandTotal ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>