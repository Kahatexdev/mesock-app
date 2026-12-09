# ME Socks Project — Refactor UI/UX Admin

> Mengganti tema Soft UI dengan bahasa visual "Kartu Absen" untuk seluruh
> permukaan web, tanpa menyentuh PWA.
> Tanggal: 3 Desember 2026
> Status: disetujui untuk dijadikan rencana kerja

## 1. Brief

`mesock-app` adalah aplikasi CodeIgniter 4 untuk mengelola project, checklist
pekerjaan, notulensi meeting, bukti pekerjaan, dan administrasi cuti karyawan
pabrik ME Socks. Dipakai tim IE dan staf HRD di desktop 1280–1440px.

Saat ini aplikasi punya **tiga bahasa visual yang tidak saling kenal**:

| Permukaan | Bahasa | Bukti |
| :--- | :--- | :--- |
| Portal Cuti (PWA) | "Kartu Absen" — tinta/kertas/benang, tanpa shadow, tanpa gradient | `public/assets/css/pwa.css` (1.263 baris, 24 KB) |
| Admin Cuti | Token Kartu Absen yang sama, di-scope `.cuti-admin` | `public/assets/css/cuti-admin.css` (554 baris, 12 KB) |
| Admin inti | Soft UI Dashboard 1.0.7 — gradient, shadow, `text-uppercase` | `soft-ui-dashboard.css` (26.698 baris, 503 KB) |

Portal Cuti dan Admin Cuti sudah berbagi token yang identik nilainya
(`#14213D`, `#EEF0F3`, `#D9A404`, dst.) tapi dideklarasikan dua kali dengan
prefix berbeda dan tidak ada satu sumber. Admin inti tidak punya token sama
sekali: hex disalin sebagai literal, dan `#344767`/`#8392AB` muncul 18× di
dalam view.

Refactor ini menyelesaikan itu: **satu sumber token, satu keluarga ikon, satu
set komponen, satu shell layout, satu bahasa.**

## 2. Mengapa sekarang

Bukan karena tampilan lama jelek — Soft UI adalah template beli yang rapi.
Masalahnya struktural:

1. **Tema tidak bisa diubah tanpa menyentuh view.** 66 `bg-gradient-*`, 37
   `text-uppercase`, dan 158 atribut `style="..."` inline menanam keputusan
   visual di dalam markup. Mengubah satu warna aksen berarti menyunting
   belasan file.
2. **`soft-ui-dashboard.css` menyematkan Bootstrap 5.2.3 miliknya sendiri**
   (26.698 baris). Yang sebenarnya merender `.card`, `.btn`, `.badge`,
   `.form-control`, `.progress` adalah file itu, bukan `bootstrap.min.css`
   (5.3.2) yang dimuat lebih dulu. Urutan cascade ini load-bearing dan tidak
   terdokumentasi di mana pun.
3. **Aset mati menumpuk.** ~1,5 MB file yatim dari proyek lain
   (`planningBoard*` 8 file, `calendar/js`, `calendar/css`, 4 plugin), CSS
   dimuat dua kali, dan satu keluarga ikon penuh dimuat untuk 3 ikon.
4. **Ada bug visual yang sudah berjalan.** CSS FullCalendar v4.3.1 (`fc-day-grid`)
   dimuat global sementara JS yang berjalan v6.1.11 (`fc-daygrid`) — grid
   kalender cuti sebagian tidak ter-style hari ini. SweetAlert2 CSS dimuat,
   JS-nya tidak pernah dimuat, jadi 17 konfirmasi destruktif memakai dialog
   bawaan browser.
5. **Modul Cuti baru saja pindah bahasa** dan admin-Cuti mengikutinya.
   Membiarkan admin inti di Soft UI membuat jarak itu melebar setiap kali ada
   fitur baru.

## 3. Goals

- Satu **daftar nilai kanonik** warna dan tipografi untuk seluruh aplikasi web.
  Nilai yang sama dipakai PWA, admin-Cuti, dan admin inti, tanpa ada dua nilai
  yang berbeda untuk peran yang sama. PWA tetap mendeklarasikan sendiri di
  `pwa.css` karena isolasinya disengaja (§4) — yang dijamin adalah **kesamaan
  nilai**, bukan satu file yang dimuat semua orang.
- `soft-ui-dashboard.css` dan `soft-ui-dashboard.min.js` tidak lagi dimuat.
  Tidak ada gradient, `text-gradient`, atau `shadow-*` di view admin.
- Satu keluarga ikon (Nucleo). Font Awesome tidak dimuat.
- Satu shell layout: sidebar, topbar, dan `.page-head` yang dipakai semua
  halaman — tidak ada lagi judul halaman ganda.
- Nol hex hardcoded di view; warna datang dari token atau dari data.
- Nol aset mati: tidak ada CSS/JS yatim, tidak ada stylesheet dimuat dua kali,
  tidak ada library yang dimuat global untuk satu halaman.
- Tabel dengan lebih dari 6 kolom dipotong ke kolom yang dipakai memindai;
  sisanya pindah ke halaman detail.
