<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<style>
    .fc .fc-toolbar-title {
        font-size: 1.1rem;
        font-weight: 700;
        color: #344767;
    }

    .fc .fc-button-primary {
        background-color: #5e72e4;
        border-color: #5e72e4;
    }

    .fc .fc-button-primary:hover {
        background-color: #4c5fd7;
        border-color: #4c5fd7;
    }

    .fc-daygrid-day {
        cursor: pointer;
    }

    .fc-daygrid-day.fc-day-today {
        background-color: rgba(94, 114, 228, .08);
    }

    .cal-summary {
        padding: 0 3px 3px;
    }

    .cal-line {
        font-size: .62rem;
        line-height: 1.25;
        margin-top: 2px;
        padding-left: 4px;
        border-left: 3px solid #8392AB;
        color: #344767;
    }

    .cal-line.warn {
        color: #F5365C;
        font-weight: 700;
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap" style="gap: .5rem;">
    <div>
        <a href="<?= site_url('leaves') ?>" class="text-sm text-secondary">&larr; Kembali ke daftar</a>
        <h6 class="mb-0">Kalender Cuti</h6>
    </div>
    <form method="get" id="teamFilter" class="d-flex align-items-center" style="gap: .5rem;">
        <input type="hidden" name="date" id="filterDate" value="">
        <label class="text-sm mb-0">Tim</label>
        <select name="team_id" id="teamSelect" class="form-control w-auto">
            <option value="">-- Semua Tim --</option>
            <?php foreach ($teams as $team) : ?>
                <option value="<?= $team['id'] ?>" <?= $selectedTeamId == $team['id'] ? 'selected' : '' ?>><?= esc($team['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<div class="card mb-2">
    <div class="card-body">
        <div id="leaveCalendar"></div>
    </div>
</div>
<p class="text-xs text-secondary mb-3">
    Angka per tim: cuti/sakit yang sudah disetujui, libur rutin, dan yang hadir. Merah = melebihi batas cuti tim,
    atau tidak ada yang masuk. Klik tanggal buat lihat nama-namanya. Pilih tim di kanan atas kalau mau tampilan lebih ringkas.
</p>

<div class="card">
    <div class="card-body" id="dayDetail"></div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/6.1.19/index.global.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const DATA = <?= json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const LEAVE_URL = <?= json_encode(site_url('leaves')) ?>;
        const INITIAL_DATE = <?= json_encode($initialDate) ?>;

        const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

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

        // hitung kondisi tiap tim di 1 tanggal
        function summarize(ds) {
            const dow = new Date(ds + 'T00:00:00').getDay();
            const out = {};

            DATA.teams.forEach(function(t) {
                out[t.id] = {
                    team: t,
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

                if (e.off === dow) return; // jatuh di hari libur rutin: dihitung libur, bukan cuti

                const item = {
                    id: l.id,
                    name: e.name,
                    type: l.type
                };

                if (l.status === 'approved') {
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
                r.expected = r.total - r.libur.length;
                r.hadir = r.expected - r.leaveCount;
                return r;
            }).filter(function(r) {
                return r.total > 0;
            });
        }

        // isi sel tanggal di kalender: "IE (1 cuti, 1 libur, 1 sakit, 10 hadir)"
        function cellHtml(rows) {
            return rows.map(function(r) {
                const parts = [];

                DATA.types.forEach(function(t) {
                    const n = (r.leave[t.id] || []).length;
                    if (n) parts.push(n + ' ' + t.name.toLowerCase());
                });

                if (r.libur.length) parts.push(r.libur.length + ' libur');
                parts.push(r.hadir + ' hadir');

                const max = r.team.max;
                const warn = (max !== null && r.leaveCount > max) || (r.expected > 0 && r.hadir <= 0);

                return '<div class="cal-line' + (warn ? ' warn' : '') + '" style="border-left-color:' + esc(r.team.color) + '">' +
                    esc(r.team.name) + ' (' + esc(parts.join(', ')) + ')</div>';
            }).join('');
        }

        // panel detail di bawah kalender
        function showDay(ds) {
            const rows = summarize(ds);
            let html = '<h6 class="mb-3">' + esc(labelDate(ds)) + '</h6>';

            if (!rows.length) {
                html += '<p class="text-sm text-secondary mb-0">Belum ada data karyawan. Isi dulu di Konfigurasi Sistem &rarr; Karyawan.</p>';
            }

            rows.forEach(function(r) {
                html += '<div class="mb-3">' +
                    '<p class="text-xs text-uppercase font-weight-bold mb-1">' + esc(r.team.name) +
                    ' <span class="text-secondary">&middot; ' + r.total + ' anggota &middot; jadwal masuk ' + r.expected +
                    ' &middot; hadir ' + r.hadir + '</span></p>';

                if (r.libur.length) {
                    html += '<p class="text-xs mb-1"><b>Libur:</b> ' + r.libur.map(function(e) {
                        return esc(e.name);
                    }).join(', ') + '</p>';
                }

                DATA.types.forEach(function(t) {
                    const arr = r.leave[t.id] || [];
                    if (!arr.length) return;

                    html += '<p class="text-xs mb-1"><span class="badge me-1" style="background-color:' + esc(t.color) + '">' + esc(t.name) + '</span>' +
                        arr.map(function(i) {
                            return '<a href="' + LEAVE_URL + '/' + i.id + '">' + esc(i.name) + '</a>';
                        }).join(', ') +
                        '</p>';
                });

                if (r.pending.length) {
                    html += '<p class="text-xs mb-1 text-secondary"><b>Menunggu persetujuan:</b> ' +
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

                const frame = arg.el.querySelector('.fc-daygrid-day-frame');
                if (!frame) return;

                const box = document.createElement('div');
                box.className = 'cal-summary';
                box.innerHTML = cellHtml(summarize(ds));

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
        showDay(todayStr());

        // ganti tim: reload, tapi tetap di bulan yang lagi dibuka
        document.getElementById('teamSelect').addEventListener('change', function() {
            const d = calendar.getDate();
            document.getElementById('filterDate').value = d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-01';
            document.getElementById('teamFilter').submit();
        });
    });
</script>
<?= $this->endSection() ?>