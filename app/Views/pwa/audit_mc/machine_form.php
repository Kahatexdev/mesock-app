<?= $this->extend('pwa/layout') ?>

<?= $this->section('content') ?>

<?php
$session        = $session ?? [];
$entry          = $entry ?? null;
$entryResults   = $entryResults ?? [];
$attachments    = $attachments ?? [];
$categoryGroups = $categoryGroups ?? [];
$sessionId      = (int) ($session['id'] ?? 0);
$isEdit         = $entry !== null;

$valMachineNo  = (string) (old('machine_no') ?? ($entry['machine_no'] ?? ''));
$valStatus     = strtoupper((string) (old('machine_status') ?? ($entry['machine_status'] ?? 'RUNNING')));
$valNeedle     = (string) (old('needle') ?? ($entry['needle'] ?? ''));
$valType       = strtoupper((string) (old('machine_type') ?? ($entry['machine_type'] ?? '')));
$valBrand      = (string) (old('machine_brand') ?? ($entry['machine_brand'] ?? ''));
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

<form action="<?= $formAction ?>" method="post" enctype="multipart/form-data" class="pwa-form" id="auditMachineForm">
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

        <div class="mt-3 mb-0">
            <label class="form-label" for="machine_brand">Jenis / Merk Mesin (opsional)</label>
            <input
                type="text"
                name="machine_brand"
                id="machine_brand"
                class="form-control pwa-control-contrast"
                maxlength="50"
                placeholder="Contoh: Lonati, Rosso"
                value="<?= esc($valBrand) ?>"
            >
            <div class="form-text">Digunakan pada kolom Jenis Mesin laporan Summary Audit Tension.</div>
        </div>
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

    <div class="pwa-card" id="attachmentCard">
        <div class="pwa-card-head">
            <h2>Lampiran Foto / File <span class="pwa-req-pill is-required">Min 1 &middot; Maks 3</span></h2>
            <span class="pwa-att-counter" id="attCountBadge" aria-live="polite">0 / 3</span>
        </div>
        <p class="form-text mt-0 mb-2">
            Wajib melampirkan 1&ndash;3 foto atau dokumen pendukung (JPG, PNG, WEBP, GIF, PDF &middot; maks 5 MB/file).
        </p>

        <?php if (! empty($attachments)) : ?>
            <?php $oldDeleteIds = array_map('intval', is_array(old('delete_attachment_ids')) ? old('delete_attachment_ids') : []); ?>
            <div class="pwa-att-section-label">Lampiran Tersimpan</div>
            <div class="pwa-att-grid mb-3" id="existingAttachmentList">
                <?php foreach ($attachments as $att) : ?>
                    <?php
                    $attId      = (int) $att['id'];
                    $mime       = strtolower((string) ($att['mime_type'] ?? ''));
                    $isImg      = str_starts_with($mime, 'image/');
                    $attUrl     = site_url('audit-mc/lampiran/' . $attId);
                    $sizeKb     = max(1, (int) ceil(((int) ($att['file_size'] ?? 0)) / 1024));
                    $markedDel  = in_array($attId, $oldDeleteIds, true);
                    ?>
                    <div class="pwa-att-item <?= $markedDel ? 'is-marked-delete' : '' ?>" data-existing-item>
                        <a href="<?= $attUrl ?>" target="_blank" rel="noopener" class="pwa-att-preview-link" title="<?= esc($att['original_name'] ?? 'Lampiran') ?>">
                            <?php if ($isImg) : ?>
                                <img src="<?= $attUrl ?>" alt="<?= esc($att['original_name'] ?? 'Foto mesin') ?>" class="pwa-att-thumb" loading="lazy">
                            <?php else : ?>
                                <div class="pwa-att-file-badge">PDF</div>
                            <?php endif; ?>
                        </a>
                        <div class="pwa-att-meta">
                            <span class="pwa-att-name"><?= esc($att['original_name'] ?? 'Lampiran') ?></span>
                            <span class="pwa-muted"><?= $sizeKb >= 1024 ? round($sizeKb / 1024, 1) . ' MB' : $sizeKb . ' KB' ?></span>
                        </div>
                        <label class="pwa-att-delete-toggle">
                            <input
                                type="checkbox"
                                name="delete_attachment_ids[]"
                                value="<?= $attId ?>"
                                class="js-existing-delete-cb"
                                <?= $markedDel ? 'checked' : '' ?>
                            >
                            <span><?= $markedDel ? 'Dihapus' : 'Hapus' ?></span>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <input
            type="file"
            name="attachments[]"
            id="attachmentsQueueInput"
            multiple
            accept="image/jpeg,image/png,image/webp,image/gif,application/pdf"
            class="d-none"
        >
        <input
            type="file"
            id="cameraCaptureInput"
            accept="image/*"
            capture="environment"
            class="d-none"
        >
        <input
            type="file"
            id="galleryFileInput"
            multiple
            accept="image/jpeg,image/png,image/webp,image/gif,application/pdf"
            class="d-none"
        >

        <div class="pwa-att-actions">
            <button type="button" id="btnTakePhoto" class="btn btn-outline-secondary pwa-btn-contrast pwa-att-trigger">
                Ambil Foto (Kamera)
            </button>
            <button type="button" id="btnPickFile" class="btn btn-outline-secondary pwa-btn-contrast pwa-att-trigger">
                Pilih File / Galeri
            </button>
        </div>

        <div id="attClientAlert" class="pwa-evidence-note mt-2 mb-0 d-none" role="status" aria-live="polite"></div>
        <div id="queuedAttachmentList" class="pwa-att-grid mt-2 d-none"></div>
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

    var formEl = document.getElementById('auditMachineForm');
    var queueInput = document.getElementById('attachmentsQueueInput');
    var cameraInput = document.getElementById('cameraCaptureInput');
    var galleryInput = document.getElementById('galleryFileInput');
    var btnTakePhoto = document.getElementById('btnTakePhoto');
    var btnPickFile = document.getElementById('btnPickFile');
    var countBadge = document.getElementById('attCountBadge');
    var clientAlert = document.getElementById('attClientAlert');
    var queuedListEl = document.getElementById('queuedAttachmentList');
    var existingDeleteCbs = document.querySelectorAll('.js-existing-delete-cb');

    var MAX_ATT = 3;
    var MAX_BYTES = 5 * 1024 * 1024;
    var ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'];
    var queuedFiles = [];
    var previewUrls = [];

    function countKeptExisting() {
        var kept = 0;
        existingDeleteCbs.forEach(function (cb) {
            if (!cb.checked) {
                kept++;
            }
        });
        return kept;
    }

    function showAttAlert(msg) {
        if (!clientAlert) {
            return;
        }
        if (!msg) {
            clientAlert.textContent = '';
            clientAlert.classList.add('d-none');
            return;
        }
        clientAlert.textContent = msg;
        clientAlert.classList.remove('d-none');
    }

    function syncFileInputQueue() {
        if (!queueInput || typeof DataTransfer === 'undefined') {
            return;
        }
        var dt = new DataTransfer();
        queuedFiles.forEach(function (file) {
            dt.items.add(file);
        });
        queueInput.files = dt.files;
    }

    function formatBytes(bytes) {
        if (bytes >= 1048576) {
            return (bytes / 1048576).toFixed(1) + ' MB';
        }
        return Math.max(1, Math.ceil(bytes / 1024)) + ' KB';
    }

    function renderAttachmentQueue() {
        previewUrls.forEach(function (u) {
            URL.revokeObjectURL(u);
        });
        previewUrls = [];

        var total = countKeptExisting() + queuedFiles.length;
        if (countBadge) {
            countBadge.textContent = total + ' / ' + MAX_ATT;
            countBadge.classList.toggle('is-invalid', total < 1 || total > MAX_ATT);
        }

        if (btnTakePhoto) {
            btnTakePhoto.disabled = total >= MAX_ATT;
        }
        if (btnPickFile) {
            btnPickFile.disabled = total >= MAX_ATT;
        }

        if (!queuedListEl) {
            return;
        }

        queuedListEl.innerHTML = '';
        if (queuedFiles.length === 0) {
            queuedListEl.classList.add('d-none');
            return;
        }

        queuedListEl.classList.remove('d-none');
        queuedFiles.forEach(function (file, idx) {
            var card = document.createElement('div');
            card.className = 'pwa-att-item is-new';

            if (file.type && file.type.indexOf('image/') === 0) {
                var objUrl = URL.createObjectURL(file);
                previewUrls.push(objUrl);
                var img = document.createElement('img');
                img.src = objUrl;
                img.alt = file.name || 'Foto baru';
                img.className = 'pwa-att-thumb';
                card.appendChild(img);
            } else {
                var badge = document.createElement('div');
                badge.className = 'pwa-att-file-badge';
                badge.textContent = 'PDF';
                card.appendChild(badge);
            }

            var meta = document.createElement('div');
            meta.className = 'pwa-att-meta';
            var nameSpan = document.createElement('span');
            nameSpan.className = 'pwa-att-name';
            nameSpan.textContent = file.name || 'Lampiran';
            var sizeSpan = document.createElement('span');
            sizeSpan.className = 'pwa-muted';
            sizeSpan.textContent = formatBytes(file.size || 0);
            meta.appendChild(nameSpan);
            meta.appendChild(sizeSpan);
            card.appendChild(meta);

            var rmBtn = document.createElement('button');
            rmBtn.type = 'button';
            rmBtn.className = 'btn btn-outline-danger pwa-btn-danger-contrast pwa-att-remove';
            rmBtn.textContent = 'Hapus';
            rmBtn.addEventListener('click', function () {
                queuedFiles.splice(idx, 1);
                syncFileInputQueue();
                showAttAlert('');
                renderAttachmentQueue();
            });
            card.appendChild(rmBtn);

            queuedListEl.appendChild(card);
        });
    }

    function addCandidateFiles(fileList) {
        if (!fileList || fileList.length === 0) {
            return;
        }

        var errors = [];
        Array.from(fileList).forEach(function (file) {
            var currentTotal = countKeptExisting() + queuedFiles.length;
            if (currentTotal >= MAX_ATT) {
                errors.push('Maksimal ' + MAX_ATT + ' lampiran per mesin.');
                return;
            }

            if (file.size > MAX_BYTES) {
                errors.push((file.name || 'File') + ' melebihi batas 5 MB.');
                return;
            }

            var mime = (file.type || '').toLowerCase();
            var extOk = /\.(jpe?g|png|webp|gif|pdf)$/i.test(file.name || '');
            if ((mime !== '' && ALLOWED_MIMES.indexOf(mime) === -1) || (mime === '' && !extOk)) {
                errors.push((file.name || 'File') + ': hanya mendukung JPG, PNG, WEBP, GIF, atau PDF.');
                return;
            }

            queuedFiles.push(file);
        });

        syncFileInputQueue();
        renderAttachmentQueue();
        showAttAlert(errors.length > 0 ? errors[0] : '');
    }

    if (btnTakePhoto && cameraInput) {
        btnTakePhoto.addEventListener('click', function () {
            cameraInput.value = '';
            cameraInput.click();
        });
        cameraInput.addEventListener('change', function () {
            addCandidateFiles(cameraInput.files);
            cameraInput.value = '';
        });
    }

    if (btnPickFile && galleryInput) {
        btnPickFile.addEventListener('click', function () {
            galleryInput.value = '';
            galleryInput.click();
        });
        galleryInput.addEventListener('change', function () {
            addCandidateFiles(galleryInput.files);
            galleryInput.value = '';
        });
    }

    existingDeleteCbs.forEach(function (cb) {
        cb.addEventListener('change', function () {
            var item = cb.closest('[data-existing-item]');
            var labelSpan = cb.parentElement ? cb.parentElement.querySelector('span') : null;
            if (item) {
                item.classList.toggle('is-marked-delete', cb.checked);
            }
            if (labelSpan) {
                labelSpan.textContent = cb.checked ? 'Dihapus' : 'Hapus';
            }
            showAttAlert('');
            renderAttachmentQueue();
        });
    });

    if (formEl) {
        formEl.addEventListener('submit', function (ev) {
            var total = countKeptExisting() + queuedFiles.length;
            if (total < 1) {
                ev.preventDefault();
                showAttAlert('Minimal 1 foto atau file lampiran wajib diunggah sebelum menyimpan.');
                if (btnTakePhoto && !btnTakePhoto.disabled) {
                    btnTakePhoto.focus();
                }
                return;
            }
            if (total > MAX_ATT) {
                ev.preventDefault();
                showAttAlert('Maksimal ' + MAX_ATT + ' lampiran per mesin.');
            }
        });
    }

    syncStatusUi();
    renderAttachmentQueue();
})();
</script>
<?= $this->endSection() ?>
