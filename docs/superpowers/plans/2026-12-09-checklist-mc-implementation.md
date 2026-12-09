# Audit Knitting (Checklist MC) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Mengimplementasikan fitur Audit Knitting (Checklist MC) di PWA untuk seluruh karyawan yang login beserta panel rekap admin, konfigurasi parameter dinamis per area, dan export `.xlsx` multi-sheet yang identik dengan `Audit Knitting 8 Desember 2026.xlsx`.

**Architecture:** Modul PWA berjalan di `/audit-mc/*` berbagi shell mobile 480px dan sesi autentikasi dengan `/cuti`, sementara panel rekap & konfigurasi admin berada di `/audit-mc/admin/*` memakai layout desktop. Data audit disimpan dalam 5 tabel relasional (`audit_sessions`, `checklist_items`, `area_checklist_configs`, `audit_machine_entries`, `audit_entry_results`) dengan JSON snapshot konfigurasi saat `SUBMITTED`, dan export workbook memakai `phpoffice/phpspreadsheet`.

**Tech Stack:** CodeIgniter `^4.7`, PHP `^8.2`, MariaDB/MySQL (dan SQLite in-memory untuk PHPUnit), `phpoffice/phpspreadsheet`, Bootstrap 5, Vanilla JS.

**Spec:** `docs/superpowers/specs/2026-12-09-checklist-mc-audit-knitting-design.md`

## Global Constraints

- Semua karyawan yang sudah login (`karyawan`, `staff`, `is_super_team()`) boleh mengakses `/audit-mc/*`, mengisi sesi/mesin, melihat riwayat, dan mengunduh `.xlsx` (`KaryawanAreaFilter` wajib mengizinkan `audit-mc` dan `audit-mc/*`).
- Panel `/audit-mc/admin/*` (rekap, buka kembali `SUBMITTED` ke `DRAFT`, dan kelola master checklist/area) hanya dapat diakses oleh user grup `staff` atau `is_super_team()`.
- Area baru `KK1A` (11 item aktif, `OLI_STANDAR_WAKTU` opsional) dan `KK7K` (15 item wajib saat `RUNNING`) ditambahkan ke tabel `areas` tanpa menghapus `KK7`.
- Form mesin PWA: `No MC` input manual, `Jarum` radio button (`120`, `144`, `168`), `Jenis` radio button (`PLAIN`, `TERRY`, boleh kosong saat `CO`/`STOP`), `Status` (`RUNNING`, `CO`, `STOP`).
- Sesi `SUBMITTED` menyimpan snapshot kolom ke `audit_sessions.checklist_snapshot` dan terkunci read-only di PWA; koreksi hanya melalui tombol admin **Buka Kembali ke `DRAFT`** lalu edit di `/audit-mc/sesi/{id}`.
- Semua route `POST` wajib memakai filter `csrf`; kontrol interaktif PWA minimal `44px`, `:focus-visible` jelas, dan mematuhi palet `DESIGN.md` (`#14213D`, `#788396`, `#D9A404`, `#1F7A5A`, `#B3392E`).

## Review Focus

- Nomor mesin sama dengan jarum/jenis berbeda dalam satu sesi (mis. `KK1A` `No 1` jarum `168 PLAIN` dan `144 PLAIN`) harus lolos simpan, sedangkan kombinasi persis `(session_id, machine_no, needle, machine_type)` ditolak dengan pesan validasi jelas — diuji di Task 3.
- Mesin berstatus `CO` / `STOP` (mis. `5 (CO)` jarum `144` dengan `Jenis` kosong dan temuan parsial `Per Tension = x`) tidak memicu error wajib isi parameter, sedangkan `RUNNING` memvalidasi `Jenis`, `Jarum`, dan seluruh item `is_required = 1` — diuji di Task 3.
- Perubahan `area_checklist_configs` / `checklist_items` oleh admin setelah sesi berstatus `SUBMITTED` tidak mengubah kolom atau label sesi historis saat dibuka atau diekspor ke `.xlsx`, dan reopen ke `DRAFT` lalu submit ulang menyegarkan snapshot — diuji di Task 3 & Task 5.
- Akun `karyawan` biasa harus tetap bisa mengunduh `.xlsx` dari `/audit-mc/sesi/{id}/export` dan `/audit-mc/export`, namun ditolak dari `/audit-mc/admin/*` dan ditolak melakukan mutasi pada sesi `SUBMITTED` — diuji di Task 2, Task 4, & Task 6.
- Query pengurutan jarum (`168`, `120`, `144`, `''`) dan migrasi tipe kolom (`LONGTEXT`/`TEXT`, tanpa ketergantungan sintaks eksklusif MySQL saat test) berjalan identik di MySQL/MariaDB maupun SQLite test — diuji di Task 1 & Task 5.

