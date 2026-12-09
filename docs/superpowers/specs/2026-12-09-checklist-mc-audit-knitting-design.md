# Desain Fitur Audit Knitting (Checklist MC) — PWA & Export Excel

> **Tanggal:** 9 Desember 2026
> **Branch:** `feat/checklist-mc`
> **Referensi Skema Awal:** `docs/superpowers/plans/2026-12-09-checklist-mc.md`
> **Referensi Template Lapangan:** `Audit Knitting 8 Desember 2026.xlsx`

---

## 1. Tujuan & Konteks

Audit mesin knitting di area produksi saat ini dicatat memakai workbook Excel (`Audit Knitting <Tanggal>.xlsx`) per area (`KK1A`, `KK7`, dst.). Fitur **Checklist MC (Audit Knitting)** memindahkan pencatatan lapangan ke aplikasi PWA yang sudah dipakai karyawan agar:

1. Semua karyawan yang sudah login ke aplikasi (baik `karyawan` maupun `staff`) dapat melakukan audit langsung dari ponsel di area mesin dengan alur input cepat per mesin.
2. Data audit tersimpan terstruktur per `Area × Tanggal` dengan parameter dinamis per area, status mesin (`RUNNING`, `CO`, `STOP`), serta catatan temuan.
3. Staff/Admin dapat meninjau rekap temuan lintas tanggal/area, mengatur parameter checklist per area tanpa ubah skema tabel, dan mengekspor file `.xlsx` asli yang formatnya identik dengan template `Audit Knitting 8 Desember 2026.xlsx`.

### Non-Goals & Anti-Goals
- **Non-Goal:** Tidak membuat tabel/API master daftar nomor mesin permanen di tahap ini (nomor mesin tetap diinput manual oleh auditor sesuai kondisi lantai produksi).
- **Non-Goal:** Tidak mengganti modul `DailyTaskController` (`Checklist Pekerjaan` tim non-produksi).
- **Anti-Goal:** Menghindari form tabel 15 kolom menyamping di layar ponsel (sulit diketuk dan rawan salah baris) serta menghindari export `.xls` berbasis HTML yang memicu peringatan format Excel dan tidak mendukung multi-sheet.

---

## 2. Kendala & Konteks Sistem Saat Ini

