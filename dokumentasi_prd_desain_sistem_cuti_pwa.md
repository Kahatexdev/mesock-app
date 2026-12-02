# Sistem Pengajuan Cuti Karyawan (PWA) — PRD & Desain Implementasi untuk `mesock-app`

> **Status:** Revisi siap implementasi. Menggantikan rancangan awal yang berdiri sendiri (React/Vite + Node/PHP proxy + JWT).
> **Status implementasi (2 Des 2026):** grup Shield `karyawan`/`staff`, UI `/users`, skema cuti, login NIK + tanggal lahir (HRS/lokal), kalkulasi kuota, portal PWA ("Kartu Absen"), pengajuan, lampiran privat, approval staff satu lapis, sentralisasi `LeaveWorkflow` di `/leaves` + portal, notifikasi in-app (`/cuti/notifikasi`), halaman kuota HRD (`/leaves/kuota`), serta perbaikan URL bersih/manifest/SW relatif/ikon PNG sudah diimplementasikan. Web Push, sinkronisasi HRS massal (`hrs:sync-employees`), ekspor CSV/PDF, dan approval dua lapis supervisor/HRD belum.
> **Tanggal:** 1 Desember 2026
> **Target aplikasi:** `mesock-app` (CodeIgniter 4, Shield, MySQL, Soft UI Dashboard)
> **Prinsip adaptasi:** memakai ulang fondasi yang sudah ada, menambah seminimal mungkin, dan tidak memaksakan teknologi baru yang tidak sesuai dengan proyek.

---

## 0. Ringkasan Adaptasi

Dokumen sebelumnya merancang aplikasi PWA terpisah dengan frontend React/Vite, backend Node/Express atau proxy PHP, database baru `db_cuti_pwa`, autentikasi JWT, dan tiga tabel utama baru. `mesock-app` sudah memiliki aplikasi CodeIgniter 4 yang berjalan, autentikasi Shield, database MySQL, modul cuti sederhana, master karyawan/tim, serta tema Soft UI Dashboard. Karena itu rancangan diubah menjadi **satu aplikasi CI4 server-rendered dengan lapisan PWA**, bukan aplikasi terpisah.

### 0.1 Tabel perubahan utama

| Aspek | Dokumen lama | Implementasi di `mesock-app` | Alasan |
| :--- | :--- | :--- | :--- |
| Frontend | React + Vite + Tailwind | View PHP CI4 + Bootstrap 5/Soft UI + vanilla JS; layout PWA terpisah | Proyek tidak punya build pipeline Node; menambah React/Vite akan menambah kompleksitas deploy |
| Backend | Node/Express atau proxy PHP terpisah | Controller, model, library di dalam CI4 | Satu runtime, satu deploy, satu session |
| Database | MariaDB baru `db_cuti_pwa` | MySQL yang sudah dipakai: `mesocks-app` | Data karyawan/tim/cuti sudah ada; hindari duplikasi sumber kebenaran |
| Tabel kuota | `tb_kuota_cuti` | `employee_leave_quotas` (baru), relasi ke `employees.id` | Mengikuti konvensi nama tabel/kolom proyek |
| Tabel pengajuan | `tb_pengajuan_cuti` | `leave_requests` yang sudah ada, ditambah kolom workflow | Modul cuti sudah berjalan; cukup diperluas |
| Autentikasi | NIK + tgl lahir → JWT | NIK + tgl lahir → validasi HRS → sesi Shield (cookie) | Aplikasi same-origin; JWT tidak diperlukan untuk web server-rendered |
| Role | Karyawan / Supervisor / Admin HRD | Shield group `karyawan`, `staff` (tahap ini) + `is_super_team()` yang sudah ada | Memakai otorisasi Shield dan filter `teamaccess`; pemisahan supervisor/HRD menyusul |
| Bagian/departemen | `nama_bagian` dari HRS | `teams.name` via `employees.team_id` | Tim sudah menjadi unit organisasi di proyek |
| Hari libur rutin | Kolom `libur` (string) | `employees.weekly_off_day` (0–6) | Kolom sudah ada dan dipakai kalender/jadwal libur |
| PWA | Workbox + build tooling | `manifest.webmanifest` + `public/sw.js` tulis tangan | Tanpa build step; strategi cache tetap terkontrol |
| Notifikasi | Push Notification sejak awal | Notifikasi in-app pada MVP; Web Push fase 2 | Push butuh VAPID, package tambahan, dan izin pengguna; bukan blocker MVP |
| Ekspor | CSV/Excel | CSV native + PDF via dompdf yang sudah terpasang; Excel fase 2 | `dompdf` sudah ada; Excel butuh `phpspreadsheet` |
| Warna | Navy `#1E3A8A` + teal `#0D9488` | Token Soft UI yang sudah dipakai aplikasi | Menjaga konsistensi visual dan menghindari re-theme besar |

### 0.2 Keputusan yang perlu disetujui sebelum implementasi

| No | Keputusan | Default yang diusulkan | Dampak jika berubah |
| :--- | :--- | :--- | :--- |
| D1 | Tanggal lahir sebagai faktor kredensial kedua | Diterima dengan rate limit, audit, dan pesan error generik | Jika ditolak, perlu OTP/email/SMS dan alur provisioning baru |
| D2 | Cuti sakit memotong kuota tahunan? | Tidak; `leave_types.deducts_quota = 0` untuk Sakit, Izin Khusus, Melahirkan | Jika ya, ubah seed dan aturan kuota |
| D3 | Lampiran wajib untuk cuti sakit? | Wajib jika hari efektif > 1; jenis lain opsional | Mengubah validasi dan UX form |
| D4 | Pengajuan lintas tahun | Dilarang; harus dipecah per tahun | Jika diizinkan, perlu alokasi hari per tahun dan skema kuota lebih rumit |
| D5 | Tim tanpa supervisor | Otomatis masuk antrean HRD | Jika tidak, pengajuan bisa menggantung |
| D6 | Web Push | Fase 2 | MVP hanya notifikasi in-app |
| D7 | Kuota default | 12 hari/tahun, dapat diubah HRD per karyawan | Sesuaikan dengan kebijakan HRD |
| D8 | Jam kerja/half-day | Tidak didukung pada MVP | Perlu kolom `start_time`/`end_time` dan kalkulasi baru |

### 0.3 Status implementasi

| Item | Status |
| :--- | :--- |
| Grup Shield `karyawan` dan `staff` (`app/Config/AuthGroups.php`) | Selesai |
| Pilihan peran pada halaman `/users` (`index` + `edit`) | Selesai |
| Skema: identitas HRS, libur nasional, kuota, kebijakan jenis cuti, kolom lampiran, log audit | Selesai |
| Login karyawan NIK + tanggal lahir (HRS dengan fallback lokal) | Selesai |
| Kalkulator hari efektif + kuota (potong hari libur rutin/nasional) | Selesai |
| Portal PWA: dashboard, ajukan, riwayat, detail, profil, lampiran privat, UI "Kartu Absen" | Selesai |
| Approval staff satu lapis (`/persetujuan/cuti`) & sentralisasi `LeaveWorkflow` di `/leaves` | Selesai |
| Notifikasi in-app (`leave_notifications`, `LeaveNotifier`, `/cuti/notifikasi`, badge) | Selesai |
| Kuota HRD (`/leaves/kuota`) (P1) | Selesai |
| Perbaikan URL bersih (`indexPage = ''`), manifest/SW relatif subdirektori, update SW, ikon PNG (`pwa:icons`) | Selesai |
| Web Push | Belum (target P2) |
| Approval dua lapis supervisor/HRD | Belum (target fase lanjutan) |

Catatan: tahap ini hanya mengelola dua peran di UI. Tugas supervisor/HRD pada bagian workflow di bawah adalah target fase lanjutan; pada tahap ini peran internal dipegang `staff`.

---

## 1. Baseline Proyek yang Diverifikasi

### 1.1 Stack dan konfigurasi

| Komponen | Fakta di proyek | Implikasi desain |
| :--- | :--- | :--- |
| Framework | CodeIgniter 4.7, PHP `^8.2` (`composer.json`) | Semua fitur baru ditulis sebagai controller/model/library CI4 |
| Autentikasi | Shield 1.4, authenticator default `session`; JWT dinonaktifkan (di-comment) | Ganti JWT dengan sesi Shield; jangan mengaktifkan JWT tanpa kebutuhan API |
| Login admin | Form `/login` memakai email + password; `Auth::$validFields = ['email']` | Login karyawan dibuat terpisah, tidak mengubah login admin |
| Registrasi | `Auth::$allowRegistration = true` | Sebaiknya dinonaktifkan agar tidak ada pendaftaran publik |
| Grup Shield | Default: `superadmin`, `admin`, `developer`, `user`, `beta`; sudah ditambah `karyawan`, `staff` | Grup `supervisor`/`hrd` menyusul pada fase approval |
| Otorisasi halaman | Filter `session`; filter kustom `teamaccess`; helper `is_super_team()` mengecek `teams.code === 'IE'` | Menu `/leaves` saat ini khusus tim IE |
| Database | MySQLi, database `mesocks-app`; migrasi di `app/Database/Migrations` | Tambah migrasi baru; jangan membuat database terpisah |
| Zona waktu | `appTimezone = 'UTC'` (`app/Config/App.php`) | **Harus diubah** ke `Asia/Jakarta` agar tanggal cuti benar |
| URL | `app.indexPage = 'index.php'`; `.env` `app.baseURL = 'http://172.23.36.126/mesock-app/public/'` | Untuk URL PWA bersih, set `app.indexPage = ''` dan pastikan rewrite |
| UI | Soft UI Dashboard (Bootstrap 5), Open Sans, Nucleo Icons, Font Awesome, jQuery 3.7.1, DataTables, Select2, SweetAlert2, FullCalendar | Layout PWA memakai subset aset; jangan memuat DataTables/FullCalendar di halaman PWA |
| PDF | `dompdf/dompdf ^3.1` | Ekspor PDF tersedia tanpa dependency baru |
| Sanitasi | `ezyang/htmlpurifier ^4.19` | Pakai untuk konten kaya; alasan cuti cukup `esc()` |
| Build frontend | Tidak ada `package.json`/build Node | PWA ditulis sebagai aset statis; tidak ada bundler |

### 1.2 Modul cuti yang sudah ada

| Bagian | Fakta |
| :--- | :--- |
| Route | Grup `/leaves` dengan filter `teamaccess`; meliputi index, calendar, create, store, detail, approve, reject, cancel, off-days (`app/Config/Routes.php`) |
| Controller | `App\Controllers\LeaveController` — pencatatan oleh admin, approval satu langkah |
| Model | `App\Models\LeaveRequestModel` — `hasOverlap`, `getConflicts`, `getInRange`, `getOffOnDate`, `countPending` |
| Tabel | `leave_types` (nama, warna, aktif), `leave_requests` (status enum `pending/approved/rejected/cancelled`), `employees` (nama, tim, hari libur mingguan, aktif), `teams` (+ `max_leave_per_day`), `user_profiles` (termasuk `employee_id` varchar(30)) |
| Helper | `leave_days()` menghitung **hari kalender**, belum memotong hari libur; `leave_status_badge()` memetakan empat status lama |
| Karyawan ↔ user | Belum ada relasi eksplisit; `user_profiles.employee_id` sudah tersedia tetapi belum dipakai |
| Lampiran | Belum ada kolom lampiran pada `leave_requests`; pola upload evidence memakai `public/uploads/evidence` dan helper MIME |
| Audit | `activity_logs` terikat wajib ke `project_id`, sehingga tidak cocok untuk audit cuti tanpa perubahan skema |
| PWA | Belum ada `manifest`, service worker, atau ikon PWA |
| HRS | Belum ada integrasi API HRS di kode |

