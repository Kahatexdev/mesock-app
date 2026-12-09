# Sistem Cuti PWA — Pelengkapan MVP Satu Lapis — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menyelesaikan alur cuti satu lapis end-to-end sehingga bisa dicoba: semua jalur menulis lewat `LeaveWorkflow`, PWA dapat dipasang, notifikasi in-app berjalan, dan HRD dapat mengatur kuota.

**Architecture:** Memakai ulang CI4/Shield/Soft UI yang ada. Satu library workflow menjadi satu-satunya pintu perubahan status; library notifier menulis ke tabel baru setelah transaksi sukses; PWA memakai manifest/service worker relatif agar benar di subdirektori.

**Tech Stack:** PHP 8.2, CodeIgniter 4.7, Shield, MySQL, Bootstrap 5/Soft UI, vanilla JS.

**Spec:** `docs/superpowers/specs/2026-12-01-cuti-mvp-satu-lapis-design.md`

## Global Constraints

- Status tetap `pending`, `approved`, `rejected`, `cancelled`; tidak ada enum baru (satu lapis, `staff` sebagai approver).
- Tidak ada dependency Composer baru; tidak menyentuh Web Push, ekspor CSV/PDF, sync HRS, cuti setengah hari.
- CSRF hanya ditambahkan pada route POST `/leaves/*` dan route POST PWA baru; CSRF global tidak diaktifkan.
- Notifikasi ditulis setelah transaksi status sukses; aktor tidak menerima notifikasi atas aksinya sendiri.
- Semua output view memakai `esc()`; teks UI berbahasa Indonesia.
- Hari efektif: `weekly_off_day` 0–6 mengikuti `date('w')`; libur dari `holidays` dengan `is_active = 1`; lintas tahun ditolak.
- Jika auto-approval Bash tidak tersedia di sesi, jalankan perintah verifikasi manual dengan awalan `!`.

## Review Focus

1. HRD auto-approve saat kuota habis harus **ditolak** oleh workflow, bukan tersimpan lalu membuat saldo negatif. (Task 4)
2. Approval setelah libur nasional ditambahkan harus **menghitung ulang** `effective_days`. (Task 4)
3. Dua approval bersamaan: aksi kedua harus gagal "sudah diproses" tanpa log/notifikasi ganda. (Task 4)
4. IDOR notifikasi: user lain tidak boleh menandai/membaca notifikasi milik orang lain. (Task 6)
5. Deploy di subdirektori dengan `indexPage = ''`: login, redirect, manifest, dan offline tetap benar. (Task 8)
6. Pembatalan `approved` tanpa catatan harus ditolak. (Task 4)

---

### Task 1: Characterization test `LeaveCalculator`

**Files:**
- Test: `tests/unit/LeaveCalculatorTest.php` (create)

**Interfaces:**
- Consumes: `App\Libraries\LeaveCalculator::effectiveDays(string $startDate, string $endDate, ?int $weeklyOffDay, array $holidayDates = []): int`

- [ ] **Step 1: Write the failing/characterization test**

```php
<?php

use App\Libraries\LeaveCalculator;
use CodeIgniter\Test\CIUnitTestCase;

final class LeaveCalculatorTest extends CIUnitTestCase
{
    public function testCountsWeekdaysWithoutHolidays(): void
    {
        // Senin 7 Des 2026 s/d Minggu 13 Des 2026
        $this->assertSame(6, (new LeaveCalculator())->effectiveDays('2026-12-07', '2026-12-13', 0));
    }

    public function testSkipsNationalHoliday(): void
    {
        $this->assertSame(2, (new LeaveCalculator())->effectiveDays('2026-12-07', '2026-12-09', 0, ['2026-12-08']));
    }

    public function testWeeklyOffRemovesDay(): void
    {
        $this->assertSame(1, (new LeaveCalculator())->effectiveDays('2026-12-07', '2026-12-08', 1));
    }

    public function testNullWeeklyOffCountsAllDays(): void
    {
        $this->assertSame(2, (new LeaveCalculator())->effectiveDays('2026-12-07', '2026-12-08', null));
    }

    public function testReversedRangeThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new LeaveCalculator())->effectiveDays('2026-12-09', '2026-12-07', 0);
    }

    public function testAllDaysOffReturnsZero(): void
    {
        $this->assertSame(0, (new LeaveCalculator())->effectiveDays('2026-12-13', '2026-12-13', 0));
    }
}
```