- **Stack:** CodeIgniter `^4.7`, PHP `^8.2` (ekstensi `zip`, `xml`, `xmlwriter`, `gd`, `mbstring` sudah aktif), MariaDB/MySQL, Bootstrap 5 + Vanilla JS tanpa build step (`npm`/bundler).
- **Auth & Filter:** Login karyawan memakai portal `/cuti/masuk` (atau `/login` Shield). [KaryawanAreaFilter](file:///c:/laragon/www/mesock-app/app/Filters/KaryawanAreaFilter.php) saat ini membatasi grup `karyawan` agar hanya mengakses `/cuti/*`, aset statis, dan `/logout`.
- **PWA Shell & Service Worker:** `manifest.webmanifest` menggunakan `scope: "./"` dan `public/sw.js` hanya men-cache aset statis `/assets/*` (navigasi terautentikasi selalu network-first dengan fallback `offline.html`).
- **Area Eksisting:** Tabel `areas` di DB saat ini memiliki `KK1`, `KK2`, `KK7`, `KK9`, `KK11`, `ALLAREAs` untuk kelompok Knitting, namun belum memiliki `KK1A` dan `KK7K`.

---

## 3. Pendekatan yang Dipilih

Dari tiga opsi yang dievaluasi (A: `/audit-mc/*` di shell PWA bersama + input per mesin + `phpoffice/phpspreadsheet`; B: menumpang `/cuti/audit-mc/*` + HTML `.xls`; C: input grid matriks ala Excel di HP + `.xlsx`), dipilih **Pendekatan A**:

- Route PWA bersih di `/audit-mc/*` (berbagi sesi login, CSS token `DESIGN.md`, dan shell mobile 480px dengan `/cuti/*`), dengan whitelist di `KaryawanAreaFilter`.
- Input dilakukan **per entri mesin** dan langsung tersimpan ke DB di dalam sesi `DRAFT`, sehingga aman bila sinyal terputus di area mesin.
- Export `.xlsx` memakai `phpoffice/phpspreadsheet` agar mendukung multi-sheet per area dalam satu workbook dan 2-baris header merge seperti template.

---

## 4. Arsitektur & Alur Fitur

### 4.1 Akses & Navigasi
- **Semua User Login (`/audit-mc/*`, filter `session` + diizinkan di `KaryawanAreaFilter`):**
  - Switcher/menu akses cepat antara modul **Cuti** (`/cuti`) dan **Audit MC** (`/audit-mc`) pada header/beranda PWA serta di halaman masuk setelah login.
  - Bottom nav khusus mode Audit MC (maksimal 480px): `Sesi` (`/audit-mc`), `Riwayat` (`/audit-mc/riwayat`), `Cuti` (`/cuti`), `Profil` (`/cuti/profil`).
- **Admin / Staff Panel (`/audit-mc/admin/*`, filter `session` + `staffaccess` / `teamaccess`):**
  - Pilihan akses admin ditetapkan untuk grup `staff` atau `is_super_team()` *(keputusan perancang — lihat Daftar Keputusan di Bagian 6)*, dengan menu **Audit Knitting (MC)** di sidebar admin.

### 4.2 Area & Master Checklist Dinamis
- Menambahkan area **`KK1A`** (`name: KK1A`, `code: KK1A`, `group_area: Knitting`) dan **`KK7K`** (`name: KK7K`, `code: KK7K`, `group_area: Knitting`) ke tabel `areas` via migration/seeder tanpa menghapus area eksisting (`KK7` tetap dipertahankan).
- **15 parameter master (`checklist_items`):**
  - `Sensor Jarum`: `Kaki` (`SENSOR_KAKI`, CHECK), `Latch & Hook` (`SENSOR_LATCH_HOOK`, CHECK)
  - `Tension & Automatic`: `Rubber` (`TENSION_RUBBER`, CHECK), `Face Yarn` (`TENSION_FACE_YARN`, CHECK), `Back Yarn` (`TENSION_BACK_YARN`, CHECK), `Design` (`TENSION_DESIGN`, CHECK), `Sensor Upper Cutter` (`TENSION_UPPER_CUTTER`, CHECK)
  - `Benang`: `Benang Di Tumpuk & Di Sambung` (`BENANG_TUMPUK_SAMBUNG`, CHECK)
  - `Oli`: `Standar Waktu Pengaturan Oli` (`OLI_STANDAR_WAKTU`, TEXT), `Berfungsi Normal` (`OLI_BERFUNGSI_NORMAL`, CHECK)
  - `Yarn Feeder`: `Lilin Habis Tidak Di Pasang` (`FEEDER_LILIN_HABIS`, CHECK), `Posisi Benang Tidak Di Lilin / Tidak Benar` (`FEEDER_POSISI_BENANG`, CHECK), `Lilin Miring` (`FEEDER_LILIN_MIRING`, CHECK), `Lilin Di Tumpuk` (`FEEDER_LILIN_DITUMPUK`, CHECK)
  - `Per Tension`: `Per Tension` (`PER_TENSION`, CHECK)
- **Konfigurasi per area (`area_checklist_configs`):**
  - `KK1A`: mengaktifkan 11 item (`1..10, 15`), dengan `OLI_STANDAR_WAKTU` diset `is_required = 0` (opsional/dikosongkan), tanpa `Yarn Feeder` (`11..14`).
  - `KK7` dan `KK7K`: mengaktifkan seluruh 15 item (`1..15`) dengan `is_required = 1`.
  - Admin dapat menambah item checklist baru dan mengatur aktif/wajib (`is_active`, `is_required`, `sort_order`) untuk area Knitting mana pun melalui halaman **Konfigurasi Checklist MC** di panel admin.

### 4.3 Skema Database (5 Tabel Inti)
Mengacu pada `docs/superpowers/plans/2026-12-09-checklist-mc.md` dengan penambahan jejak user & timestamp:

1. **`audit_sessions`**: `id`, `area_code`, `audit_date`, `auditor_user_id` (nullable FK/INT mengacu `users.id`), `auditor_name`, `notes`, `status` (`DRAFT | SUBMITTED`), `checklist_snapshot` (nullable `LONGTEXT` JSON daftar item/kategori yang berlaku saat `SUBMITTED`), `submitted_at`, `created_at`, `updated_at`. Unique `(area_code, audit_date)`.
2. **`checklist_items`**: `id`, `code` (UK), `category`, `label`, `input_type` (`CHECK | TEXT`), `sort_order`, `is_active`.
3. **`area_checklist_configs`**: `id`, `area_code`, `checklist_item_id` (FK), `is_required`, `sort_order`, `is_active`. Unique `(area_code, checklist_item_id)`.
4. **`audit_machine_entries`**: `id`, `session_id` (FK cascade), `machine_no`, `machine_status` (`RUNNING | CO | STOP`), `needle` (`120 | 144 | 168 | ''`), `machine_type` (`PLAIN | TERRY | ''`), `keterangan`, `created_by_user_id`, `created_at`, `updated_at`. Unique `(session_id, machine_no, needle, machine_type)`.
5. **`audit_entry_results`**: `id`, `entry_id` (FK cascade), `checklist_item_id` (FK restrict), `status_value` (`1` = `v`, `0` = `x`, `NULL` = non-boolean), `value_text` (mis. `'3/40'`). Unique `(entry_id, checklist_item_id)`.

### 4.4 Alur Audit Lapangan di PWA (`/audit-mc`)
1. **Beranda Audit MC (`/audit-mc`):**
   - Form mulai/buka sesi: pilih `Area` (area yang sudah memiliki konfigurasi aktif di `area_checklist_configs`, atau tampil pesan arahkan ke Admin bila belum ada) dan `Tanggal Audit` (default hari ini).
   - Menekan **Buka / Mulai Audit** akan mencari sesi `(area_code, audit_date)` yang ada atau membuat sesi baru berstatus `DRAFT` lalu mengarahkan ke `/audit-mc/sesi/{id}`.
   - Di bawahnya tampil daftar sesi terbaru (draft & submitted) agar auditor mudah melanjutkan sesi yang sedang berjalan.
2. **Detail Sesi Audit (`/audit-mc/sesi/{id}`):**
   - Menampilkan ringkasan sesi: `Area`, `Tanggal`, status (`DRAFT`/`SUBMITTED`), jumlah mesin (`RUNNING`, `CO`, `STOP`), jumlah temuan (`x`), catatan kaki `Note` sesi, tombol **+ Tambah Mesin**, daftar card mesin yang sudah diinput (urut input/jarum/no mc, lengkap dengan ringkasan temuan `x` & tombol edit/hapus saat `DRAFT`), serta tombol **Selesaikan & Submit Audit**.
   - **Kolaborasi & Lock Status:** Saat sesi berstatus `DRAFT`, karyawan yang login dapat menambah/mengubah entri mesin dan `notes` (menggunakan konfigurasi aktif dari `area_checklist_configs`). Saat tombol **Selesaikan & Submit Audit** ditekan, sistem menyimpan snapshot konfigurasi kolom ke `audit_sessions.checklist_snapshot` dan mengunci sesi (`SUBMITTED`) agar read-only di PWA. Untuk koreksi sesi `SUBMITTED`, Staff/Admin menekan tombol **Buka Kembali ke `DRAFT`** di panel admin lalu mengeditnya melalui form PWA `/audit-mc/sesi/{id}`.
3. **Form Input / Edit Mesin (`/audit-mc/sesi/{id}/mesin` & `/mesin/{entryId}`):**
   - **`No MC`:** input teks manual wajib (dibersihkan dari spasi berlebih; tanpa suffix `(CO)`/`(S)` karena status dipilih terpisah).
   - **`Jarum`:** radio button wajib dengan pilihan `120`, `144`, `168` (tombol radio card minimal tinggi `44px`).
   - **`Jenis`:** radio button dengan pilihan `Plain` (`PLAIN`) dan `Terry` (`TERRY`), plus opsi untuk mengosongkan (`Tidak diisi`) saat `CO`/`STOP` bila diperlukan (seperti kasus `5 (CO)` di Excel `KK1A`). Saat `RUNNING`, `Jenis` wajib dipilih.
   - **`Status Mesin`:** pilihan `RUNNING` (default), `CO`, `STOP`.
   - **Parameter Checklist (terkelompok per `category` sesuai `area_checklist_configs`):**
     - Tombol bantu **"Tandai Semua v (OK)"** untuk mempercepat audit bila mayoritas parameter pada mesin aman, lalu auditor cukup mengetuk `x` pada item yang bermasalah.
     - Item bertipe `CHECK` memiliki pilihan cepat 3-state (`v` OK, `x` Temuan, atau kosong bila tidak wajib/status `CO`/`STOP`).
     - Item bertipe `TEXT` (seperti `Standar Waktu Pengaturan Oli`) berupa input teks pendek (`placeholder="Contoh: 3/40"`). Saat `RUNNING` dan `is_required = 1`, wajib diisi; saat `is_required = 0` atau `CO`/`STOP`, boleh dikosongkan.
     - Saat beralih ke `CO` atau `STOP`, parameter cek tidak wajib diisi (disimpan 0 baris bila kosong), namun auditor tetap dapat mengisi temuan parsial tertentu (mis. `Per Tension = x`) beserta `Keterangan`.
   - **`Keterangan`:** input catatan temuan per mesin (opsional; difokuskan saat ada temuan `x`).
   - Tersedia aksi **"Simpan & Tambah Mesin Lagi"** dan **"Simpan & Kembali ke Sesi"**.
4. **Riwayat & Download `.xlsx` di PWA (`/audit-mc/riwayat`):**
   - Menampilkan daftar sesi audit (filter area & tanggal), ringkasan jumlah mesin & temuan, akses detail read-only (memakai `checklist_snapshot` untuk sesi `SUBMITTED`), serta tombol download `.xlsx` langsung bagi semua karyawan yang login (`/audit-mc/sesi/{id}/export` dan `/audit-mc/export?date=YYYY-MM-DD`).

### 4.5 Panel Admin & Export Excel Template (`/audit-mc/admin/*`)
- **Rekap & Daftar Sesi (`/audit-mc/admin`):** Filter tanggal (`date_from`–`date_to`), `area_code`, status; menampilkan metrik nyata (total mesin diaudit, mesin `RUNNING`/`CO`/`STOP`, total temuan `x` per kategori/parameter), tombol **Buka Kembali ke `DRAFT`** (bila sesi `SUBMITTED` perlu dikoreksi lewat `/audit-mc/sesi/{id}`), dan tombol Export Excel.
- **Export `.xlsx` (`AuditExcelExporter` memakai `PhpOffice\PhpSpreadsheet`):**
  - Sumber kolom menggunakan `checklist_snapshot` bila sesi sudah `SUBMITTED` (atau fallback konfigurasi aktif area untuk `DRAFT`), sehingga hasil export historis konsisten meskipun master checklist berubah di kemudian hari.
  - **Mode 1 Sesi:** Mengunduh 1 file `.xlsx` berisi 1 sheet (`<AREA_CODE>`, mis. `KK1A`).
  - **Mode Per Tanggal (Semua Area pada Tanggal Tersebut):** Mengunduh 1 workbook `.xlsx` berisi multi-sheet (satu sheet per area yang memiliki sesi pada tanggal tersebut, mis. sheet `KK1A` dan `KK7` persis seperti `Audit Knitting 8 Desember 2026.xlsx`).
  - **Struktur Sheet:**
    - Baris 1: `AUDIT KNITTING` (merged `A1:<lastCol>1`).
    - Baris 2: `Area : <area_code>` di kolom A, `Tanggal : <d MMMM yyyy>` di kolom terakhir (`Keterangan`).
    - Baris 3–4: Header 2 baris ter-merge — `No Mc` (`A3:A4`), `Jarum` (`B3:B4`), `Jenis` (`C3:C4`), tiap grup `category` yang punya >1 item di-merge horizontal di baris 3 dengan sub-label di baris 4; kategori 1-kolom (seperti `Benang Di Tumpuk & Di Sambung` dan `Per Tension`) di-merge vertikal baris `3:4`, dan kolom terakhir `Keterangan` di-merge vertikal `3:4`.
    - Baris Data Mesin: diurutkan per baris entri (mis. berdasarkan urutan input atau `needle DESC, CAST(machine_no AS UNSIGNED) ASC`). Bila `machine_status = 'CO'` tampilkan `<machine_no> (CO)`; bila `'STOP'` tampilkan `<machine_no> (S)`; isi nilai `1` → `'v'`, `0` → `'x'`, `TEXT` → `value_text`, dan kolom terakhir → `keterangan`.
    - Baris Footer `Note :`: merender `notes` sesi baris demi baris di kolom B di bawah baris terakhir data (ditambah legenda `v = Tidak ada temuan` / `x = Ada temuan` bila belum ada di notes).

---

## 5. Desain Visual & Antarmuka (Selaras `DESIGN.md`)

- Mengikuti palet dan aturan `DESIGN.md` ("Buku Kerja & Tiket Jahit"): latar `#EEF0F3`, kartu `#FFFFFF`, teks/aksi utama `#14213D`, border kontrol `#788396` (>= 3:1), aksen kuning jahit `#D9A404` untuk status `DRAFT`/peringatan, hijau `#1F7A5A` untuk status `v` / `RUNNING`, merah `#B3392E` untuk temuan `x` / `STOP`.
- Setiap kontrol interaktif (`v`/`x` toggle, radio `Jarum`, radio `Jenis`, status mesin, tombol simpan) minimal tinggi `44px` dengan indikator fokus `:focus-visible` dan label teks jelas (tidak bergantung warna saja: selalu tampil simbol/teks `v OK` dan `x Temuan`).

---

## 6. Keputusan Perancang & Ruang untuk Implementer

**Keputusan yang ditetapkan di dokumen ini (mohon periksa saat meninjau):**
1. **Akses Panel Rekap & Konfigurasi Admin:** Diberikan kepada user `staff` atau `is_super_team()`, sedangkan semua karyawan yang login (`karyawan` & `staff`) dapat mengisi audit di PWA, melihat riwayat, dan mengunduh export `.xlsx`.
2. **Koreksi Sesi `SUBMITTED`:** Dilakukan melalui tombol **Buka Kembali ke `DRAFT`** di panel admin lalu diedit via form PWA `/audit-mc/sesi/{id}` (tanpa membuat ulang form edit mesin terpisah di desktop).
3. **Snapshot Konfigurasi Sesi:** Saat sesi di-submit (`SUBMITTED`), daftar kolom parameter disimpan ke `audit_sessions.checklist_snapshot` (JSON) agar tampilan & export historis tetap akurat bila master item/area diubah nanti.
4. **Konfigurasi Awal Area `KK1A`, `KK7`, `KK7K`:** `KK1A` di-seed dengan 11 item (`OLI_STANDAR_WAKTU` opsional), sedangkan `KK7` dan `KK7K` keduanya di-seed dengan 15 item wajib saat `RUNNING` (Admin dapat mengubah config atau menambah area Knitting lain lewat UI).
5. **Urutan Baris Mesin di Export Excel:** Disimpan dan diekspor berdasarkan urutan pengisian (`id ASC`) yang dikelompokkan konsisten per `needle` (`168`, `120`, `144`, `''`) seperti urutan pada Excel contoh.
6. **Library Export:** Menginstal `phpoffice/phpspreadsheet` lewat Composer.

**Yang diserahkan ke perencana/implementer:**
- Penamaan persis class Controller, Model, Service (`AuditSessionModel`, `AuditExcelExporter`, dll.), struktur view partial, dan skenario test unit/feature spesifik pada `writing-plans`.