---

### Task 1: Dependency `phpoffice/phpspreadsheet`, Migration 5 Tabel, & Seeder Area/Checklist

**Files:**
- Modify: `composer.json`
- Create: `app/Database/Migrations/2026-12-09-000001_CreateAuditKnittingTables.php`
- Create: `app/Database/Seeds/AuditKnittingSeeder.php`
- Modify: `app/Database/Seeds/DatabaseSeeder.php`
- Test: `tests/unit/AuditKnittingMigrationSeederTest.php`

**Interfaces:**
- Produces: Tabel DB `audit_sessions`, `checklist_items`, `area_checklist_configs`, `audit_machine_entries`, `audit_entry_results`, serta baris `KK1A` & `KK7K` di `areas`.

- [ ] **Step 1: Install `phpoffice/phpspreadsheet` via Composer**

Run: `composer require phpoffice/phpspreadsheet`
Expected: Package terpasang di `vendor/phpoffice/phpspreadsheet` dan tercatat di `composer.json`.

- [ ] **Step 2: Write the failing test `tests/unit/AuditKnittingMigrationSeederTest.php`**

```php
<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

final class AuditKnittingMigrationSeederTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $seed        = 'App\Database\Seeds\AuditKnittingSeeder';
    protected $namespace   = 'App';

    public function testAuditTablesAndSeededAreaConfigsExistAndAreIdempotent(): void
    {
        $db = db_connect();
        foreach (['audit_sessions', 'checklist_items', 'area_checklist_configs', 'audit_machine_entries', 'audit_entry_results'] as $table) {
            $this->assertTrue($db->tableExists($table), "Tabel {$table} harus ada");
        }

        $this->assertSame(15, $db->table('checklist_items')->countAllResults());
        $this->assertSame(11, $db->table('area_checklist_configs')->where('area_code', 'KK1A')->countAllResults());
        $this->assertSame(15, $db->table('area_checklist_configs')->where('area_code', 'KK7')->countAllResults());
        $this->assertSame(15, $db->table('area_checklist_configs')->where('area_code', 'KK7K')->countAllResults());
        $this->assertSame(0, (int) $db->table('area_checklist_configs ac')
            ->join('checklist_items ci', 'ci.id = ac.checklist_item_id')
            ->where('ac.area_code', 'KK1A')
            ->where('ci.code', 'OLI_STANDAR_WAKTU')
            ->get()->getRowArray()['is_required']);

        $this->assertNotNull($db->table('areas')->where('code', 'KK1A')->get()->getRowArray());
        $this->assertNotNull($db->table('areas')->where('code', 'KK7K')->get()->getRowArray());

        // Seeder dijalankan ulang tidak menggandakan data
        (new \App\Database\Seeds\AuditKnittingSeeder(\Config\Database::connect()))->run();
        $this->assertSame(15, $db->table('checklist_items')->countAllResults());
    }
}
```

- [ ] **Step 3: Run test to verify it fails**

Run: `php vendor/bin/phpunit --no-coverage tests/unit/AuditKnittingMigrationSeederTest.php`
Expected: FAIL karena tabel `audit_sessions` dan `AuditKnittingSeeder` belum ada.

- [ ] **Step 4: Implement migration `app/Database/Migrations/2026-12-09-000001_CreateAuditKnittingTables.php`**