Catatan audit: repositori ini belum memiliki indeks `.codegraph/`, sehingga pemetaan kode dilakukan dengan pembacaan langsung file-file di atas.

---

## 2. Tujuan dan Non-Tujuan

### 2.1 Tujuan

1. **Autentikasi seamless:** karyawan masuk dengan NIK + tanggal lahir yang diverifikasi ke API HRS, tanpa registrasi.
2. **Pengajuan digital:** karyawan mengajukan cuti, melihat kuota, memantau status, dan mengunggah lampiran dari ponsel.
3. **Approval dua lapis:** supervisor bagian menyetujui/menolak, lalu HRD memberi keputusan final.
4. **Kuota akurat:** hari efektif dihitung dengan mengecualikan hari libur rutin karyawan dan libur nasional.
5. **PWA ringan:** dapat dipasang di home screen, memuat cepat, dan menampilkan halaman offline yang aman.
6. **Jejak audit:** setiap transisi status tercatat dan dapat ditelusuri.

### 2.2 Non-tujuan (MVP)

- Tidak membuat SPA React/Vite atau backend Node terpisah.
- Tidak memakai JWT untuk sesi web.
- Tidak mendukung pengajuan saat offline (offline hanya untuk shell dan halaman fallback).
- Tidak mendukung cuti setengah hari atau per jam.
- Tidak mengintegrasikan payroll/penggajian.
- Tidak mengirim Web Push pada MVP.
- Tidak membuat aplikasi native Android/iOS.
- Tidak mengganti tema admin Soft UI secara menyeluruh.

---

## 3. Peran dan Hak Akses

| Peran | Grup Shield | Cakupan | Hak |
| :--- | :--- | :--- | :--- |
| Karyawan | `karyawan` | Data sendiri | Login, lihat sisa kuota, ajukan cuti, unggah lampiran, lihat riwayat, batalkan pengajuan yang belum final, baca notifikasi |
| Staff | `staff` | Staf internal; approver/admin cuti | Lihat pengajuan tim, setujui/tolak, kelola kuota/libur/laporan sesuai penugasan (target fase lanjutan) |
| Superadmin/IT | `superadmin` / `admin` | Semua | Kelola user Shield, grup, master data, audit, konfigurasi HRS |

Catatan implementasi 1 Des 2026: hanya `karyawan` dan `staff` yang ditambahkan dan dapat dipilih di `/users`. Approval saat ini **satu lapis oleh staff**. Aturan supervisor/HRD di §3.1, §8.4, dan §10.2 adalah target fase lanjutan; pada tahap ini fungsi tersebut dijalankan oleh `staff`.

### 3.1 Aturan otorisasi

1. Karyawan hanya dapat melihat dan membatalkan pengajuannya sendiri.
2. Supervisor hanya dapat memproses pengajuan karyawan dengan `employees.team_id` yang sama dengan `user_profiles.team_id` miliknya.
3. **Self-approval dilarang:** pengaju tidak boleh menyetujui pengajuannya sendiri, termasuk jika ia supervisor atau HRD. Jika supervisor adalah pengaju, pengajuan langsung masuk antrean HRD.
4. HRD tidak boleh menyetujui pengajuannya sendiri; gunakan HRD lain atau superadmin.
5. Jika tim tidak punya supervisor aktif, pengajuan otomatis masuk `pending_hrd` (D5).
6. Aksi approval bersifat idempotent dan dijaga transaksi: aksi kedua pada status yang sama harus gagal dengan pesan "sudah diproses".
7. Filter `group:supervisor` tersedia otomatis dari Shield; tetap lakukan pengecekan tim di controller (defense in depth).
8. Penetapan peran dilakukan superadmin melalui halaman `/users`; tahap ini menyediakan pilihan `karyawan` dan `staff`. `UserManagementController` dan `users/edit.php` sudah diperluas; grup lain yang sudah ada tidak diubah.
9. Pengguna tim `IE` tetap memakai akses `teamaccess`; tahap ini belum menambahkan grup `hrd`.

### 3.2 Batas area aplikasi

Akun karyawan adalah akun Shield yang juga bisa melewati filter `session`. Tanpa pembatas tambahan, karyawan dapat membuka `/dashboard`, `/projects`, `/tasks`, atau `/meetings` yang hanya dilindungi `session`. Ini tidak diinginkan.

Rancangan:

1. Tambah filter `App\Filters\KaryawanAreaFilter`.
2. Daftarkan alias `karyawanarea` pada `Config\Filters` dan pasang sebagai filter **global before**.
3. Filter hanya aktif jika `auth()->loggedIn()` dan user berada di grup `karyawan`.
4. Path yang diizinkan: `/cuti`, `/cuti/*`, `/cuti/masuk`, `/cuti/keluar`, `/logout`, serta aset statis (`/assets/*`, `/manifest.webmanifest`, `/sw.js`, `/offline.html`, `/favicon.ico`).
5. Path lain → redirect ke `/cuti` dengan flash info.
6. Jangan mengandalkan penyembunyian menu; route harus tetap terlindungi di server.
7. Staff yang ditugaskan sebagai approver memakai `/persetujuan/cuti`; admin HRD memakai `/leaves` dengan filter `teamaccess`.
8. Filter memblokir hanya jika user berada di grup `karyawan` **dan tidak** berada di grup internal (`staff`, `admin`, `superadmin`, `developer`). Dengan begitu, staff yang memakai akun karyawan tetap bisa membuka `/persetujuan/cuti`.
9. Akun internal yang juga perlu memakai portal cuti cukup ditautkan ke `employees` melalui `user_profiles.employee_id`; jangan menambahkan grup `karyawan` ke akun internal murni.

---

## 4. Peta Data API HRS ke Proyek

### 4.1 Mapping field

| Field HRS | Tipe | Kolom proyek | Transformasi / aturan |
| :--- | :--- | :--- | :--- |
| `id_karyawan` | String | `employees.hrs_employee_id` | Disimpan sebagai ID sekunder HRS; bukan primary key aplikasi |
| `nik` | String | `employees.nik` | **Unik**; dipakai untuk login, link user, dan relasi cuti |
| `nama_karyawan` | String | `employees.name` | Nama tampilan |
| `kode_kartu` | String | `employees.card_code` | Identifikasi kartu absensi |
| `tgl_lahir` | `YYYY-MM-DD` | `employees.birth_date` | Kredensial login; akses DB dibatasi, tidak ditampilkan di UI/log |
| `status_aktif` | String | `employees.is_active` | `"Aktif"` → `1`; nilai lain → `0` dan login ditolak |
| `nama_bagian` | String | `employees.team_id` | Dicocokkan ke `teams.name`; jika tidak ada, pakai `Config\Hrs::$teamMap`; jika tetap tidak ada, `NULL` + log untuk HRD |
| `shift` | String | `employees.shift` | Disimpan untuk tampilan; belum memengaruhi kuota |
| `libur` | String | `employees.weekly_off_day` | `Minggu`→0, `Senin`→1, `Selasa`→2, `Rabu`→3, `Kamis`→4, `Jumat`/`Jum'at`→5, `Sabtu`→6; nilai tak dikenal → `NULL` + log |

Tambahan kolom sinkronisasi: `employees.hrs_synced_at` (DATETIME) untuk kebijakan fallback dan audit.

### 4.2 Aturan sinkronisasi

1. Sinkronisasi bersifat **upsert berdasarkan `nik`**, bukan menghapus dan memasukkan ulang.
2. Jangan menghapus karyawan lokal hanya karena tidak muncul di satu respons HRS; tandai nonaktif hanya jika HRS menyatakan nonaktif.
3. Sinkronisasi berjalan dalam transaksi; jika satu baris gagal, laporkan dan jangan tinggalkan data setengah jadi.
4. Tim yang tidak dikenal tidak dibuat otomatis. Gunakan peta konfigurasi atau fallback `NULL`, lalu HRD memperbaiki.
5. Perubahan `nama_bagian` pada HRS memindahkan `employees.team_id`; riwayat pengajuan lama tetap menyimpan `employee_id` dan tidak berubah.
6. Sinkronisasi dapat dijalankan lewat command `php spark hrs:sync-employees` (cron/Task Scheduler) atau on-demand saat login jika karyawan belum ada. Opsi `--create-users` membuat akun Shield massal; tanpa opsi ini command hanya meng-upsert data karyawan dan akun dibuat saat login pertama.

---

## 5. Arsitektur dan Tech Stack

### 5.1 Arsitektur ringkas

```text
[Browser / PWA terpasang]
        | HTTPS, cookie sesi Shield, CSRF
        v
[CI4 Router]
        |
        +-- Filter: session / group:supervisor / teamaccess
        |
        +-- Cuti\AuthController ---------> HrsClient ---------> API HRS
        |                                      |
        |                                      +--> upsert employees
        |
        +-- Cuti\PortalController --------> LeaveCalculator ---> MySQL
        +-- Cuti\PengajuanController -----> LeaveWorkflow -----> MySQL
        +-- PersetujuanController (SPV) --> LeaveWorkflow -----> MySQL
        +-- LeaveController (HRD) --------> LeaveWorkflow -----> MySQL
        +-- LeaveQuotaController ---------> LeaveQuotaModel ---> MySQL
        |
        +-- public/sw.js: cache aset statis + fallback offline
```

### 5.2 Keputusan teknis

| Keputusan | Pilihan | Alasan |
| :--- | :--- | :--- |
| Frontend | View CI4 + layout `pwa/layout.php` | Tidak perlu build step; SEO tidak relevan; data selalu segar dari server |
| Sesi | Shield session + cookie | Same-origin, aman, terintegrasi dengan filter yang ada |
| API internal | Form POST + redirect + flash | Konsisten dengan pola aplikasi; lebih sederhana dan tahan CSRF |
| API eksternal | `CURLRequest` dari `HrsClient` | Kredensial HRS tidak pernah sampai ke browser |
| Perhitungan | Library `LeaveCalculator` | Logika yang sama dipakai submit, approval, dashboard, dan laporan |
| Workflow | Library `LeaveWorkflow` | Transisi status terpusat, mudah diuji dan diaudit |
| PWA | Manifest + service worker tulis tangan | Tanpa dependency build; aturan cache eksplisit |
| Notifikasi MVP | Tabel `leave_notifications` + badge | Tidak butuh izin browser atau VAPID |
| Push fase 2 | `minishlink/web-push` + VAPID | Ditunda agar MVP tidak meluas |

---

## 6. Struktur File dan Peta Implementasi