- Font eksternal nol. `system-ui` di seluruh aplikasi.

## 4. Non-goals

- **PWA tidak disentuh.** `public/assets/css/pwa.css`, `app/Views/pwa/*`,
  `public/sw.js`, dan `public/manifest.webmanifest` tetap, dan `app.css` tidak
  dimuat di layout PWA. PWA tidak bisa berubah karena refactor ini; yang
  dibandingkan saat verifikasi adalah token `--pwa-*` terhadap tabel kanonik §8,
  bukan hasil render.
- **Backend tidak diubah.** Tidak ada perubahan route, controller, model,
  migrasi, atau aturan bisnis. Kalau pemotongan kolom tabel menuntut data
  tambahan di halaman detail, controller tetap mengirim data yang sudah ada.
- **Logika JS tidak ditulis ulang.** Drag kanban, hitung cuti, DataTables,
  FullCalendar, CKEditor: perilaku identik. Yang berubah hanya kelas dan
  lokasi file.
- **Tidak ada build step.** Tanpa Node, tanpa Tailwind, tanpa bundler. CSS
  statis + markup PHP.
- **Tidak ada dark mode.** Satu tema terang.
- **Tidak mendesain ulang tata letak PDF report.** Hanya menyatukan tiga blok
  `<style>` yang duplikat jadi satu sumber.

## 5. Anti-goals

Hal-hal yang membuat pekerjaan ini gagal meskipun secara teknis "jadi":

- Aplikasi tampil konsisten tapi salah satu alur rusak — drag kanban diam saja,
  DataTables tidak memuat, CKEditor tidak muncul, atau kalender tidak render.
- Tema baru hanya menimpa Soft UI tanpa membuangnya, sehingga kelas gradient
  dan shadow tetap ada di DOM dan akan dipakai lagi oleh orang berikutnya.
- Tabel dipotong kolomnya sampai informasi yang dibutuhkan untuk mengambil
  keputusan hilang — misalnya tombol aksi atau status.
- PWA ikut berubah tanpa diminta.
- Hasilnya terlihat seperti template SaaS lain, bukan seperti alat kerja
  pabrik yang tenang dan terbaca.

## 6. Constraints

| Batasan | Fakta |
| :--- | :--- |
| Runtime | PHP 8.2+, CodeIgniter 4.7, server-rendered |
| CSS | Bootstrap 5.3.2 lokal (`public/assets/css/bootstrap.min.css`) tetap dipakai untuk grid + utility |
| Bootstrap JS | `bootstrap.bundle.min.js` 5.2.3 sudah ada di disk dan belum dipakai; Popper terpisah (`popper.min.js` 2.11.6) |
| Markup | 31 view extend `layouts/main.php`, ±4.100 baris, 2.240 token kelas Bootstrap/Soft UI, 473 utility spacing, 137 `col-*` |
| Plugin live | Hanya **Modal** dan **Dropdown** yang benar-benar dipakai. Tooltip/Collapse markup ada tapi tidak pernah dipicu |
| Data | Warna prioritas dan status berasal dari DB (`priority_color`, `status_color`, `type_color`) — tetap dipakai sebagai inline style, itu data bukan tema |
| Uji | Tidak ada test suite frontend. Verifikasi = `php -l` + cek visual manual + uji alur |

## 7. Pendekatan yang dipertimbangkan

### 7.1 Nasib Soft UI

| Pilihan | Trade-off | Hasil |
| :--- | :--- | :--- |
| (a) Buang Soft UI, sisakan Bootstrap | Terdengar bersih, tapi Bootstrap tidak punya gaya card/btn/badge/form. Semua harus ditulis dari nol. | Ditolak sebagai framing — ini bukan "hapus", ini "bangun ulang" |
| (b) Biarkan Soft UI, timpa dengan `app.css` | Cepat, tapi 503 KB tetap terkirim, kelas gradient tetap hidup, dan penimpaan akan kalah cascade di titik-titik tak terduga | Ditolak |
| **(a′) Buang `soft-ui-dashboard.css` + `soft-ui-dashboard.min.js`, tulis `app.css` lengkap** | Gelombang 1 berat: token, reset, shell, card, btn, form, badge, tabel, alert, nav, modal, dropdown. Tapi setelah itu bahasa visual punya satu pemilik | **Dipilih** |

Konsekuensi yang diterima: gelombang 1 adalah pekerjaan membangun, bukan
merapikan. Estimasi kasar 1.200–1.600 baris CSS baru.

### 7.2 Tabel padat

| Pilihan | Trade-off | Hasil |
| :--- | :--- | :--- |
| Restyle saja, 8 kolom tetap | Nol risiko, tapi `projects/index` tetap tidak terbaca di 1280px | Ditolak |
| **Potong ke 5–6 kolom + restyle "buku besar" + kartu di bawah 992px** | Butuh memindahkan beberapa field ke halaman detail, dan memverifikasi ulang tiap halaman | **Dipilih** |
| Ubah semua jadi kartu | Kehilangan kemampuan memindai kolom, yang justru alasan tabel ada | Ditolak |