- [ ] **Step 2: Run it**

Run: `php vendor/bin/phpunit tests/unit/LeaveCalculatorTest.php`
Expected: PASS (karakterisasi perilaku yang sudah ada). Jika FAIL, perbaiki test, bukan produksi.

- [ ] **Step 3: Commit**

```bash
git add tests/unit/LeaveCalculatorTest.php
git commit -m "test: characterize leave effective-day calculation"
```

---

### Task 2: Tabel dan model notifikasi

**Files:**
- Create: `app/Database/Migrations/2026-12-02-000008_CreateLeaveNotificationsTable.php`
- Create: `app/Models/LeaveNotificationModel.php`

**Interfaces:**
- Produces:
  - `App\Models\LeaveNotificationModel::forUser(int $userId, int $limit = 30): array`
  - `::unreadCount(int $userId): int`
  - `::markRead(int $id, int $userId): bool`
  - `::markAllRead(int $userId): int`
  - `::createForUsers(array $userIds, array $data): int` — `$data` keys: `leave_request_id` (int|null), `type` (string), `title` (string), `message` (string)

- [ ] **Step 1: Write the migration**

Ikuti pola `CreateLeaveRequestLogsTable`: `id BIGINT UNSIGNED AUTO_INCREMENT`, `user_id INT UNSIGNED`, `leave_request_id BIGINT UNSIGNED NULL`, `type VARCHAR(30)`, `title VARCHAR(150)`, `message TEXT`, `is_read BOOLEAN DEFAULT 0`, baris mentah `created_at DATETIME DEFAULT CURRENT_TIMESTAMP`; FK `user_id → users.id CASCADE/CASCADE`, `leave_request_id → leave_requests.id SET NULL/CASCADE`; key `(user_id, is_read)`.

- [ ] **Step 2: Run migration**

Run: `php spark migrate`
Expected: `CreateLeaveNotificationsTable` sukses, tanpa error.

- [ ] **Step 3: Write the model**

`$returnType = 'array'`, `$useTimestamps = false`, `$allowedFields = ['user_id','leave_request_id','type','title','message','is_read']`.

`createForUsers`: filter `> 0`, `array_unique`, lalu `insertBatch` baris `is_read => 0`; kembalikan `db_connect()->affectedRows()`.
`markRead`/`markAllRead`: pakai query builder langsung `$db->table('leave_notifications')` dengan `where('user_id', $userId)`, `update(['is_read' => 1])`, kembalikan `affectedRows()`.

- [ ] **Step 4: Verify**

Run: `php vendor/bin/phpunit tests/unit/LeaveCalculatorTest.php` (tidak boleh regresi) dan `php spark db:table leave_notifications`
Expected: tabel tampil dengan kolom sesuai.

- [ ] **Step 5: Commit**

```bash
git add app/Database/Migrations/2026-12-02-000008_CreateLeaveNotificationsTable.php app/Models/LeaveNotificationModel.php
git commit -m "feat: add leave notifications table and model"
```

---

### Task 3: `LeaveNotifier`

**Files:**
- Create: `app/Libraries/LeaveNotifier.php`

**Interfaces:**
- Consumes: `LeaveNotificationModel::createForUsers()`, `App\Models\EmployeeModel`, `App\Models\LeaveTypeModel`, `App\Models\UserProfileModel`, DB tabel `auth_groups_users`/`users`.
- Produces:
  - `submitted(array $leave, int $actorUserId): void`
  - `decided(array $leave, string $decision, int $actorUserId): void` (`$decision`: `approved`|`rejected`)
  - `cancelled(array $leave, int $actorUserId, bool $byStaff): void`
  - `ownerUserId(array $leave): ?int` — cari `employees.nik` dari `employee_id`, lalu `user_profiles.employee_id`; fallback `requested_by`.

- [ ] **Step 1: Write the library**

Payload notifikasi (copy final):
- submitted → title `Pengajuan cuti baru`, message `{nama} mengajukan {jenis} {start} s/d {end} ({days} hari efektif).`
- approved → title `Pengajuan cuti disetujui`, message `Pengajuan {jenis} {start} s/d {end} disetujui.`
- rejected → title `Pengajuan cuti ditolak`, message `Pengajuan {jenis} {start} s/d {end} ditolak. {catatan}` (catatan dari `approval_note` bila ada).
- cancelled → title `Pengajuan cuti dibatalkan`, message `Pengajuan {jenis} {start} s/d {end} dibatalkan.`

