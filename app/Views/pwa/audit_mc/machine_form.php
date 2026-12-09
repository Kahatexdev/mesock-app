<?= $this->extend('pwa/layout') ?>

<?= $this->section('content') ?>

<?php
$session        = $session ?? [];
$entry          = $entry ?? null;
$entryResults   = $entryResults ?? [];
$categoryGroups = $categoryGroups ?? [];
$sessionId      = (int) ($session['id'] ?? 0);
$isEdit         = $entry !== null;

$valMachineNo  = (string) (old('machine_no') ?? ($entry['machine_no'] ?? ''));
$valStatus     = strtoupper((string) (old('machine_status') ?? ($entry['machine_status'] ?? 'RUNNING')));
$valNeedle     = (string) (old('needle') ?? ($entry['needle'] ?? ''));
$valType       = strtoupper((string) (old('machine_type') ?? ($entry['machine_type'] ?? '')));
$valKeterangan = (string) (old('keterangan') ?? ($entry['keterangan'] ?? ''));
$oldResults    = old('results');
$hasOldResults = is_array($oldResults);
$isNonRunning  = in_array($valStatus, ['CO', 'STOP'], true);

$formAction = $isEdit
    ? site_url('audit-mc/sesi/' . $sessionId . '/mesin/' . (int) $entry['id'] . '/update')
    : site_url('audit-mc/sesi/' . $sessionId . '/mesin/simpan');
?>

<a href="<?= site_url('audit-mc/sesi/' . $sessionId) ?>" class="pwa-link-button mb-2">
    &larr; Kembali ke Sesi <?= esc($session['area_code'] ?? '') ?>
</a>

<div class="pwa-identity">
    <h1><?= $isEdit ? 'Edit Mesin ' . esc($entry['machine_no']) : 'Input Mesin Baru' ?></h1>
    <p><?= esc($session['area_code'] ?? '') ?> &middot; <?= esc(leave_date_id((string) ($session['audit_date'] ?? ''))) ?></p>
</div>