### 7.3 Sidebar

| Pilihan | Trade-off | Hasil |
| :--- | :--- | :--- |
| Tetap gelap, gradient dibuang | Cepat, tapi permukaan gelap besar bertabrakan dengan bahasa kertas | Ditolak |
| **Kertas putih, teks tinta, item aktif garis benang 3px** | Harus menulis ulang shell + menu mobile | **Dipilih** |
| Rail ikon 64px permanen di semua lebar | Hemat ruang, tapi label hilang dan menu 9 item jadi sulit ditebak | Ditolak sebagai default |

### 7.4 Cakupan

Dipilih: **seluruh permukaan web kecuali PWA**, empat tahap (1, 2, 3a, 3b). Big bang
ditolak karena ~30 view tidak bisa direview dalam satu perubahan dan regresi
akan sulit dilacak.

## 8. Token

Satu file: `public/assets/css/app.css`. Semua nilai diambil apa adanya dari
Kartu Absen yang sudah berjalan di PWA.

```css
:root {
  --ink: #14213D;
  --ink-dark: #0E1729;
  --canvas: #EEF0F3;
  --paper: #FFFFFF;
  --line: #D8DDE4;
  --line-soft: #EDF0F4;
  --muted: #5B6675;
  --stitch: #D9A404;
  --success: #1F7A5A;
  --danger: #B3392E;
  --warning: #B36B00;
}
```

`app.css` **tidak** mendeklarasikan ulang `--pwa-*`. PWA tidak memuat
`app.css`, jadi alias di sini hanya akan menjadi dekorasi kosong. Kesamaan
nilai dijaga oleh tabel kanonik di bawah, dan diverifikasi manual: setiap
token `--pwa-*` di `pwa.css` harus punya nilai yang sama dengan padanannya di
`app.css`.

| Kanonik (`app.css`) | PWA (`pwa.css`) | Nilai |
| :--- | :--- | :--- |
| `--ink` | `--pwa-ink` | `#14213D` |
| `--ink-dark` | `--pwa-ink-dark` | `#0E1729` |
| `--canvas` | `--pwa-canvas` | `#EEF0F3` |
| `--paper` | `--pwa-paper` | `#FFFFFF` |
| `--line` | `--pwa-line` | `#D8DDE4` |
| `--muted` | `--pwa-muted` | `#5B6675` |
| `--stitch` | `--pwa-stitch` | `#D9A404` |
| `--success` | `--pwa-success` | `#1F7A5A` |
| `--danger` | `--pwa-danger` | `#B3392E` |

Aturan pemakaian:

| Token | Pakai untuk | Jangan untuk |
| :--- | :--- | :--- |
| `--ink` | teks utama, CTA, nav aktif, border tegas | latar area besar |
| `--canvas` | latar halaman | latar kartu |
| `--paper` | kartu, sidebar, topbar, modal | latar halaman |
| `--line` | garis 1px, garis putus, divider | teks |
| `--muted` | teks sekunder, meta | teks utama |
| `--stitch` | **aksen tunggal**: nav aktif, status menunggu, fokus, garis atas KPI | teks body, tombol destruktif |
| `--success` | status disetujui, aksi positif | dekorasi |
| `--danger` | status ditolak, tombol hapus | dekorasi |

Satu aksen saja (`--stitch`). Warna status hanya penanda — label teks selalu
ada, warna tidak pernah jadi satu-satunya pembeda.

## 9. Tipografi

| Aspek | Nilai |
| :--- | :--- |
| Keluarga | `system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif` |
| Angka | `font-variant-numeric: tabular-nums` global (sudah dipakai PWA) |
| Skala | 11 / 12 / 13 / 14 / 16 / 20 / 28 |
| Body admin | 13px untuk tabel dan daftar, 14px untuk form dan halaman detail |
| Heading | 600–700; halaman 20px, seksi 14px, label form 12px |
| Meta | 12px `--muted` |
| `letter-spacing` | `-0.01em` hanya untuk angka besar dan judul halaman |

Yang dihapus: Google Fonts Open Sans, `open_sans_family.css` (9 dari 10 file
font-nya sudah hilang), dan seluruh `text-uppercase` dekoratif.

## 10. Shell layout

```
┌────────────┬─────────────────────────────────────────────┐
│ sidebar    │ topbar                                      │
│ 240px      │ breadcrumb (kiri) · notifikasi · user (kanan)│
│ paper      ├─────────────────────────────────────────────┤
│            │ .page-head  judul + subjudul + aksi          │
│            │ ───────────────────────────────────────────  │
│ 9 item     │ konten                                      │
└────────────┴─────────────────────────────────────────────┘
```

Aturan:

- **Sidebar** `--paper`, border kanan 1px `--line`, tanpa shadow. Item 40px,
  radius 8, label 13px. Item aktif: teks `--ink` 600 + garis `--stitch` 3px di
  kiri + latar `--line-soft`.
- **Topbar** 56px, `--paper`, border bawah 1px `--line`, sticky. Berisi
  breadcrumb (bukan judul halaman) dan menu user. Efek blur saat scroll dari
  Soft UI dibuang.