Penerima: `submitted` → `staffUserIds($actorUserId)`; `decided` → `ownerUserId($leave)` bila `!== $actorUserId`; `cancelled` → owner bila `$byStaff`, selain itu staff. Jangan kirim bila daftar kosong.

- [ ] **Step 2: Lint**

Run: `php -l app/Libraries/LeaveNotifier.php`
Expected: `No syntax errors detected`.

- [ ] **Step 3: Commit**

```bash
git add app/Libraries/LeaveNotifier.php
git commit -m "feat: add leave notification dispatcher"
```

---

### Task 4: Workflow jadi satu-satunya pintu status

**Files:**
- Modify: `app/Libraries/LeaveWorkflow.php`

**Interfaces:**
- Produces:
  - `submit(array $data, int $requestedBy, bool $autoApprove = false): int`
  - `approve(int $leaveId, int $approverId, ?string $note = null): bool`
  - `reject(int $leaveId, int $approverId, string $note): bool`
  - `cancel(int $leaveId, int $actorId, bool $isStaff = false, ?string $note = null): bool`

- [ ] **Step 1: Update `submit`**

- Tambah parameter `bool $autoApprove = false`.
- Saat `$autoApprove`, payload berisi `status => 'approved'`, `approved_by => $requestedBy`, `approved_at => date('Y-m-d H:i:s')`.
- Log: selalu `submitted` (`null → pending`); bila auto-approve tambahkan log `approved` (`pending → approved`).
- Setelah `transComplete()` sukses dan `! $autoApprove`, ambil ulang baris dengan `$leaveModel->find($id)` lalu panggil `(new LeaveNotifier())->submitted($row, $requestedBy)`; bungkus dalam `try/catch` + `log_message('error', ...)` agar kegagalan notifikasi tidak membatalkan pengajuan.

- [ ] **Step 2: Update `decide` untuk recompute + notifikasi**

- Sebelum update, hitung ulang `effectiveDays` dengan `LeaveCalculator::calculate($leave['start_date'], $leave['end_date'], $employee['weekly_off_day'])`; bila hasil `< 1` lempar `RuntimeException('Tidak ada hari kerja efektif pada rentang tanggal tersebut.')`.
- Sertakan `effective_days` pada payload update.
- Setelah commit sukses: `(new LeaveNotifier())->decided($row, $toStatus, $approverId)`.
- `reject` tetap mewajibkan catatan.

- [ ] **Step 3: Update `cancel`**

- Tambah parameter `?string $note = null`; bila `$leave['status'] === 'approved'` dan `trim($note) === ''`, lempar `RuntimeException('Alasan pembatalan wajib diisi.')`.
- Tulis `note` ke `leave_request_logs`.
- Setelah commit sukses: `(new LeaveNotifier())->cancelled($row, $actorId, $isStaff)`.

- [ ] **Step 4: Lint**

Run: `php -l app/Libraries/LeaveWorkflow.php`
Expected: `No syntax errors detected`.

- [ ] **Step 5: Verify double action**

Pada satu record `pending`, panggil `approve()` dua kali. Panggilan kedua harus melempar `RuntimeException('Pengajuan ini sudah diproses.')`, dan `leave_request_logs` hanya bertambah satu baris `approved`.

- [ ] **Step 6: Commit**

```bash
git add app/Libraries/LeaveWorkflow.php
git commit -m "feat: route leave status changes through workflow with audit and notifications"
```

---

### Task 5: `/leaves` memakai workflow + catatan batal

**Files:**
- Modify: `app/Controllers/LeaveController.php:57-225`
- Modify: `app/Config/Routes.php:118-128`
- Modify: `app/Views/leaves/detail.php:72-75`

**Interfaces:**
- Consumes: `LeaveWorkflow::submit/approve/reject/cancel` dari Task 4.

- [ ] **Step 1: Ganti `store`**

Hapus insert mentah dan kalkulasi lokal; panggil:

```php
$leaveId = (new LeaveWorkflow())->submit([
    'employee_id'   => $employeeId,
    'leave_type_id' => (int) $request->getPost('leave_type_id'),
    'start_date'    => $startDate,
    'end_date'      => $endDate,
    'reason'        => $request->getPost('reason'),
], auth()->id(), (bool) $request->getPost('auto_approve'));
```

Tangkap `RuntimeException`/`Throwable`, redirect back dengan `errors` dan `withInput()`. Sukses → redirect `/leaves/{id}` dengan flash sesuai `auto_approve`.

- [ ] **Step 2: Ganti `approve`, `reject`, `cancel`**

`approve` → `(new LeaveWorkflow())->approve($id, auth()->id(), $note ?: null)`.
`reject` → `->reject(...)` (catatan wajib).
`cancel` → `->cancel($id, auth()->id(), true, trim((string) $this->request->getPost('cancel_note')) ?: null)`.
Semua menangkap `Throwable` → flash `error`, redirect `/leaves/{id}`.

- [ ] **Step 3: CSRF pada route POST `/leaves/*`**

Ubah route `store`, `(:num)/approve`, `(:num)/reject`, `(:num)/cancel` menjadi `['filter' => 'csrf']`. Form terkait sudah memakai `csrf_field()`.

- [ ] **Step 4: Input catatan pada form batal**

Di `leaves/detail.php`, tambah `<input type="text" name="cancel_note" class="form-control mb-2" placeholder="Alasan pembatalan" <?= $leave['status'] === 'approved' ? 'required' : '' ?>>` di dalam form cancel.

- [ ] **Step 5: Verify**

Run: `php -l app/Controllers/LeaveController.php && php spark routes`
Expected: tidak ada syntax error; route `leaves/(:num)/approve` menampilkan filter csrf.

- [ ] **Step 6: Commit**

```bash
git add app/Controllers/LeaveController.php app/Config/Routes.php app/Views/leaves/detail.php
git commit -m "fix: make admin leave actions use workflow, quota, audit, and csrf"
```

---

### Task 6: Halaman notifikasi PWA

**Files:**
- Modify: `app/Config/Routes.php` (di grup `cuti`)
- Modify: `app/Controllers/Cuti/PortalController.php`
- Create: `app/Views/pwa/notifications.php`
- Modify: `app/Views/pwa/layout.php:37-41`

**Interfaces:**
- Consumes: `LeaveNotificationModel::forUser/unreadCount/markRead/markAllRead` (Task 2).

- [ ] **Step 1: Routes**

```php
$routes->get('notifikasi', 'Cuti\PortalController::notifications');
$routes->post('notifikasi/(:num)/baca', 'Cuti\PortalController::readNotification/$1', ['filter' => 'csrf']);
$routes->post('notifikasi/baca-semua', 'Cuti\PortalController::readAllNotifications', ['filter' => 'csrf']);
```

- [ ] **Step 2: Controller**

`notifications()` → `view('pwa/notifications', ['items' => $model->forUser((int) auth()->id())])`.
`readNotification(int $id)` → `markRead($id, (int) auth()->id())`, redirect `/cuti/notifikasi`.
`readAllNotifications()` → `markAllRead((int) auth()->id())`, redirect `/cuti/notifikasi`.

- [ ] **Step 3: View**

Extend `pwa/layout`; jika `empty($items)` tampilkan `.pwa-empty`; selain itu `.pwa-list` dengan `pwa-card pwa-list-item` per item: judul, pesan, tanggal (`date('d M Y H:i', strtotime($item['created_at']))`), dan form POST kecil "Tandai dibaca" (dengan `csrf_field()`) untuk item `is_read = 0`. Tambah form "Tandai semua dibaca" di atas daftar.

- [ ] **Step 4: Badge di layout**

Di `pwa/layout.php` header, setelah nama user, tambah tautan ke `site_url('cuti/notifikasi')` dengan ikon lonceng dan badge jumlah `(new \App\Models\LeaveNotificationModel())->unreadCount((int) auth()->id())` bila `> 0`; bungkus dengan `auth()->loggedIn()`.

- [ ] **Step 5: Verify**

Run: `php -l app/Controllers/Cuti/PortalController.php && php -l app/Views/pwa/notifications.php && php spark routes`
Expected: tiga route notifikasi muncul, tanpa error sintaks. Lalu uji IDOR: login sebagai user B, kirim POST `cuti/notifikasi/{id-milik-A}/baca`; respons diarahkan kembali dan `is_read` milik A tetap `0`.