Definisikan 5 tabel sesuai spesifikasi Bagian 4.3 (`audit_sessions` dengan `checklist_snapshot` `TEXT`/`LONGTEXT` null, `checklist_items`, `area_checklist_configs`, `audit_machine_entries` dengan `created_by_user_id`, `audit_entry_results`), lengkap dengan unique keys (`uq_session_area_date`, `uq_item_code`, `uq_area_item`, `uq_session_mc_spec`, `uq_entry_item`), foreign keys, dan `down()` yang drop terbalik (`audit_entry_results` -> `audit_machine_entries` -> `area_checklist_configs` -> `checklist_items` -> `audit_sessions`). Gunakan `VARCHAR` untuk `status`/`machine_status`/`input_type` atau `ENUM` kompatibel SQLite test (`ENUM` bekerja di MySQL; untuk kompatibilitas migrasi di `DatabaseTestTrait` SQLite pakai `VARCHAR(20)` dengan default agar `Forge` SQLite tidak gagal).

- [ ] **Step 5: Implement seeder `app/Database/Seeds/AuditKnittingSeeder.php` & register in `DatabaseSeeder.php`**

Buat seeder idempoten (`upserting` berdasarkan `areas.code`, `checklist_items.code`, dan `(area_code, checklist_item_id)`): pastikan `KK1A` dan `KK7K` masuk ke `areas` (`group_area = 'Knitting'`, `is_active = 1`), seed 15 `checklist_items` dari `docs/superpowers/plans/2026-12-09-checklist-mc.md`, serta `area_checklist_configs` untuk `KK1A` (`11` item, `OLI_STANDAR_WAKTU` `is_required = 0`), `KK7` (`15` item wajib), dan `KK7K` (`15` item wajib). Panggil `AuditKnittingSeeder` dari `DatabaseSeeder::run()`.

- [ ] **Step 6: Run test + live `php spark migrate` & `php spark db:seed AuditKnittingSeeder`**

Run: `php vendor/bin/phpunit --no-coverage tests/unit/AuditKnittingMigrationSeederTest.php`
Expected: PASS.
Run: `php spark migrate; php spark db:seed AuditKnittingSeeder`
Expected: Migrasi dan seeder lokal sukses tanpa error.

- [ ] **Step 7: Commit**

```bash
git add composer.json composer.lock app/Database/Migrations/2026-12-09-000001_CreateAuditKnittingTables.php app/Database/Seeds/AuditKnittingSeeder.php app/Database/Seeds/DatabaseSeeder.php tests/unit/AuditKnittingMigrationSeederTest.php
git commit -m "feat(audit-mc): add spreadsheet library, database schema, and knitting seeder"
```

---

### Task 2: Models & Access Filters (`KaryawanAreaFilter` + `AuditAdminAccessFilter`)

**Files:**
- Create: `app/Models/AuditSessionModel.php`
- Create: `app/Models/ChecklistItemModel.php`
- Create: `app/Models/AreaChecklistConfigModel.php`
- Create: `app/Models/AuditMachineEntryModel.php`
- Create: `app/Models/AuditEntryResultModel.php`
- Create: `app/Filters/AuditAdminAccessFilter.php`
- Modify: `app/Filters/KaryawanAreaFilter.php:40-52`
- Modify: `app/Config/Filters.php:30-44`
- Test: `tests/unit/AuditModelsAndFilterTest.php`

**Interfaces:**
- Consumes: Skema 5 tabel dari Task 1, `is_super_team()` dari `app/Helpers/access_helper.php`.
- Produces:
  - `AreaChecklistConfigModel::getActiveItemsForArea(string $areaCode): array`
  - `AreaChecklistConfigModel::getConfiguredAreas(): array`
  - `AuditSessionModel::findOrCreateDraft(string $areaCode, string $auditDate, ?int $userId, string $auditorName): array`
  - `AuditSessionModel::getFilteredSessions(array $filters, int $limit = 50): array`
  - `AuditMachineEntryModel::getOrderedForSession(int $sessionId): array` (urut jarum `168`, `120`, `144`, `''`, lalu numeric `machine_no`, lalu `id`)
  - `AuditEntryResultModel::getMapForSession(int $sessionId): array` (`[entry_id][checklist_item_id] => row`)
  - `AuditEntryResultModel::getFindingsRecap(array $filters): array`
  - Filter alias `'auditadmin'` (`AuditAdminAccessFilter`: izinkan `inGroup('staff') || is_super_team()`).