- **`.page-head`** satu-satunya sumber judul: judul 20px/700, subjudul 12px
  `--muted`, slot aksi di kanan, dipisahkan dari konten oleh garis
  `--line`.
- **Breakpoint**:
  - ≥1200px: sidebar 240px tetap.
  - 992–1199px: rail ikon 64px, melebar saat hover/focus-within jadi 240px.
  - <992px: sidebar jadi drawer `--paper` dengan backdrop
    `rgba(20,33,61,.35)`, ditutup oleh Esc, klik backdrop, dan klik item.
- **Menu mobile** ditulis ulang ±25 baris vanilla JS di
  `public/assets/js/admin-shell.js`. Tidak lagi bergantung pada
  `body.g-sidenav-pinned`.
- **PerfectScrollbar dibuang.** Sidebar hanya 9 item; scroll native cukup dan
  PerfectScrollbar meng-hardcode `.sidenav`/.main-content`.

## 11. Komponen

Semua di `app.css`, tanpa kelas Soft UI.

| Komponen | Spesifikasi |
| :--- | :--- |
| Card | `--paper`, border 1px `--line`, radius 12, padding 16–18, **tanpa shadow** |
| Card KPI | seperti card + garis atas 3px `--stitch`; angka 28px/700 tabular; label 12px `--muted` |
| Button utama | `--ink` penuh, teks putih, tinggi 38 (sm) / 44 (md), radius 8, 13px/600 |
| Button sekunder | `--paper`, border 1px `--line`, teks `--ink` |
| Button destruktif | teks `--danger`, border `rgba(179,57,46,.45)`; bukan merah penuh |
| Fokus | `outline: 2px solid var(--ink)`, offset 2px, `:focus-visible` saja |
| Form | label 12px/600; kontrol 44px (admin) radius 8 border `--line`; fokus ring `--ink` 3px tipis |
| Select | `<select>` native, kelas `form-select` — bukan `form-control` |
| Badge/cap | pil border 1px, titik 6px, teks 11px/600, warna teks `--ink`; warna hanya di titik |
| Tabel "buku besar" | header 11px/700 `--muted` tanpa huruf besar, garis bawah 1px `--line`, baris 40px, divider **putus-putus** `--line-soft`, tanpa zebra, tanpa hover shadow |
| Alert | `--paper`, border kiri 3px (info `--ink`, sukses `--success`, error `--danger`, peringatan `--stitch`), teks `--ink` — menimpa `text-white` |
| Empty state | kotak border putus-putus `--line`, judul 14px, satu kalimat ajakan bertindak |
| Modal | `--paper`, radius 12, header garis `--line`, tanpa backdrop blur |
| Tabs | garis bawah `--line`, item aktif garis `--ink` 2px |

### 11.1 Partial dan aset bersama

Tepat enam partial + dua aset. Tidak lebih.

| File | Isi | Menggantikan |
| :--- | :--- | :--- |
| `app/Views/partials/_page_head.php` | judul, subjudul, slot aksi | header manual di 31 view |
| `app/Views/partials/_filter_bar.php` | form GET `row g-2` + `onchange` submit | duplikat di 6 file |
| `app/Views/partials/_empty_state.php` | kotak putus-putus + pesan | `<td colspan="99">` dan `<p>Belum ada…</p>` |
| `app/Views/partials/_flash.php` | alert sukses/error dari flashdata | blok alert di setiap view + layout |
| `app/Views/partials/_row_actions.php` | tombol edit/hapus dengan konfirmasi | markup aksi tabel berulang |
| `app/Views/partials/_ckeditor.php` | `<textarea>` + inisialisasi | 4 blok identik byte-per-byte |
| `public/assets/js/ckeditor-init.js` | init CKEditor sekali | 4 blok `<script>` identik |
| `public/assets/css/pdf-report.css` (gelombang 3b) | style bersama PDF | 3 blok `<style>` (22/31/23 aturan) |

## 12. Ikon

Satu keluarga: **Nucleo** (`ni-*`, 106 ikon, `nucleo-icons.css`).
`nucleo-svg.css` **tidak** dimuat — file itu hanya berisi variabel SVG helper
dan di layout sekarang dimuat dua kali.

Font Awesome dipakai di **tiga tempat, semuanya di `layouts/main.php`**:

| Sekarang | Ganti dengan |
| :--- | :--- |
| `fa fa-times` (tutup drawer) | `ni ni-fat-remove` |
| `fa fa-bars fa-lg` (buka drawer) | `ni ni-align-left-2 ni-2x` |
| `fa fa-user` (topbar) | `ni ni-single-02` |

Setelah Q10 (topbar bersih) dan Q11 (sidebar ditulis ulang), dua dari tiga ikon
hilang dengan sendirinya. Font Awesome CSS **dan** JS tidak dimuat lagi;
folder `public/assets/fa/` dan `public/assets/js/42d5adcbca.js` dihapus.

## 13. Halaman dan pemotongan kolom

Aturan umum: **maksimal 6 kolom** untuk tabel admin, kecuali tabel HRD
(lihat pengecualian).

| Halaman | Sekarang | Sesudah |
| :--- | :--- | :--- |
| `dashboard/index.php` | 4 KPI + kanban + quick-create modal | 4 KPI (garis atas benang) + kanban kartu + modal; 13 card → 0 card Soft UI |
| `projects/index.php` | 8 kolom | 6: Kode, Judul, Tim, Status, Progress, Deadline. Prioritas + aksi pindah ke detail |
| `tasks/index.php` | grid kartu project | grid kartu, ikon & badge diganti token |
| `meetings/index.php` | grid kartu | grid kartu, filter pakai `_filter_bar` |
| `users/index.php` | 7 kolom | 6: Nama, Email, Grup, Tim, Status, Aksi |
| `leaves/index.php` | 7 kolom | 6: Tanggal, Karyawan, Jenis, Rentang, Status, Aksi |
| `leaves/quota.php` | 7 kolom | 6: Karyawan (+periode di sub-baris), Pemakaian, Sisa, Kuota, Catatan, Aksi |
| `tasks/daily_history.php` | 7 kolom | 6: Tanggal, Karyawan, Tim, Selesai, Status, Aksi |
| `activity_logs/index.php` | 5 kolom | tetap (sudah ≤6) |
| `off_days.php` | 4 + N kolom hari | tetap — kolom hari adalah inti tabelnya |
| `master/index.php` | tabel config-driven, 10 kolom karyawan | **pengecualian**: 10 kolom dipertahankan; DataTables tetap, dimuat per-halaman |
| `master/index.php` (tipe lain) | config-driven | maksimal 6 kolom; field lain pindah ke form edit |

Pengecualian terhadap aturan 6 kolom, dengan alasan:

1. **Tabel karyawan HRD** — 10 kolom memang sah untuk tugas HRD, dan DataTables
   memberi pencarian instan. Dipakai satu halaman.
2. **`off_days`** — kolom hari adalah struktur data, bukan dekorasi.
3. **PDF report** — tata letak cetak, bukan layar.

### 13.1 Catatan khusus `leaves/quota.php`

Tabel ini **bukan tabel tampilan — ia form edit**. Setiap baris punya input
`quota` dan input `note` dengan atribut `form=` yang menunjuk ke form tersembunyi
di luar tabel (`#quotaForm-{id}`, berisi CSRF, `employee_id`, `year`,
`period_start`, `period_end`, `team_id`, `carry_over`). Memotong kolom di sini
berarti **menghapus kemampuan HRD mengedit kuota dan catatan**, bukan
menyederhanakan tampilan.