```text
mesock-app/
├── app/
│   ├── Commands/
│   │   └── HrSyncEmployees.php              (target) spark hrs:sync-employees
│   ├── Config/
│   │   ├── App.php                          (ubah)  appTimezone = Asia/Jakarta
│   │   ├── Auth.php                         (ubah)  allowRegistration = false; redirect login admin
│   │   ├── AuthGroups.php                   (ubah)  grup karyawan/staff
│   │   ├── Cuti.php                         (baru)  kebijakan bisnis cuti
│   │   ├── Filters.php                      (ubah)  aktifkan csrf; daftarkan karyawanarea; pastikan alias group
│   │   ├── Hrs.php                          (baru)  base URL, timeout, team map
│   │   └── Routes.php                       (ubah)  route PWA + approval staff
│   ├── Controllers/
│   │   ├── Cuti/
│   │   │   ├── AuthController.php           (baru)
│   │   │   ├── PortalController.php         (baru)
│   │   │   ├── PengajuanController.php      (baru)
│   │   │   └── AttachmentController.php     (baru)
│   │   ├── PersetujuanController.php        (baru)  approval staff
│   │   ├── LeaveController.php              (ubah)  HRD, status baru, ekspor
│   │   ├── LeaveQuotaController.php         (target) HRD
│   │   ├── MasterDataController.php         (ubah)  holidays + input date
│   │   └── UserManagementController.php     (ubah)  toggle karyawan/staff
│   ├── Filters/
│   │   ├── KaryawanAreaFilter.php           (baru)  batasi akses grup karyawan
│   │   ├── StaffAccessFilter.php            (baru)  akses approval staff
│   │   └── SupervisorTeamFilter.php         (opsional)
│   ├── Helpers/
│   │   └── leave_helper.php                 (ubah)  hari efektif, badge status baru
│   ├── Libraries/
│   │   ├── CurrentEmployee.php              (baru)
│   │   ├── HrsClient.php                    (baru)
│   │   ├── LeaveCalculator.php              (baru)
│   │   ├── LeaveWorkflow.php                (baru)
│   │   └── LeaveNotifier.php                (target)
│   ├── Models/
│   │   ├── EmployeeModel.php                (ubah)  field HRS + relasi
│   │   ├── LeaveRequestModel.php            (ubah)  status/workflow
│   │   ├── LeaveQuotaModel.php              (baru)
│   │   ├── HolidayModel.php                 (baru)
│   │   ├── LeaveNotificationModel.php       (target)
│   │   └── LeaveRequestLogModel.php         (baru)
│   ├── Database/
│   │   ├── Migrations/
│   │   │   ├── 2026-12-02-000001_AddHrsIdentityToEmployees.php
│   │   │   ├── 2026-12-02-000002_CreateHolidaysTable.php
│   │   │   ├── 2026-12-02-000003_CreateEmployeeLeaveQuotasTable.php
│   │   │   ├── 2026-12-02-000004_ExtendLeaveRequestWorkflow.php
│   │   │   ├── 2026-12-02-000005_CreateLeaveNotificationsTable.php
│   │   │   ├── 2026-12-02-000006_CreateLeaveRequestLogsTable.php
│   │   │   ├── 2026-12-02-000007_ExtendLeaveTypesPolicy.php
│   │   │   └── 2026-12-02-000008_AddEmployeeLinkToUserProfiles.php
│   │   └── Seeds/
│   │       ├── LeaveTypeSeeder.php          (ubah)  isi jenis cuti default
│   │       └── HolidaySeeder.php            (baru, opsional)
│   └── Views/
│       ├── pwa/
│       │   ├── layout.php                   (baru)
│       │   ├── auth/login.php               (baru)
│       │   ├── dashboard.php                (baru)
│       │   ├── form.php                     (baru)
│       │   ├── history.php                  (baru)
│       │   ├── detail.php                   (baru)
│       │   ├── profile.php                  (baru)
│       │   ├── notifications.php            (target)
│       │   └── partials/                    (target) nav, quota-card, status-badge, timeline
│       ├── approvals/
│       │   ├── index.php                    (baru)
│       │   └── detail.php                   (baru)
│       ├── leaves/
│       │   ├── index.php                    (ubah)  status baru, filter
│       │   ├── form.php                     (ubah)  lampiran, kalkulasi
│       │   └── detail.php                   (ubah)  timeline dua lapis
│       └── users/
│           └── edit.php                     (ubah)  pilih peran karyawan/staff
├── public/
│   ├── manifest.webmanifest                 (baru)
│   ├── sw.js                                (baru)
│   ├── offline.html                         (baru)
│   └── assets/
│       ├── css/pwa.css                      (baru)
│       ├── js/pwa.js                        (baru)
│       └── img/pwa/
│           ├── icon.svg                     (baru)
│           └── icon-maskable.svg            (baru)
└── writable/
    └── uploads/leaves/                      (baru, privat)
```

Catatan: `public/assets/img/pwa/` dan `writable/uploads/leaves/` dibuat saat implementasi; pastikan `.gitignore` tidak mengabaikan file ikon yang memang harus di-commit.

---

## 7. Skema Database dan Migrasi

### 7.1 Tabel yang sudah ada dan tetap dipakai

| Tabel | Peran dalam desain baru |
| :--- | :--- |
| `employees` | Profil karyawan; ditambah identitas HRS dan hari libur mingguan |
| `teams` | Pengganti `nama_bagian`; `max_leave_per_day` dipakai peringatan benturan |
| `leave_types` | Jenis cuti; ditambah kebijakan potong kuota dan lampiran |
| `leave_requests` | Pengajuan cuti; diperluas dengan workflow dua lapis, hari efektif, lampiran |
| `user_profiles` | Link user Shield ke karyawan (`employee_id` = NIK) dan tim supervisor |
| `users`, `auth_identities`, `auth_groups_users` | Shield: akun, identitas, grup |

### 7.2 Ringkasan migrasi baru

| Migrasi | Isi |
| :--- | :--- |
| `AddHrsIdentityToEmployees` | `nik`, `hrs_employee_id`, `card_code`, `birth_date`, `shift`, `hrs_synced_at`; unique index `nik` |
| `CreateHolidaysTable` | `holidays` untuk libur nasional |
| `CreateEmployeeLeaveQuotasTable` | Kuota per karyawan per tahun |
| `ExtendLeaveRequestWorkflow` | Status baru, kolom SPV/HRD, lampiran, hari efektif, `submitted_at`, `rejected_stage` |
| `CreateLeaveNotificationsTable` | Notifikasi in-app |
| `CreateLeaveRequestLogsTable` | Audit transisi status |
| `ExtendLeaveTypesPolicy` | `deducts_quota`, `requires_attachment`, `max_days` |
| `AddEmployeeLinkToUserProfiles` | Unique index `user_profiles.employee_id` |

### 7.3 DDL ringkas

#### 7.3.1 `employees`

```php
// app/Database/Migrations/2026-12-02-000001_AddHrsIdentityToEmployees.php
public function up()
{
    $this->forge->addColumn('employees', [
        'nik'             => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'after' => 'id'],
        'hrs_employee_id' => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true, 'after' => 'nik'],
        'card_code'       => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'after' => 'hrs_employee_id'],
        'birth_date'      => ['type' => 'DATE', 'null' => true, 'after' => 'card_code'],
        'shift'           => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'after' => 'birth_date'],
        'hrs_synced_at'   => ['type' => 'DATETIME', 'null' => true, 'after' => 'shift'],
    ]);

    db_connect()->query('CREATE UNIQUE INDEX uq_employees_nik ON employees (nik)');
}
```

Catatan: MySQL mengizinkan banyak `NULL` pada unique index, sehingga migrasi aman sebelum data HRS di-backfill. Setelah sync, HRD harus memastikan semua karyawan aktif punya NIK.

#### 7.3.2 `holidays`

```sql
CREATE TABLE holidays (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    holiday_date DATE NOT NULL,
    name VARCHAR(100) NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_holidays_date (holiday_date)
);
```

Tambahkan `holidays` ke `MasterDataController::config()` agar HRD dapat CRUD melalui `/master/holidays`. `app/Views/master/form.php` perlu mendukung `type = 'date'` (saat ini belum ada).

#### 7.3.3 `employee_leave_quotas`

```sql
CREATE TABLE employee_leave_quotas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id INT UNSIGNED NOT NULL,
    year SMALLINT UNSIGNED NOT NULL,
    quota SMALLINT UNSIGNED NOT NULL DEFAULT 12,
    carry_over SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    note VARCHAR(255) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_quota_employee_year (employee_id, year),
    CONSTRAINT fk_quota_employee FOREIGN KEY (employee_id)
        REFERENCES employees(id) ON DELETE CASCADE ON UPDATE CASCADE
);
```

`used` **tidak disimpan**; dihitung dari pengajuan berstatus `approved` memakai `effective_days`. Ini mencegah kuota basi saat pengajuan dibatalkan/ditolak.

#### 7.3.4 `leave_requests` (perluasan)

Kolom baru:

| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `effective_days` | `SMALLINT UNSIGNED NULL` | Hari efektif saat submit/approval; snapshot audit |
| `submitted_at` | `DATETIME NULL` | Waktu diajukan |
| `spv_by` | `INT UNSIGNED NULL` | User supervisor yang memproses |
| `spv_at` | `DATETIME NULL` | Waktu aksi supervisor |
| `spv_note` | `TEXT NULL` | Catatan supervisor |
| `rejected_stage` | `ENUM('spv','hrd') NULL` | Siapa yang menolak |
| `attachment_path` | `VARCHAR(255) NULL` | Path relatif di `writable/uploads/leaves` |
| `attachment_mime` | `VARCHAR(100) NULL` | MIME terverifikasi |
| `attachment_name` | `VARCHAR(255) NULL` | Nama asli untuk tampilan |

`approved_by`, `approved_at`, `approval_note` yang sudah ada tetap dipakai untuk **keputusan final HRD**. Ini menghindari migrasi data yang besar dan menjaga kompatibilitas view lama.

Perubahan status:

```text
pending → pending_spv → pending_hrd → approved
                     ↘ rejected (rejected_stage = spv)
                                  ↘ rejected (rejected_stage = hrd)
pending_spv / pending_hrd / approved → cancelled
```

Migrasi enum harus dua tahap agar data lama tidak hilang:

```sql
-- Tahap 1: tambah nilai baru, pertahankan nilai lama
ALTER TABLE leave_requests
  MODIFY status ENUM('pending','pending_spv','pending_hrd','approved','rejected','cancelled')
  NOT NULL DEFAULT 'pending';

-- Tahap 2: pindahkan data lama
UPDATE leave_requests SET status = 'pending_spv' WHERE status = 'pending';
UPDATE leave_requests SET submitted_at = created_at WHERE submitted_at IS NULL;

-- Tahap 3: rapikan enum final
ALTER TABLE leave_requests
  MODIFY status ENUM('pending_spv','pending_hrd','approved','rejected','cancelled')
  NOT NULL DEFAULT 'pending_spv';
```

Tambahkan foreign key `spv_by → users.id ON DELETE SET NULL`, index `(employee_id, status)`, index `(status, start_date, end_date)`, dan index `(spv_by)`.