- [ ] **Step 1: Write failing tests in `tests/unit/AuditModelsAndFilterTest.php`**

Uji `AreaChecklistConfigModel::getActiveItemsForArea('KK1A')` mengembalikan 11 item terurut `sort_order`, `AuditMachineEntryModel::getOrderedForSession()` mengurutkan `168 -> 120 -> 144 -> ''` dan nomor mesin numerik (`2` sebelum `10`) secara portabel (tanpa MySQL-only `FIELD()`), `KaryawanAreaFilter` mengizinkan `/audit-mc` dan `/audit-mc/sesi/1/export` namun tetap memblokir `/audit-mc/admin`, dan `AuditAdminAccessFilter` menolak user `karyawan` biasa serta mengizinkan `staff` maupun `is_super_team()`.

- [ ] **Step 2: Run test to verify it fails**

Run: `php vendor/bin/phpunit --no-coverage tests/unit/AuditModelsAndFilterTest.php`
Expected: FAIL karena Model dan `AuditAdminAccessFilter` belum dibuat.

- [ ] **Step 3: Implement the 5 Models (`app/Models/Audit*.php`, `ChecklistItemModel.php`, `AreaChecklistConfigModel.php`)**

Tulis 5 model CI4 sesuai kolom Task 1. Pada `AuditMachineEntryModel::getOrderedForSession(int $sessionId)`, ambil baris berdasarkan `session_id` lalu urutkan di PHP memakai bobot jarum (`['168' => 1, '120' => 2, '144' => 3, '' => 4]`), `(int) $machineNo` + `strnatcmp($machineNo)`, dan `id ASC` agar identik di MySQL dan SQLite.

- [ ] **Step 4: Implement `AuditAdminAccessFilter`, register `'auditadmin'` in `Filters.php`, and whitelist `audit-mc` in `KaryawanAreaFilter.php`**

Di `KaryawanAreaFilter.php`, izinkan `$path === 'audit-mc' || (str_starts_with($path, 'audit-mc/') && ! str_starts_with($path, 'audit-mc/admin'))`. Di `AuditAdminAccessFilter.php`, izinkan hanya bila `$user->inGroup('staff') || is_super_team()`, selain itu redirect ke `/cuti` (jika `karyawan`) atau `/dashboard` dengan flash error.

- [ ] **Step 5: Run test to verify it passes**

