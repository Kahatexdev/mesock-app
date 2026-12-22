<?= $this->extend('pwa/layout') ?>

<?= $this->section('content') ?>

<?php
$days      = [0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];
$offDay    = $employee['weekly_off_day'] !== null ? ($days[(int) $employee['weekly_off_day']] ?? '-') : 'Belum diatur';
$remaining = (int) $quota['remaining'];
$isCritical = $remaining <= 1;
?>

<div class="pwa-identity">
    <h1><?= esc($employee['name']) ?></h1>
    <p><?= esc($employee['team_name'] ?? 'Tanpa tim') ?> &middot; NIK <?= esc($employee['nik'] ?? '-') ?> &middot; Libur <?= esc($offDay) ?></p>
</div>

<div class="pwa-ticket <?= $isCritical ? 'is-critical' : '' ?>">
    <div class="pwa-ticket-head">
        <p class="pwa-ticket-label">
            Sisa cuti (<?= esc(leave_date_range_id($quota['period_start'] ?? ($quota['year'] . '-01-01'), $quota['period_end'] ?? ($quota['year'] . '-12-31'))) ?>)
        </p>
        <div class="pwa-ticket-value">
            <span class="pwa-ticket-number"><?= $remaining ?></span>
            <span class="pwa-ticket-unit">hari</span>
        </div>
    </div>

    <?php if ($isCritical) : ?>
        <p class="pwa-ticket-warning">
            <?php if (! empty($quota['is_expired'])) : ?>
                Masa berlaku kuota (8 bulan) berakhir.
            <?php else : ?>
                <?= $remaining === 0 ? 'Kuota periode ini habis.' : 'Kuota tinggal 1 hari.' ?>
            <?php endif; ?>
            <?= ! empty($quota['reset_date']) ? 'Reset pada ' . esc(leave_date_id($quota['reset_date'])) . '.' : 'Hubungi HRD bila perlu penyesuaian.' ?>
        </p>
    <?php endif; ?>

    <div class="pwa-ticket-cut" aria-hidden="true"></div>

    <div class="pwa-ticket-meta">
        <div>
            <span class="label">Terpakai</span>
            <span class="value"><?= (int) $quota['used'] ?> hari</span>
        </div>
        <div>
            <span class="label">Menunggu</span>
            <span class="value"><?= (int) $quota['pending'] ?> hari</span>
        </div>
        <div>
            <span class="label">Reset</span>
            <span class="value"><?= ! empty($quota['reset_date']) ? esc(leave_date_id($quota['reset_date'])) : ((int) $quota['total'] . ' hr') ?></span>
        </div>
    </div>
</div>

<a class="pwa-cta" href="<?= site_url('cuti/ajukan') ?>">Ajukan cuti</a>
<?php if (! empty($teamCalendar)) : ?>
    <div class="pwa-section-title">Kalender Tim <?= esc($teamCalendar['team']) ?></div>

    <div class="pwa-card tc-card">
        <div class="tc-head">
            <button type="button" id="tcPrev" class="tc-nav" aria-label="Bulan sebelumnya">&lsaquo;</button>
            <strong id="tcTitle"></strong>
            <button type="button" id="tcNext" class="tc-nav" aria-label="Bulan berikutnya">&rsaquo;</button>
        </div>
        <div class="tc-grid tc-dow">
            <div>Sen</div>
            <div>Sel</div>
            <div>Rab</div>
            <div>Kam</div>
            <div>Jum</div>
            <div>Sab</div>
            <div>Min</div>
        </div>
        <div class="tc-grid" id="tcGrid"></div>
        <div id="tcDetail" class="tc-detail"></div>
        <div id="tcLegend" class="tc-legend"></div>
    </div>
<?php else : ?>
    <div class="pwa-empty">Kalender tim belum bisa ditampilkan. Akunmu mungkin belum punya tim, hubungi admin.</div>
