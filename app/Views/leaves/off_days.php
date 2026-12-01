<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php $dayCols = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 0 => 'Minggu']; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <a href="<?= site_url('leaves') ?>" class="text-sm text-secondary">&larr; Kembali ke daftar</a>
        <h6 class="mb-0">Jadwal Libur Mingguan</h6>
        <p class="text-xs text-secondary mb-0">Pembagian hari libur rutin per tim. Ubah di Konfigurasi Sistem &rarr; Karyawan.</p>
    </div>
    <a href="<?= site_url('master/employees') ?>" class="btn btn-sm btn-outline-secondary mb-0">Atur Karyawan</a>
</div>

<div class="card">
    <div class="card-body px-0 pt-0 pb-2">
        <div class="table-responsive p-0">
            <table class="table align-items-center mb-0">
                <thead>
                    <tr>
                        <th class="text-xs text-secondary text-uppercase">Tim</th>
                        <?php foreach ($dayCols as $label) : ?>
                            <th class="text-xs text-secondary text-uppercase text-center"><?= $label ?></th>
                        <?php endforeach; ?>
                        <th class="text-xs text-secondary text-uppercase text-center">Belum diatur</th>
                        <th class="text-xs text-secondary text-uppercase text-center">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)) : ?>
                        <tr>
                            <td colspan="99" class="text-center text-secondary py-4">Belum ada karyawan.</td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($rows as $r) : ?>
                        <tr>
                            <td class="text-sm font-weight-bold align-top"><?= esc($r['name']) ?></td>
                            <?php foreach (array_keys($dayCols) as $d) : $names = $r['days'][$d]; ?>
                                <td class="text-center align-top">
                                    <?php if ($names) : ?>
                                        <span class="text-sm font-weight-bold"><?= count($names) ?></span>
                                        <div class="text-xs text-secondary"><?= esc(implode(', ', $names)) ?></div>
                                    <?php else : ?>
                                        <span class="text-xs text-secondary">-</span>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                            <td class="text-center align-top">
                                <?php if ($r['days']['none']) : ?>
                                    <span class="text-sm font-weight-bold text-warning"><?= count($r['days']['none']) ?></span>
                                    <div class="text-xs text-secondary"><?= esc(implode(', ', $r['days']['none'])) ?></div>
                                <?php else : ?>
                                    <span class="text-xs text-secondary">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center align-top text-sm font-weight-bold"><?= $r['total'] ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <tr>
                        <td class="text-sm font-weight-bold">Total orang libur</td>
                        <?php foreach (array_keys($dayCols) as $d) : ?>
                            <td class="text-center text-sm font-weight-bold"><?= $dayTotals[$d] ?></td>
                        <?php endforeach; ?>
                        <td class="text-center text-sm font-weight-bold"><?= $dayTotals['none'] ?></td>
                        <td class="text-center text-sm font-weight-bold"><?= $grandTotal ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>