Run: `php vendor/bin/phpunit --no-coverage tests/unit/AuditModelsAndFilterTest.php`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Models/AuditSessionModel.php app/Models/ChecklistItemModel.php app/Models/AreaChecklistConfigModel.php app/Models/AuditMachineEntryModel.php app/Models/AuditEntryResultModel.php app/Filters/AuditAdminAccessFilter.php app/Filters/KaryawanAreaFilter.php app/Config/Filters.php tests/unit/AuditModelsAndFilterTest.php
git commit -m "feat(audit-mc): add models, admin access filter, and karyawan PWA whitelist"
```

---

### Task 3: Business Logic & Validation Service (`AuditSessionService`)

**Files:**
- Create: `app/Libraries/AuditSessionService.php`
- Test: `tests/unit/AuditSessionServiceTest.php`

**Interfaces:**
- Consumes: 5 Model dari Task 2.
- Produces:
  - `AuditSessionService::resolveColumnsForSession(array $session): array` (membaca `checklist_snapshot` JSON jika `status === 'SUBMITTED'` dan non-kosong; selain itu dari `AreaChecklistConfigModel::getActiveItemsForArea()`)
  - `AuditSessionService::saveMachineEntry(int $sessionId, array $input, int $userId, ?int $entryId = null): int`
  - `AuditSessionService::deleteMachineEntry(int $sessionId, int $entryId): void`
  - `AuditSessionService::updateSessionNotes(int $sessionId, string $notes): void`
  - `AuditSessionService::submitSession(int $sessionId, int $userId): void`
  - `AuditSessionService::reopenToDraft(int $sessionId): void`

- [ ] **Step 1: Write failing tests in `tests/unit/AuditSessionServiceTest.php`**

Uji kasus-kasus utama dari Review Focus:
1. `KK1A` menyimpan `No Mc = 1` jarum `168` `PLAIN` dan `No Mc = 1` jarum `144` `PLAIN` berhasil (2 entri terpisah), sedangkan `No Mc = 1` jarum `168` `PLAIN` kedua kalinya melempar `\DomainException` duplikat.
2. Saat `RUNNING`, item `is_required = 1` wajib terisi (`'0'`/`'1'` untuk `CHECK`, non-kosong untuk `TEXT`), `Jarum` harus `120|144|168`, `Jenis` harus `PLAIN|TERRY`; item `OLI_STANDAR_WAKTU` di `KK1A` (`is_required = 0`) boleh kosong.
3. Saat `CO` / `STOP`, `Jenis` boleh kosong (`''`) dan parameter cek boleh kosong (`0` baris di `audit_entry_results`), atau menyimpan temuan parsial (`5 (CO)` `144` hanya mengisi `PER_TENSION = 0`).
4. `submitSession()` membekukan kolom ke `checklist_snapshot`; setelah `area_checklist_configs` diubah, `resolveColumnsForSession()` pada sesi `SUBMITTED` tetap mengembalikan kolom lama, dan `saveMachineEntry()`/`deleteMachineEntry()` melempar `\DomainException`.
5. `reopenToDraft()` mengubah status ke `DRAFT`, menghapus `checklist_snapshot`, dan mengizinkan edit ulang.

- [ ] **Step 2: Run test to verify it fails**

Run: `php vendor/bin/phpunit --no-coverage tests/unit/AuditSessionServiceTest.php`
Expected: FAIL karena `AuditSessionService` belum ada.

- [ ] **Step 3: Implement `app/Libraries/AuditSessionService.php`**

Bungkus operasi tulis `saveMachineEntry` (`audit_machine_entries` + replace `audit_entry_results`) dan `submitSession` dalam transaksi DB. Validasi input secara ketat dan gunakan pesan error berbahasa Indonesia yang jelas untuk ditampilkan di UI.

- [ ] **Step 4: Run test to verify it passes**

Run: `php vendor/bin/phpunit --no-coverage tests/unit/AuditSessionServiceTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Libraries/AuditSessionService.php tests/unit/AuditSessionServiceTest.php
git commit -m "feat(audit-mc): implement AuditSessionService validation, locking, and snapshot"
```

---

### Task 4: Native `.xlsx` Exporter (`AuditExcelExporter`) & Download Endpoints

**Files:**
- Create: `app/Libraries/AuditExcelExporter.php`
- Test: `tests/unit/AuditExcelExporterTest.php`

**Interfaces:**
- Consumes: `AuditSessionService::resolveColumnsForSession()`, `AuditMachineEntryModel::getOrderedForSession()`, `AuditEntryResultModel::getMapForSession()`, `PhpOffice\PhpSpreadsheet\Spreadsheet`.
- Produces:
  - `AuditExcelExporter::buildSpreadsheetForSessions(array $sessions): \PhpOffice\PhpSpreadsheet\Spreadsheet`
  - `AuditExcelExporter::toBinaryString(\PhpOffice\PhpSpreadsheet\Spreadsheet $spreadsheet): string`

- [ ] **Step 1: Write failing test `tests/unit/AuditExcelExporterTest.php`**

Susun sesi sample `KK1A` (11 kolom dinamis, berisi `1` `168 PLAIN`, `3 (CO)` `168 PLAIN`, `5 (CO)` `144 ''` temuan parsial `PER_TENSION=0`, dan catatan `notes` multi-baris) dan sesi `KK7` (15 kolom dinamis, berisi `1 (S)`, `8` dengan `OLI_STANDAR_WAKTU='3/40'` dan temuan `0`). Panggil `buildSpreadsheetForSessions([$sessionKk1a, $sessionKk7])`, tulis ke binary dan muat kembali dengan `IOFactory::load()`:
- Assert nama sheet `['KK1A', 'KK7']`.
- Assert sel `A1` = `'AUDIT KNITTING'`, `A2` = `'Area : KK1A'`, `O2` diawali `'Tanggal : '`, merged ranges mencakup `A1:O1`, `A3:A4`, `B3:B4`, `C3:C4`, `D3:E3`, `F3:J3`, `K3:K4`, `L3:M3`, `N3:N4`, `O3:O4` pada sheet `KK1A` dan `N3:Q3` (`Yarn Feeder`) pada sheet `KK7`.
- Assert nilai `A7` = `'3 (CO)'`, `L6` di `KK7` = `'3/40'`, `D6` = `'v'`, sel temuan = `'x'`, serta blok `Note :` tertulis di bawah baris mesin terakhir.

- [ ] **Step 2: Run test to verify it fails**

Run: `php vendor/bin/phpunit --no-coverage tests/unit/AuditExcelExporterTest.php`
Expected: FAIL karena `AuditExcelExporter` belum ada.

- [ ] **Step 3: Implement `app/Libraries/AuditExcelExporter.php`**

Bangun generator sheet dinamis berbasis daftar kategori berurutan dari `resolveColumnsForSession($session)`: kategori beranggotakan >= 2 item me-merge horizontal baris `3`, kategori 1 item me-merge vertikal `3:4`, plus kolom tetap `No Mc` (`A3:A4`), `Jarum` (`B3:B4`), `Jenis` (`C3:C4`), dan `Keterangan` di ujung kanan (`<lastCol>3:<lastCol>4`). Terapkan border tabel rapi, alignment center untuk nilai `v`/`x`/`3/40`, format tanggal Indonesia (`8 Desember 2026`), dan blok `Note :`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php vendor/bin/phpunit --no-coverage tests/unit/AuditExcelExporterTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Libraries/AuditExcelExporter.php tests/unit/AuditExcelExporterTest.php
git commit -m "feat(audit-mc): implement multi-sheet xlsx exporter matching field template"
```