**Dampak wajib ke kode lama:** setelah enum berubah, nilai `'pending'` tidak boleh ditulis lagi. Ubah minimal titik berikut:

| Lokasi | Perubahan |
| :--- | :--- |
| `LeaveController::store` | Gunakan `LeaveWorkflow::submit` (kalkulasi, kuota, audit) dan status `pending_spv`/`pending_hrd`; jangan insert mentah |
| `LeaveController::approve/reject` | Hanya memproses `pending_hrd` (keputusan final HRD) |
| `LeaveController::cancel` | Izinkan `pending_spv`, `pending_hrd`, dan `approved` sesuai §8.5 |
| `LeaveRequestModel::hasOverlap` | Status yang dihitung: `pending_spv`, `pending_hrd`, `approved` |
| `LeaveRequestModel::countPending` | Hitung `pending_spv` + `pending_hrd` |
| `LeaveRequestModel::getFiltered` | Urutan untuk status pending: cek `pending_spv`/`pending_hrd`, bukan hanya `pending` |
| `LeaveRequestModel::withDetails` | Tambah join `user_profiles spv` pada `spv_by` dan alias `spv_name` untuk timeline |
| `LeaveRequestModel::getInRange` (kalender) | Sertakan status pending baru |
| `LeaveController::detail` | Cek konflik untuk `pending_spv`, `pending_hrd`, dan `approved` |
| `LeaveController::approve/reject` | Redirect ke `status=pending_hrd` atau tanpa filter, bukan `status=pending` |
| `app/Views/leaves/index.php` | Opsi filter status baru dan alert `pendingCount` |
| `app/Views/leaves/calendar.php` | Mapping warna/status untuk `pending_spv` dan `pending_hrd` |
| `leave_status_badge(string $status, ?string $rejectedStage = null)` | Mapping status baru + `rejected_stage` |

Lakukan pencarian literal `'pending'` di `app/Controllers`, `app/Models`, `app/Views/leaves`, dan `app/Helpers` untuk memastikan tidak ada sisa status lama yang tertinggal.

#### 7.3.5 `leave_notifications`

```sql
CREATE TABLE leave_notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    leave_request_id BIGINT UNSIGNED NULL,
    type VARCHAR(30) NOT NULL,           -- submitted, spv_approved, spv_rejected, hrd_approved, hrd_rejected, cancelled
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_notif_leave FOREIGN KEY (leave_request_id)
        REFERENCES leave_requests(id) ON DELETE SET NULL ON UPDATE CASCADE,
    KEY idx_notif_user_read (user_id, is_read)
);
```

#### 7.3.6 `leave_request_logs`

```sql
CREATE TABLE leave_request_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    leave_request_id BIGINT UNSIGNED NOT NULL,
    actor_user_id INT UNSIGNED NULL,
    action VARCHAR(30) NOT NULL,         -- created, submitted, spv_approved, spv_rejected, hrd_approved, hrd_rejected, cancelled
    from_status VARCHAR(20) NULL,
    to_status VARCHAR(20) NULL,
    note TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_log_leave FOREIGN KEY (leave_request_id)
        REFERENCES leave_requests(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_log_actor FOREIGN KEY (actor_user_id)
        REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
);
```

#### 7.3.7 `leave_types` (kebijakan)

```php
$this->forge->addColumn('leave_types', [
    'deducts_quota'      => ['type' => 'BOOLEAN', 'default' => 1, 'after' => 'color'],
    'requires_attachment'=> ['type' => 'BOOLEAN', 'default' => 0, 'after' => 'deducts_quota'],
    'max_days'           => ['type' => 'SMALLINT', 'unsigned' => true, 'null' => true, 'after' => 'requires_attachment'],
]);
```

Seed default:

| Jenis | `deducts_quota` | `requires_attachment` | `max_days` |
| :--- | :--- | :--- | :--- |
| Cuti Tahunan | 1 | 0 | NULL |
| Sakit | 0 | 1 | NULL |
| Izin Khusus | 0 | 0 | NULL |
| Melahirkan | 0 | 0 | NULL |

Aturan tambahan: meskipun `requires_attachment = 1`, sistem hanya mewajibkan lampiran jika `effective_days > 1` (D3). Jika kebijakan berubah, cukup ubah `Config\Cuti::$attachmentRequiredAfterDays`.

#### 7.3.8 `user_profiles.employee_id`

`user_profiles.employee_id` sudah `VARCHAR(30)`. Gunakan NIK sebagai nilainya dan tambahkan unique index setelah memastikan tidak ada duplikat:

```sql
-- Cek duplikat terlebih dahulu
SELECT employee_id, COUNT(*) FROM user_profiles
WHERE employee_id IS NOT NULL
GROUP BY employee_id HAVING COUNT(*) > 1;

CREATE UNIQUE INDEX uq_user_profiles_employee_id ON user_profiles (employee_id);
```

### 7.4 Backfill data

Pengajuan lama yang sudah `pending` dipindahkan ke `pending_spv`. `effective_days` lama perlu dihitung ulang dengan command khusus (tidak bisa hanya SQL karena bergantung pada `weekly_off_day` dan `holidays`):

```bash
php spark leave:backfill-effective-days
```

Command ini wajib idempotent: hanya mengisi `effective_days` yang masih `NULL` atau menghitung ulang untuk tahun berjalan dengan opsi `--year=`.

---

## 8. Aturan Bisnis

### 8.1 Hari efektif

```text
effectiveDays(start, end, weeklyOffDay, holidays):
    jika start > end: error
    jika start.year != end.year: error (D4)
    total = 0
    untuk setiap tanggal d dari start sampai end (inklusif):
        jika weeklyOffDay != NULL dan d.dayOfWeek == weeklyOffDay: lewati
        jika d ada di holidays aktif: lewati
        total += 1
    kembalikan total
```

Ketentuan:

1. `weekly_off_day` mengikuti `date('w')` PHP: 0 = Minggu, 1 = Senin, ..., 6 = Sabtu.
2. `weekly_off_day = NULL` berarti tidak ada libur rutin; HRD harus melengkapinya.
3. Libur nasional dibaca dari `holidays` dengan `is_active = 1`.
4. Jika `effectiveDays = 0`, pengajuan ditolak dengan pesan yang jelas.
5. `leave_days()` lama tetap dipakai untuk tampilan "jumlah hari kalender"; tambahkan `leave_effective_days()` untuk kuota.
6. Hari efektif dihitung ulang saat HRD menyetujui, karena HRD bisa menambah libur nasional setelah pengajuan dibuat. Nilai final disimpan di `effective_days`.
7. Jika `leave_types.max_days` tidak `NULL` dan `effectiveDays` melebihi nilai tersebut, pengajuan ditolak.

### 8.2 Kuota

```text
terpakai(employee, year) = Σ effective_days
    dari leave_requests
    where employee_id = employee
      and status = 'approved'
      and YEAR(start_date) = year

terpesan(employee, year) = Σ effective_days
    dari leave_requests
    where employee_id = employee
      and status in ('pending_spv','pending_hrd')
      and YEAR(start_date) = year

sisa = quota + carry_over - terpakai - terpesan
```

1. Saat submit: `effective_days <= sisa` wajib terpenuhi. Pending **mereservasi** kuota agar dua pengajuan bersamaan tidak membuat kuota negatif.
2. Saat reject/cancel: reservasi otomatis lepas karena status tidak lagi dihitung.
3. Saat approve final: `terpakai` bertambah karena status menjadi `approved`.
4. Kuota hanya berlaku untuk jenis dengan `deducts_quota = 1`.
5. Jika kuota tidak tersedia, HRD dapat menambah kuota atau `carry_over` lewat halaman kuota; perubahan tercatat di `leave_request_logs` atau log audit HRD.
6. Kuota tahunan tidak otomatis reset di tengah tahun; HRD membuat baris `employee_leave_quotas` untuk tahun baru.

### 8.3 Benturan dan overlap

1. Pengajuan baru ditolak jika beririsan dengan pengajuan lain milik karyawan yang sama pada status `pending_spv`, `pending_hrd`, atau `approved`. Status `rejected`/`cancelled` tidak dihitung.
2. Peringatan tim tetap memakai `teams.max_leave_per_day` dan `LeaveRequestModel::getConflicts()`.
3. Peringatan bukan blocker, kecuali HRD menetapkan kebijakan lain; supervisor melihat peringatan sebelum menyetujui.
4. Benturan dengan hari libur rutin/libur nasional tidak dihitung sebagai cuti.

### 8.4 State machine approval (target fase lanjutan)

| Dari | Aksi | Aktor | Ke | Efek samping |
| :--- | :--- | :--- | :--- | :--- |
| — | Submit | Karyawan | `pending_spv` | Hitung `effective_days`, reservasi kuota, log, notifikasi supervisor |
| `pending_spv` | Setuju | Supervisor tim yang sama | `pending_hrd` | Isi `spv_by/at/note`, log, notifikasi HRD |
| `pending_spv` | Tolak | Supervisor tim yang sama | `rejected` | `rejected_stage = spv`, catatan wajib, log, notifikasi karyawan |
| `pending_hrd` | Setuju | HRD | `approved` | Hitung ulang `effective_days`, isi `approved_by/at/note`, log, notifikasi karyawan |
| `pending_hrd` | Tolak | HRD | `rejected` | `rejected_stage = hrd`, catatan wajib, log, notifikasi karyawan |
| `pending_spv`/`pending_hrd` | Batalkan | Pemilik pengajuan | `cancelled` | Log, notifikasi pihak terkait |
| `approved` | Batalkan | HRD | `cancelled` | Log, kuota otomatis lepas |
| Final (`approved`/`rejected`/`cancelled`) | Aksi apa pun | — | — | Ditolak "sudah diproses" |

Aturan implementasi:

- Gunakan `UPDATE ... WHERE id = ? AND status = ?` lalu cek `affectedRows()` untuk mencegah double action.
- Semua transisi menulis `leave_request_logs`.
- Catatan wajib untuk penolakan; opsional untuk persetujuan.
- Jika supervisor tidak ada, submit langsung `pending_hrd` (D5) dan log alasannya.
- Jika pengaju adalah supervisor/HRD, lewati tahap yang melibatkan dirinya dan catat di log.

### 8.5 Pembatalan

1. Karyawan dapat membatalkan selama status `pending_spv` atau `pending_hrd`.
2. Setelah `approved`, pembatalan hanya oleh HRD (kebijakan HRD), dengan alasan wajib.
3. Pembatalan tidak menghapus data; status menjadi `cancelled` dan tetap tampil di riwayat.
4. Kuota terpakai/terpesan otomatis menyesuaikan karena dihitung dari status.

### 8.6 Lampiran

1. Jenis dengan `requires_attachment = 1` wajib lampiran jika `effective_days > Config\Cuti::$attachmentRequiredAfterDays` (default 1).
2. Format yang diterima: PDF, JPG, PNG. Maksimum 5 MB (dapat dikonfigurasi).
3. File disimpan **di luar webroot**: `writable/uploads/leaves/<random>.<ext>`.
4. Nama file asli hanya disimpan untuk tampilan (`attachment_name`), tidak dipakai sebagai path.
5. Akses file melalui route `GET /cuti/lampiran/{id}` yang memeriksa: pemilik pengajuan, supervisor tim, atau HRD.
6. Jangan menyajikan lampiran medis sebagai URL publik permanen.
7. Validasi MIME di server (bukan hanya ekstensi); tolak file yang gagal validasi.

