<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
$currentGroups = $currentGroups ?? [];
$currentRole   = in_array('staff', $currentGroups, true)
    ? 'staff'
    : (in_array('karyawan', $currentGroups, true) ? 'karyawan' : '');
$otherGroups   = array_values(array_diff($currentGroups, ['karyawan', 'staff']));
?>

<div class="card">
    <div class="card-header">
        <h6 class="mb-0">Edit Akses - <?= esc($user['username']) ?></h6>
    </div>
    <div class="card-body">
        <form action="<?= site_url('users/' . $user['id'] . '/update') ?>" method="post">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label>Nama Lengkap</label>
                <input type="text" name="fullname" class="form-control" value="<?= esc($user['fullname'] ?? '') ?>">
            </div>

            <div class="mb-3">
                <label>Tim</label>
                <select name="team_id" class="form-control">
                    <option value="">-- Tanpa Tim --</option>
                    <?php foreach ($teams as $team) : ?>
                        <option value="<?= $team['id'] ?>" <?= ($user['team_id'] ?? null) == $team['id'] ? 'selected' : '' ?>>
                            <?= esc($team['name']) ?><?= $team['code'] === 'IE' ? ' (akses semua menu)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="text-secondary">User di tim <b>IE</b> otomatis dapet akses ke semua menu (super akses).</small>
            </div>

            <div class="mb-3">
                <label>Peran</label>
                <select name="role" class="form-control">
                    <option value="">-- Tanpa peran karyawan/staff --</option>
                    <option value="karyawan" <?= $currentRole === 'karyawan' ? 'selected' : '' ?>>Karyawan</option>
                    <option value="staff" <?= $currentRole === 'staff' ? 'selected' : '' ?>>Staff</option>
                </select>
                <small class="text-secondary">
                    Karyawan = akses portal cuti self-service. Staff = staf internal (approver/admin cuti).
                    Grup lain di luar dua peran ini tidak diubah.
                </small>
                <?php if ($otherGroups !== []) : ?>
                    <div class="mt-2 text-xs text-secondary">
                        Grup lain: <?= esc(implode(', ', $otherGroups)) ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" name="profile_active" id="profile_active" value="1" <?= ! empty($user['profile_active']) ? 'checked' : '' ?>>
                <label class="form-check-label" for="profile_active">Profil Aktif</label>
            </div>

            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" name="account_active" id="account_active" value="1" <?= ! empty($user['active']) ? 'checked' : '' ?>>
                <label class="form-check-label" for="account_active">Akun Bisa Login</label>
            </div>

            <button type="submit" class="btn bg-gradient-primary">Simpan</button>
            <a href="<?= site_url('users') ?>" class="btn btn-outline-secondary">Batal</a>
        </form>
    </div>
</div>
<?= $this->endSection() ?>