Karena itu pemotongannya hanya satu, dan tidak menghilangkan apa pun:

- Kolom **"Periode Aktif"** dilebur ke dalam sel **Karyawan** sebagai sub-baris
  (rentang periode + tanggal masuk), menggantikan sub-baris tim/NIK yang
  sekarang menempati posisi itu; NIK pindah ke `title`/`aria-label` pada nama.
- Breakdown `HRIS / App / Tunggu` dan meter kuota tetap di kolom Pemakaian.
- Semua input, hidden field, dan tombol Simpan tetap.
- Filter pencarian klien (`data-search`, `data-remaining`, "sisa kritis ≤ 1")
  tetap.

Hasil: 6 kolom, nol kemampuan hilang, nol JS baru.

## 14. Rencana gelombang

### Gelombang 1 — Fondasi dan pembersihan

Tujuan: setelah gelombang ini, aplikasi belum cantik tapi sudah bersih, dan
belum ada satu pun view yang direstyle.

1. `app.css` lahir: token, reset, tipografi, komponen dasar (§11), shell (§10).
2. `layouts/main.php` ditulis ulang: sidebar kertas, topbar, `.page-head`,
   `_flash`, partial ikon, tanpa Soft UI/FA/PerfectScrollbar/Google Fonts.
3. `layouts/auth.php` didesain ulang — sekarang bergantung penuh pada
   `page-header`, `mask`, `fadeInBottom`, dan `soft-ui-dashboard.min.css`.
4. `public/assets/js/admin-shell.js` dibuat; `soft-ui-dashboard.min.js` dilepas.
5. Bootstrap diseragamkan: `bootstrap.min.css` 5.3.2 + `bootstrap.bundle.min.js`
   (Popper ikut di dalamnya) — `popper.min.js` terpisah dilepas.
6. Perbaikan bug yang tidak bisa ditunda:
   - FullCalendar: buang CSS v4.3.1 dari layout, seragamkan ke **6.1.11 lokal**.
   - Select2: buang 3 link CSS, hapus `select2.min.js` dari disk.
   - SweetAlert2: buang CSS mati; JS belum diadopsi (gelombang 3b).
   - DataTables: muat hanya di `master/index.php`.
   - `rel=" stylesheet"` (4 tempat) diperbaiki.
   - `nucleo-svg.css` yang dimuat dua kali dilepas.