---

### Task 5: PWA Audit MC Routes, Controller, Mobile Views, & Layout Switcher

**Files:**
- Modify: `app/Config/Routes.php`
- Create: `app/Controllers/AuditMc/AuditController.php`
- Modify: `app/Views/pwa/layout.php`
- Modify: `app/Views/pwa/dashboard.php`
- Create: `app/Views/pwa/audit_mc/index.php`
- Create: `app/Views/pwa/audit_mc/session.php`
- Create: `app/Views/pwa/audit_mc/machine_form.php`
- Create: `app/Views/pwa/audit_mc/history.php`
- Modify: `public/assets/css/pwa.css`
- Modify: `public/sw.js` (`STATIC_CACHE` bump ke `'cuti-static-v6'`)
- Test: `tests/feature/AuditPwaFlowTest.php`

**Interfaces:**
- Consumes: `AuditSessionService`, `AuditExcelExporter`, `CurrentEmployee`, `AuditSessionModel`, `AreaChecklistConfigModel`.
- Produces: Route grup `audit-mc` (`GET /`, `POST buka`, `GET sesi/(:num)`, `POST sesi/(:num)/catatan`, `POST sesi/(:num)/submit`, `GET sesi/(:num)/mesin`, `POST sesi/(:num)/mesin/simpan`, `GET sesi/(:num)/mesin/(:num)`, `POST sesi/(:num)/mesin/(:num)/update`, `POST sesi/(:num)/mesin/(:num)/hapus`, `GET riwayat`, `GET sesi/(:num)/export`, `GET export`).

- [ ] **Step 1: Write failing feature test `tests/feature/AuditPwaFlowTest.php`**

Uji end-to-end controller dengan user grup `karyawan` login:
1. `POST audit-mc/buka` (`KK1A`, `2026-12-09`) membuat sesi `DRAFT` dan mengarahkan ke `/audit-mc/sesi/{id}`.
2. `POST audit-mc/sesi/{id}/mesin/simpan` dengan `No Mc = 1`, `Jarum = 168`, `Jenis = PLAIN`, `RUNNING`, dan hasil checklist menyimpan entri; tombol kembali / tambah lagi mengarah ke URL sesuai aksi.
3. `POST audit-mc/sesi/{id}/submit` mengunci sesi (`SUBMITTED`); request POST tambah/ubah mesin berikutnya ditolak dengan pesan error dan status tetap `SUBMITTED`.
4. `GET audit-mc/sesi/{id}/export` oleh user `karyawan` mengembalikan HTTP `200` dengan `Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet`.