### 8.7 Routing supervisor (target fase lanjutan)

1. Cari user dengan grup `supervisor` dan `user_profiles.team_id` sama dengan `employees.team_id` pengaju.
2. Jika ada beberapa supervisor, siapa pun yang memproses lebih dulu menang; aksi berikutnya gagal karena status sudah berubah.
3. Jika tidak ada, pengajuan masuk `pending_hrd` dan HRD menjadi pemroses tahap pertama.
4. Supervisor tidak dapat memproses tim lain, meskipun tahu ID pengajuan.

### 8.8 Konfigurasi bisnis (`App\Config\Cuti`)

| Properti | Default | Fungsi |
| :--- | :--- | :--- |
| `$defaultAnnualQuota` | `12` | Kuota awal saat HRD membuat baris kuota tahunan |
| `$attachmentRequiredAfterDays` | `1` | Lampiran wajib jika hari efektif lebih dari nilai ini dan jenis mewajibkan lampiran |
| `$maxAttachmentSizeMb` | `5` | Batas ukuran lampiran |
| `$allowedAttachmentMimes` | `application/pdf`, `image/jpeg`, `image/png` | MIME yang diterima |
| `$allowCrossYear` | `false` | Tolak pengajuan lintas tahun (D4) |
| `$allowHalfDay` | `false` | Tolak setengah hari (non-goal MVP) |
| `$authFallback` | `false` | Izinkan cocokkan data lokal saat HRS tidak tersedia |
| `$maxStaleDays` | `7` | Batas umur data lokal untuk fallback |
| `$supervisorFallbackToHrd` | `true` | Jika tim tanpa supervisor, langsung ke HRD |

---

## 9. Autentikasi dan Provisioning

### 9.1 Alur login karyawan

1. Karyawan membuka `/cuti/masuk`.
2. Mengisi NIK dan tanggal lahir (`YYYY-MM-DD`).
3. Server memvalidasi format dan rate limit (5 percobaan / 15 menit per IP + NIK).
4. `HrsClient` memanggil API HRS untuk memverifikasi NIK + tanggal lahir dan status aktif.
5. Jika valid, data karyawan di-upsert ke `employees` (termasuk tim dan hari libur).
6. Server mencari user Shield dengan `username = NIK`.
7. Jika belum ada, server membuat user Shield, identitas email internal, profil, dan grup `karyawan`. Password diisi acak dan tidak pernah dipakai untuk login karyawan.
8. `auth()->login($user)` membuat sesi; redirect ke `/cuti`.
9. Jika gagal, tampilkan pesan generik: "NIK atau tanggal lahir tidak cocok." Jangan membocorkan apakah NIK terdaftar.

### 9.2 Provisioning user Shield

```php
$users = auth()->getProvider();
$user  = $users->where('username', $employee['nik'])->first();

if (! $user) {
    $user = $users->createNewUser([
        'username' => $employee['nik'],
        'email'    => $employee['nik'] . '@hrs.local',
        'password' => bin2hex(random_bytes(32)),
        'active'   => 1,
    ]);

    // save() memicu event afterInsert yang membuat identitas email/password.
    // Jangan panggil createEmailIdentity() lagi setelah ini.
    $users->save($user);
}

if (! $user->inGroup('karyawan')) {
    $user->addGroup('karyawan');
}

$profileModel = new \App\Models\UserProfileModel();
$profile = $profileModel->where('user_id', $user->id)->first();
$data = [
    'user_id'     => $user->id,
    'employee_id' => $employee['nik'],
    'team_id'     => $employee['team_id'],
    'fullname'    => $employee['name'],
    'is_active'   => 1,
];

$profile ? $profileModel->update($profile['id'], $data) : $profileModel->insert($data);
```

Catatan:

- Email internal hanya untuk memenuhi identitas Shield; bukan email nyata dan tidak dipakai untuk komunikasi.
- Jangan memakai tanggal lahir sebagai password Shield.
- Jika user sudah ada tetapi profil/tim berubah, perbarui profil.
- Jika user dinonaktifkan HRD (`users.active = 0`), login ditolak.
- Sinkronisasi massal dapat memanggil provisioning yang sama lewat command.

### 9.3 Kebijakan saat HRS tidak tersedia

Default: **fail closed** — login ditolak dengan pesan "Layanan HRS sedang tidak tersedia. Coba lagi nanti."

Opsional (jika `Config\Cuti::$authFallback = true`):

- Cocokkan NIK + tanggal lahir dengan data lokal `employees`.
- Hanya izinkan jika `employees.is_active = 1` dan `hrs_synced_at` tidak lebih dari `Config\Cuti::$maxStaleDays` (default 7 hari).
- Catat kejadian fallback di log (tanpa tanggal lahir).
- Tetap berlakukan rate limit.

Kebijakan ini harus disetujui HRD karena menurunkan jaminan bahwa data masih segar.

### 9.4 Sesi dan logout

- Gunakan authenticator `session` Shield; tidak perlu JWT.
- Pastikan cookie sesi `HttpOnly`, `Secure` (produksi), dan `SameSite=Lax`.
- Logout PWA memakai **POST** `/cuti/keluar` dengan CSRF, memanggil `auth()->logout()`, lalu redirect ke `/cuti/masuk`. Route logout GET bawaan Shield tetap ada untuk admin, tetapi jangan dipakai sebagai tombol logout PWA.
- Regenerasi sesi setelah login ditangani Shield; verifikasi pada pengujian.

### 9.5 Perubahan konfigurasi Auth

| File | Perubahan |
| :--- | :--- |
| `app/Config/Auth.php` | `allowRegistration = false`; redirect login admin tetap `/dashboard`; redirect `group_denied` ke `/cuti` atau `/dashboard` sesuai peran |
| `app/Config/AuthGroups.php` | Tambah grup `karyawan`, `staff` |
| `app/Config/Filters.php` | Aktifkan `csrf` pada `$globals['before']`; pastikan alias `group` tersedia (Shield mendaftarkannya otomatis) |
| `app/Config/App.php` | `appTimezone = 'Asia/Jakarta'` |

---

## 10. Kontrak API

### 10.1 API HRS (keluar, server-side)

Kontrak berikut adalah **asumsi yang harus dikonfirmasi** ke pemilik API HRS; nama endpoint dan bentuk respons dapat disesuaikan di `HrsClient`.

```http
GET {HRS_BASE_URL}/employees/{nik}
Authorization: Bearer {HRS_API_KEY}
Accept: application/json
```

Respons sukses (`200`):

```json
{
  "id_karyawan": "KH-24074",
  "nik": "KH-24074",
  "nama_karyawan": "YUDA WAHFIUDIN",
  "kode_kartu": "KK82",
  "tgl_lahir": "2002-07-28",
  "status_aktif": "Aktif",
  "nama_bagian": "BP MULTIMEDIA",
  "shift": "Non Shift",
  "libur": "Minggu"
}
```

Daftar karyawan untuk sinkronisasi massal:

```http
GET {HRS_BASE_URL}/employees?page=1&per_page=100
```

Ketentuan:

1. Timeout default 5 detik; retry maksimal 1 kali untuk error jaringan.
2. Verifikasi TLS wajib aktif.
3. API key hanya di `.env` server; tidak pernah dikirim ke browser.
4. Jangan mencatat payload lengkap (mengandung tanggal lahir) ke log.
5. `404` → kredensial tidak cocok (pesan generik).
6. `5xx`/timeout → ikuti kebijakan §9.3.

Konfigurasi `.env` (contoh nama kunci, bukan nilai):

```dotenv
HRS_BASE_URL=https://hrs.example.internal/api
HRS_API_KEY=isi-di-server
HRS_TIMEOUT=5
CUTI_AUTH_FALLBACK=false
CUTI_MAX_STALE_DAYS=7
```

### 10.2 Route internal

| Method | URI | Filter | Handler | Fungsi |
| :--- | :--- | :--- | :--- | :--- |
| GET | `/cuti/masuk` | — | `Cuti\AuthController::loginForm` | Form login karyawan |
| POST | `/cuti/masuk` | `csrf` | `Cuti\AuthController::login` | Verifikasi NIK + tanggal lahir |
| POST | `/cuti/keluar` | `session`, `csrf` | `Cuti\AuthController::logout` | Logout PWA |
| GET | `/cuti` | `session` | `Cuti\PortalController::index` | Dashboard karyawan |
| GET | `/cuti/ajukan` | `session` | `Cuti\PengajuanController::create` | Form pengajuan |
| POST | `/cuti/ajukan` | `session`, `csrf` | `Cuti\PengajuanController::store` | Simpan pengajuan |
| GET | `/cuti/riwayat` | `session` | `Cuti\PortalController::history` | Riwayat |
| GET | `/cuti/riwayat/(:num)` | `session` | `Cuti\PortalController::detail/$1` | Detail + timeline |
| POST | `/cuti/riwayat/(:num)/batal` | `session`, `csrf` | `Cuti\PengajuanController::cancel/$1` | Batalkan |
| GET | `/cuti/lampiran/(:num)` | `session` | `Cuti\AttachmentController::show/$1` | Unduh lampiran privat |
| GET | `/cuti/profil` | `session` | `Cuti\PortalController::profile` | Profil + install PWA |
| GET | `/cuti/notifikasi` | `session` | `Cuti\PortalController::notifications` | Daftar notifikasi |
| POST | `/cuti/notifikasi/(:num)/baca` | `session`, `csrf` | `Cuti\PortalController::readNotification/$1` | Tandai satu notifikasi dibaca |
| GET | `/persetujuan/cuti` | `session`, `staffaccess` | `PersetujuanController::index` | Antrean staff |
| GET | `/persetujuan/cuti/(:num)` | `session`, `staffaccess` | `PersetujuanController::detail/$1` | Detail pengajuan |
| POST | `/persetujuan/cuti/(:num)/setujui` | `session`, `staffaccess`, `csrf` | `PersetujuanController::approve/$1` | Setujui (satu lapis) |
| POST | `/persetujuan/cuti/(:num)/tolak` | `session`, `staffaccess`, `csrf` | `PersetujuanController::reject/$1` | Tolak (satu lapis) |
| GET | `/leaves` | `session`, `teamaccess` | `LeaveController::index` | Admin HRD |
| GET | `/leaves/(:num)` | `session`, `teamaccess` | `LeaveController::detail/$1` | Detail HRD |
| POST | `/leaves/(:num)/approve` | `session`, `teamaccess`, `csrf` | `LeaveController::approve/$1` | Final approve HRD |
| POST | `/leaves/(:num)/reject` | `session`, `teamaccess`, `csrf` | `LeaveController::reject/$1` | Final reject HRD |
| GET | `/leaves/kuota` | `session`, `teamaccess` | `LeaveQuotaController::index` | Kelola kuota |
| POST | `/leaves/kuota/(:num)` | `session`, `teamaccess`, `csrf` | `LeaveQuotaController::update/$1` | Ubah kuota |
| GET | `/leaves/export` | `session`, `teamaccess` | `LeaveController::export` | CSV laporan |
| GET | `/leaves/export-pdf` | `session`, `teamaccess` | `LeaveController::exportPdf` | PDF laporan |

