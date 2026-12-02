# PWA Cuti — UI "Kartu Absen" Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Mengganti tampilan PWA cuti menjadi arah "Kartu Absen" tanpa mengubah logika.

**Architecture:** CSS ditulis ulang di `public/assets/css/pwa.css` dengan token baru; beberapa view PWA diubah markup-nya untuk tiket kuota, blok tanggal, dan cap status. Admin dan Soft UI tidak disentuh.

**Tech Stack:** PHP CI4 view, Bootstrap 5 (subset), CSS vanilla, system font stack.

**Spec:** `docs/superpowers/specs/2026-12-01-cuti-pwa-ui-kartu-absen-design.md`

## Global Constraints

- Hanya scope `.pwa-app`; layout admin, `leave_status_badge()`, dan route tidak berubah.
- Tanpa font/aset baru, tanpa gradient, tanpa shadow kartu.
- Status tetap memakai teks; warna hanya penanda.
- Target sentuh ≥44px; focus terlihat; `prefers-reduced-motion` dihormati.

## Tasks

### Task 1: Fondasi visual

**Files:** `app/Helpers/leave_helper.php`, `public/assets/css/pwa.css`, `app/Views/pwa/layout.php`, `app/Views/pwa/auth/login.php`, `public/manifest.webmanifest`

- [ ] Tambah `leave_month_short(string $date): string` dan `leave_date_id(string $date): string` (bulan Indonesia).
- [ ] Tulis ulang `pwa.css`: token, body, shell, header, nav bawah, cap status, alert, empty, update, offline, login.
- [ ] Layout: wordmark dua bagian, `theme-color` Ink, nav aktif dengan bar.
- [ ] Login: body diberi `data-sw-url`/`data-sw-scope`, hapus registrasi SW inline, rapikan markup.
- [ ] Manifest: `theme_color` `#14213D`, `background_color` `#EEF0F3`.

### Task 2: Dashboard dan riwayat

**Files:** `app/Views/pwa/dashboard.php`, `app/Views/pwa/history.php`

- [ ] Dashboard: identitas (nama, tim, NIK), tiket kuota (angka 44px + meta), CTA Ink, 3 riwayat dengan blok tanggal.
- [ ] Riwayat: baris ledger `48px 1fr auto`, blok tanggal, cap status.

### Task 3: Form, detail, profil, notifikasi

**Files:** `app/Views/pwa/form.php`, `app/Views/pwa/detail.php`, `app/Views/pwa/profile.php`, `app/Views/pwa/notifications.php`

- [ ] Form: label/kontrol 48px, strip kuota, tombol `pwa-cta`.
- [ ] Detail: ringkasan dengan cap, baris ledger, timeline jahit, tombol batal bergaya outline Ink.
- [ ] Profil: baris ledger, kotak pasang, tautan staff, keluar.
- [ ] Notifikasi: penanda belum dibaca, tombol tandai teks.

### Task 4: Verifikasi

- [ ] `php -l` semua view yang diubah.
- [ ] Cek visual 360/430px: login, dashboard, form, riwayat, detail, profil, notifikasi.
- [ ] Cek fokus keyboard, status terbaca tanpa warna, dan reduced motion.
- [ ] Commit.