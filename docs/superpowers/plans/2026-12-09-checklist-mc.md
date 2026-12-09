# Database Design Plan — Fitur Audit Knitting (PWA ME Sock)

Dokumen ini berisi spesifikasi rancangan database relasional (MariaDB / MySQL) beserta contoh isi data untuk modul **Audit Knitting** pada aplikasi **PWA ME Sock**, siap digunakan sebagai referensi pembuatan *migration*, *seeder*, dan *model/repository* di Antigravity IDE.

---

## 1. Prinsip & Aturan Bisnis Database

1. **Granularitas Sesi Audit (`Per Tanggal × Per Area`):**
Satu dokumen audit mewakili satu area produksi (`area_code`, misal `KK1A`, `KK7`) pada satu tanggal (`audit_date`).
2. **Keunikan Entri Mesin dalam Sesi:**
Dalam satu area dan tanggal yang sama, nomor mesin (`machine_no`) yang sama dapat muncul lebih dari sekali apabila memiliki spesifikasi berbeda (contoh di `KK1A`: `No Mc 1` dengan `Jarum 168` dan `No Mc 1` dengan `Jarum 144`). Oleh karena itu, identitas baris mesin dikunci dengan *composite unique key* `(session_id, machine_no, needle, machine_type)`.
3. **Pemisahan Status Operasional Mesin (`RUNNING`, `CO`, `STOP`):**
Notasi status pada form lapangan seperti `3 (CO)` atau `1 (S)` dipisahkan dari nomor mesin murni (`'3'`, `'1'`) ke kolom `machine_status` agar riwayat per nomor mesin tetap konsisten lintas tanggal:
* `RUNNING`: Wajib mengisi seluruh parameter checklist yang berstatus `is_required = 1` pada area tersebut.
* `CO` (*Change Over*) & `STOP`: Checklist dikosongkan (`0` baris di `audit_entry_results`), kecuali jika auditor mencatat temuan spesifik secara parsial (seperti kasus `5 (CO)` pada `Per Tension`).


4. **Parameter Pemeriksaan Dinamis (Anti-`ALTER TABLE`):**
Daftar parameter audit disimpan sebagai data master (`checklist_items` & `area_checklist_configs`), bukan sebagai kolom statis. Penambahan item baru, perubahan label, atau perbedaan item antar area (misal kategori `Yarn Feeder` hanya aktif di `KK7`, sedangkan `Standar Waktu Pengaturan Oli` opsional/dikosongkan di `KK1A`) diatur lewat konfigurasi tanpa mengubah struktur tabel.
5. **Dukungan Nilai Boolean (`v`/`x`) dan Teks (`3/40`):**
Tabel detail hasil pemeriksaan mendukung dua tipe hasil: `status_value` (`1` = `v` / tidak ada temuan, `0` = `x` / ada temuan) dan `value_text` (misal `'3/40'` pada parameter pengaturan oli di `KK7`).

---