- [ ] **Step 6: Commit**

```bash
git add app/Config/Routes.php app/Controllers/Cuti/PortalController.php app/Views/pwa/notifications.php app/Views/pwa/layout.php
git commit -m "feat: add in-app leave notifications page and badge"
```

---

### Task 7: Halaman kuota HRD

**Files:**
- Create: `app/Controllers/LeaveQuotaController.php`
- Create: `app/Views/leaves/quota.php`
- Modify: `app/Config/Routes.php` (grup `leaves`, sebelum `(:num)`)
- Modify: `app/Views/leaves/index.php:10-20` (tautan Kuota)

**Interfaces:**
- Consumes: `LeaveQuotaModel::getFor`, `LeaveCalculator::summary`, `EmployeeModel::getActiveWithTeam`.
- Produces: `index()`, `update()`.

- [ ] **Step 1: Routes**

```php
$routes->get('kuota', 'LeaveQuotaController::index');
$routes->post('kuota', 'LeaveQuotaController::update', ['filter' => 'csrf']);
```

Letakkan sebelum `$routes->get('(:num)', ...)`.

- [ ] **Step 2: Controller**

`index()`: baca `year` (default `date('Y')`) dan `team_id`; ambil karyawan aktif (filter tim bila dipilih); untuk tiap karyawan ambil `getFor()` dan `summary()`; kirim `['title','year','teams','teamId','rows']`.
`update()`: validasi `employee_id` natural, `year` natural, `quota` natural, `carry_over` permit_empty natural, `note` max 255; `getFor` lalu `update`/`insert`; `log_message('info', 'Kuota cuti diubah user={id} employee={id} year={tahun} quota={q} carry={c}')`; redirect ke `site_url('leaves/kuota') . '?year=' . $year . '&team_id=' . $teamId`.

- [ ] **Step 3: View**

Extend `layouts/main`; filter GET tahun + tim; tabel dengan kolom Karyawan, Tim, Kuota, Carry Over, Terpakai, Menunggu, Sisa, Aksi; tiap baris form POST `leaves/kuota` dengan `csrf_field()`, hidden `employee_id`/`year`, input number `quota`/`carry_over`, input text `note`, tombol Simpan.

- [ ] **Step 4: Tautan di header**

Tambah `<a href="<?= site_url('leaves/kuota') ?>" class="btn btn-sm btn-outline-secondary mb-0 me-1"><i class="ni ni-credit-card me-1"></i> Kuota</a>`.

- [ ] **Step 5: Verify**

Run: `php -l app/Controllers/LeaveQuotaController.php && php spark routes`
Expected: `leaves/kuota` muncul sebelum `leaves/(:num)`.

- [ ] **Step 6: Commit**

```bash
git add app/Controllers/LeaveQuotaController.php app/Views/leaves/quota.php app/Config/Routes.php app/Views/leaves/index.php
git commit -m "feat: add HRD leave quota management page"
```

---

### Task 8: URL bersih, manifest/SW relatif, update SW, ikon

**Files:**
- Modify: `app/Config/App.php:43` (`indexPage`)
- Modify: `public/manifest.webmanifest`
- Modify: `public/sw.js`
- Modify: `public/assets/js/pwa.js`
- Modify: `app/Views/pwa/layout.php`
- Modify: `app/Filters/KaryawanAreaFilter.php`
- Create: `app/Commands/PwaIcons.php`

- [ ] **Step 1: `indexPage` kosong**

Ubah `public string $indexPage = 'index.php';` menjadi `''`. Pastikan `.htaccess` aktif (sudah ada aturan rewrite).

- [ ] **Step 2: Manifest relatif**

`start_url: "./cuti"`, `scope: "./"`, `id: "./cuti"`, ikon `./assets/img/pwa/icon.svg` (any), `./assets/img/pwa/icon-192.png` (192x192), `./assets/img/pwa/icon-512.png` (512x512), `./assets/img/pwa/icon-512-maskable.png` (512x512 maskable).

- [ ] **Step 3: SW relatif**

`PRECACHE` memakai `./assets/...` dan `./offline.html`; `OFFLINE_URL = new URL('./offline.html', self.location).href`.
Di handler `fetch`, hitung path relatif:

```js
const scopePath = new URL(self.registration.scope).pathname;
const rel = url.pathname.startsWith(scopePath) ? url.pathname.slice(scopePath.length) : url.pathname.replace(/^\//, '');
if (rel.startsWith('assets/')) { /* stale-while-revalidate */ }
```

- [ ] **Step 4: Update flow di `pwa.js` + tombol di layout**

Layout: tambah `<button type="button" id="pwa-refresh" class="pwa-btn-primary d-none">Versi baru tersedia — Muat ulang</button>` di dalam `pwa-shell`.
`pwa.js`: pada `registration.updatefound`, bila `newWorker.state === 'installed'` dan `navigator.serviceWorker.controller` ada → tampilkan `#pwa-refresh`; klik → `newWorker.postMessage('SKIP_WAITING')`; `navigator.serviceWorker.addEventListener('controllerchange', ...)` → `location.reload()` sekali.

- [ ] **Step 5: Normalisasi path filter**

Di `KaryawanAreaFilter::before`, setelah `$path = trim(...)`:

```php
$basePath = rtrim((string) parse_url(base_url(), PHP_URL_PATH), '/');
if ($basePath !== '' && ($path === ltrim($basePath, '/') || str_starts_with($path, ltrim($basePath, '/') . '/'))) {
    $path = trim(substr($path, strlen(ltrim($basePath, '/'))), '/');
}
if (str_starts_with($path, 'index.php')) {
    $path = trim(substr($path, strlen('index.php')), '/');
}
```

Lalu cocokkan allowlist seperti sekarang.

- [ ] **Step 6: Command ikon**

`php spark pwa:icons` menghasilkan `public/assets/img/pwa/icon-192.png`, `icon-512.png`, `icon-512-maskable.png` dengan GD: latar `#cb0c9f` penuh, badan kalender putih membulat, dua tab dan tiga garis magenta, centang putih. Jika `extension_loaded('gd')` false → `RuntimeException('GD tidak tersedia...')`.

- [ ] **Step 7: Verify**

Run: `php spark pwa:icons && php -l app/Filters/KaryawanAreaFilter.php`
Expected: tiga file PNG dibuat; lint bersih. Lalu buka `http://172.23.36.126/mesock-app/public/cuti/masuk` (tanpa `index.php`).

- [ ] **Step 8: Commit**

```bash
git add app/Config/App.php public/manifest.webmanifest public/sw.js public/assets/js/pwa.js app/Views/pwa/layout.php app/Filters/KaryawanAreaFilter.php app/Commands/PwaIcons.php public/assets/img/pwa
git commit -m "feat: clean URLs and make PWA assets work from a subdirectory"
```

---

### Task 9: Verifikasi akhir dan status PRD

**Files:**
- Modify: `dokumentasi_prd_desain_sistem_cuti_pwa.md` (§0.3)

- [ ] **Step 1: Jalankan test dan migrasi**

Run: `php spark migrate` lalu `php vendor/bin/phpunit`
Expected: migrasi bersih; seluruh test lulus.

- [ ] **Step 2: Checklist manual**

1. Login karyawan (NIK + tanggal lahir) → dashboard.
2. Ajukan cuti → detail, notifikasi staff bertambah.
3. Staff setujui di `/persetujuan/cuti` → status `approved`, notifikasi karyawan masuk, badge berkurang setelah dibaca.
4. HRD catat cuti `auto_approve` di `/leaves/create` → kuota terpotong; kuota habis → ditolak.
5. HRD setujui pengajuan pending → `effective_days` dihitung ulang.
6. `/leaves/kuota`: ubah kuota → sisa berubah.
7. Batal `approved` tanpa catatan → ditolak; dengan catatan → `cancelled`.
8. PWA: install, offline → `offline.html`, deploy aset baru → tombol muat ulang muncul.

- [ ] **Step 3: Perbarui status PRD**

Ubah §0.3: Notifikasi in-app → Selesai; Kuota HRD (P1) → Selesai; URL/PWA → catat perbaikan; dua lapis & Web Push tetap Belum.

- [ ] **Step 4: Commit**

```bash
git add dokumentasi_prd_desain_sistem_cuti_pwa.md
git commit -m "docs: update cuti PRD implementation status"
```