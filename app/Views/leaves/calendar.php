<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/cuti-admin.css') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="cuti-admin">
    <a href="<?= site_url('leaves') ?>" class="cuti-back-link">&larr; Kembali ke daftar cuti</a>

    <div class="cuti-page-head">
        <div>
            <h1 class="cuti-page-title">Kalender Cuti</h1>
            <p class="cuti-page-sub">Ringkasan per tim: cuti/izin/sakit (aplikasi &amp; HRIS), libur rutin, libur nasional, dan yang hadir.</p>
        </div>
        <form method="get" id="teamFilter" class="d-flex align-items-center gap-2">
            <input type="hidden" name="date" id="filterDate" value="">
            <label for="teamSelect" class="cuti-form-label mb-0">Tim</label>
            <select name="team_id" id="teamSelect" class="form-select form-select-sm w-auto">
                <option value="">Semua tim</option>
                <?php foreach ($teams as $team) : ?>
                    <option value="<?= (int) $team['id'] ?>" <?= (string) $selectedTeamId === (string) $team['id'] ? 'selected' : '' ?>><?= esc($team['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <div class="cuti-card">
        <div class="cuti-card-body">
            <div id="leaveCalendar"></div>
        </div>
    </div>

    <p class="mb-3" style="font-size: 0.78rem; color: var(--cuti-muted);">
        Merah menandakan melebihi batas cuti tim atau seluruh anggota off. Klik tanggal untuk melihat rincian nama.
    </p>

    <div class="cuti-card">
        <div class="cuti-card-body" id="dayDetail"></div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/calendar/fullcalendar/index.global.min.js') ?>"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const DATA = <?= json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const LEAVE_URL = <?= json_encode(site_url('leaves')) ?>;
        const INITIAL_DATE = <?= json_encode($initialDate) ?>;

        const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        const HOLIDAYS = DATA.holidays || {};
        let selectedDate = INITIAL_DATE || todayStr();

        const empById = {};
        DATA.employees.forEach(function(e) {
            empById[e.id] = e;
        });

        const typeById = {};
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

        function todayStr() {
            const d = new Date();
            return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
        }

        function labelDate(ds) {
            const p = ds.split('-').map(Number);
            const dt = new Date(p[0], p[1] - 1, p[2]);
            return HARI[dt.getDay()] + ', ' + p[2] + ' ' + BULAN[p[1] - 1] + ' ' + p[0];
        }

        function summarize(ds) {
            const dow = new Date(ds + 'T00:00:00').getDay();
            const isHoliday = Boolean(HOLIDAYS[ds]);
            const countedApproved = {};
            const out = {};

            DATA.teams.forEach(function(t) {
                out[t.id] = {
                    team: t,
                    isHoliday: isHoliday,
                    total: 0,
                    libur: [],
                    leave: {},
                    pending: []
                };
            });

            DATA.employees.forEach(function(e) {
                const row = out[e.team_id];
                if (!row) return;
                row.total++;
                if (e.off === dow) row.libur.push(e);
            });

            DATA.leaves.forEach(function(l) {
                if (ds < l.start || ds > l.end) return;

                const e = empById[l.emp];
                if (!e) return;

                const row = out[e.team_id];
                if (!row) return;

                if (isHoliday || e.off === dow) return;

                const item = {
                    id: l.id,
                    name: e.name,
                    type: l.type,
                    source: l.source || 'app',
                    letter_type: l.letter_type || ''
                };

                if (l.status === 'approved') {
                    if (countedApproved[e.id]) return;
                    countedApproved[e.id] = true;
                    (row.leave[l.type] = row.leave[l.type] || []).push(item);
                } else {
                    row.pending.push(item);
                }
            });

            return DATA.teams.map(function(t) {
                const r = out[t.id];
                r.leaveCount = Object.keys(r.leave).reduce(function(sum, k) {
                    return sum + r.leave[k].length;
                }, 0);
                r.expected = isHoliday ? 0 : Math.max(0, r.total - r.libur.length);
                r.hadir = isHoliday ? 0 : Math.max(0, r.expected - r.leaveCount);
                return r;
            }).filter(function(r) {
                return r.total > 0;
            });
        }

        function cellHtml(ds, rows) {
            let prefix = '';
            if (HOLIDAYS[ds]) {
                prefix = '<span class="cal-holiday-pill">' + esc(HOLIDAYS[ds]) + '</span>';
            }

            const lines = rows.map(function(r) {
                const parts = [];

                DATA.types.forEach(function(t) {
                    const n = (r.leave[t.id] || []).length;
                    if (n) parts.push(n + ' ' + t.name.toLowerCase());
                });

                if (r.libur.length) parts.push(r.libur.length + ' libur');
                parts.push(r.hadir + ' hadir');

                const max = r.team.max;
                const warn = !r.isHoliday && ((max !== null && r.leaveCount > max) || (r.expected > 0 && r.hadir <= 0));

                return '<div class="cal-line' + (warn ? ' warn' : '') + '" style="border-left-color:' + esc(r.team.color) + '">' +
                    esc(r.team.name) + ' (' + esc(parts.join(', ')) + ')</div>';
            }).join('');

            return prefix + lines;
        }

        function formatLeavePerson(item) {
            if (item.source === 'hris' || !item.id) {
                const tag = item.letter_type ? ' (HRIS: ' + esc(item.letter_type) + ')' : ' (HRIS)';
                return esc(item.name) + '<span style="color: var(--cuti-muted);">' + tag + '</span>';
            }
            return '<a href="' + LEAVE_URL + '/' + item.id + '">' + esc(item.name) + '</a>';
        }

        function highlightSelected(ds) {
            document.querySelectorAll('#leaveCalendar .fc-daygrid-day.cal-selected').forEach(function(el) {
                el.classList.remove('cal-selected');
            });
            const target = document.querySelector('#leaveCalendar .fc-daygrid-day[data-date="' + ds + '"]');
            if (target) target.classList.add('cal-selected');
        }

        function showDay(ds) {
            selectedDate = ds;
            highlightSelected(ds);

            const rows = summarize(ds);
            let html = '<h2 class="cuti-card-title mb-2">' + esc(labelDate(ds)) + '</h2>';

            if (HOLIDAYS[ds]) {
                html += '<div class="cuti-notice is-pending mb-3"><span>Libur nasional: <strong>' + esc(HOLIDAYS[ds]) + '</strong></span></div>';
            }

            if (!rows.length) {
                html += '<p class="mb-0" style="font-size: 0.84rem; color: var(--cuti-muted);">Belum ada data karyawan bertim untuk filter ini. Tambahkan atau atur tim melalui Konfigurasi Sistem &rarr; Karyawan.</p>';
            }

            rows.forEach(function(r) {
                html += '<div class="mb-3 pb-2" style="border-bottom: 1px dashed var(--cuti-line);">' +
                    '<div class="cuti-team-bar">' +
                    '<strong style="font-size: 0.84rem;">' + esc(r.team.name) + '</strong>' +
                    '<span style="font-size: 0.76rem; color: var(--cuti-muted);">' + r.total + ' anggota &middot; jadwal masuk ' + r.expected + ' &middot; hadir ' + r.hadir + '</span>' +
                    '</div>';

                if (r.libur.length) {
                    html += '<p class="mb-1" style="font-size: 0.78rem;"><strong>Libur rutin:</strong> ' + r.libur.map(function(e) {
                        return esc(e.name);
                    }).join(', ') + '</p>';
                }

                DATA.types.forEach(function(t) {
                    const arr = r.leave[t.id] || [];
                    if (!arr.length) return;

                    html += '<p class="mb-1" style="font-size: 0.78rem;"><span class="cuti-type-pill me-1"><span class="cuti-type-dot" style="background-color:' + esc(t.color) + '"></span>' + esc(t.name) + '</span> ' +
                        arr.map(formatLeavePerson).join(', ') +
                        '</p>';
                });

                if (r.pending.length) {
                    html += '<p class="mb-0" style="font-size: 0.78rem; color: var(--cuti-muted);"><strong>Menunggu persetujuan:</strong> ' +
                        r.pending.map(function(i) {
                            const t = typeById[i.type];
                            return '<a href="' + LEAVE_URL + '/' + i.id + '">' + esc(i.name) + '</a>' + (t ? ' (' + esc(t.name) + ')' : '');
                        }).join(', ') +
                        '</p>';
                }

                html += '</div>';
            });

            document.getElementById('dayDetail').innerHTML = html;
        }

        const calendar = new FullCalendar.Calendar(document.getElementById('leaveCalendar'), {
            initialView: 'dayGridMonth',
            initialDate: INITIAL_DATE || undefined,
            firstDay: 1,
            height: 'auto',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,dayGridWeek'
            },
            dayCellDidMount: function(arg) {
                const ds = arg.el.getAttribute('data-date');
                if (!ds) return;

                if (ds === selectedDate) {
                    arg.el.classList.add('cal-selected');
                }

                const frame = arg.el.querySelector('.fc-daygrid-day-frame');
                if (!frame) return;

                const box = document.createElement('div');
                box.className = 'cal-summary';
                box.innerHTML = cellHtml(ds, summarize(ds));

                const eventsEl = frame.querySelector('.fc-daygrid-day-events');
                frame.insertBefore(box, eventsEl);
            },
            dateClick: function(info) {
                showDay(info.dateStr);
                document.getElementById('dayDetail').scrollIntoView({
                    behavior: 'smooth',
                    block: 'nearest'
                });
            },
        });

        calendar.render();
        showDay(selectedDate);

        document.getElementById('teamSelect').addEventListener('change', function() {
            const d = calendar.getDate();
            const ym = d.getFullYear() + '-' + pad(d.getMonth() + 1);
            document.getElementById('filterDate').value = selectedDate.startsWith(ym) ? selectedDate : (ym + '-01');
            document.getElementById('teamFilter').submit();
        });
    });
</script>
<?= $this->endSection() ?>