7. Hapus aset yatim (~1,5 MB): `cardstyle.css`, `font.css`, 3×
   `planningBoardV2*.css`, `soft-ui-dashboard.css.map`, `soft-ui-dashboard.js(.map)`,
   5× `planningBoard*.js`, `macroplan.js`, `buttons.js`, `42d5adcbca.js`,
   `calendar/js/`, `calendar/css/`, `calendar/fullcalendar-scheduler/`,
   plugin `smooth-scrollbar`/`chartjs`/`flatpickr`/`bootstrap-notify`, dan
   `public/assets/fa/`.
8. CKEditor: ekstrak 4 blok identik ke `_ckeditor.php` + `ckeditor-init.js`.

Kriteria keluar: semua halaman masih berfungsi dengan `app.css` menggantikan
Soft UI untuk komponen dasar; `php -l` bersih; nol aset mati tersisa.

### Gelombang 2 — Modul inti

`dashboard`, `projects` (index/detail/form/timeline), `tasks` (index/project/
detail/daily/daily_detail/templates), `meetings` (index/detail/form), plus
`auth/login` dan `register`.

1. Ganti semua `bg-gradient-*`/`shadow-*`/`text-gradient` dengan komponen baru.
2. `_page_head`, `_filter_bar`, `_empty_state`, `_row_actions` dipakai di sini
   untuk pertama kali.
3. Potong kolom `projects/index` dan `tasks/daily_history` sesuai §13.
4. Dashboard: KPI card bergaris benang, kanban bergaya kartu kertas, modal
   quick-create pakai komponen baru.
5. **`leaves/_off_summary.php` ditulis ulang ke komponen generik** (`.card`,
   `.badge`, `.type-pill`), karena partial ini dirender di dashboard sementara
   `dashboard/index.php` **tidak memuat `cuti-admin.css`** — hari ini widget
   "Cuti & Sakit Harian" di dashboard tampil tanpa gaya sama sekali. Partial
   yang sama tetap dipakai `leaves/index`; di sana ia berubah tampilan lebih
   awal, dan itu diterima.
6. Dashboard adalah **halaman acuan**: diselesaikan penuh lebih dulu, direview,
   baru halaman lain mengikuti.

Kriteria keluar: dashboard, projects, tasks, meetings, dan auth tampil penuh di
bahasa baru; drag kanban + CKEditor + modal + dropdown terverifikasi.

### Gelombang 3a — Migrasi Cuti ke komponen generik

Gelombang ini **bukan** "melebur file CSS". `cuti-admin.css` berisi ~90 aturan
dengan 199 kemunculan kelas `cuti-*` di 9 view, dan itu satu-satunya hal yang
membuat halaman Cuti terbaca. Melebur tanpa menulis ulang markup berarti
aplikasi punya dua set komponen selamanya (`.card` dan `.cuti-card`), yang
melanggar goal "satu set komponen".

1. Tulis ulang markup `leaves/*` (7 view) dan `approvals/*` (2 view) dari
   kelas `cuti-*` ke komponen generik: `.cuti-card` → `.card`, `.cuti-btn-ink` →
   `.btn .btn-ink`, `.cuti-stamp` → `.badge`, `.cuti-table` → `.table`,
   `.cuti-ledger-row` → `.ledger-row`, `.cuti-timeline` → `.timeline`,
   `.cuti-quota-meter` → `.meter`, dst.
2. Wrapper `<div class="cuti-admin">` dan `<link cuti-admin.css>` dihapus dari
   9 view.
3. Hapus `public/assets/css/cuti-admin.css`.
4. Override FullCalendar yang tadinya di `cuti-admin.css` (`.fc-toolbar-title`,
   `.fc-button-primary`, `.fc-day-today`, `.cal-*`) pindah ke `app.css` di
   bawah selektor `.calendar-embed`.

Kriteria keluar: `cuti-admin.css` tidak ada; nol kelas `cuti-*` di
`app/Views`; sembilan view Cuti tampil memakai komponen generik yang sama
dengan admin inti.

### Gelombang 3b — Sisa modul dan konsolidasi

1. `master/*`, `users/*`, `activity_logs`, `evidence`, `planning`.
2. SweetAlert2 diadopsi: muat `sweetalert2.all.min.js`, ganti 17 `confirm()`
   destruktif dengan `Swal.fire` bergaya token.
3. `pdf-report.css`: tiga blok `<style>` PDF disatukan. **Paling akhir.**
4. `leaves/calendar.php`: 255 baris JS inline pindah ke
   `public/assets/js/leave-calendar.js`; data tetap lewat
   `<script type="application/json">`.
5. `planning/index.php`: FullCalendar dari CDN → 6.1.11 lokal; `packages/`
   v4.3.1 di disk dihapus kalau tidak lagi dirujuk.

Kriteria keluar: nol kelas Soft UI di seluruh `app/Views`; nol CDN; nol
`confirm()` di jalur destruktif.

## 15. Verifikasi dan definisi selesai

Per gelombang, bukan hanya di akhir:

**Otomatis**
- `php -l` bersih untuk setiap view yang disentuh.
- `rg "bg-gradient|text-gradient|shadow-(sm|lg|primary|blur)" app/Views` → 0
  (kecuali `text-shadow` yang fungsional, kalau ada).
- `rg "rel=\" stylesheet\""` → 0.
- `rg "#[0-9a-fA-F]{3,6}" app/Views --glob '!**/pdf_report.php'` → hanya
  fallback data (`$x['*_color'] ?? …`), tidak ada warna tema.
- Daftar aset di `layouts/*.php` cocok dengan daftar file di disk: tidak ada
  referensi ke file yang tidak ada, tidak ada file yang tidak dirujuk.

**Manual — tujuh jalur yang paling mudah rusak**
1. Drag kartu kanban di dashboard → status tersimpan, halaman tidak reload.
2. Tabel karyawan di `master` → server-side, pencarian, paginasi, tombol hapus.
3. CKEditor muncul dan menyimpan di `meetings/form`, `projects/detail`,
   `tasks/detail`, `tasks/daily_detail`.
4. FullCalendar `leaves/calendar` → grid ter-style, klik hari membuka ringkasan.
5. FullCalendar `planning` → event tampil, klik event membuka halaman.
6. Konfirmasi destruktif: hapus project, hapus task, batalkan cuti.
7. **Edit kuota di `leaves/quota`** → ubah input Kuota dan Catatan di satu
   baris, tekan Simpan, nilai tersimpan dan muncul setelah reload. Ini menguji
   bahwa atribut `form=` dan form tersembunyi tidak ikut hilang saat kolom
   digabung.

**Paritas token**
- Bandingkan setiap pasangan di tabel §8; nol perbedaan nilai. Dijalankan sekali
  di gelombang 1 dan sekali lagi setelah gelombang 3a.

**Visual**
- 1280px, 1440px, 1024px (rail ikon), 768px (drawer), 390px (masih terbaca).
- Sidebar drawer: buka, tutup via Esc, tutup via backdrop, fokus keyboard.
- PWA `/cuti` di 390px: **harus identik dengan sebelum refactor**.

**Selesai berarti** ketujuh jalur lulus, kriteria otomatis nol, paritas token
terbukti, dan PWA tidak berubah satu piksel pun.

## 16. Risiko dan ranjau yang sudah terlihat

| # | Risiko | Mitigasi |
| :--- | :--- | :--- |
| 1 | `soft-ui-dashboard.min.js` meng-hardcode `bg-white`, `text-body`, `bg-dark`, `g-sidenav-pinned` di `classList.add/remove`, dan ikut menangani menu mobile bersama `main.php:201-223` | Ditulis ulang total di `admin-shell.js`; keduanya dilepas bersamaan, tidak bertahap |
| 2 | `soft-ui-dashboard.css` menyematkan Bootstrap 5.2.3; membuangnya membuat `.card`/`.btn`/`.badge`/`.form-control`/`.progress` kehilangan semua gaya | Ini alasan `app.css` harus lengkap sebelum layout baru dipakai; gelombang 1 tidak boleh setengah jadi |
| 3 | `text-xs`, `text-sm`, `bg-gray-100`, `border-radius-*`, `opacity-*` hanya ada di Soft UI, tidak di Bootstrap — 152 kemunculan | `app.css` menyediakan padanannya; kalau tidak, aplikasi akan terlihat rusak sebelum diganti |
| 4 | Cascade bergantung urutan: `bootstrap.min.css` (5.3.2) lalu Soft UI (5.2.3) | Urutan baru: Bootstrap → `app.css`. Diverifikasi lewat urutan `<link>` di layout |
| 5 | `master/index.php` merakit baris DataTables sebagai string HTML di JS (`bg-gradient-success`, `btn btn-link text-dark`, form delete + CSRF) | Render kolom ditulis ulang di gelombang 3b; CSRF tetap dari `json_encode` |
| 6 | `planning/index.php` memuat FullCalendar dari CDN | Pindah ke lokal 6.1.11 di gelombang 3b; diverifikasi event masih muncul |
| 7 | `layouts/auth.php` sepenuhnya Soft UI (`page-header`, `mask`, `fadeInBottom`) | Didesain ulang di gelombang 1, bukan ditimpa |
| 8 | `leaves/calendar.php` membangun HTML sel lewat `innerHTML` (255 baris) | Dipindah apa adanya ke `leave-calendar.js`; kelas baru diubah di satu tempat |
| 9 | Data warna dari DB (`priority_color`, `status_color`, `type_color`) dipakai inline 20× | Tetap inline — itu data. Fallback diseragamkan jadi `var(--muted)` bukan `#ccc` |
| 10 | `sw.js` mem-precache `bootstrap.min.css` dan `pwa.css` | Kalau ada perubahan nama file, `sw.js` **tidak boleh** ikut berubah untuk aset PWA; `app.css` tidak masuk precache |
| 11 | `leaves/quota.php` adalah tabel-form: input `quota`/`note` bergantung pada atribut `form=` ke form tersembunyi di luar tabel | Penggabungan kolom hanya menyentuh sel Karyawan; form tersembunyi, hidden field, dan tombol Simpan tidak disentuh |
| 12 | `dashboard` merender `leaves/_off_summary` yang butuh `.cuti-*` dari `cuti-admin.css` — **dan dashboard tidak pernah memuat file itu**, jadi widgetnya sudah tak bergaya hari ini | Partial ditulis ulang ke komponen generik di gelombang 2, sebelum dashboard diakui sebagai halaman acuan |
| 13 | Migrasi `cuti-*` menyentuh 9 view dan 199 kemunculan kelas; di tengah jalan halaman Cuti bisa tampil setengah jadi | Gelombang 3a dikerjakan per halaman (index → detail → form → calendar → quota → off_days → approvals), tiap halaman diverifikasi sebelum lanjut |