<form action="<?= $formAction ?>" method="post" class="pwa-form" id="auditMachineForm">
    <?= csrf_field() ?>

    <div class="pwa-card">
        <h2>Identitas &amp; Status Mesin</h2>

        <div class="mb-3">
            <label class="form-label" for="machine_no">No Mc</label>
            <input
                type="text"
                name="machine_no"
                id="machine_no"
                class="form-control pwa-control-contrast"
                maxlength="30"
                inputmode="numeric"
                placeholder="Contoh: 1, 2, 10"
                value="<?= esc($valMachineNo) ?>"
                <?= $isEdit ? '' : 'autofocus' ?>
                required
            >
            <div class="form-text">Ketik nomor mesin saja (tanpa label CO/S).</div>
        </div>

        <fieldset class="pwa-fieldset mb-3">
            <legend class="form-label">Status Mesin</legend>
            <div class="pwa-radio-grid pwa-radio-grid-3">
                <?php foreach (['RUNNING' => 'RUNNING', 'CO' => 'CO', 'STOP' => 'STOP'] as $stVal => $stLabel) : ?>
                    <div class="pwa-radio-tile">
                        <input
                            type="radio"
                            name="machine_status"
                            id="status_<?= esc($stVal) ?>"
                            value="<?= esc($stVal) ?>"
                            <?= $valStatus === $stVal ? 'checked' : '' ?>
                        >
                        <label for="status_<?= esc($stVal) ?>"><?= esc($stLabel) ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <div id="statusOptionalHint" class="pwa-evidence-note <?= $isNonRunning ? '' : 'd-none' ?>" role="status" aria-live="polite">
            Mode <strong>CO / STOP</strong>: Jenis mesin dan parameter checklist bersifat opsional. Temuan parsial yang Anda ketuk tetap disimpan.
        </div>

        <fieldset class="pwa-fieldset mb-3">
            <legend class="form-label">Jarum <span id="needleReqPill" class="pwa-req-pill <?= $isNonRunning ? '' : 'is-required' ?>"><?= $isNonRunning ? 'Opsional' : 'Wajib' ?></span></legend>
            <div class="pwa-radio-grid pwa-radio-grid-3">
                <?php foreach (['120', '144', '168'] as $needleOpt) : ?>
                    <div class="pwa-radio-tile">
                        <input
                            type="radio"
                            name="needle"
                            id="needle_<?= esc($needleOpt) ?>"
                            value="<?= esc($needleOpt) ?>"
                            <?= $valNeedle === $needleOpt ? 'checked' : '' ?>
                        >
                        <label for="needle_<?= esc($needleOpt) ?>"><?= esc($needleOpt) ?></label>
                    </div>
                <?php endforeach; ?>
                <div class="pwa-radio-tile js-optional-tile <?= $isNonRunning ? '' : 'd-none' ?>">
                    <input
                        type="radio"
                        name="needle"
                        id="needle_empty"
                        value=""
                        <?= $valNeedle === '' && $isNonRunning ? 'checked' : '' ?>
                    >
                    <label for="needle_empty">Kosong</label>
                </div>
            </div>
        </fieldset>

        <fieldset class="pwa-fieldset mb-0">
            <legend class="form-label">Jenis <span id="typeReqPill" class="pwa-req-pill <?= $isNonRunning ? '' : 'is-required' ?>"><?= $isNonRunning ? 'Opsional' : 'Wajib' ?></span></legend>
            <div class="pwa-radio-grid pwa-radio-grid-2">
                <div class="pwa-radio-tile">
                    <input
                        type="radio"
                        name="machine_type"
                        id="type_PLAIN"
                        value="PLAIN"
                        <?= $valType === 'PLAIN' ? 'checked' : '' ?>
                    >
                    <label for="type_PLAIN">Plain</label>
                </div>
                <div class="pwa-radio-tile">
                    <input
                        type="radio"
                        name="machine_type"
                        id="type_TERRY"
                        value="TERRY"
                        <?= $valType === 'TERRY' ? 'checked' : '' ?>
                    >
                    <label for="type_TERRY">Terry</label>
                </div>
                <div class="pwa-radio-tile pwa-radio-tile-wide js-optional-tile <?= $isNonRunning ? '' : 'd-none' ?>">
                    <input
                        type="radio"
                        name="machine_type"
                        id="type_empty"
                        value=""
                        <?= $valType === '' && $isNonRunning ? 'checked' : '' ?>
                    >
                    <label for="type_empty">Kosong / Tidak dipilih</label>
                </div>
            </div>
        </fieldset>
    </div>

    <div class="pwa-checklist-bar">
        <span class="pwa-section-title mb-0">Parameter Checklist</span>
        <button type="button" id="markAllOkBtn" class="btn btn-sm btn-outline-secondary pwa-btn-contrast">
            Tandai Semua v (OK)
        </button>
    </div>

    <?php foreach ($categoryGroups as $group) : ?>
        <div class="pwa-card">
            <h2><?= esc($group['category']) ?></h2>

            <?php foreach ($group['items'] as $item) : ?>
                <?php
                $itemId    = (int) $item['checklist_item_id'];
                $inputType = strtoupper((string) ($item['input_type'] ?? 'CHECK'));
                $isReq     = (int) ($item['is_required'] ?? 0) === 1;
                $existing  = $entryResults[$itemId] ?? null;

                if ($hasOldResults) {
                    $rawItemVal = $oldResults[$itemId] ?? '';
                } elseif ($existing !== null) {
                    $rawItemVal = $inputType === 'TEXT'
                        ? (string) ($existing['value_text'] ?? '')
                        : ($existing['status_value'] !== null ? (string) $existing['status_value'] : '');
                } else {
                    $rawItemVal = '';
                }
                ?>

                <div class="pwa-check-item">
                    <div class="pwa-check-head">
                        <label class="pwa-check-label" for="<?= $inputType === 'TEXT' ? 'result_' . $itemId : 'check_' . $itemId . '_1' ?>">
                            <?= esc($item['label']) ?>
                        </label>
                        <?php if ($isReq) : ?>
                            <span class="pwa-req-pill is-required js-check-req-pill">Wajib</span>
                        <?php else : ?>
                            <span class="pwa-req-pill">Opsional</span>
                        <?php endif; ?>
                    </div>

                    <?php if ($inputType === 'TEXT') : ?>
                        <input
                            type="text"
                            name="results[<?= $itemId ?>]"
                            id="result_<?= $itemId ?>"
                            class="form-control pwa-control-contrast"
                            maxlength="100"
                            placeholder="Contoh: 3/40"
                            value="<?= esc((string) $rawItemVal) ?>"
                        >
                    <?php else : ?>
                        <?php $strVal = (string) $rawItemVal; ?>
                        <div class="pwa-check-toggle-group" role="group" aria-label="<?= esc($item['label']) ?>">
                            <div class="pwa-check-tile is-ok">
                                <input
                                    type="radio"
                                    class="js-check-ok-radio"
                                    name="results[<?= $itemId ?>]"
                                    id="check_<?= $itemId ?>_1"
                                    value="1"
                                    <?= $strVal === '1' ? 'checked' : '' ?>
                                >
                                <label for="check_<?= $itemId ?>_1">v OK</label>
                            </div>
                            <div class="pwa-check-tile is-finding">
                                <input
                                    type="radio"
                                    name="results[<?= $itemId ?>]"
                                    id="check_<?= $itemId ?>_0"
                                    value="0"
                                    <?= $strVal === '0' ? 'checked' : '' ?>
                                >
                                <label for="check_<?= $itemId ?>_0">x Temuan</label>
                            </div>
                            <div class="pwa-check-tile is-empty">
                                <input
                                    type="radio"
                                    name="results[<?= $itemId ?>]"
                                    id="check_<?= $itemId ?>_blank"
                                    value=""
                                    <?= ($strVal !== '1' && $strVal !== '0') ? 'checked' : '' ?>
                                >
                                <label for="check_<?= $itemId ?>_blank">Kosong</label>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>

    <div class="pwa-card">
        <h2>Keterangan Mesin</h2>
        <div class="mb-0">
            <label class="form-label" for="keterangan">Catatan temuan / kondisi mesin (opsional)</label>
            <textarea
                name="keterangan"
                id="keterangan"
                class="form-control pwa-control-contrast"
                rows="2"
                placeholder="Contoh: Per tension lemah, ganti lilin..."
            ><?= esc($valKeterangan) ?></textarea>
        </div>
    </div>

    <div class="pwa-form-actions">
        <?php if ($isEdit) : ?>
            <button type="submit" class="pwa-cta w-100">Simpan Perubahan</button>
        <?php else : ?>
            <button type="submit" name="after" value="next" class="pwa-cta w-100">Simpan &amp; Tambah Mesin Lagi</button>
            <button type="submit" name="after" value="session" class="btn btn-outline-secondary pwa-btn-contrast w-100">Simpan &amp; Kembali ke Sesi</button>
        <?php endif; ?>
    </div>