## 2. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    AUDIT_SESSIONS ||--o{ AUDIT_MACHINE_ENTRIES : "1 sesi (area & tanggal) memiliki banyak baris mesin"
    AUDIT_MACHINE_ENTRIES ||--o{ AUDIT_ENTRY_RESULTS : "1 baris mesin memiliki banyak hasil item"
    CHECKLIST_ITEMS ||--o{ AUDIT_ENTRY_RESULTS : "direferensikan sebagai parameter cek"
    CHECKLIST_ITEMS ||--o{ AREA_CHECKLIST_CONFIGS : "konfigurasi item aktif & wajib per area"

    AUDIT_SESSIONS {
        BIGINT id PK
        VARCHAR area_code UK "UNIQUE (area_code, audit_date)"
        DATE audit_date UK "UNIQUE (area_code, audit_date)"
        VARCHAR auditor_name
        TEXT notes "Catatan kaki Note per sesi area/tanggal"
        VARCHAR status "DRAFT | SUBMITTED"
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    AUDIT_MACHINE_ENTRIES {
        BIGINT id PK
        BIGINT session_id FK "UNIQUE (session_id, machine_no, needle, machine_type)"
        VARCHAR machine_no UK "Nomor mesin bersih: 1, 2, 3, 174"
        VARCHAR machine_status "RUNNING | CO | STOP"
        VARCHAR needle UK "168, 144, 120, atau ''"
        VARCHAR machine_type UK "PLAIN, TERRY, atau ''"
        TEXT keterangan "Catatan temuan detail per mesin"
    }

    CHECKLIST_ITEMS {
        BIGINT id PK
        VARCHAR code UK "Kode unik stabil parameter"
        VARCHAR category "Sensor Jarum, Tension & Automatic, Oli, Yarn Feeder, dll"
        VARCHAR label "Nama parameter yang tampil di form"
        VARCHAR input_type "CHECK | TEXT"
        INT sort_order
        TINYINT is_active
    }

    AREA_CHECKLIST_CONFIGS {
        BIGINT id PK
        VARCHAR area_code UK "UNIQUE (area_code, checklist_item_id)"
        BIGINT checklist_item_id FK "UNIQUE (area_code, checklist_item_id)"
        TINYINT is_required "1 = wajib saat RUNNING, 0 = opsional"
        INT sort_order
        TINYINT is_active
    }

    AUDIT_ENTRY_RESULTS {
        BIGINT id PK
        BIGINT entry_id FK "UNIQUE (entry_id, checklist_item_id)"
        BIGINT checklist_item_id FK "UNIQUE (entry_id, checklist_item_id)"
        TINYINT status_value "1 = v (OK), 0 = x (Temuan), NULL = tipe TEXT"
        VARCHAR value_text "Nilai teks/rasio, misal: 3/40"
    }

```

---

## 3. Spesifikasi Skema & DDL SQL (MariaDB / MySQL)

```sql
-- 1. Header Sesi Audit (Per Tanggal x Per Area)
CREATE TABLE audit_sessions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    area_code VARCHAR(20) NOT NULL,
    audit_date DATE NOT NULL,
    auditor_name VARCHAR(100) NULL,
    notes TEXT NULL,
    status ENUM('DRAFT', 'SUBMITTED') NOT NULL DEFAULT 'SUBMITTED',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_session_area_date (area_code, audit_date),
    KEY idx_session_date (audit_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Katalog Master Item Pemeriksaan (Dinamis)
CREATE TABLE checklist_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(60) NOT NULL,
    category VARCHAR(100) NOT NULL,
    label VARCHAR(150) NOT NULL,
    input_type ENUM('CHECK', 'TEXT') NOT NULL DEFAULT 'CHECK',
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_item_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Konfigurasi Parameter Aktif & Wajib per Area
CREATE TABLE area_checklist_configs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    area_code VARCHAR(20) NOT NULL,
    checklist_item_id BIGINT UNSIGNED NOT NULL,
    is_required TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_area_item (area_code, checklist_item_id),
    KEY idx_area_active_sort (area_code, is_active, sort_order),
    CONSTRAINT fk_acc_item FOREIGN KEY (checklist_item_id) REFERENCES checklist_items(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Baris Entri Mesin per Sesi Audit
CREATE TABLE audit_machine_entries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    session_id BIGINT UNSIGNED NOT NULL,
    machine_no VARCHAR(30) NOT NULL,
    machine_status ENUM('RUNNING', 'CO', 'STOP') NOT NULL DEFAULT 'RUNNING',
    needle VARCHAR(50) NOT NULL DEFAULT '',
    machine_type VARCHAR(50) NOT NULL DEFAULT '',
    keterangan TEXT NULL,
    UNIQUE KEY uq_session_mc_spec (session_id, machine_no, needle, machine_type),
    KEY idx_machine_no (machine_no),
    CONSTRAINT fk_ame_session FOREIGN KEY (session_id) REFERENCES audit_sessions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Detail Hasil Pengecekan per Parameter
CREATE TABLE audit_entry_results (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    entry_id BIGINT UNSIGNED NOT NULL,
    checklist_item_id BIGINT UNSIGNED NOT NULL,
    status_value TINYINT(1) NULL COMMENT '1 = v (Tidak ada temuan), 0 = x (Ada temuan), NULL = non-boolean',
    value_text VARCHAR(100) NULL COMMENT 'Diisi jika input_type = TEXT (contoh: 3/40)',
    UNIQUE KEY uq_entry_item (entry_id, checklist_item_id),
    KEY idx_item_status (checklist_item_id, status_value),
    CONSTRAINT fk_aer_entry FOREIGN KEY (entry_id) REFERENCES audit_machine_entries(id) ON DELETE CASCADE,
    CONSTRAINT fk_aer_item FOREIGN KEY (checklist_item_id) REFERENCES checklist_items(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

```

---

## 4. Isi Contoh Database (Data Master & Sampel Transaksi Nyata)

Berikut adalah representasi isi data nyata berdasarkan dokumen **Audit Knitting 8 Desember 2026** untuk area `KK1A` dan `KK7`.

### A. Isi Tabel `checklist_items` (15 Parameter Master)

| `id` | `code` | `category` | `label` | `input_type` | `sort_order` | `is_active` |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | `SENSOR_KAKI` | Sensor Jarum | Kaki | `CHECK` | 10 | 1 |
| 2 | `SENSOR_LATCH_HOOK` | Sensor Jarum | Latch & Hook | `CHECK` | 20 | 1 |
| 3 | `TENSION_RUBBER` | Tension & Automatic | Rubber | `CHECK` | 30 | 1 |
| 4 | `TENSION_FACE_YARN` | Tension & Automatic | Face Yarn | `CHECK` | 40 | 1 |
| 5 | `TENSION_BACK_YARN` | Tension & Automatic | Back Yarn | `CHECK` | 50 | 1 |
| 6 | `TENSION_DESIGN` | Tension & Automatic | Design | `CHECK` | 60 | 1 |
| 7 | `TENSION_UPPER_CUTTER` | Tension & Automatic | Sensor Upper Cutter | `CHECK` | 70 | 1 |
| 8 | `BENANG_TUMPUK_SAMBUNG` | Benang | Benang Di Tumpuk & Di Sambung | `CHECK` | 80 | 1 |
| 9 | `OLI_STANDAR_WAKTU` | Oli | Standar Waktu Pengaturan Oli | `TEXT` | 90 | 1 |
| 10 | `OLI_BERFUNGSI_NORMAL` | Oli | Berfungsi Normal | `CHECK` | 100 | 1 |
| 11 | `FEEDER_LILIN_HABIS` | Yarn Feeder | Lilin Habis Tidak Di Pasang | `CHECK` | 110 | 1 |
| 12 | `FEEDER_POSISI_BENANG` | Yarn Feeder | Posisi Benang Tidak Di Lilin / Tidak Benar | `CHECK` | 120 | 1 |
| 13 | `FEEDER_LILIN_MIRING` | Yarn Feeder | Lilin Miring | `CHECK` | 130 | 1 |
| 14 | `FEEDER_LILIN_DITUMPUK` | Yarn Feeder | Lilin Di Tumpuk | `CHECK` | 140 | 1 |
| 15 | `PER_TENSION` | Per Tension | Per Tension | `CHECK` | 150 | 1 |

### B. Isi Tabel `area_checklist_configs` (Mapping Area `KK1A` vs `KK7`)

* **`KK1A` (11 item aktif):** Mengaktifkan `checklist_item_id` `1..10` dan `15`. Item `9` (`OLI_STANDAR_WAKTU`) diset `is_required = 0` karena di lapangan tidak dicek langsung. Item `11..14` (`Yarn Feeder`) tidak di-assign ke `KK1A`.
* **`KK7` (15 item aktif):** Mengaktifkan seluruh `checklist_item_id` `1..15` dengan `is_required = 1`.

| `id` | `area_code` | `checklist_item_id` | `is_required` | `sort_order` | `is_active` |
| --- | --- | --- | --- | --- | --- |
| 1..8 | `KK1A` | `1..8` | `1` | `10..80` | `1` |
| 9 | `KK1A` | `9` (`OLI_STANDAR_WAKTU`) | `0` | `90` | `1` |
| 10 | `KK1A` | `10` (`OLI_BERFUNGSI_NORMAL`) | `1` | `100` | `1` |
| 11 | `KK1A` | `15` (`PER_TENSION`) | `1` | `150` | `1` |
| 12..26 | `KK7` | `1..15` | `1` | `10..150` | `1` |

### C. Isi Tabel `audit_sessions` (Sampel Sesi 8 Desember 2026)

| `id` | `area_code` | `audit_date` | `auditor_name` | `notes` | `status` |
| --- | --- | --- | --- | --- | --- |
| 1 | `KK1A` | `2026-12-08` | `ME Staff` | `Standar waktu pengaturan oli dikosongkan, karena tidak bisa langsung dicek, udah diprogram, hanya orang tertentu. Benang tidak ditumpuk, karena sering CO. Jika ditumpuk & sambung, takut kotor karena kepakenya sedikit.` | `SUBMITTED` |
| 2 | `KK7` | `2026-12-08` | `ME Staff` | `v = Tidak ada temuan; x = Ada temuan` | `SUBMITTED` |

### D. Isi Tabel `audit_machine_entries` (Sampel Variasi Kondisi Mesin)

| `id` | `session_id` | `machine_no` | `machine_status` | `needle` | `machine_type` | `keterangan` |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | 1 (`KK1A`) | `1` | `RUNNING` | `168` | `PLAIN` | `NULL` |
| 2 | 1 (`KK1A`) | `2` | `RUNNING` | `168` | `PLAIN` | `Menaruh benang sembarangan` |
| 3 | 1 (`KK1A`) | `3` | `CO` | `168` | `PLAIN` | `NULL` |
| 4 | 1 (`KK1A`) | `4` | `RUNNING` | `168` | `TERRY` | `NULL` |
| 5 | 1 (`KK1A`) | `9` | `RUNNING` | `168` | `TERRY` | `Kotor luar` |
| 6 | 1 (`KK1A`) | `1` | `RUNNING` | `144` | `PLAIN` | `NULL` |
| 7 | 1 (`KK1A`) | `5` | `CO` | `144` | `''` | `Sensor pertension error (tidak ada no)` |
| 8 | 2 (`KK7`) | `1` | `STOP` | `168` | `TERRY` | `NULL` |
| 9 | 2 (`KK7`) | `2` | `RUNNING` | `168` | `TERRY` | `NULL` |
| 10 | 2 (`KK7`) | `8` | `RUNNING` | `168` | `TERRY` | `Pertension hilang` |
| 11 | 2 (`KK7`) | `12` | `RUNNING` | `144` | `TERRY` | `Lilin rusak` |

### E. Isi Tabel `audit_entry_results` (Sampel Detail Nilai Checklist)

| `entry_id` | Konteks Mesin | `checklist_item_id` (Kode Item) | `status_value` | `value_text` | Arti di Form |
| --- | --- | --- | --- | --- | --- |
| 3 | `KK1A` — `3 (CO)` | *(Tidak ada baris)* | — | — | Mesin `CO`, tidak diaudit |
| 4 | `KK1A` — `4` (`168 PLAIN/TERRY`) | `7` (`TENSION_UPPER_CUTTER`) | `0` | `NULL` | `x` (Ada temuan) |
| 4 | `KK1A` — `4` (`168 TERRY`) | `1..6, 8, 10, 15` | `1` | `NULL` | `v` (Tidak ada temuan) |
| 7 | `KK1A` — `5 (CO)` (`144`) | `15` (`PER_TENSION`) | `0` | `NULL` | Temuan parsial saat `CO` (`x`) |
| 8 | `KK7` — `1 (S)` | *(Tidak ada baris)* | — | — | Mesin `STOP`, tidak diaudit |
| 10 | `KK7` — `8` (`168 TERRY`) | `7` (`TENSION_UPPER_CUTTER`) | `0` | `NULL` | `x` (Ada temuan) |
| 10 | `KK7` — `8` (`168 TERRY`) | `8` (`BENANG_TUMPUK_SAMBUNG`) | `0` | `NULL` | `x` (Ada temuan) |
| 10 | `KK7` — `8` (`168 TERRY`) | `9` (`OLI_STANDAR_WAKTU`) | `NULL` | `'3/40'` | Nilai pengaturan oli `'3/40'` |
| 10 | `KK7` — `8` (`168 TERRY`) | `14` (`FEEDER_LILIN_DITUMPUK`) | `0` | `NULL` | `x` (Ada temuan) |
| 10 | `KK7` — `8` (`168 TERRY`) | `15` (`PER_TENSION`) | `0` | `NULL` | `x` (Ada temuan) |
| 10 | `KK7` — `8` (`168 TERRY`) | `1..6, 10..13` | `1` | `NULL` | `v` (Tidak ada temuan) |

---

## 5. SQL Seeder Siap Eksekusi (Master & Sampel Data)

```sql
-- Seed Master Checklist Items
INSERT INTO checklist_items (id, code, category, label, input_type, sort_order, is_active) VALUES
(1,  'SENSOR_KAKI',            'Sensor Jarum',        'Kaki',                                        'CHECK', 10,  1),
(2,  'SENSOR_LATCH_HOOK',      'Sensor Jarum',        'Latch & Hook',                                'CHECK', 20,  1),
(3,  'TENSION_RUBBER',         'Tension & Automatic', 'Rubber',                                      'CHECK', 30,  1),
(4,  'TENSION_FACE_YARN',      'Tension & Automatic', 'Face Yarn',                                   'CHECK', 40,  1),
(5,  'TENSION_BACK_YARN',      'Tension & Automatic', 'Back Yarn',                                   'CHECK', 50,  1),
(6,  'TENSION_DESIGN',         'Tension & Automatic', 'Design',                                      'CHECK', 60,  1),
(7,  'TENSION_UPPER_CUTTER',   'Tension & Automatic', 'Sensor Upper Cutter',                         'CHECK', 70,  1),
(8,  'BENANG_TUMPUK_SAMBUNG',  'Benang',              'Benang Di Tumpuk & Di Sambung',               'CHECK', 80,  1),
(9,  'OLI_STANDAR_WAKTU',      'Oli',                 'Standar Waktu Pengaturan Oli',                'TEXT',  90,  1),
(10, 'OLI_BERFUNGSI_NORMAL',   'Oli',                 'Berfungsi Normal',                            'CHECK', 100, 1),
(11, 'FEEDER_LILIN_HABIS',     'Yarn Feeder',         'Lilin Habis Tidak Di Pasang',                 'CHECK', 110, 1),
(12, 'FEEDER_POSISI_BENANG',   'Yarn Feeder',         'Posisi Benang Tidak Di Lilin / Tidak Benar',  'CHECK', 120, 1),
(13, 'FEEDER_LILIN_MIRING',    'Yarn Feeder',         'Lilin Miring',                                'CHECK', 130, 1),
(14, 'FEEDER_LILIN_DITUMPUK',  'Yarn Feeder',         'Lilin Di Tumpuk',                             'CHECK', 140, 1),
(15, 'PER_TENSION',            'Per Tension',         'Per Tension',                                 'CHECK', 150, 1);

-- Seed Area Configs: KK1A (11 item, Oli Standar Waktu opsional)
INSERT INTO area_checklist_configs (area_code, checklist_item_id, is_required, sort_order, is_active) VALUES
('KK1A', 1,  1, 10,  1),
('KK1A', 2,  1, 20,  1),
('KK1A', 3,  1, 30,  1),
('KK1A', 4,  1, 40,  1),
('KK1A', 5,  1, 50,  1),
('KK1A', 6,  1, 60,  1),
('KK1A', 7,  1, 70,  1),
('KK1A', 8,  1, 80,  1),
('KK1A', 9,  0, 90,  1),
('KK1A', 10, 1, 100, 1),
('KK1A', 15, 1, 150, 1);

-- Seed Area Configs: KK7 (15 item, semua wajib saat RUNNING)
INSERT INTO area_checklist_configs (area_code, checklist_item_id, is_required, sort_order, is_active) VALUES
('KK7', 1,  1, 10,  1),
('KK7', 2,  1, 20,  1),
('KK7', 3,  1, 30,  1),
('KK7', 4,  1, 40,  1),
('KK7', 5,  1, 50,  1),
('KK7', 6,  1, 60,  1),
('KK7', 7,  1, 70,  1),
('KK7', 8,  1, 80,  1),
('KK7', 9,  1, 90,  1),
('KK7', 10, 1, 100, 1),
('KK7', 11, 1, 110, 1),
('KK7', 12, 1, 120, 1),
('KK7', 13, 1, 130, 1),
('KK7', 14, 1, 140, 1),
('KK7', 15, 1, 150, 1);

-- Seed Contoh Sesi Audit 8 Desember 2026
INSERT INTO audit_sessions (id, area_code, audit_date, auditor_name, notes, status) VALUES
(1, 'KK1A', '2026-12-08', 'ME Staff', 'Standar waktu pengaturan oli dikosongkan, karena tidak bisa langsung dicek, udah diprogram, hanya orang tertentu. Benang tidak ditumpuk, karena sering CO. Jika ditumpuk & sambung, takut kotor karena kepakenya sedikit.', 'SUBMITTED'),
(2, 'KK7',  '2026-12-08', 'ME Staff', 'v = Tidak ada temuan; x = Ada temuan', 'SUBMITTED');

-- Seed Contoh Entri Mesin (Mencakup RUNNING, CO, STOP, dan nomor mesin sama beda jarum)
INSERT INTO audit_machine_entries (id, session_id, machine_no, machine_status, needle, machine_type, keterangan) VALUES
(1, 1, '1', 'RUNNING', '168', 'PLAIN', NULL),
(2, 1, '3', 'CO',      '168', 'PLAIN', NULL),
(3, 1, '4', 'RUNNING', '168', 'TERRY', NULL),
(4, 1, '1', 'RUNNING', '144', 'PLAIN', NULL),
(5, 1, '5', 'CO',      '144', '',      'Sensor pertension error (tidak ada no)'),
(6, 2, '1', 'STOP',    '168', 'TERRY', NULL),
(7, 2, '8', 'RUNNING', '168', 'TERRY', 'Pertension hilang');

-- Seed Contoh Detail Hasil Audit
-- Entry 3: KK1A No Mc 4 (168 TERRY) -> Sensor Upper Cutter temuan (0), lainnya OK (1)
INSERT INTO audit_entry_results (entry_id, checklist_item_id, status_value, value_text) VALUES
(3, 1, 1, NULL), (3, 2, 1, NULL), (3, 3, 1, NULL), (3, 4, 1, NULL), (3, 5, 1, NULL),
(3, 6, 1, NULL), (3, 7, 0, NULL), (3, 8, 1, NULL), (3, 10, 1, NULL), (3, 15, 1, NULL);

-- Entry 5: KK1A No Mc 5 (CO) (144) -> Temuan parsial pada Per Tension (0)
INSERT INTO audit_entry_results (entry_id, checklist_item_id, status_value, value_text) VALUES
(5, 15, 0, NULL);

-- Entry 7: KK7 No Mc 8 (168 TERRY) -> Upper Cutter (0), Benang Tumpuk (0), Oli '3/40', Lilin Tumpuk (0), Per Tension (0)
INSERT INTO audit_entry_results (entry_id, checklist_item_id, status_value, value_text) VALUES
(7, 1, 1, NULL), (7, 2, 1, NULL), (7, 3, 1, NULL), (7, 4, 1, NULL), (7, 5, 1, NULL),
(7, 6, 1, NULL), (7, 7, 0, NULL), (7, 8, 0, NULL), (7, 9, NULL, '3/40'), (7, 10, 1, NULL),
(7, 11, 1, NULL), (7, 12, 1, NULL), (7, 13, 1, NULL), (7, 14, 0, NULL), (7, 15, 0, NULL);

```

---

## 6. Query Pola Dasar untuk Implementasi Backend

* **Ambil Struktur Kolom Checklist Aktif saat Memilih Area di Form PWA:**
```sql
SELECT
    ci.id AS checklist_item_id,
    ci.code,
    ci.category,
    ci.label,
    ci.input_type,
    acc.is_required,
    acc.sort_order
FROM area_checklist_configs acc
JOIN checklist_items ci ON ci.id = acc.checklist_item_id
WHERE acc.area_code = :area_code
  AND acc.is_active = 1
  AND ci.is_active = 1
ORDER BY acc.sort_order ASC;

```


* **Rekap Jumlah Temuan (`x` / `status_value = 0`) per Parameter & Area:**
```sql
SELECT
    s.area_code,
    s.audit_date,
    ci.category,
    ci.label,
    COUNT(r.id) AS total_temuan
FROM audit_entry_results r
JOIN audit_machine_entries e ON e.id = r.entry_id
JOIN audit_sessions s ON s.id = e.session_id
JOIN checklist_items ci ON ci.id = r.checklist_item_id
WHERE r.status_value = 0
  AND s.area_code = :area_code
  AND s.audit_date BETWEEN :start_date AND :end_date
GROUP BY s.area_code, s.audit_date, ci.id, ci.category, ci.label
ORDER BY total_temuan DESC;

```