## 17. Keputusan builder (sudah diputuskan di dokumen ini)

Hal-hal yang saya putuskan sendiri karena tidak mengubah apa yang dibangun:

1. **`pdf-report.css` sebagai file CSS, bukan partial PHP.** Dompdf sudah
   menerima HTML penuh; tiga view PDF akan memuat satu file CSS yang sama lewat
   `<style>` inline hasil `file_get_contents`, atau langsung `<link>` kalau
   dompdf mengizinkannya — diputuskan saat implementasi berdasarkan hasil uji.
2. **`.page-head` menerima parameter array**, bukan tiga variabel terpisah:
   `['title' =>, 'sub' =>, 'actions' => fn]`. Slot aksi berupa closure supaya
   tombol bisa memuat markup apa pun.
3. **Rail ikon memakai `aria-label` + `title`**, karena label tersembunyi saat
   collapsed. Tidak ada tooltip JS.
4. **`_row_actions.php` menerima array aksi**, bukan markup jadi, supaya
   konfirmasi dan hak akses tetap di pemanggil.
5. **Tabel responsif pakai `data-label` + CSS**, bukan duplikasi markup kartu.
   Satu sumber HTML, dua tampilan.
6. **`ni-2x` untuk ikon drawer**, bukan `fa-lg` (Font Awesome punya skala
   sendiri; Nucleo punya `ni-lg`/`ni-2x`/`ni-3x`).
7. **`admin-shell.js` ditulis sebagai IIFE tanpa dependensi**, dimuat dengan
   `defer`, dan tidak menyentuh apa pun kalau `#sidenav-main` tidak ada.
8. **`app.css` tidak mendeklarasikan ulang `--pwa-*`.** PWA tidak memuatnya,
   jadi alias hanya jadi dekorasi kosong. Kesamaan nilai dijaga tabel kanonik
   §8 dan diverifikasi manual, bukan oleh import.
9. **`leaves/quota.php` mempertahankan semua input.** Pemotongan kolom hanya
   menggabungkan "Periode Aktif" ke sel Karyawan; input `quota`, input `note`,
   hidden field, dan atribut `form=` tidak disentuh (§13.1).
10. **`_off_summary.php` dimigrasikan di gelombang 2**, bukan gelombang 3,
    karena dashboard adalah halaman acuan dan widget itu dirender di sana.
11. **Gelombang 3 dipecah 3a/3b.** 3a adalah migrasi `cuti-*` ke komponen
    generik per halaman; 3b adalah sisa modul. Menggabungkannya membuat satu
    gelombang raksasa yang tidak bisa diverifikasi.
12. **`data-label` diisi otomatis oleh `_row_actions.php` dan oleh tabel
    masing-masing**, tidak lewat JS. Kalau JS diandalkan, tabel akan rusak saat
    JS gagal dimuat.

## 18. Yang masih tersisa untuk builder

Bukan keputusan desain, tapi perlu diukur saat implementasi:

1. **Berapa baris `app.css` sebenarnya.** Perkiraan 1.200–1.600; kalau tembus
   2.000, pecah jadi `app.css` + `app-components.css` sebelum menambah lagi.
2. **Apakah `master/index.php` config-driven bisa memotong kolom per tipe**
   tanpa mengubah controller. Kalau tidak, kolom tetap dan dipindahkan ke form
   edit — perlu dibaca ulang `MasterDataController`.
3. **Apakah dompdf menerima `<link>` eksternal** di lingkungan ini
   (`isRemoteEnabled`). Kalau tidak, pakai `file_get_contents` + `<style>`.
4. **Ukuran akhir SweetAlert2** (`sweetalert2.all.min.js`, bundle) dan apakah
   perlu tema khusus atau cukup `customClass` per elemen.
5. **Apakah `leaves/calendar.php` bisa melepas `$payload` besar ke
   `<script type="application/json">`** tanpa memecah escaping
   (`JSON_HEX_TAG` dan kawan-kawan sudah dipakai — pertahankan).
6. **Nama menu sidebar** setelah refactor: 9 item sekarang, dan "Cuti & Izin"
   hanya muncul untuk tim IE. Apakah pengelompokan (Project / Operasional /
   Sistem) diperlukan atau tetap datar — diukur setelah sidebar baru terlihat.