# Sistem Cuti PWA — Pelengkapan MVP Satu Lapis

> Lanjutan dari `dokumentasi_prd_desain_sistem_cuti_pwa.md`. Dokumen ini hanya
> mengatur delta yang belum ada;PRD tetap menjadi acuan utama.
> Tanggal: 1 Desember 2026

## Intent

Menyelesaikan MVP satu lapis (peran internal dipegang `staff`) agar alur cuti
bisa dicoba end-to-end dari HP: karyawan masuk, mengajukan, staff menyetujui,
HRD mencatat/menyetujui, kuota terlihat, dan notifikasi in-app diterima.

## Why now

Alur satu lapis sudah berjalan, tetapi tiga hal membuatnya belum layak dicoba:
jalur `/leaves` melewati aturan kuota/audit, URL aplikasi tidak cocok dengan
manifest PWA, dan tidak ada notifikasi. Tanpa perbaikan ini, percobaan akan
menghasilkan data kuota yang salah dan PWA yang tidak bisa dipasang.

## Goals

1. Semua jalur penulisan cuti (portal maupun `/leaves`) melalui `LeaveWorkflow`.
2. URL aplikasi, manifest, service worker, dan filter area konsisten sehingga
   PWA dapat dipasang dan dibuka.
3. Notifikasi in-app untuk pengajuan baru, keputusan, dan pembatalan.
4. Halaman kuota HRD untuk melihat dan menyesuaikan kuota per karyawan/tahun.
5. Unit test untuk logika hari efektif, plus checklist uji manual alur.

## Non-goals

- Approval dua lapis supervisor → HRD (tetap fase lanjutan sesuai PRD §0.3).
- Web Push, ekspor CSV/PDF, sync HRS massal, cuti setengah hari, Excel.
- Perubahan tema admin atau struktur menu di luar yang disebut di sini.

## Constraints

- CodeIgniter 4.7, PHP 8.2, Shield session, MySQL `mesocks-app`, Soft UI.
- Status tetap `pending/approved/rejected/cancelled`; enum tidak diubah.
- Tidak ada build pipeline Node; aset PWA statis.
- `app.indexPage` diubah menjadi `''`; `public/.htaccess` sudah memiliki aturan
  rewrite, tetapi Apache harus mengizinkan `.htaccess` (AllowOverride).
- Lingkungan uji PHPUnit memakai SQLite `:memory:` sementara migrasi proyek
  MySQL-spesifik, sehingga test database tidak dijalankan pada tahap ini.

## Approaches considered

- **A. MVP operasional (dipilih).** Perbaiki jalur HRD, URL/PWA, notifikasi,
  kuota, dan test. Cukup untuk mencoba alur nyata tanpa menambah risiko.
- **B. Semua P1 PRD.** Termasuk ekspor, sync HRS, dan optimasi aset admin.
  Menunda percobaan tanpa manfaat langsung; ditolak untuk tahap ini.
- **C. Hanya jalur HRD + URL.** Paling cepat, tetapi notifikasi adalah bagian
  MVP PRD §15.1 langkah 6 dan halaman kuota dibutuhkan HRD saat mencoba;
  ditolak karena meninggalkan MVP tidak utuh.

## Design

### 1. Satu jalur workflow untuk semua penulisan cuti

- `LeaveWorkflow::submit(array $data, int $requestedBy, bool $autoApprove = false)`
  tetap menghitung `effective_days`, memeriksa kuota/overlap, dan menulis log.
  Dengan `$autoApprove = true` (dipakai HRD di `/leaves`), status langsung
  `approved` dan `approved_by/approved_at` diisi dalam transaksi yang sama.
- `LeaveWorkflow::approve` menghitung ulang `effective_days` (libur nasional
  bisa berubah setelah pengajuan dibuat), menolak self-approval, memakai
  `UPDATE ... WHERE status = 'pending'` + cek `affectedRows()`, lalu menulis log.
- `LeaveWorkflow::reject` tetap mewajibkan catatan; `cancel` menerima
  `isStaff` dan menolak pembatalan `approved` tanpa catatan. Form batal di
  `leaves/detail.php` ditambah input catatan (wajib saat status `approved`).
- `LeaveController::store/approve/reject/cancel` tidak lagi menulis status
  langsung; semuanya mendelegasikan ke workflow. Checkbox `auto_approve`
  yang sudah ada diteruskan sebagai argumen.
- Saat `autoApprove`, log mencatat `submitted` lalu `approved`; notifikasi
  `submitted` ke staff dilewati karena tidak ada tahap persetujuan.
- Route POST `/leaves/*` diberi filter `csrf` (semua form terkait sudah
  memakai `csrf_field()`), tanpa mengaktifkan CSRF global agar modul lain
  tidak ikut berubah.
- `LeaveController::approve/reject/cancel` memakai guard yang sama sehingga
  `approved_by` dan `approval_note` tetap terisi untuk tampilan lama.

### 2. URL aplikasi dan PWA