- [ ] **Step 2: Run test to verify it fails**

Run: `php vendor/bin/phpunit --no-coverage tests/feature/AuditPwaFlowTest.php`
Expected: FAIL karena route dan `AuditController` belum ada.

- [ ] **Step 3: Add routes & implement `app/Controllers/AuditMc/AuditController.php`**

Daftarkan route `/audit-mc/*` di dalam grup `['filter' => 'session']` di `app/Config/Routes.php` dengan `['filter' => 'csrf']` pada seluruh `POST`. Implementasikan `AuditController` dengan dukungan download `.xlsx` baik 1 sesi (`/audit-mc/sesi/{id}/export`) maupun seluruh area pada tanggal terpilih (`/audit-mc/export?date=YYYY-MM-DD`).

- [ ] **Step 4: Update `pwa/layout.php`, `pwa/dashboard.php`, `public/assets/css/pwa.css`, `public/sw.js`, & create PWA views**

- Di `pwa/layout.php`: deteksi apakah path berada di `audit-mc*`; tampilkan switcher modul ringkas di header (`Cuti` / `Audit MC`) dan sesuaikan bottom nav saat di `audit-mc*` (`Audit`, `Riwayat`, `Cuti`, `Profil`, masing-masing tap target `>= 44px`). Juga dukung tampilan halaman untuk akun admin/staff yang mungkin belum terhubung ke `employees` (header nama fallback ke `auth()->user()->username`).
- Di `pwa/dashboard.php`: tambahkan tautan cepat menuju `Audit Checklist MC` (`/audit-mc`).
- Di `pwa/audit_mc/machine_form.php`: bangun radio tile `Jarum` (`120`, `144`, `168`), radio tile `Jenis` (`Plain`, `Terry`, plus opsi kosong saat `CO`/`STOP`), pilihan `Status` (`RUNNING`, `CO`, `STOP`), tombol *"Tandai Semua v (OK)"*, baris checklist per kategori dengan tombol toggle `v OK` / `x Temuan` (`>= 44px`, `:focus-visible`, kontras WCAG AA), input `TEXT` (`3/40`), `Keterangan`, serta 2 tombol submit (`Simpan & Tambah Mesin Lagi` dan `Simpan & Kembali ke Sesi`).
- Validasi sintaks JS inline dengan `node --check` dan `php -l`.

- [ ] **Step 5: Run test to verify it passes**