Route statis (`kuota`, `export`) harus didefinisikan sebelum route dinamis `(:num)` atau dipastikan tidak bertabrakan. `(:num)` hanya cocok untuk digit, jadi aman, tetapi tetap urutkan dari statis ke dinamis untuk keterbacaan.

Catatan status 1 Des 2026: route `/persetujuan/cuti` sudah dibuat dengan filter `staffaccess` dan approval **satu lapis oleh staff**. Filter `group:supervisor` dan pemisahan supervisor/HRD adalah target fase lanjutan.

### 10.3 Contoh request/response internal

Login karyawan memakai form biasa (bukan JSON), sehingga respons sukses adalah `302` ke `/cuti` dan respons gagal adalah redirect kembali dengan flash error. Jika nanti ada kebutuhan AJAX, tambahkan endpoint JSON terpisah dan gunakan Shield access token; jangan mengaktifkan JWT hanya untuk ini.

---

## 11. Desain UI/UX

### 11.1 Prinsip

1. **Mobile-first:** semua halaman karyawan dirancang untuk lebar 360–430 px; desktop hanya memperlebar kontainer.
2. **Satu tugas utama per layar:** dashboard → ajukan → riwayat.
3. **Status selalu jelas:** teks + warna + ikon, tidak mengandalkan warna saja.
4. **Tidak ada jalan buntu:** setiap error memiliki langkah berikutnya (coba lagi, hubungi HRD, kembali).
5. **Konsisten dengan admin:** memakai Soft UI yang sudah ada agar tidak terasa seperti aplikasi lain.

### 11.2 Token desain

Gunakan token yang sudah ada di `public/assets/css/soft-ui-dashboard.css`:

| Token | Nilai | Pemakaian |
| :--- | :--- | :--- |
| Primary | `#cb0c9f` | Aksi utama, tautan, gradient |
| Dark | `#344767` | Judul, teks kuat |
| Body | `#67748e` | Teks sekunder |
| Background | `#f8f9fa` | Latar halaman |
| Surface | `#ffffff` | Kartu |
| Success | `#82d616` | Disetujui |
| Warning | `#fbcf33` | Menunggu (teks gelap) |
| Danger | `#ea0606` | Ditolak |
| Info | `#17c1e8` | Informasi tambahan |
| Secondary | `#8392ab` | Dibatalkan |
| Font | Open Sans | Seluruh aplikasi |
| Radius | 12–16 px | Kartu dan tombol |
| Spacing | 4/8/12/16/24/32 px | Grid dan padding |

Jika stakeholder tetap ingin aksen navy/teal dari dokumen lama, terapkan **hanya** pada scope `.pwa-app`:

```css
.pwa-app {
    --pwa-primary: #1E3A8A;
    --pwa-accent: #0D9488;
}
```

Jangan mengganti token global Soft UI karena akan mengubah seluruh admin.

### 11.3 Status badge

| Status | Label | Kelas | Catatan |
| :--- | :--- | :--- | :--- |
| `pending_spv` | Menunggu Supervisor | `bg-gradient-warning text-dark` | Kontras teks gelap |
| `pending_hrd` | Menunggu HRD | `bg-gradient-warning text-dark` | Bisa dibedakan dengan ikon/tahap |
| `approved` | Disetujui | `bg-gradient-success` | Final |
| `rejected` | Ditolak | `bg-gradient-danger` | Sertakan tahap penolak |
| `cancelled` | Dibatalkan | `bg-gradient-secondary` | Netral |

`leave_status_badge()` diperluas agar menerima status baru dan menampilkan tahap (`Ditolak Supervisor`, `Ditolak HRD`) jika `rejected_stage` tersedia.

### 11.4 Inventaris layar

| Layar | Route | Komponen kunci |
| :--- | :--- | :--- |
| Login | `/cuti/masuk` | Input NIK, input tanggal lahir, tombol masuk, bantuan |
| Dashboard | `/cuti` | Sapaan, kartu kuota, tombol ajukan, 3 riwayat terakhir, badge notifikasi |
| Form | `/cuti/ajukan` | Jenis, rentang tanggal, pratinjau hari efektif, lampiran, alasan, konfirmasi |
| Riwayat | `/cuti/riwayat` | Filter status/tahun, kartu pengajuan, empty state |
| Detail | `/cuti/riwayat/{id}` | Timeline, ringkasan hari, lampiran, catatan, tombol batal |
| Profil | `/cuti/profil` | NIK, nama, tim, tombol install PWA, logout |
| Notifikasi | `/cuti/notifikasi` | Daftar notifikasi, badge belum dibaca, tautan ke detail |

Untuk supervisor yang memakai layout admin, tambahkan menu `/persetujuan/cuti` di `layouts/main.php` bila `auth()->user()->inGroup('supervisor')`. Untuk supervisor yang memakai PWA, tampilkan kartu "Persetujuan Tim" di dashboard.
| Persetujuan Staff | `/persetujuan/cuti` | Antrean pengajuan, detail, aksi setujui/tolak |
| Admin HRD | `/leaves` | Tabel, filter, ekspor, aksi final |
| Kuota HRD | `/leaves/kuota` | Filter tahun/tim, tabel kuota, edit inline |
| Offline | `/offline.html` | Pesan, tombol coba lagi |

### 11.5 Wireframe mobile

```text
LOGIN
┌──────────────────────────────┐
│  ME Socks Cuti               │
│                              │
│  NIK                         │
│  [ KH-24074              ]   │
│                              │
│  Tanggal Lahir               │
│  [ 2002-07-28            ]   │
│                              │
│  [        Masuk          ]   │
│                              │
│  Butuh bantuan? Hubungi HRD  │
└──────────────────────────────┘

DASHBOARD
┌──────────────────────────────┐
│ Halo, YUDA            [bell] │
│ BP MULTIMEDIA · KH-24074     │
├──────────────────────────────┤
│ ┌────────────┐ ┌───────────┐ │
│ │ Sisa Cuti  │ │ Terpakai  │ │
│ │ 8 hari     │ │ 4 hari    │ │
│ └────────────┘ └───────────┘ │
│                              │
│ [ + Ajukan Cuti ]            │
│                              │
│ Pengajuan Terakhir           │
│ • 12 Nov 2026 · Tahunan      │
│   1 hari · Menunggu HRD      │
│ • 03 Okt 2026 · Sakit        │
│   2 hari · Disetujui         │
├──────────────────────────────┤
│ Beranda  Ajukan  Riwayat  Saya│
└──────────────────────────────┘

FORM
┌──────────────────────────────┐
│ ← Ajukan Cuti                │
│ Jenis                        │
│ [ Cuti Tahunan          v ]  │
│ Mulai        Selesai         │
│ [2026-12-08] [2026-12-09]    │
│                              │
│ Hari efektif: 2 hari         │
│ Sisa setelah diajukan: 6     │
│                              │
│ Lampiran (opsional)          │
│ [ Pilih file ]               │
│                              │
│ Alasan                       │
│ [                       ]    │
│                              │
│ [        Kirim          ]    │
└──────────────────────────────┘

DETAIL / TIMELINE
┌──────────────────────────────┐
│ ← Detail Pengajuan           │
│ Cuti Tahunan · 2 hari        │
│ ● Diajukan      12 Nov 09:00 │
│ ● Supervisor   13 Nov 10:12  │
│ ○ HRD          menunggu      │
│                              │
│ Catatan Supervisor           │
│ "OK, tim aman."              │
│                              │
│ [ Batalkan Pengajuan ]       │
└──────────────────────────────┘
```

### 11.6 Wireframe admin HRD

```text
┌──────────────────────────────────────────────────────────────┐
│ Cuti & Izin                          [Kalender] [Kuota] [CSV]│
├──────────────────────────────────────────────────────────────┤
│ Filter: [Tim v] [Status v] [Jenis v] [Dari] [Sampai] [Reset] │
├──────────────────────────────────────────────────────────────┤
│ Karyawan        Tim        Jenis     Tanggal      Hari Status │
│ YUDA            BP MM      Tahunan   08–09 Des    2    Menunggu HRD
│ SARI            People     Sakit     10 Des       1    Disetujui
├──────────────────────────────────────────────────────────────┤
│ [Setujui] [Tolak]  (aksi pada detail)                        │
└──────────────────────────────────────────────────────────────┘
```

### 11.7 Komponen dan state

| Komponen | State wajib |
| :--- | :--- |
| Kartu kuota | Normal, kritis (sisa 0–1), loading, error |
| Form | Default, validasi inline, submit loading, sukses, gagal |
| Daftar riwayat | Ada data, kosong, filter tanpa hasil, error |
| Timeline | Tahap selesai, aktif, belum, ditolak |
| Lampiran | Ada, tidak ada, gagal unduh, akses ditolak |
| Jaringan | Online, offline, koneksi lambat |
| Notifikasi | Belum dibaca, sudah dibaca, kosong |

Gunakan skeleton sederhana (blok abu-abu) saat memuat data via AJAX; untuk halaman server-rendered, loading state cukup pada tombol submit.

### 11.8 Aksesibilitas

1. Target sentuh minimal 44×44 px.
2. Setiap input memiliki `<label>` eksplisit; jangan hanya placeholder.
3. Fokus keyboard terlihat; jangan menghapus `outline` tanpa pengganti.
4. Status memakai teks, bukan hanya warna.
5. `aria-live="polite"` untuk pesan sukses/error.
6. Kontras teks minimal WCAG AA; periksa badge warning dengan teks gelap.
7. Hormati `prefers-reduced-motion` untuk animasi.
8. Bahasa halaman `lang="id"`.

### 11.9 Microcopy

| Konteks | Teks |
| :--- | :--- |
| Login gagal | "NIK atau tanggal lahir tidak cocok." |
| Kuota habis | "Sisa cuti tidak mencukupi. Hubungi HRD untuk penyesuaian." |
| Overlap | "Kamu sudah punya pengajuan di tanggal tersebut." |
| Submit sukses | "Pengajuan terkirim. Menunggu persetujuan supervisor." |
| SPV setuju | "Diteruskan ke HRD untuk persetujuan final." |
| HRD setuju | "Cuti disetujui." |
| Ditolak | "Pengajuan ditolak. Lihat catatan untuk alasannya." |
| Offline | "Kamu sedang offline. Sambungkan internet untuk melanjutkan." |

---

## 12. Spesifikasi PWA

### 12.1 Manifest

`public/manifest.webmanifest`:

```json
{
  "name": "ME Socks Cuti",
  "short_name": "Cuti",
  "description": "Pengajuan dan persetujuan cuti karyawan ME Socks",
  "lang": "id",
  "start_url": "/cuti",
  "scope": "/cuti",
  "display": "standalone",
  "orientation": "portrait",
  "background_color": "#f8f9fa",
  "theme_color": "#cb0c9f",
  "icons": [
    { "src": "/assets/img/pwa/icon-192.png", "sizes": "192x192", "type": "image/png" },
    { "src": "/assets/img/pwa/icon-512.png", "sizes": "512x512", "type": "image/png" },
    { "src": "/assets/img/pwa/icon-512-maskable.png", "sizes": "512x512", "type": "image/png", "purpose": "maskable" }
  ]
}
```

