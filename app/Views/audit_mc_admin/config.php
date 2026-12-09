<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/cuti-admin.css') ?>">
<style>
    .audit-admin-btn {
        min-height: 44px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 0 14px;
    }

    .audit-admin-control {
        min-height: 44px;
    }

    .audit-check-wrap {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 44px;
        min-height: 44px;
        cursor: pointer;
    }

    .audit-check-input {
        width: 20px;
        height: 20px;
        accent-color: var(--cuti-ink);
        cursor: pointer;
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="cuti-admin">
    <a href="<?= site_url('audit-mc/admin') ?>" class="cuti-back-link">
        &larr; Kembali ke Rekap &amp; Sesi Audit MC
    </a>

    <?php if (session()->getFlashdata('success')) : ?>
        <div class="cuti-notice is-success" role="status"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')) : ?>
        <div class="cuti-notice is-danger" role="alert"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <div class="cuti-page-head">
        <div>
            <h1 class="cuti-page-title">Konfigurasi Checklist Audit MC</h1>
            <p class="cuti-page-sub">Kelola parameter master dan susunan kolom aktif per area. Perubahan hanya berlaku untuk sesi DRAFT baru dan tidak mengubah snapshot sesi SUBMITTED.</p>
        </div>
        <div class="cuti-actions">
            <a href="<?= site_url('audit-mc') ?>" class="cuti-btn-outline audit-admin-btn">
                <i class="ni ni-mobile-button" aria-hidden="true"></i> Buka Form PWA
            </a>
        </div>
    </div>

    <div class="cuti-card">
        <div class="cuti-card-header">
            <h2 class="cuti-card-title">Pilih Area Konfigurasi</h2>
        </div>
        <div class="cuti-card-body">
            <form method="get" action="<?= site_url('audit-mc/admin/config') ?>" class="row g-2 align-items-end">
                <div class="col-12 col-sm-5 col-md-4">
                    <label for="areaSelector" class="cuti-form-label">Area Knitting</label>
                    <select name="area" id="areaSelector" class="form-select audit-admin-control" onchange="this.form.submit()">
                        <?php foreach ($areas as $areaCode) : ?>
                            <option value="<?= esc($areaCode) ?>" <?= $selectedArea === $areaCode ? 'selected' : '' ?>>
                                <?= esc($areaCode) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-sm-auto">
                    <button type="submit" class="cuti-btn-outline audit-admin-btn">Tampilkan Area</button>
                </div>
            </form>
        </div>
    </div>

    <div class="cuti-card">
        <div class="cuti-card-header">
            <h2 class="cuti-card-title">Tambah Parameter Master Baru</h2>
        </div>
        <div class="cuti-card-body">
            <form method="post" action="<?= site_url('audit-mc/admin/items/store') ?>" class="row g-3 align-items-end">
                <?= csrf_field() ?>
                <input type="hidden" name="area_code" value="<?= esc($selectedArea) ?>">

                <div class="col-12 col-md-3">
                    <label for="itemCode" class="cuti-form-label">Kode Unik (A-Z, 0-9, _)</label>
                    <input type="text" name="code" id="itemCode" class="form-control audit-admin-control" maxlength="50" required placeholder="CONTOH: KEBERSIHAN_MC" value="<?= esc(old('code') ?? '') ?>">
                </div>
                <div class="col-12 col-md-3">
                    <label for="itemCategory" class="cuti-form-label">Kategori</label>
                    <input type="text" name="category" id="itemCategory" class="form-control audit-admin-control" maxlength="80" required placeholder="Sensor Jarum" value="<?= esc(old('category') ?? '') ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label for="itemLabel" class="cuti-form-label">Label Parameter</label>
                    <input type="text" name="label" id="itemLabel" class="form-control audit-admin-control" maxlength="120" required placeholder="Nama parameter di form & Excel" value="<?= esc(old('label') ?? '') ?>">
                </div>
                <div class="col-12 col-md-2">
                    <label for="itemInputType" class="cuti-form-label">Tipe Input</label>
                    <select name="input_type" id="itemInputType" class="form-select audit-admin-control">
                        <option value="CHECK" <?= (old('input_type') ?? 'CHECK') === 'CHECK' ? 'selected' : '' ?>>CHECK (&check; / &times;)</option>
                        <option value="TEXT" <?= (old('input_type') ?? '') === 'TEXT' ? 'selected' : '' ?>>TEXT (Isian)</option>
                    </select>
                </div>
                <div class="col-12 d-flex justify-content-end">
                    <button type="submit" class="cuti-btn-ink audit-admin-btn">
                        Tambah Parameter Master
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="cuti-card">
        <div class="cuti-card-header">
            <h2 class="cuti-card-title">Konfigurasi Parameter Area <?= esc($selectedArea) ?></h2>
            <span style="font-size: 0.78rem; color: var(--cuti-muted);"><?= count($configRows) ?> parameter master tersedia</span>
        </div>
        <form method="post" action="<?= site_url('audit-mc/admin/config/save') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="area_code" value="<?= esc($selectedArea) ?>">

            <div class="table-responsive">
                <table class="table cuti-table">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 90px;">Aktif</th>
                            <th>Kode</th>
                            <th>Kategori</th>
                            <th>Label Parameter</th>
                            <th>Tipe</th>
                            <th class="text-center" style="width: 110px;">Wajib (RUN)</th>
                            <th style="width: 120px;">Urutan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($configRows)) : ?>
                            <tr>
                                <td colspan="7" class="text-center py-4" style="color: var(--cuti-muted);">
                                    Belum ada parameter checklist master.
                                </td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($configRows as $row) : ?>
                                <?php $itemId = (int) $row['checklist_item_id']; ?>
                                <tr>
                                    <td class="text-center">
                                        <label class="audit-check-wrap" aria-label="Aktifkan <?= esc($row['label']) ?>">
                                            <input type="checkbox"
                                                name="items[<?= $itemId ?>][is_active]"
                                                value="1"
                                                class="audit-check-input"
                                                <?= (int) $row['is_active'] === 1 ? 'checked' : '' ?>>
                                        </label>
                                    </td>
                                    <td><code><?= esc($row['code']) ?></code></td>
                                    <td><?= esc($row['category']) ?></td>
                                    <td class="fw-semibold"><?= esc($row['label']) ?></td>
                                    <td>
                                        <span class="cuti-type-pill"><?= esc($row['input_type']) ?></span>
                                    </td>
                                    <td class="text-center">
                                        <label class="audit-check-wrap" aria-label="Wajib diisi untuk <?= esc($row['label']) ?>">
                                            <input type="checkbox"
                                                name="items[<?= $itemId ?>][is_required]"
                                                value="1"
                                                class="audit-check-input"
                                                <?= (int) $row['is_required'] === 1 ? 'checked' : '' ?>>
                                        </label>
                                    </td>
                                    <td>
                                        <input type="number"
                                            name="items[<?= $itemId ?>][sort_order]"
                                            value="<?= (int) $row['sort_order'] ?>"
                                            min="0"
                                            step="1"
                                            class="form-control audit-admin-control"
                                            aria-label="Urutan <?= esc($row['label']) ?>">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="cuti-card-body d-flex justify-content-end" style="border-top: 1px solid var(--cuti-line);">
                <button type="submit" class="cuti-btn-ink audit-admin-btn">
                    Simpan Konfigurasi Area <?= esc($selectedArea) ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