Run: `php vendor/bin/phpunit --no-coverage tests/feature/AuditPwaFlowTest.php`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Config/Routes.php app/Controllers/AuditMc/AuditController.php app/Views/pwa/layout.php app/Views/pwa/dashboard.php app/Views/pwa/audit_mc/ public/assets/css/pwa.css public/sw.js tests/feature/AuditPwaFlowTest.php
git commit -m "feat(audit-mc): add PWA routes, mobile field audit UI, and employee xlsx download"
```

---

### Task 6: Panel Admin (`/audit-mc/admin/*`) — Rekap Temuan, Reopen ke `DRAFT`, & Konfigurasi Checklist

**Files:**
- Modify: `app/Config/Routes.php`
- Create: `app/Controllers/AuditMc/AdminAuditController.php`
- Modify: `app/Views/layouts/main.php`
- Create: `app/Views/audit_mc_admin/index.php`
- Create: `app/Views/audit_mc_admin/config.php`
- Test: `tests/feature/AuditAdminTest.php`

**Interfaces:**
- Consumes: `AuditSessionService::reopenToDraft()`, `ChecklistItemModel`, `AreaChecklistConfigModel`, `AuditEntryResultModel::getFindingsRecap()`, `AreaModel`, filter `'auditadmin'`.
- Produces: Route grup `audit-mc/admin` (`GET /`, `POST sesi/(:num)/reopen`, `GET config`, `POST items/store`, `POST config/save`) + link menu sidebar **Audit Knitting (MC)** untuk `staff` / `is_super_team()`.

- [ ] **Step 1: Write failing feature test `tests/feature/AuditAdminTest.php`**

Uji:
1. User grup `karyawan` biasa mengakses `GET audit-mc/admin` dan `POST audit-mc/admin/sesi/{id}/reopen` ditolak / di-redirect.
2. User `staff` (dan user `is_super_team()`) dapat membuka `GET audit-mc/admin` dengan filter tanggal/area dan melihat angka rekap temuan nyata.
3. `POST audit-mc/admin/sesi/{id}/reopen` mengubah status `SUBMITTED` -> `DRAFT` dan mengosongkan `checklist_snapshot`.
4. `POST audit-mc/admin/items/store` dan `POST audit-mc/admin/config/save` menambah parameter baru / mengubah `is_required` area tanpa memengaruhi snapshot sesi `SUBMITTED` lain yang sudah ada sebelumnya.

- [ ] **Step 2: Run test to verify it fails**

Run: `php vendor/bin/phpunit --no-coverage tests/feature/AuditAdminTest.php`
Expected: FAIL karena route dan `AdminAuditController` belum ada.

- [ ] **Step 3: Implement routes, `AdminAuditController.php`, views (`audit_mc_admin/index.php`, `config.php`), & sidebar link**

- Daftarkan route `audit-mc/admin` dengan filter `['session', 'auditadmin']` dan `csrf` pada semua `POST`.
- Di `audit_mc_admin/index.php`: filter `date_from`, `date_to`, `area_code`, `status`; tampilkan ringkasan jumlah sesi, mesin `RUNNING`/`CO`/`STOP`, top temuan (`x`) per parameter, daftar sesi dengan tombol **Buka Kembali ke DRAFT** (`POST`), **Lihat di PWA**, dan **Export `.xlsx`** (per sesi maupun per tanggal).
- Di `audit_mc_admin/config.php`: form tambah `checklist_items` (`code`, `category`, `label`, `input_type`) serta form per-area (`area_code`) untuk mengaktifkan/menonaktifkan item, mengatur `is_required`, dan `sort_order`.
- Di `app/Views/layouts/main.php`: tambahkan menu **Audit Knitting (MC)** menuju `audit-mc/admin` bila `is_super_team() || auth()->user()?->inGroup('staff')`.

- [ ] **Step 4: Run full test suite & syntax checks**

Run: `php vendor/bin/phpunit --no-coverage tests/unit/AuditKnittingMigrationSeederTest.php tests/unit/AuditModelsAndFilterTest.php tests/unit/AuditSessionServiceTest.php tests/unit/AuditExcelExporterTest.php tests/feature/AuditPwaFlowTest.php tests/feature/AuditAdminTest.php`
Expected: PASS (semua test fitur Audit Knitting lulus).
Run: `php -l` pada seluruh file baru/ubah & `php spark routes | Select-String "audit-mc"`.

- [ ] **Step 5: Commit**

```bash
git add app/Config/Routes.php app/Controllers/AuditMc/AdminAuditController.php app/Views/layouts/main.php app/Views/audit_mc_admin/ tests/feature/AuditAdminTest.php
git commit -m "feat(audit-mc): add admin recap, reopen-to-draft action, and area checklist config"
```

---

## Self-Review Notes (Checked Against Spec)

1. **Spec coverage:** Seluruh bagian di `docs/superpowers/specs/2026-12-09-checklist-mc-audit-knitting-design.md` tercakup: composer `phpoffice/phpspreadsheet` + 5 tabel + `KK1A`/`KK7K` (Task 1), 5 model + filter akses `karyawan`/`staff`/`is_super_team()` (Task 2), service validasi `No MC` manual + radio `Jarum`/`Jenis` + `CO`/`STOP` parsial + `checklist_snapshot` (Task 3), export `.xlsx` template single/multi-sheet (Task 4), UI PWA mobile `/audit-mc/*` + download `.xlsx` semua user + switcher Cuti↔Audit MC (Task 5), dan admin rekap + reopen `DRAFT` + master config (Task 6).
2. **Type & signature consistency:** `AuditSessionService::resolveColumnsForSession()`, `saveMachineEntry()`, `submitSession()`, `reopenToDraft()`, `AuditExcelExporter::buildSpreadsheetForSessions()`, dan alias filter `'auditadmin'` konsisten di seluruh task.
3. **Review focus:** Seluruh 5 skenario risiko di Review Focus terikat langsung ke test di Task 1–6.