<?php endif; ?>
<a class="pwa-quick-module" href="<?= site_url('audit-mc') ?>">
    <span class="pwa-quick-module-main">
        <strong>Audit Checklist MC</strong>
        <span>Catat pengecekan mesin knitting &amp; unduh Excel</span>
    </span>
    <span class="pwa-quick-module-arrow" aria-hidden="true">&rarr;</span>
</a>

<div class="pwa-section-title">
    Riwayat terakhir
    <a href="<?= site_url('cuti/riwayat') ?>">Lihat semua</a>
</div>

<?php if (empty($recent)) : ?>
    <div class="pwa-empty">Belum ada pengajuan. Ketuk "Ajukan cuti" untuk membuat pengajuan pertama.</div>
<?php else : ?>
    <div class="pwa-ledger">
        <?php foreach ($recent as $leave) : ?>
            <a class="pwa-ledger-row" href="<?= site_url('cuti/riwayat/' . $leave['id']) ?>">
                <span class="pwa-date-block">
                    <span class="pwa-date-day"><?= date('d', strtotime($leave['start_date'])) ?></span>
                    <span class="pwa-date-month"><?= leave_month_short($leave['start_date']) ?></span>
                </span>
                <span class="pwa-list-main">
                    <span class="pwa-list-title"><?= esc($leave['type_name'] ?? 'Cuti') ?></span>
                    <span class="pwa-list-meta">
                        <?= esc(leave_date_range_id($leave['start_date'], $leave['end_date'])) ?>
                        &middot; <?= (int) ($leave['effective_days'] ?? leave_days($leave['start_date'], $leave['end_date'])) ?> hari efektif
                    </span>
                </span>
                <span class="pwa-list-side"><?= leave_status_badge($leave['status']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>
<?php if (! empty($teamCalendar)) : ?>
    <?= $this->section('styles') ?>
    <style>
        .tc-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
        }

        .tc-nav {
            width: 36px;
            height: 36px;
            border: 1px solid var(--pwa-line, #e5e7eb);
            background: #fff;
            border-radius: 8px;
            font-size: 22px;
            line-height: 1;
            color: var(--pwa-ink, #14213D);
        }

        .tc-nav:disabled {
            opacity: .35;
        }

        .tc-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 3px;
        }

        .tc-dow div {
            text-align: center;
            font-size: 10px;
            font-weight: 700;
            color: #8392AB;
            text-transform: uppercase;
            padding: 2px 0;
        }

        .tc-cell {
            aspect-ratio: 1 / 1.05;
            border: 1px solid transparent;
            border-radius: 8px;
            background: #f4f6f8;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            color: #344767;
            padding: 0;
        }

        .tc-cell.is-today {
            border-color: #344767;
        }

        .tc-cell.is-holiday .tc-num {
            color: #F5365C;
        }

        .tc-cell.is-selected {
            background: #14213D;
            color: #fff;
        }

        .tc-badge {
            margin-top: 2px;
            min-width: 18px;
            height: 16px;
            padding: 0 5px;
            border-radius: 8px;
            background: #5E72E4;
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .tc-badge.full {
            background: #F5365C;
        }

        .tc-dot {
            margin-top: 4px;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #adb5bd;
            display: inline-block;
        }

        .tc-detail {
            margin-top: 12px;
            border-top: 1px dashed var(--pwa-line, #e5e7eb);
            padding-top: 10px;
            font-size: 12px;
            color: #344767;
        }

        .tc-dtitle {
            font-weight: 700;
            font-size: 13px;
            margin: 0 0 4px;
        }

        .tc-note {
            margin: 0 0 6px;
        }

        .tc-warn {
            color: #F5365C;
            font-weight: 700;
        }

        .tc-pill {
            display: inline-block;
            font-size: 10px;
            font-weight: 700;
            color: #fff;
            padding: 1px 8px;
            border-radius: 10px;
            margin-right: 4px;
        }

        .tc-legend {
            margin-top: 10px;
            font-size: 10.5px;
            color: #8392AB;
            display: flex;
            flex-wrap: wrap;
            gap: 4px 12px;
        }

        .tc-legend i {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            margin-right: 4px;
            vertical-align: baseline;
        }
    </style>
    <?= $this->endSection() ?>

    <?= $this->section('scripts') ?>
    <script>
        (function() {
            var DATA = <?= json_encode($teamCalendar['payload'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            var ME = <?= (int) $teamCalendar['meId'] ?>;
            var MIN = <?= json_encode($teamCalendar['min']) ?>;
            var MAX = <?= json_encode($teamCalendar['max']) ?>;

            var BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            var HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

            var team = DATA.teams[0] || {
                max: null
            };
            var MAXLEAVE = (team.max !== null && team.max > 0) ? team.max : null;
            var HOL = DATA.holidays || {};

            var empById = {},
                typeById = {};
            DATA.employees.forEach(function(e) {
                empById[e.id] = e;
            });
            DATA.types.forEach(function(t) {
                typeById[t.id] = t;
            });

            function esc(s) {
                return String(s).replace(/[&<>"']/g, function(c) {
                    return {
                        '&': '&amp;',
                        '<': '&lt;',
                        '>': '&gt;',
                        '"': '&quot;',
                        "'": '&#39;'
                    } [c];
                });
            }

            function pad(n) {
                return String(n).padStart(2, '0');
            }

            function ymd(y, m, d) {
                return y + '-' + pad(m + 1) + '-' + pad(d);
            }

            function idx(s) {
                var a = s.split('-');
                return (+a[0]) * 12 + (+a[1] - 1);
            }

            function nm(e) {
                return esc(e.name) + (e.id === ME ? ' <b>(kamu)</b>' : '');
            }

            function summarize(ds) {
                var dow = new Date(ds + 'T00:00:00').getDay();
                var holiday = HOL[ds] || null;
                var libur = DATA.employees.filter(function(e) {
                    return e.off === dow;
                });
                var leave = {},
                    pending = [],
                    seen = {};

                if (!holiday) {
                    // disetujui dulu, baru yang menunggu
                    ['approved', 'pending'].forEach(function(status) {
                        DATA.leaves.forEach(function(l) {
                            if (l.status !== status || ds < l.start || ds > l.end) return;
                            var e = empById[l.emp];
                            if (!e || e.off === dow || seen[e.id]) return; // hari libur rutin dihitung libur, bukan cuti
                            seen[e.id] = 1;
                            if (status === 'approved')(leave[l.type] = leave[l.type] || []).push(e);
                            else pending.push({
                                e: e,
                                type: l.type
                            });
                        });
                    });
                }

                var leaveCount = Object.keys(leave).reduce(function(n, k) {
                    return n + leave[k].length;
                }, 0);
                var expected = holiday ? 0 : DATA.employees.length - libur.length;
                var hadir = holiday ? 0 : expected - leaveCount;
                var full = !holiday && ((MAXLEAVE !== null && leaveCount >= MAXLEAVE) || (expected > 0 && hadir <= 0));

                return {
                    holiday: holiday,
                    libur: libur,
                    leave: leave,
                    pending: pending,
                    leaveCount: leaveCount,
                    expected: expected,
                    hadir: hadir,
                    full: full
                };
            }

            var now = new Date();
            var year = now.getFullYear(),
                month = now.getMonth();
            var selected = ymd(year, month, now.getDate());

            var elGrid = document.getElementById('tcGrid'),
                elTitle = document.getElementById('tcTitle'),
                elPrev = document.getElementById('tcPrev'),
                elNext = document.getElementById('tcNext'),
                elDetail = document.getElementById('tcDetail');

            function renderGrid() {
                var lead = (new Date(year, month, 1).getDay() + 6) % 7; // minggu mulai Senin
                var days = new Date(year, month + 1, 0).getDate();
                var today = ymd(now.getFullYear(), now.getMonth(), now.getDate());
                var html = '';

                for (var i = 0; i < lead; i++) html += '<div></div>';

                for (var d = 1; d <= days; d++) {
                    var ds = ymd(year, month, d),
                        s = summarize(ds);
                    var cls = 'tc-cell' + (ds === today ? ' is-today' : '') + (s.holiday ? ' is-holiday' : '') + (ds === selected ? ' is-selected' : '');
                    var mark = s.leaveCount ?
                        '<span class="tc-badge' + (s.full ? ' full' : '') + '">' + s.leaveCount + '</span>' :
                        (s.pending.length ? '<span class="tc-dot"></span>' : '');

                    html += '<button type="button" class="' + cls + '" data-d="' + ds + '"><span class="tc-num">' + d + '</span>' + mark + '</button>';
                }

                elGrid.innerHTML = html;
                elTitle.textContent = BULAN[month] + ' ' + year;

                var cur = year * 12 + month;
                elPrev.disabled = cur <= idx(MIN);
                elNext.disabled = cur >= idx(MAX);
            }

            function showDay(ds) {
                var s = summarize(ds),
                    p = ds.split('-').map(Number),
                    dt = new Date(p[0], p[1] - 1, p[2]);
                var h = '<p class="tc-dtitle">' + HARI[dt.getDay()] + ', ' + p[2] + ' ' + BULAN[p[1] - 1] + ' ' + p[0] + '</p>';

                if (s.holiday) {
                    h += '<p class="tc-note">Libur nasional: <b>' + esc(s.holiday) + '</b></p>';
                } else {
                    h += '<p class="tc-note">Hadir <b>' + s.hadir + '</b> dari ' + s.expected + ' yang jadwal masuk' +
                        (s.libur.length ? ' (' + s.libur.length + ' libur rutin)' : '') + '</p>';

                    if (MAXLEAVE !== null) {
                        h += '<p class="tc-note' + (s.full ? ' tc-warn' : '') + '">Cuti/izin ' + s.leaveCount + ' dari batas ' + MAXLEAVE + ' orang' +
                            (s.full ? ' &mdash; sudah penuh, rawan bentrok' : '') + '</p>';
                    }

                    DATA.types.forEach(function(t) {
                        var arr = s.leave[t.id] || [];
                        if (!arr.length) return;
                        h += '<p class="tc-note"><span class="tc-pill" style="background:' + esc(t.color) + '">' + esc(t.name) + '</span>' + arr.map(nm).join(', ') + '</p>';
                    });

                    if (s.pending.length) {
                        h += '<p class="tc-note" style="color:#8392AB"><b>Menunggu persetujuan:</b> ' + s.pending.map(function(i) {
                            var t = typeById[i.type];
                            return nm(i.e) + (t ? ' (' + esc(t.name) + ')' : '');
                        }).join(', ') + '</p>';
                    }

                    if (s.libur.length) {
                        h += '<p class="tc-note"><b>Libur rutin:</b> ' + s.libur.map(nm).join(', ') + '</p>';
                    }

                    if (!s.leaveCount && !s.pending.length) {
                        h += '<p class="tc-note">Tidak ada yang cuti atau izin.</p>';
                    }
                }

                elDetail.innerHTML = h;
            }

            // legend
            var lg = DATA.types.map(function(t) {
                return '<span><i style="background:' + esc(t.color) + '"></i>' + esc(t.name) + '</span>';
            });
            lg.push('<span><i style="background:#adb5bd"></i>Menunggu persetujuan</span>');
            if (MAXLEAVE !== null) lg.push('<span><i style="background:#F5365C"></i>Kuota cuti penuh</span>');
            document.getElementById('tcLegend').innerHTML = lg.join('');

            elGrid.addEventListener('click', function(ev) {
                var btn = ev.target.closest('button[data-d]');
                if (!btn) return;
                selected = btn.getAttribute('data-d');
                showDay(selected);
                renderGrid();
            });

            elPrev.addEventListener('click', function() {
                month--;
                if (month < 0) {
                    month = 11;
                    year--;
                }
                renderGrid();
            });
            elNext.addEventListener('click', function() {
                month++;
                if (month > 11) {
                    month = 0;
                    year++;
                }
                renderGrid();
            });

            renderGrid();
            showDay(selected);
        })();
    </script>
    <?= $this->endSection() ?>
<?php endif; ?>