</form>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    'use strict';

    var statusInputs = document.querySelectorAll('input[name="machine_status"]');
    var optionalHint = document.getElementById('statusOptionalHint');
    var optionalTiles = document.querySelectorAll('.js-optional-tile');
    var needleReqPill = document.getElementById('needleReqPill');
    var typeReqPill = document.getElementById('typeReqPill');
    var markAllOkBtn = document.getElementById('markAllOkBtn');

    function getSelectedStatus() {
        for (var i = 0; i < statusInputs.length; i++) {
            if (statusInputs[i].checked) {
                return statusInputs[i].value;
            }
        }
        return 'RUNNING';
    }

    function syncStatusUi() {
        var status = getSelectedStatus();
        var isNonRunning = status === 'CO' || status === 'STOP';

        if (optionalHint) {
            optionalHint.classList.toggle('d-none', !isNonRunning);
        }

        optionalTiles.forEach(function (tile) {
            tile.classList.toggle('d-none', !isNonRunning);
            var radio = tile.querySelector('input[type="radio"]');
            if (radio && !isNonRunning && radio.checked) {
                radio.checked = false;
            }
        });

        if (needleReqPill) {
            needleReqPill.textContent = isNonRunning ? 'Opsional' : 'Wajib';
            needleReqPill.classList.toggle('is-required', !isNonRunning);
        }

        if (typeReqPill) {
            typeReqPill.textContent = isNonRunning ? 'Opsional' : 'Wajib';
            typeReqPill.classList.toggle('is-required', !isNonRunning);
        }
    }

    statusInputs.forEach(function (input) {
        input.addEventListener('change', syncStatusUi);
    });

    if (markAllOkBtn) {
        markAllOkBtn.addEventListener('click', function () {
            var okRadios = document.querySelectorAll('.js-check-ok-radio');
            okRadios.forEach(function (radio) {
                radio.checked = true;
            });
        });
    }

    syncStatusUi();
})();
</script>
<?= $this->endSection() ?>