- `app.indexPage = ''`. Semua tautan memakai `site_url()` sehingga mengikuti.
- `public/manifest.webmanifest` memakai URL relatif terhadap lokasi manifest:
  `"start_url": "./cuti"`, `"scope": "./"`, `"id": "./cuti"`, ikon
  `"./assets/img/pwa/..."`. Dengan begitu aplikasi tetap benar di subdirektori.
- `public/sw.js`: `PRECACHE` dan `OFFLINE_URL` memakai path relatif; handler
  `fetch` menghitung path relatif terhadap scope sebelum mencocokkan `/assets/`.
- `app/Views/pwa/layout.php`: registrasi SW tetap memakai `base_url('sw.js')`
  dengan scope dari `site_url('cuti')`.
- `public/assets/js/pwa.js`: tangkap `updatefound`; bila worker baru
  terpasang dan sudah ada controller, tampilkan tombol "Muat ulang" yang
  mengirim `SKIP_WAITING`; `controllerchange` memuat ulang sekali.
- `App\Filters\KaryawanAreaFilter`: normalkan path dengan membuang base path
  `base_url()` dan segmen `index.php` sebelum mencocokkan allowlist, agar
  bekerja baik di root maupun subdirektori.
- Ikon PNG 192/512 dibuat lewat command `php spark pwa:icons` (GD), karena
  file biner tidak bisa ditulis langsung dari sesi ini. Manifest tetap
  menyertakan SVG `sizes: any` sebagai fallback.

### 3. Notifikasi in-app

- Migrasi `2026-12-02-000008_CreateLeaveNotificationsTable.php` mengikuti DDL
  PRD §7.3.5 (`user_id`, `leave_request_id`, `type`, `title`, `message`,
  `is_read`, index `(user_id, is_read)`).
- `LeaveNotificationModel`: `forUser`, `unreadCount`, `markRead` (selalu
  dibatasi `user_id`), `markAllRead`, `createForUsers`.
- `LeaveNotifier` dipanggil setelah transaksi status sukses:
  - `submitted` → semua user aktif bergrup `staff`, kecuali aktor.
  - `approved`/`rejected` → `requested_by` (pemilik pengajuan), kecuali aktor.
  - `cancelled` → pihak lawan (bila dibatalkan karyawan, staff diberi tahu;
    bila dibatalkan staff, pemilik diberi tahu), kecuali aktor.
- Route: `GET /cuti/notifikasi`, `POST /cuti/notifikasi/(:num)/baca`,
  `POST /cuti/notifikasi/baca-semua` (csrf). Semua di dalam grup `session`.
- `PortalController::notifications/readNotification/readAllNotifications`.
- View `pwa/notifications.php`; badge jumlah belum dibaca di header
  `pwa/layout.php`, tertaut ke halaman notifikasi.

### 4. Halaman kuota HRD

- `LeaveQuotaController::index` menampilkan filter tahun dan tim, daftar
  karyawan aktif beserta kuota (baris `employee_leave_quotas` atau default
  `Config\Cuti::$defaultAnnualQuota`), terpakai/terpesan/sisa dari
  `LeaveCalculator::summary`.
- `LeaveQuotaController::update` menerima `employee_id`, `year`, `quota`,
  `carry_over`, `note`; membuat baris bila belum ada, memperbarui bila ada.
  Perubahan dicatat lewat `log_message('info', ...)` (PRD §8.2 poin 5
  menyebut log audit HRD; tabel `leave_request_logs` terikat ke satu
  pengajuan sehingga tidak dipakai).
- Route statis `/leaves/kuota` didefinisikan sebelum `/leaves/(:num)`.
- View `leaves/quota.php`; tautan "Kuota" di header `leaves/index.php`.

### 5. Test dan verifikasi

- `tests/unit/LeaveCalculatorTest.php`: rentang tanpa libur, satu hari libur
  rutin, libur nasional, semua libur → 0, rentang terbalik → error,
  `weekly_off_day = NULL`.
- Test database tidak dijalankan (SQLite `:memory:` vs migrasi MySQL);
  verifikasi alur memakai checklist manual:
  1. `php spark migrate` dan `php spark pwa:icons` bersih, lalu login karyawan.
  2. Ajukan cuti → muncul di `/persetujuan/cuti` + notifikasi staff.
  3. Staff setujui → status `approved` + notifikasi karyawan.
  4. HRD catat cuti dengan `auto_approve` → kuota terpotong, log tercatat.
  5. HRD setujui pengajuan pending → `effective_days` dihitung ulang.
  6. Ubah kuota di `/leaves/kuota` → ringkasan berubah.
  7. PWA terpasang, offline menampilkan `offline.html`, update SW berfungsi.

## What is left to the builder

- Penempatan akhir tautan kuota dan notifikasi di UI admin.
- Teks microcopy notifikasi.
- Cara membuat ikon bila GD tidak tersedia (fallback: pertahankan SVG dan
  catat sebagai risiko installability).