Ketentuan:

1. Jika aplikasi belum menghapus `index.php` dari URL, `start_url` harus `/index.php/cuti` dan `scope` `/index.php/cuti`. Lebih baik set `app.indexPage = ''` di `.env` dan aktifkan rewrite.
2. Jika aplikasi dipasang di subdirektori, gunakan path relatif (`./cuti`) dan sesuaikan scope.
3. Manifest dihubungkan dari `pwa/layout.php` dengan `<link rel="manifest" href="<?= base_url('manifest.webmanifest') ?>">`.
4. Sertakan `<link rel="apple-touch-icon" ...>` dan meta `apple-mobile-web-app-capable` untuk iOS.

### 12.2 Strategi service worker

File `public/sw.js`, register hanya di layout PWA dengan scope `/cuti`.

| Jenis request | Strategi | Cache |
| :--- | :--- | :--- |
| Aset statis (CSS, JS, font, ikon) | Stale-while-revalidate | `cuti-static-v1` |
| Navigasi halaman (`/cuti`, `/cuti/*`) | Network-first, fallback `/offline.html` | **Jangan cache HTML terautentikasi** |
| POST/form | Network-only | Tidak |
| Lampiran (`/cuti/lampiran/*`) | Network-only | Tidak |
| API HRS | Tidak melalui browser | Tidak |
| Halaman admin | Tidak ditangani SW PWA | Tidak |

Alasan: HTML `/cuti/*` berisi data pribadi dan status sesi. Menyimpannya di Cache API berisiko terbaca pengguna lain di perangkat yang sama.

Service worker minimal:

```js
const STATIC_CACHE = 'cuti-static-v1';
const OFFLINE_URL = '/offline.html';
const PRECACHE = [
  OFFLINE_URL,
  '/assets/css/bootstrap.min.css',
  '/assets/css/soft-ui-dashboard.min.css',
  '/assets/css/open_sans_family.css',
  '/assets/css/nucleo-icons.css',
  '/assets/css/pwa.css',
  '/assets/js/core/bootstrap.min.js',
  '/assets/js/pwa.js',
  '/assets/img/pwa/icon-192.png',
];

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(STATIC_CACHE).then((cache) => cache.addAll(PRECACHE)));
});

self.addEventListener('message', (event) => {
  if (event.data === 'SKIP_WAITING') self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => k !== STATIC_CACHE).map((k) => caches.delete(k)))
    )
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  const { request } = event;
  if (request.method !== 'GET') return;

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;

  // Jangan cache halaman terautentikasi
  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request).catch(async () => {
        const cached = await caches.match(OFFLINE_URL);
        return cached || new Response('Offline', {
          status: 503,
          headers: { 'Content-Type': 'text/plain' },
        });
      })
    );
    return;
  }

  // Cache aset statis saja
  if (url.pathname.startsWith('/assets/')) {
    event.respondWith(
      caches.match(request).then((cached) => {
        const network = fetch(request).then((response) => {
          const copy = response.clone();
          caches.open(STATIC_CACHE).then((cache) => cache.put(request, copy));
          return response;
        });
        return cached || network;
      })
    );
  }
});
```

Registrasi di `app/Views/pwa/layout.php`:

```php
<script>
if ('serviceWorker' in navigator) {
  window.addEventListener('load', async () => {
    const scope = new URL('<?= site_url('cuti') ?>').pathname.replace(/\/$/, '');
    await navigator.serviceWorker.register('<?= base_url('sw.js') ?>', { scope });
  });
}
</script>
```

Catatan implementasi:

1. Sesuaikan daftar `PRECACHE` dengan aset yang benar-benar dimuat layout PWA; jangan precache file yang tidak ada (install akan gagal).
2. Tambahkan mekanisme update: kirim pesan `SKIP_WAITING` dari halaman dan tampilkan tombol "Muat ulang".
3. Cache version dinaikkan setiap deploy aset.
4. Uji dengan DevTools → Application → Service Workers dan mode offline.

### 12.3 Halaman offline

`public/offline.html` berisi pesan, tautan "Coba lagi" (`location.reload()`), dan gaya inline sederhana. Jangan memuat data pengguna.

### 12.4 Install prompt

- Android/Chrome: tangkap `beforeinstallprompt`, simpan event, tampilkan tombol "Pasang aplikasi" di dashboard/profil. Setelah dipilih, panggil `prompt()`.
- iOS Safari: tidak ada `beforeinstallprompt`; tampilkan petunjuk "Bagikan → Tambah ke Layar Utama".
- Jangan menampilkan prompt berulang setiap kunjungan; simpan preferensi dismiss di `localStorage` (hanya preferensi UI, bukan data sensitif).

### 12.5 Web Push (fase 2)

1. Tambah dependency `minishlink/web-push` melalui Composer.
2. Buat VAPID key pair; simpan `WEBPUSH_PUBLIC_KEY`, `WEBPUSH_PRIVATE_KEY`, `WEBPUSH_SUBJECT` di `.env`.
3. Tabel `push_subscriptions` (id, user_id, endpoint, p256dh, auth, created_at).
4. Minta izin hanya setelah aksi pengguna (mis. tombol "Aktifkan notifikasi").
5. Service worker menangani event `push` dan `notificationclick`.
6. Catatan iOS: Web Push hanya bekerja pada PWA yang sudah dipasang (iOS 16.4+).

### 12.6 Anggaran performa

| Metrik | Target MVP |
| :--- | :--- |
| Lighthouse Performance (mobile) | ≥ 85 |
| LCP pada simulasi 4G | < 2,5 detik |
| JS awal layout PWA | < 150 KB (gzip) |
| CSS awal layout PWA | < 100 KB (gzip) |
| Halaman offline | < 100 ms setelah SW aktif |
| Installability | Lolos audit PWA Lighthouse |

Cara mencapai:

1. Layout PWA tidak memuat jQuery, DataTables, Select2, FullCalendar, atau SweetAlert2.
2. Gunakan `soft-ui-dashboard.min.css`, bukan versi non-min.
3. Muat ikon yang dipakai saja; Font Awesome penuh hanya di admin.
4. Gunakan `defer` untuk JS non-kritis.
5. Aktifkan kompresi dan cache header di web server.
6. Optimalkan gambar ikon (192/512, maskable).

---

## 13. Keamanan, Privasi, dan Audit

| Risiko | Dampak | Kontrol |
| :--- | :--- | :--- |
| Tanggal lahir mudah ditebak | Akun diambil alih | Rate limit 5/15 menit, pesan generik, audit, opsi OTP fase 2 |
| Brute force NIK | enumerasi karyawan | Throttle per IP + NIK, jeda progresif, log |
| CSRF | Aksi tidak sah | Aktifkan filter `csrf`; token di semua form; header untuk AJAX |
| IDOR lampiran | Data medis bocor | Cek pemilik/supervisor/HRD di controller; file di luar webroot |
| XSS | Script injection | `esc()` pada semua output; HTMLPurifier untuk konten kaya |
| SQL injection | Data bocor/rusak | Query builder/parameter binding |
| Session fixation | Sesi diambil alih | Regenerasi sesi Shield; cookie `HttpOnly`, `Secure`, `SameSite=Lax` |
| API key HRS bocor | Akses data karyawan | Simpan di `.env`; jangan kirim ke browser; jangan log |
| Cache PWA menyimpan data pribadi | Kebocoran di perangkat bersama | Jangan cache HTML terautentikasi; cache hanya aset statis |
| Registrasi publik | Akun liar | `allowRegistration = false` |
| Approval ganda | Data tidak konsisten | Transaksi + conditional update + cek `affectedRows()` |
| Self-approval | Penyalahgunaan | Blokir di workflow, bukan hanya UI |
| Log mengandung PII | Kebocoran | Jangan log tanggal lahir/NIK penuh; hash jika perlu korelasi |

Audit:

- `leave_request_logs` mencatat setiap transisi status, aktor, catatan, dan waktu.
- `auth_logins` Shield mencatat percobaan login admin; untuk login karyawan, tambahkan log aplikasi terpisah atau manfaatkan logger dengan data minimal.
- HRD dapat melihat riwayat perubahan pada detail pengajuan.
- Retensi: simpan pengajuan minimal sesuai kebijakan HRD; lampiran medis dapat dihapus setelah periode tertentu dengan jejak audit.

Matriks akses ringkas:

| Resource | Karyawan | Supervisor | HRD | Superadmin |
| :--- | :--- | :--- | :--- | :--- |
| Pengajuan sendiri | Lihat, buat, batal (pra-final) | Lihat jika anggota tim | Lihat semua | Lihat semua |
| Pengajuan tim | — | Lihat, setujui/tolak tahap SPV | Lihat semua | Lihat semua |
| Lampiran | Milik sendiri | Tim (jika perlu) | Semua | Semua |
| Kuota | Lihat sendiri | Lihat tim | Kelola | Kelola |
| Libur nasional | Lihat | Lihat | Kelola | Kelola |
| Laporan/ekspor | — | Tim | Semua | Semua |
| User & grup | — | — | — | Kelola |
| Area project/admin (`/dashboard`, `/projects`, `/tasks`, `/meetings`) | Tidak | Sesuai role internal | Sesuai role internal | Ya |

---

## 14. Rencana Pengujian dan Kriteria Penerimaan

### 14.1 Unit test

| Modul | Kasus |
| :--- | :--- |
| `LeaveCalculator` | Rentang tanpa libur; rentang dengan satu hari minggu; rentang dengan libur nasional; semua hari libur → 0; lintas tahun → error; `weekly_off_day = NULL` |
| `LeaveWorkflow` | Submit → pending_spv; SPV approve → pending_hrd; SPV reject; HRD approve; HRD reject; self-approval ditolak; aksi ganda ditolak; tim salah ditolak |
| Kuota | Reservasi pending; approve menambah terpakai; reject/cancel melepas; kuota habis; carry_over |
| `HrsClient` | Mapping payload; `libur` tak dikenal; tim tak dikenal; timeout; 404 |

Gunakan PHPUnit 10.5 yang sudah ada di `composer.json`.

### 14.2 Feature test

1. Login valid → redirect `/cuti`, sesi aktif.
2. Login dengan tanggal lahir salah → pesan generik, tidak ada sesi.
3. Login karyawan nonaktif → ditolak.
4. Percobaan ke-6 dalam 15 menit → diblokir.
5. Karyawan tidak bisa membuka `/persetujuan/cuti` (403/redirect).
6. Supervisor tidak bisa memproses tim lain.
7. HRD tidak bisa memproses pengajuan yang masih `pending_spv`.
8. Pengajuan overlap ditolak.
9. Pengajuan dengan hari efektif 0 ditolak.
10. Lampiran melebihi 5 MB / MIME salah ditolak.
11. Lampiran pengajuan orang lain tidak bisa diunduh.
12. CSRF token hilang → 403.
13. Ekspor CSV hanya untuk HRD.
14. Pengajuan lama setelah migrasi tetap tampil dan dapat diproses.
15. Karyawan tidak bisa membuka `/dashboard`, `/projects`, `/tasks`, atau `/meetings`; diarahkan ke `/cuti`.
16. Notifikasi dibuat untuk pihak yang tepat dan dapat ditandai dibaca.

### 14.3 Uji manual PWA

1. Install di Chrome Android dan Safari iOS (Add to Home Screen).
2. Buka offline → halaman fallback muncul, bukan data pengguna lama.
3. Setelah online → halaman termuat normal.
4. Update service worker → tombol muat ulang berfungsi.
5. Lighthouse: installable, performance ≥ 85.
6. Uji pembaca layar dasar (label, fokus, status).

### 14.4 Kriteria penerimaan MVP

- Karyawan aktif dapat login dengan NIK + tanggal lahir dalam < 3 detik pada jaringan normal.
- Kuota dihitung benar untuk kombinasi hari minggu + libur nasional.
- Supervisor hanya melihat timnya; HRD melihat semua.
- Persetujuan dua lapis berjalan dan tercatat di audit.
- Pengajuan yang ditolak/dibatalkan tidak memotong kuota final.
- Lampiran hanya dapat diakses pihak berwenang.
- PWA dapat dipasang dan menampilkan halaman offline.
- Modul lama `/leaves`, kalender, jadwal libur, dan peringatan benturan tetap berfungsi.
- Ekspor CSV dan PDF menghasilkan data yang sesuai filter.

---

## 15. Rencana Implementasi Bertahap

### 15.1 P0 — Fondasi dan MVP

| Langkah | Deliverable | Exit criteria |
| :--- | :--- | :--- |
| 1 | Migrasi skema + seed jenis cuti | `php spark migrate` bersih; data lama utuh |
| 2 | `HrsClient`, `Config\Hrs`, command sync | Sync idempotent; mapping tim/hari libur benar |
| 3 | Login karyawan + provisioning Shield | Login aktif/nonaktif, rate limit, fallback teruji |
| 4 | `LeaveCalculator` + kuota | Unit test lulus; saldo benar |
| 5 | Form pengajuan + riwayat | Submit, overlap, lampiran dasar |
| 6 | Approval supervisor + HRD | Dua lapis, audit, notifikasi in-app |
| 7 | Layout PWA + manifest + SW + offline | Installable; offline fallback; tanpa cache HTML privat |
| 8 | Perluasan admin `/leaves` | Filter status baru, detail timeline, kuota |

### 15.2 P1 — Penyempurnaan

- Lampiran privat + route unduh ber-otorisasi.
- Halaman kuota HRD dan CRUD libur nasional.
- Ekspor CSV + PDF.
- Notifikasi in-app lengkap (badge, daftar, tandai dibaca).
- Audit UI di detail pengajuan.
- Optimasi aset admin (muat DataTables/FullCalendar hanya di halaman yang perlu).

### 15.3 P2 — Lanjutan

- Web Push.
- Cuti setengah hari.
- Pengajuan lintas tahun dengan alokasi per tahun.
- Ekspor Excel (`phpoffice/phpspreadsheet`).
- Webhook/event HRS untuk sync real-time.
- OTP alternatif jika risiko tanggal lahir tidak diterima.

### 15.4 Rollout

1. Backup database dan file upload.
2. Uji migrasi di staging dengan salinan data produksi.
3. Jalankan sync HRS; verifikasi jumlah karyawan, tim, dan hari libur.
4. Backfill `effective_days` dan cek sampel manual.
5. Pilot satu tim (IE + satu tim produksi).
6. Training singkat HRD dan supervisor.
7. Monitor error log, login gagal, dan antrean approval.
8. Siapkan rollback: migrasi `down()` + restore backup.

---

## 16. Risiko dan Keputusan Terbuka

| No | Risiko/Keputusan | Dampak | Mitigasi | Status |
| :--- | :--- | :--- | :--- | :--- |
| R1 | Kontrak API HRS belum pasti | Integrasi bisa berubah | Isolasi di `HrsClient`; konfirmasi endpoint sebelum P0 | Perlu konfirmasi |
| R2 | Tanggal lahir sebagai kredensial lemah | Akun diambil alih | Rate limit, audit, pesan generik, opsi OTP | Perlu persetujuan HRD |
| R3 | Zona waktu UTC | Tanggal cuti meleset | Ubah ke `Asia/Jakarta`; uji batas hari | Wajib |
| R4 | `indexPage = index.php` | URL PWA tidak bersih | Set `app.indexPage = ''` + rewrite; atau sesuaikan manifest | Wajib |
| R5 | Data `pending` lama | Migrasi enum gagal | Migrasi dua tahap + dry run | Wajib |
| R6 | Tim tanpa supervisor | Pengajuan menggantung | Fallback ke HRD | Disetujui default |
| R7 | Nama bagian HRS tidak cocok | Karyawan tanpa tim | Peta konfigurasi + fallback + laporan HRD | Perlu data |
| R8 | Lampiran medis sensitif | Kebocoran | Simpan privat + route ber-otorisasi | Wajib |
| R9 | Aset admin berat | PWA lambat | Layout PWA ringan; defer aset admin | Wajib |
| R10 | Registrasi publik aktif | Akun liar | Nonaktifkan | Wajib |
| R11 | CSRF saat ini nonaktif | Aksi tidak sah | Aktifkan dan uji semua form | Wajib |
| R12 | Kebijakan kuota sakit | Salah hitung | Konfirmasi D2; default tidak memotong | Perlu persetujuan |
| R13 | Push notification | Scope melebar | Fase 2 | Disetujui default |
| R14 | Half-day | Perubahan skema | Tidak di MVP | Disetujui default |

---

## 17. Lampiran A — Peta Modul (Pengganti "Required Agent Skills")

| Kapabilitas dari dokumen lama | Modul di proyek | Tanggung jawab | Kontrak utama | Tes |
| :--- | :--- | :--- | :--- | :--- |
| `hrs-auth-bridge` | `App\Libraries\HrsClient` + `Cuti\AuthController` | Verifikasi NIK/tanggal lahir, mapping payload, upsert karyawan, provisioning Shield | `verifyEmployee(nik, birthDate): ?array`, `fetchEmployees(): array` | Unit mapping + feature login |
| `cuti-calculator-engine` | `App\Libraries\LeaveCalculator` | Hari efektif, kuota, reservasi, validasi lintas tahun | `effectiveDays(start, end, weeklyOff, holidays): int`, `quotaSummary(employeeId, year): array` | Unit test |
| `pwa-service-worker-manager` | `public/sw.js` + `public/assets/js/pwa.js` | Cache aset, fallback offline, update, install prompt | Event `install/activate/fetch/message` | Manual PWA + Lighthouse |
| `approval-notifier` | `App\Libraries\LeaveWorkflow` + `App\Libraries\LeaveNotifier` | Transisi status, guard role/tim, audit, notifikasi in-app | `submit`, `spvApprove`, `spvReject`, `hrdApprove`, `hrdReject`, `cancel` | Unit + feature |
| (baru) `quota-admin` | `LeaveQuotaController` + `LeaveQuotaModel` | Kelola kuota per karyawan/tahun | CRUD terbatas | Feature |
| (baru) `holiday-calendar` | `HolidayModel` + master data | Libur nasional | CRUD | Feature |
| (baru) `reporting` | `LeaveController::export/exportPdf` | CSV/PDF | Filter yang sama dengan daftar | Manual + feature |

### 17.1 Batas modul

- Controller tidak menghitung hari atau mengubah status langsung; semua lewat `LeaveCalculator`/`LeaveWorkflow`.
- `HrsClient` tidak menulis ke database; controller/command yang melakukan upsert. Ini memudahkan pengujian dan penggantian sumber data.
- `LeaveNotifier` tidak mengubah status; hanya membuat notifikasi setelah transaksi status berhasil.
- `sw.js` tidak mengetahui data pengguna; hanya aset statis dan fallback.

---

## 18. Lampiran B — Referensi Kode yang Diverifikasi

| File | Peran dalam adaptasi |
| :--- | :--- |
| `app/Config/Routes.php` | Titik tambah route PWA, supervisor, HRD; route `/leaves` saat ini `teamaccess` |
| `app/Controllers/LeaveController.php` | Diubah untuk status dua lapis, lampiran, ekspor; tetap menjadi halaman HRD |
| `app/Models/LeaveRequestModel.php` | Diubah untuk status baru, scope supervisor/HRD, query laporan |
| `app/Models/EmployeeModel.php` | Ditambah field HRS dan relasi tim/user |
| `app/Models/UserProfileModel.php` | Dipakai untuk link NIK dan routing tim supervisor |
| `app/Helpers/leave_helper.php` | Ditambah `leave_effective_days()`; badge status baru |
| `app/Config/Auth.php` | Login admin, `validFields`, `allowRegistration`, authenticator session |
| `app/Config/AuthGroups.php` | Tambah grup `karyawan`, `staff` |
| `app/Config/Filters.php` | Aktifkan CSRF; alias filter; `teamaccess` |
| `app/Filters/TeamAccessFilter.php` | Tetap dipakai untuk halaman HRD/admin |
| `app/Helpers/access_helper.php` | `is_super_team()` berbasis `teams.code = 'IE'` |
| `app/Views/layouts/main.php` | Layout admin; jangan dipakai untuk PWA |
| `app/Views/leaves/index.php`, `detail.php`, `form.php` | Diubah untuk status/timeline/lampiran |
| `app/Config/App.php` | Zona waktu dan `indexPage` |
| `public/assets/css/soft-ui-dashboard.css` | Token warna dan kelas Soft UI |
| `composer.json` | CI4, Shield, dompdf, HTMLPurifier; belum ada web-push/phpspreadsheet |

---

## 19. Ringkasan Hal yang Harus Dilakukan Saat Implementasi

1. Set `appTimezone = 'Asia/Jakarta'`, `app.indexPage = ''` (jika rewrite tersedia), dan `allowRegistration = false`.
2. Aktifkan filter `csrf` dan pastikan semua form memiliki token.
3. Tambah `KaryawanAreaFilter` agar akun grup `karyawan` tidak bisa masuk area project/admin.
4. Tambah grup Shield `karyawan`, `staff`; lengkapi UI `/users` untuk menetapkan peran. (Selesai 1 Des 2026.)
5. Jalankan migrasi baru; backfill data `pending` dan `effective_days`.
6. Implementasikan `HrsClient`, `LeaveCalculator`, `LeaveWorkflow`, `LeaveNotifier`.
7. Buat route dan controller PWA, supervisor, dan HRD sesuai §10.2.
8. Buat layout PWA ringan, manifest, service worker, halaman offline, dan ikon.
9. Perluas view admin `/leaves` untuk status baru, timeline, kuota, dan ekspor.
10. Uji unit, feature, PWA, keamanan, dan regresi modul lama.
11. Pilot satu tim sebelum rollout penuh.

Dokumen ini siap dijadikan acuan implementasi setelah keputusan D1–D8 dan risiko R1/R2/R7/R12 dikonfirmasi oleh HRD dan pemilik API HRS.