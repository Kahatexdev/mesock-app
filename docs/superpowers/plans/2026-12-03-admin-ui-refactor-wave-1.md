# ME Socks Project — Refactor UI/UX Gelombang 1 (Fondasi) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Mengganti tema Soft UI dengan `app.css` berbasis token "Kartu Absen", menulis ulang shell layout admin, dan membersihkan seluruh aset mati — tanpa mengubah satu pun isi halaman modul.

**Architecture:** Bootstrap 5.3.2 tetap dimuat untuk grid dan utility; `soft-ui-dashboard.css` dan `soft-ui-dashboard.min.js` dilepas total dan digantikan `public/assets/css/app.css` (token, reset, tipografi, komponen) plus `public/assets/js/admin-shell.js` (satu-satunya pengendali sidebar). Komponen berulang diekstrak jadi enam partial PHP. Tidak ada build step.

**Tech Stack:** PHP 8.2, CodeIgniter 4.7, Bootstrap 5.3.2 CSS + 5.2.3 JS bundle, PHPUnit 10.5, CSS vanilla, vanilla JS.

**Spec:** `docs/superpowers/specs/2026-12-03-admin-ui-refactor-design.md`

## Scope plan ini

Plan ini **hanya Gelombang 1**. Gelombang 2 (modul inti), 3a (migrasi Cuti), dan
3b (sisa modul) mendapat plan sendiri, karena class dan partial yang mereka
pakai adalah keluaran plan ini; menuliskannya sekarang berarti menebak nama
yang belum ada.

Kriteria keluar Gelombang 1: seluruh aplikasi masih berfungsi, `app.css` sudah
menggantikan Soft UI untuk komponen dasar, nol aset mati, dan **nol halaman
modul yang di-restyle** (itu pekerjaan Gelombang 2).

## Global Constraints

- PHP 8.2+, CodeIgniter 4.7. Tidak ada Node, Tailwind, bundler, atau build step.
- Bootstrap CSS **5.3.2** (`public/assets/css/bootstrap.min.css`) tetap dimuat,
  dimuat **sebelum** `app.css`.
- Bootstrap JS memakai `public/assets/js/core/bootstrap.bundle.min.js` (5.2.3,
  Popper sudah di dalamnya). `bootstrap.min.js` dan `popper.min.js` tidak lagi
  dimuat.
- Token kanonik (nilai persis, tanpa perubahan):
  `--ink #14213D`, `--ink-dark #0E1729`, `--canvas #EEF0F3`, `--paper #FFFFFF`,
  `--line #D8DDE4`, `--muted #5B6675`, `--stitch #D9A404`,
  `--success #1F7A5A`, `--danger #B3392E`.
- Satu aksen saja: `--stitch`. Warna status hanya penanda; label teks selalu ada.
- Nol gradient, nol `text-gradient`, nol `shadow-*` di view admin.
- Satu keluarga ikon: Nucleo (`ni-*`). Font Awesome tidak dimuat.
- Tipografi: `system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif`,
  `font-variant-numeric: tabular-nums`, skala 11/12/13/14/16/20/28.
- PWA tidak disentuh: `public/assets/css/pwa.css`, `app/Views/pwa/*`,
  `public/sw.js`, `public/manifest.webmanifest`, dan
  `app/Views/layouts/auth.php` **bukan** sasaran gelombang ini kecuali
  `layouts/main.php`.
- `public/assets/css/app.css` **tidak** dimuat di layout PWA.
- Nama kelas Soft UI-only (`text-xs`, `text-sm`, `bg-gray-100`, `border-radius-*`,
  `opacity-*`) tetap harus **bekerja** setelah Soft UI dibuang — karena ±152
  kemunculannya masih ada di view yang baru direstyle di Gelombang 2. Padanannya
  didefinisikan di `app.css` (kompatibilitas), bukan dibiarkan hilang.
- Format commit: `refactor(ui): <ringkasan>`.

## Review Focus

Lima kondisi yang tidak diuji oleh test otomatis mana pun di plan ini, dan
perlu diperiksa manusia saat verifikasi Gelombang 1:

1. **Halaman modul yang belum direstyle (semua kecuali dashboard)** — tampil
   dengan `app.css` yang belum punya padanan visual Soft UI yang lengkap.
   Harapan wajar: terbaca dan bisa dipakai, bukan cantik. Kalau ada halaman
   yang benar-benar rusak (tabel tumpang tindih, teks tak terbaca), itu bug
   Gelombang 1 dan harus diperbaiki di sini.
2. **`leaves/quota`** — input `quota`/`note` memakai atribut `form=` ke form
   tersembunyi di luar `<table>`. Perubahan CSS tabel tidak boleh memutus
   asosiasi itu. Uji: ubah Kuota satu baris, Simpan, nilai tersimpan.
3. **Sidebar dibuka di 768px lalu jendela dilebarkan ke 1440px** — drawer harus
   menutup sendiri dan layout kembali normal, bukan menyisakan backdrop.
4. **Halaman tanpa data** — daftar project kosong, activity log kosong, tabel
   karyawan kosong. Harapan wajar: pesan jelas, bukan tabel kosong tanpa
   keterangan.
5. **`prefers-reduced-motion: reduce`** — tidak ada transisi sidebar yang
   tersisa. Harapan wajar: navigasi tetap berfungsi tanpa animasi.

## File Structure

**Dibuat**

| File | Tanggung jawab |
| :--- | :--- |
| `public/assets/css/app.css` | Token, reset, tipografi, komponen, shell. Satu-satunya stylesheet admin baru. |
| `public/assets/js/admin-shell.js` | Sidebar drawer: toggle, backdrop, Esc, resize, aria. |
| `public/assets/js/ckeditor-init.js` | Inisialisasi CKEditor untuk `.ck-rich-editor` dan `#commentEditor`. |
| `app/Views/partials/_page_head.php` | Judul + subjudul + slot aksi. |
| `app/Views/partials/_flash.php` | Alert flashdata sukses/error. |
| `app/Views/partials/_filter_bar.php` | Filter GET generik. |
| `app/Views/partials/_empty_state.php` | Kotak kosong dengan ajakan bertindak. |
| `app/Views/partials/_row_actions.php` | Tombol aksi baris tabel (edit/hapus). |
| `app/Views/partials/_ckeditor.php` | `<textarea class="ck-rich-editor">` + muat `ckeditor-init.js`. |
| `tests/unit/DesignTokenTest.php` | Kontrak token kanonik + paritas PWA. |
| `tests/unit/ViewPartialTest.php` | Kontrak enam partial. |
| `tests/unit/UiAssetContractTest.php` | Kontrak aset: layout, referensi file, file terlarang. |

**Dimodifikasi**

| File | Perubahan |
| :--- | :--- |
| `app/Views/layouts/main.php` | Ditulis ulang penuh (shell baru). |
| `app/Views/layouts/auth.php` | Ditulis ulang penuh (tanpa Soft UI, tanpa Google Fonts). |
| `app/Views/master/index.php` | DataTables CSS/JS dimuat per-halaman, bukan global. |
| `app/Views/meetings/form.php`, `projects/detail.php`, `tasks/detail.php`, `tasks/daily_detail.php` | Blok CKEditor 33 baris diganti pemanggilan partial. |
| `app/Views/planning/index.php` | FullCalendar CDN → lokal 6.1.11. |

**Dihapus**

`public/assets/css/`: `cardstyle.css`, `font.css`, `planningBoardV2.css`,
`planningBoardV2 copy.css`, `planningBoardV2 BACKUP.css`,
`soft-ui-dashboard.css`, `soft-ui-dashboard.css.map`,
`soft-ui-dashboard.min.css`, `select2.min.css`, `open_sans_family.css`,
`memvYaGs126MiZpBA-UvWbX2vVnXBbObj2OVTS-muw.woff2`,
`nucleo-svg.css`.
`public/assets/js/`: `planningBoard.js`, `planningBoard copy.js`,
`planningBoardV2.js`, `planningBoardV2PPC.js`, `planningBoardV2 BACKUP copy.js`,
`macroplan.js`, `buttons.js`, `42d5adcbca.js`, `soft-ui-dashboard.js`,
`soft-ui-dashboard.js.map`, `soft-ui-dashboard.min.js`, `select2.min.js`,
`plugins/smooth-scrollbar.min.js`, `plugins/chartjs.min.js`,
`plugins/flatpickr/`, `plugins/bootstrap-notify.js`,
`plugins/perfect-scrollbar.min.js`.
`public/assets/fa/` (seluruh folder).
`public/assets/calendar/js/`, `public/assets/calendar/css/`,
`public/assets/calendar/fullcalendar-scheduler/`,
`public/assets/calendar/fullcalendar/packages/`.

**Tidak dihapus:** `public/assets/node_modules/sweetalert2/` — dipakai di
Gelombang 3b untuk mengganti `confirm()` bawaan browser. Selama Gelombang 1
folder ini hanya tidak dirujuk.

---

## Task 1: Token kanonik dan test paritas

**Files:**
- Create: `public/assets/css/app.css`
- Create: `tests/unit/DesignTokenTest.php`

**Interfaces:**
- Consumes: —
- Produces: file `app.css` yang mendeklarasikan sembilan token kanonik di
  `:root`. Semua task berikutnya memakai nama token ini.

- [ ] **Step 1: Tulis test yang gagal**

Create `tests/unit/DesignTokenTest.php`:

```php
<?php

use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class DesignTokenTest extends CIUnitTestCase
{
    private function css(string $name): string
    {
        $path = ROOTPATH . 'public/assets/css/' . $name;
        $this->assertFileExists($path, "{$name} harus ada");

        return (string) file_get_contents($path);
    }

    public function testAppCssDeclaresCanonicalValues(): void
    {
        $css = $this->css('app.css');
        $canonical = [
            '--ink'      => '#14213D',
            '--ink-dark' => '#0E1729',
            '--canvas'   => '#EEF0F3',
            '--paper'    => '#FFFFFF',
            '--line'     => '#D8DDE4',
            '--muted'    => '#5B6675',
            '--stitch'   => '#D9A404',
            '--success'  => '#1F7A5A',
            '--danger'   => '#B3392E',
        ];

        foreach ($canonical as $token => $value) {
            $this->assertMatchesRegularExpression(
                '/' . preg_quote($token, '/') . ':\s*' . preg_quote($value, '/') . ';/i',
                $css,
                "app.css harus mendeklarasikan {$token}: {$value}"
            );
        }
    }

    public function testPwaTokensMatchCanonicalValues(): void
    {
        $css = $this->css('pwa.css');
        $pairs = [
            '--pwa-ink'      => '#14213D',
            '--pwa-ink-dark' => '#0E1729',
            '--pwa-canvas'   => '#EEF0F3',
            '--pwa-paper'    => '#FFFFFF',
            '--pwa-line'     => '#D8DDE4',
            '--pwa-muted'    => '#5B6675',
            '--pwa-stitch'   => '#D9A404',
            '--pwa-success'  => '#1F7A5A',
            '--pwa-danger'   => '#B3392E',
        ];

        foreach ($pairs as $token => $value) {
            $this->assertMatchesRegularExpression(
                '/' . preg_quote($token, '/') . ':\s*' . preg_quote($value, '/') . ';/i',
                $css,
                "pwa.css harus tetap bernilai {$value} untuk {$token}"
            );
        }
    }

    public function testPwaLayoutDoesNotLoadAdminAssets(): void
    {
        $layout = (string) file_get_contents(APPPATH . 'Views/pwa/layout.php');

        $this->assertStringNotContainsString('app.css', $layout);
        $this->assertStringNotContainsString('cuti-admin.css', $layout);
    }
}
```

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `php vendor/bin/phpunit tests/unit/DesignTokenTest.php`
Expected: FAIL — `app.css harus ada`.

- [ ] **Step 3: Buat `app.css` dengan token saja**

Create `public/assets/css/app.css` berisi header komentar dan satu blok
`:root` dengan sembilan token di atas plus `--line-soft: #EDF0F4;` dan
`--warning: #B36B00;`.

- [ ] **Step 4: Jalankan, pastikan lulus**

Run: `php vendor/bin/phpunit tests/unit/DesignTokenTest.php`
Expected: OK (3 tests).

- [ ] **Step 5: Commit**

```bash
git add public/assets/css/app.css tests/unit/DesignTokenTest.php
git commit -m "refactor(ui): token kanonik app.css dan test paritas PWA"
```

---

## Task 2: Reset, tipografi, dan primitif layout

**Files:**
- Modify: `public/assets/css/app.css`

**Interfaces:**
- Consumes: token dari Task 1.
- Produces: body admin bertipe `system-ui`, skala 11/12/13/14/16/20/28, dan
  kelas kompatibilitas `.text-xs`, `.text-sm`, `.text-secondary`,
  `.bg-gray-100`, `.fw-bold`, `.fw-semibold`, `.text-end`, `.text-center`.

- [ ] **Step 1: Tambahkan blok reset dan tipografi**

Tambahkan setelah `:root`:

- `*, *::before, *::after { box-sizing: border-box; }`
- `html { -webkit-text-size-adjust: 100%; }`
- `body { margin:0; background: var(--canvas); color: var(--ink); font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; font-size: 13px; line-height: 1.5; font-variant-numeric: tabular-nums; -webkit-font-smoothing: antialiased; }`
- `h1..h6 { margin:0 0 .35em; line-height:1.25; font-weight:700; letter-spacing:-.01em; }`
- `.text-xs{font-size:11px}` `.text-sm{font-size:12px}` `.text-secondary{color:var(--muted)!important}` `.bg-gray-100{background:var(--canvas)!important}` `.fw-bold{font-weight:700}` `.fw-semibold{font-weight:600}`
- `a { color: var(--ink); text-decoration: none; }` `a:hover { text-decoration: underline; }`
- Global focus: `:focus-visible { outline: 2px solid var(--ink); outline-offset: 2px; }`
- `@media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation-duration: .01ms !important; transition-duration: .01ms !important; } }`

- [ ] **Step 2: Verifikasi isi**

Run:

```powershell
Select-String -Path public\assets\css\app.css -Pattern 'prefers-reduced-motion','--canvas','text-xs'
```

Expected: tiga pola ditemukan.

- [ ] **Step 3: Commit**

```bash
git add public/assets/css/app.css
git commit -m "refactor(ui): reset dan tipografi system-ui untuk app.css"
```

---

## Task 3: Komponen dasar

**Files:**
- Modify: `public/assets/css/app.css`

**Interfaces:**
- Produces: kelas berikut — dipakai Task 4 (partial), Task 5 (shell), dan
  seluruh Gelombang 2:
  `.card`, `.card-head`, `.card-body`, `.card-title`,
  `.page-head`, `.page-head-title`, `.page-head-sub`, `.page-head-actions`,
  `.btn`, `.btn-ink`, `.btn-outline`, `.btn-danger-ghost`, `.btn-sm`,
  `.badge`, `.badge-dot`, `.badge-pending`, `.badge-approved`,
  `.badge-rejected`, `.badge-neutral`,
  `.table`, `.table-stack`, `.alert`, `.alert-success`, `.alert-danger`,
  `.alert-warning`, `.alert-info`, `.empty`, `.filter-bar`, `.field`,
  `.field-label`, `.kpi`, `.kpi-value`, `.ledger-row`, `.timeline`, `.meter`,
  `.type-pill`, `.type-dot`.

- [ ] **Step 1: Tulis blok komponen**

Tambahkan ke `app.css`. Nilai visual memakai token Task 1; tanpa shadow, tanpa
gradient.

- `.card`: `background: var(--paper); border: 1px solid var(--line); border-radius: 12px;`
- `.card-head`: padding `14px 18px`, border-bottom `1px dashed var(--line)`, flex space-between
- `.card-body`: padding `16px 18px`
- `.page-head`: flex wrap space-between, gap 12px, padding-bottom 14px, border-bottom `1px solid var(--line)`, margin-bottom 16px
- `.page-head-title`: 20px/700
- `.page-head-sub`: 12px, `var(--muted)`, margin 2px 0 0
- `.btn`: inline-flex, gap 6px, min-height 38px, padding 0 14px, border-radius 8px, font 13px/600, border `1px solid transparent`
- `.btn-ink`: background+border `var(--ink)`, color `#fff`; hover `var(--ink-dark)`
- `.btn-outline`: background `var(--paper)`, border `var(--line)`, color `var(--ink)`
- `.btn-danger-ghost`: background `var(--paper)`, border `rgba(179,57,46,.45)`, color `var(--danger)`
- `.btn-sm`: min-height 32px, padding 0 10px, font-size 12px
- `.badge`: inline-flex, gap 6px, padding 3px 9px, border `1px solid var(--line)`, radius 999px, background `var(--paper)`, color `var(--ink)`, 11px/600
- `.badge-dot`: 6px bulat, background `var(--muted)`
- `.badge-pending .badge-dot` → `var(--stitch)`; `.badge-approved .badge-dot` → `var(--success)`; `.badge-rejected .badge-dot` → `var(--danger)`; `.badge-neutral .badge-dot` → `var(--muted)`
- `.table`: width 100%, border-collapse collapse, 13px
- `.table thead th`: padding `10px 12px`, font 11px/700, color `var(--muted)`, border-bottom `1px solid var(--line)`, text-transform none, letter-spacing 0
- `.table tbody td`: padding `0 12px`, height 40px, border-bottom `1px dashed var(--line-soft)`, vertical-align middle
- `.table tbody tr:last-child td`: border-bottom 0
- `.table-stack`: `@media (max-width: 991.98px)` — `thead{display:none}`, `tr{display:block; border-bottom:1px solid var(--line); padding:10px 0}`, `td{display:grid; grid-template-columns: 40% 1fr; height:auto; padding:4px 0; border:0}`, `td::before{content:attr(data-label); color:var(--muted); font-size:12px}`
- `.alert`: background `var(--paper)`, border `1px solid var(--line)`, border-left-width 3px, radius 10px, padding `10px 14px`, color `var(--ink)`, 13px
- `.alert-success` border-left `var(--success)`; `.alert-danger` `var(--danger)`; `.alert-warning` `var(--stitch)`; `.alert-info` `var(--ink)`
- `.alert ul { margin: 0; padding-left: 18px; }`, dan override eksplisit `.alert.text-white { color: var(--ink) !important; }`
- `.empty`: border `1px dashed var(--line)`, radius 12px, padding 28px 20px, text-align center, color `var(--muted)`
- `.filter-bar`: background `var(--paper)`, border `1px solid var(--line)`, radius 12px, padding `12px 14px`, margin-bottom 16px
- `.field`: margin-bottom 12px; `.field-label`: display block, 12px/600, margin-bottom 4px
- `.form-control`, `.form-select`: min-height 40px, border `1px solid var(--line)`, radius 8px, font-size 13px, color `var(--ink)`; focus border `var(--ink)`, `box-shadow: 0 0 0 3px rgba(20,33,61,.10)`
- `.kpi`: card + `border-top: 3px solid var(--stitch)`; `.kpi-value`: 28px/700, tabular
- `.ledger-row`: flex space-between, gap 12px, padding `9px 0`, border-bottom `1px dashed var(--line)`
- `.timeline`: list tanpa bullet, `li` dengan border-left `1px dashed var(--line)` + `::before` bulat 7px `var(--ink)`
- `.meter`: flex, height 7px, radius 999px, background `var(--canvas)`; `.meter > span` block
- `.type-pill`: inline-flex, gap 6px, padding 3px 9px, border `1px solid var(--line)`, radius 8px, 12px/600; `.type-dot`: 7px bulat

- [ ] **Step 2: Verifikasi semua kelas ada**

Run:

```powershell
$needles = @('.page-head','.btn-ink','.badge-dot','.table-stack','.alert-danger','.empty','.filter-bar','.kpi','.ledger-row','.meter','.type-pill')
$css = Get-Content public\assets\css\app.css -Raw
$needles | ForEach-Object { if ($css -notmatch [regex]::Escape($_)) { "MISSING: $_" } }
```

Expected: tidak ada baris `MISSING:`.

- [ ] **Step 3: Commit**

```bash
git add public/assets/css/app.css
git commit -m "refactor(ui): komponen dasar app.css"
```

---

## Task 4: Lima partial bersama

**Files:**
- Create: `app/Views/partials/_page_head.php`
- Create: `app/Views/partials/_flash.php`
- Create: `app/Views/partials/_filter_bar.php`
- Create: `app/Views/partials/_empty_state.php`
- Create: `app/Views/partials/_row_actions.php`
- Create: `tests/unit/ViewPartialTest.php`

> Partial keenam, `_ckeditor.php`, dibuat di Task 9 bersama aset JS yang
> dibutuhkannya — supaya tidak ada referensi ke file yang belum ada.

**Interfaces:**
- Consumes: kelas dari Task 3.
- Produces (kontrak variabel — Gelombang 2 bergantung pada ini):

| Partial | Variabel | Tipe | Default |
| :--- | :--- | :--- | :--- |
| `partials/_page_head` | `$title` | string | wajib |
| | `$sub` | string\|null | `null` |
| | `$actionsHtml` | string (HTML jadi)\|null | `null` |
| `partials/_flash` | — | — | membaca `session()->getFlashdata('success'\|'error')` |
| `partials/_filter_bar` | `$formAction` | string (URL) | wajib |
| | `$fields` | array | wajib |
| | `$submitLabel` | string | `'Filter'` |
| | tiap `$fields[]` | `['type' => 'search'\|'select'\|'date', 'name' => string, 'label' => string, 'value' => mixed, 'options' => array<string,mixed>, 'placeholder' => string]` | `type` wajib, sisanya opsional |
| `partials/_empty_state` | `$title` | string | wajib |
| | `$message` | string\|null | `null` |
| | `$cta` | string (HTML)\|null | `null` |
| `partials/_row_actions` | `$actions` | array | wajib |
| | tiap `$actions[]` | `['url' => string, 'label' => string, 'icon' => string, 'method' => 'get'\|'post', 'confirm' => string\|null]` | `method` default `'get'`, `icon` default `'ni-ruler-pencil'` |

- [ ] **Step 1: Tulis test yang gagal**

Create `tests/unit/ViewPartialTest.php`:

```php
<?php

use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class ViewPartialTest extends CIUnitTestCase
{
    public function testPageHeadRendersTitleSubAndActions(): void
    {
        $html = view('partials/_page_head', [
            'title'       => 'Semua Project',
            'sub'         => '12 project aktif',
            'actionsHtml' => '<a class="btn btn-ink" href="/projects/create">Project Baru</a>',
        ]);

        $this->assertStringContainsString('page-head', $html);
        $this->assertStringContainsString('Semua Project', $html);
        $this->assertStringContainsString('12 project aktif', $html);
        $this->assertStringContainsString('btn-ink', $html);
    }

    public function testPageHeadOmitsSubAndActionsWhenNull(): void
    {
        $html = view('partials/_page_head', ['title' => 'Dashboard']);

        $this->assertStringContainsString('Dashboard', $html);
        $this->assertStringNotContainsString('page-head-sub', $html);
        $this->assertStringNotContainsString('page-head-actions', $html);
    }

    public function testFilterBarRendersOneControlPerField(): void
    {
        $html = view('partials/_filter_bar', [
            'formAction' => '/projects',
            'fields' => [
                ['type' => 'search', 'name' => 'q', 'label' => 'Cari', 'value' => 'abc', 'placeholder' => 'Kode atau judul'],
                ['type' => 'select', 'name' => 'status_id', 'label' => 'Status', 'value' => '2', 'options' => [1 => 'Open', 2 => 'Done']],
            ],
        ]);

        $this->assertStringContainsString('filter-bar', $html);
        $this->assertStringContainsString('name="q"', $html);
        $this->assertStringContainsString('name="status_id"', $html);
        $this->assertStringContainsString('value="2"', $html);
        $this->assertStringContainsString('selected', $html);
        $this->assertStringContainsString('Filter</button>', $html);
    }

    public function testEmptyStateRendersTitleMessageAndAction(): void
    {
        $html = view('partials/_empty_state', [
            'title'   => 'Belum ada project',
            'message' => 'Buat project pertama untuk mulai.',
            'cta'     => '<a class="btn btn-ink" href="/projects/create">Project Baru</a>',
        ]);

        $this->assertStringContainsString('empty', $html);
        $this->assertStringContainsString('Belum ada project', $html);
        $this->assertStringContainsString('Buat project pertama', $html);
        $this->assertStringContainsString('btn-ink', $html);
    }

    public function testRowActionsRendersPostFormWithCsrf(): void
    {
        $html = view('partials/_row_actions', [
            'actions' => [
                ['url' => '/projects/1/edit', 'label' => 'Edit', 'icon' => 'ni-ruler-pencil'],
                ['url' => '/projects/1/delete', 'label' => 'Hapus', 'icon' => 'ni-fat-remove', 'method' => 'post', 'confirm' => 'Hapus project ini?'],
            ],
        ]);

        $this->assertStringContainsString('href="/projects/1/edit"', $html);
        $this->assertStringContainsString('method="post"', $html);
        $this->assertStringContainsString('name="' . csrf_token() . '"', $html);
        $this->assertStringContainsString("onsubmit=\"return confirm('Hapus project ini?')\"", $html);
        $this->assertStringContainsString('ni-fat-remove', $html);
    }

    public function testFlashIsSilentWithoutFlashdata(): void
    {
        $html = view('partials/_flash');

        $this->assertSame('', trim($html));
    }
}
```

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `php vendor/bin/phpunit tests/unit/ViewPartialTest.php`
Expected: FAIL — view partial belum ada.

- [ ] **Step 3: Implementasikan enam partial**

`_page_head.php`:

```php
<?php
$sub         = $sub ?? null;
$actionsHtml = $actionsHtml ?? null;
?>
<div class="page-head">
    <div>
        <h1 class="page-head-title"><?= esc($title) ?></h1>
        <?php if ($sub !== null && $sub !== '') : ?>
            <p class="page-head-sub"><?= esc($sub) ?></p>
        <?php endif; ?>
    </div>
    <?php if ($actionsHtml !== null && $actionsHtml !== '') : ?>
        <div class="page-head-actions"><?= $actionsHtml ?></div>
    <?php endif; ?>
</div>
```

`_flash.php`: baca `success` dan `error`, keluarkan
`<div class="alert alert-success" role="status" aria-live="polite">` dan
`<div class="alert alert-danger" role="alert" aria-live="assertive">`. Kalau
keduanya kosong, tidak mengeluarkan apa pun (test `assertSame('')`).

`_filter_bar.php`: `<form method="get" action="<?= esc($formAction) ?>" class="filter-bar row g-2 align-items-end">`.
Tiap field dibungkus `<div class="col-12 col-md-4 col-xl-3 field">`; `select`
memakai `class="form-select form-select-sm"`, `search`/`date` memakai
`class="form-control form-control-sm"`; `onchange="this.form.submit()"` hanya
untuk `select`; label lewat `<label class="field-label" for="filter-{name}">`.
Tombol submit `<button type="submit" class="btn btn-sm btn-outline mb-0"><?= esc($submitLabel ?? 'Filter') ?></button>`.

`_empty_state.php`:

```php
<div class="empty">
    <p class="fw-bold mb-1"><?= esc($title) ?></p>
    <?php if (! empty($message)) : ?><p class="text-sm mb-0"><?= esc($message) ?></p><?php endif; ?>
    <?php if (! empty($cta)) : ?><div class="mt-2"><?= $cta ?></div><?php endif; ?>
</div>
```

`_row_actions.php`: untuk `method === 'get'` keluarkan `<a class="btn btn-sm btn-outline" href="...">`.
Untuk `'post'` keluarkan `<form action="..." method="post" class="d-inline" onsubmit="return confirm('...')">`
berisi `csrf_field()` + `<button type="submit" class="btn btn-sm btn-danger-ghost">`.
Ikon: `<i class="ni <?= esc($icon ?? 'ni-ruler-pencil') ?>"></i>`, label teks
`<span class="visually-hidden">` atau teks biasa kalau `label` diisi.
Bungkus semuanya dengan `<div class="d-flex justify-content-end gap-1">`.

- [ ] **Step 4: Jalankan, pastikan lulus**

Run: `php vendor/bin/phpunit tests/unit/ViewPartialTest.php`
Expected: OK (6 tests).

- [ ] **Step 5: `php -l` semua partial**

Run:

```powershell
Get-ChildItem app\Views\partials -Filter *.php | ForEach-Object { php -l $_.FullName }
```

Expected: `No syntax errors detected` untuk lima file.

- [ ] **Step 6: Commit**

```bash
git add app/Views/partials tests/unit/ViewPartialTest.php
git commit -m "refactor(ui): enam partial bersama untuk halaman admin"
```

---

## Task 5: Shell layout baru

**Files:**
- Modify: `app/Views/layouts/main.php` (tulis ulang penuh)
- Create: `public/assets/js/admin-shell.js`
- Create: `tests/unit/UiAssetContractTest.php`
- Modify: `app/Views/master/index.php` (muat DataTables per-halaman)

**Interfaces:**
- Consumes: `app.css` (Task 3), `partials/_flash` (Task 4).
- Produces: markup shell yang Gelombang 2 pakai:
  `#sidenav-main`, `#mobileMenuBtn`, `#mobileBackdrop`, `body.shell-nav-open`,
  `.shell-main`, `.shell-topbar`, `.shell-crumbs`, `.shell-user`,
  dan slot `$this->section('content'|'styles'|'scripts')` seperti sebelumnya.

- [ ] **Step 1: Tulis test yang gagal**

Create `tests/unit/UiAssetContractTest.php`:

```php
<?php

use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class UiAssetContractTest extends CIUnitTestCase
{
    private function layout(string $name = 'main'): string
    {
        $path = APPPATH . 'Views/layouts/' . $name . '.php';
        $this->assertFileExists($path);

        return (string) file_get_contents($path);
    }

    public function testMainLayoutDropsLegacyThemeAssets(): void
    {
        $layout = $this->layout('main');

        foreach (['soft-ui', 'fontawesome', 'assets/fa/', 'open_sans', 'select2',
                  'perfect-scrollbar', 'popper.min.js', 'dataTables.dataTables.css',
                  'dataTables.min.js', 'sweetalert2', 'nucleo-svg', 'icomoon'] as $dead) {
            $this->assertStringNotContainsString($dead, $layout, "main.php tidak boleh memuat {$dead}");
        }
    }

    public function testMainLayoutLoadsNewStackInOrder(): void
    {
        $layout  = $this->layout('main');
        $cssPos  = strpos($layout, 'assets/css/bootstrap.min.css');
        $appPos  = strpos($layout, 'assets/css/app.css');

        $this->assertNotFalse($cssPos, 'bootstrap.min.css harus dimuat');
        $this->assertNotFalse($appPos, 'app.css harus dimuat');
        $this->assertLessThan($appPos, $cssPos, 'Bootstrap harus dimuat sebelum app.css');
        $this->assertStringContainsString('bootstrap.bundle.min.js', $layout);
        $this->assertStringContainsString('admin-shell.js', $layout);
        $this->assertStringContainsString('nucleo-icons.css', $layout);
    }

    public function testNoMalformedStylesheetRel(): void
    {
        // auth.php diperbaiki di Task 6; di sini hanya main.php.
        $this->assertStringNotContainsString('rel=" stylesheet"', $this->layout('main'));
    }

    public function testEveryReferencedAssetExists(): void
    {
        $views = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(APPPATH . 'Views', FilesystemIterator::SKIP_DOTS)
        );
        $missing = [];

        foreach ($views as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $html = (string) file_get_contents($file->getPathname());
            preg_match_all("/base_url\\('assets\\/([^']+)'\\)/", $html, $m);
            foreach ($m[1] as $rel) {
                $rel = strtok($rel, '?');
                if (! is_file(FCPATH . 'assets/' . $rel)) {
                    $missing[] = $file->getPathname() . ' -> assets/' . $rel;
                }
            }
        }

        $this->assertSame([], $missing, "Aset dirujuk tapi tidak ada:\n" . implode("\n", $missing));
    }
}
```

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `php vendor/bin/phpunit tests/unit/UiAssetContractTest.php`
Expected: FAIL — `main.php` masih memuat `soft-ui`, `fontawesome`, dll.

- [ ] **Step 3: Buat `admin-shell.js`**

```js
(function () {
    'use strict';

    var body = document.body;
    var sidenav = document.getElementById('sidenav-main');
    if (!sidenav) { return; }

    var openBtn = document.getElementById('mobileMenuBtn');
    var closeBtn = document.getElementById('mobileMenuClose');
    var backdrop = document.getElementById('mobileBackdrop');
    var CLS = 'shell-nav-open';

    function setOpen(open) {
        body.classList.toggle(CLS, open);
        if (openBtn) { openBtn.setAttribute('aria-expanded', open ? 'true' : 'false'); }
        if (backdrop) { backdrop.hidden = !open; }
    }

    if (openBtn) { openBtn.addEventListener('click', function () { setOpen(!body.classList.contains(CLS)); }); }
    if (closeBtn) { closeBtn.addEventListener('click', function () { setOpen(false); }); }
    if (backdrop) { backdrop.addEventListener('click', function () { setOpen(false); }); }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { setOpen(false); }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth >= 1200) { setOpen(false); }
    });

    setOpen(false);
})();
```

- [ ] **Step 4: Tulis ulang `layouts/main.php`**

Struktur wajib, urutan `<head>`:

1. `bootstrap.min.css`
2. `app.css`
3. `nucleo-icons.css`
4. `$this->renderSection('styles')`

Tidak ada `nucleo-svg.css`, tidak ada `assets/calendar/fonts/icomoon/style.css`,
tidak ada font eksternal, tidak ada CDN.

Markup:

```html
<body class="admin">
  <a class="skip-link" href="#main-content">Lewati ke konten</a>
  <div class="mobile-backdrop" id="mobileBackdrop" hidden></div>

  <aside class="shell-sidebar" id="sidenav-main" aria-label="Menu utama">
    <div class="shell-brand">
      <a href="<?= base_url('dashboard') ?>">ME Socks <span>Project</span></a>
      <button type="button" id="mobileMenuClose" class="shell-close" aria-label="Tutup menu">
        <i class="ni ni-fat-remove" aria-hidden="true"></i>
      </button>
    </div>
    <nav class="shell-nav"> …sembilan item, sama persis daftar `$menu` yang lama… </nav>
  </aside>

  <div class="shell-main">
    <header class="shell-topbar">
      <button type="button" id="mobileMenuBtn" class="shell-menu-btn" aria-label="Buka menu" aria-expanded="false" aria-controls="sidenav-main">
        <i class="ni ni-align-left-2 ni-2x" aria-hidden="true"></i>
      </button>
      <nav class="shell-crumbs" aria-label="Breadcrumb"><?= esc($title ?? 'Dashboard') ?></nav>
      <div class="shell-user">…menu user dropdown…</div>
    </header>
    <main class="shell-content" id="main-content">
      <?= view('partials/_flash') ?>
      <?= $this->renderSection('content') ?>
    </main>
  </div>

  <script src="<?= base_url('assets/js/core/bootstrap.bundle.min.js') ?>"></script>
  <script src="<?= base_url('assets/js/admin-shell.js') ?>" defer></script>
  <?= $this->renderSection('scripts') ?>
</body>
```

Daftar menu `$menu` dan logika `$isActive` **disalin apa adanya** dari layout
lama (termasuk `is_super_team()` dan `inGroup('staff')`). Kelas `nav-link` →
`shell-link`; item aktif memakai `is-active` + `aria-current="page"`.

Dropdown user tetap memakai `data-bs-toggle="dropdown"` (plugin Dropdown tetap
tersedia lewat bundle).

- [ ] **Step 5: Pindahkan DataTables ke halaman master**

Hapus `<link dataTables...>` dan `<script dataTables...>` dari layout (sudah
dilakukan Step 4). Tambahkan keduanya di `app/Views/master/index.php` pada
`section('styles')` dan `section('scripts')`, **sebelum** inisialisasi
`new DataTable(...)`.

- [ ] **Step 6: Tambahkan CSS shell ke `app.css`**

Kelas yang dibutuhkan: `.admin`, `.skip-link`, `.mobile-backdrop`,
`.shell-sidebar`, `.shell-brand`, `.shell-close`, `.shell-nav`, `.shell-link`,
`.shell-link.is-active`, `.shell-main`, `.shell-topbar`, `.shell-menu-btn`,
`.shell-crumbs`, `.shell-user`, `.shell-content`, `body.shell-nav-open`.

Aturan breakpoint wajib:

- ≥1200px: `.shell-sidebar{position:fixed;inset:0 auto 0 0;width:240px}`,
  `.shell-main{margin-left:240px}`
- 992–1199px: `.shell-sidebar{width:64px}`, `.shell-main{margin-left:64px}`,
  label `.shell-link span{display:none}`, `.shell-sidebar:hover`,
  `.shell-sidebar:focus-within` → `width:240px` + label tampil + `box-shadow`
  tipis; `.shell-link` tetap 40px tinggi dan `title` sudah disediakan markup.
- <992px: `.shell-sidebar{transform:translateX(-100%)}`,
  `.shell-main{margin-left:0}`, `body.shell-nav-open .shell-sidebar{transform:none}`,
  `body.shell-nav-open .mobile-backdrop{display:block}`,
  `.mobile-backdrop{position:fixed;inset:0;background:rgba(20,33,61,.35);z-index:40}`,
  `.shell-close{display:inline-flex}` (di ≥992px `display:none`).

- [ ] **Step 7: Jalankan test**

Run: `php vendor/bin/phpunit tests/unit/UiAssetContractTest.php`
Expected: FAIL hanya pada `testEveryReferencedAssetExists` kalau ada aset yang
belum ada di disk. Perbaiki referensinya, bukan test-nya.

- [ ] **Step 8: `php -l`**

Run: `php -l app\Views\layouts\main.php`
Expected: `No syntax errors detected`.

- [ ] **Step 9: Commit**

```bash
git add app/Views/layouts/main.php app/Views/master/index.php public/assets/js/admin-shell.js public/assets/css/app.css tests/unit/UiAssetContractTest.php
git commit -m "refactor(ui): shell layout admin dan admin-shell.js"
```

---

## Task 6: Layout auth tanpa Soft UI

**Files:**
- Modify: `app/Views/layouts/auth.php` (tulis ulang penuh)
- Modify: `public/assets/css/app.css` (blok `.auth-*`)
- Modify: `tests/unit/UiAssetContractTest.php` (perluas cek rel= ke auth)

**Interfaces:**
- Consumes: `app.css` (Task 3).
- Produces: layout auth yang memakai `.auth-*` kelas, dan `$this->renderSection('content')`.

- [ ] **Step 1: Tulis ulang `layouts/auth.php`**

- Hapus Google Fonts, `soft-ui-dashboard.min.css`, `nucleo-svg.css`, dan
  `soft-ui-dashboard.min.js`.
- Muat: `bootstrap.min.css`, `app.css`, `nucleo-icons.css`,
  `bootstrap.bundle.min.js`.
- Struktur: `<body class="auth">` → `<main class="auth-shell">` →
  `<div class="auth-card">` → `<div class="auth-brand">ME Socks Project</div>` →
  `$this->renderSection('content')`.
- Latar `var(--canvas)`; kartu `var(--paper)` border `var(--line)` radius 12,
  lebar maks 400px, padding 24–28px. Tanpa background image, tanpa mask, tanpa
  animasi `fadeInBottom`.

Tambahkan CSS `.auth`, `.auth-shell`, `.auth-card`, `.auth-brand` ke `app.css`.

- [ ] **Step 2: Jalankan test kontrak**

Ubah `testNoMalformedStylesheetRel` di `UiAssetContractTest` supaya memeriksa
kedua layout:

```php
foreach (['main', 'auth'] as $name) {
    $this->assertStringNotContainsString('rel=" stylesheet"', $this->layout($name), "{$name}.php punya rel= malformed");
}
```

Run: `php vendor/bin/phpunit tests/unit/UiAssetContractTest.php --filter testNoMalformedStylesheetRel`
Expected: PASS.

Tambahkan manual check:

```powershell
Select-String -Path app\Views\layouts\auth.php -Pattern 'fonts.googleapis','soft-ui','nucleo-svg'
```

Expected: tidak ada hasil.

- [ ] **Step 3: `php -l`**

Run: `php -l app\Views\layouts\auth.php`
Expected: `No syntax errors detected`.

- [ ] **Step 4: Commit**

```bash
git add app/Views/layouts/auth.php public/assets/css/app.css tests/unit/UiAssetContractTest.php
git commit -m "refactor(ui): layout login tanpa Soft UI dan font eksternal"
```

---

## Task 7: Hapus aset mati

**Files:**
- Delete: semua path di daftar "Dihapus" pada File Structure.
- Modify: `tests/unit/UiAssetContractTest.php` (tambah test)

**Interfaces:**
- Consumes: —
- Produces: `public/assets/` hanya berisi aset yang benar-benar dimuat.

- [ ] **Step 1: Tambahkan test yang gagal**

Tambah ke `UiAssetContractTest`:

```php
public function testDeadAssetsAreGone(): void
{
    $dead = [
        'css/cardstyle.css', 'css/font.css', 'css/planningBoardV2.css',
        'css/planningBoardV2 copy.css', 'css/planningBoardV2 BACKUP.css',
        'css/soft-ui-dashboard.css', 'css/soft-ui-dashboard.css.map',
        'css/soft-ui-dashboard.min.css', 'css/select2.min.css',
        'css/open_sans_family.css',
        'css/memvYaGs126MiZpBA-UvWbX2vVnXBbObj2OVTS-muw.woff2',
        'css/nucleo-svg.css',
        'js/planningBoard.js', 'js/planningBoard copy.js', 'js/planningBoardV2.js',
        'js/planningBoardV2PPC.js', 'js/planningBoardV2 BACKUP copy.js',
        'js/macroplan.js', 'js/buttons.js', 'js/42d5adcbca.js',
        'js/soft-ui-dashboard.js', 'js/soft-ui-dashboard.js.map',
        'js/soft-ui-dashboard.min.js', 'js/select2.min.js',
        'js/plugins/smooth-scrollbar.min.js', 'js/plugins/chartjs.min.js',
        'js/plugins/bootstrap-notify.js', 'js/plugins/perfect-scrollbar.min.js',
    ];

    $stillThere = [];
    foreach ($dead as $rel) {
        if (is_file(FCPATH . 'assets/' . $rel)) {
            $stillThere[] = $rel;
        }
    }
    foreach (['assets/fa', 'assets/calendar/js', 'assets/calendar/css',
              'assets/calendar/fullcalendar-scheduler',
              'assets/calendar/fullcalendar/packages'] as $dir) {
        if (is_dir(FCPATH . $dir)) {
            $stillThere[] = $dir . '/';
        }
    }

    $this->assertSame([], $stillThere, "Aset mati masih ada:\n" . implode("\n", $stillThere));
}
```

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `php vendor/bin/phpunit tests/unit/UiAssetContractTest.php --filter testDeadAssetsAreGone`
Expected: FAIL dengan daftar panjang.

- [ ] **Step 3: Hapus file dan folder**

Run (PowerShell, dari root repo):

```powershell
$css = 'cardstyle.css','font.css','planningBoardV2.css','planningBoardV2 copy.css','planningBoardV2 BACKUP.css','soft-ui-dashboard.css','soft-ui-dashboard.css.map','soft-ui-dashboard.min.css','select2.min.css','open_sans_family.css','memvYaGs126MiZpBA-UvWbX2vVnXBbObj2OVTS-muw.woff2','nucleo-svg.css'
$js  = 'planningBoard.js','planningBoard copy.js','planningBoardV2.js','planningBoardV2PPC.js','planningBoardV2 BACKUP copy.js','macroplan.js','buttons.js','42d5adcbca.js','soft-ui-dashboard.js','soft-ui-dashboard.js.map','soft-ui-dashboard.min.js','select2.min.js'
foreach ($f in $css) { Remove-Item -LiteralPath (Join-Path 'public/assets/css' $f) -Force -ErrorAction SilentlyContinue }
foreach ($f in $js)  { Remove-Item -LiteralPath (Join-Path 'public/assets/js'  $f) -Force -ErrorAction SilentlyContinue }
Remove-Item -LiteralPath 'public/assets/js/plugins/flatpickr' -Recurse -Force -ErrorAction SilentlyContinue
Remove-Item -LiteralPath 'public/assets/fa' -Recurse -Force -ErrorAction SilentlyContinue
Remove-Item -LiteralPath 'public/assets/calendar/js','public/assets/calendar/css','public/assets/calendar/fullcalendar-scheduler','public/assets/calendar/fullcalendar/packages' -Recurse -Force -ErrorAction SilentlyContinue
```

- [ ] **Step 4: Pastikan tidak ada referensi tersisa**

Run:

```powershell
Get-ChildItem app\Views -Recurse -Filter *.php | Select-String -SimpleMatch 'soft-ui','select2','planningBoard','open_sans','cardstyle','font.css','nucleo-svg','sweetalert2','perfect-scrollbar'
```

Expected: tidak ada hasil.

- [ ] **Step 5: Jalankan test**

Run: `php vendor/bin/phpunit tests/unit/UiAssetContractTest.php`
Expected: OK, semua method.

- [ ] **Step 6: Commit**

```bash
git add -A public/assets
git commit -m "refactor(ui): hapus ~1,5MB aset yatim dan tema lama"
```

---

## Task 8: Satukan FullCalendar

**Files:**
- Modify: `app/Views/layouts/main.php` (hapus dua `<link>` FullCalendar v4)
- Modify: `app/Views/planning/index.php` (CDN → lokal)

**Interfaces:**
- Consumes: `public/assets/calendar/fullcalendar/index.global.min.js` (6.1.11,
  sudah ada di disk).
- Produces: satu versi FullCalendar di seluruh aplikasi.

- [ ] **Step 1: Tambahkan test yang gagal**

Tambah ke `UiAssetContractTest`:

```php
public function testSingleFullCalendarVersion(): void
{
    $main = (string) file_get_contents(APPPATH . 'Views/layouts/main.php');
    $plan = (string) file_get_contents(APPPATH . 'Views/planning/index.php');
    $cal  = (string) file_get_contents(APPPATH . 'Views/leaves/calendar.php');

    $this->assertStringNotContainsString('fullcalendar/packages/', $main, 'CSS FullCalendar v4 harus dilepas');
    $this->assertStringNotContainsString('cdnjs.cloudflare.com', $plan, 'Planning tidak boleh bergantung CDN');
    $this->assertStringNotContainsString('cdnjs.cloudflare.com', $cal);

    $local = 'assets/calendar/fullcalendar/index.global.min.js';
    $this->assertStringContainsString($local, $plan);
    $this->assertStringContainsString($local, $cal);
}
```

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `php vendor/bin/phpunit tests/unit/UiAssetContractTest.php --filter testSingleFullCalendarVersion`
Expected: FAIL.

- [ ] **Step 3: Hapus CSS v4 dari layout, ganti CDN di planning**

Di `main.php` hapus baris `<link ... packages/core/main.css>` dan
`<link ... packages/daygrid/main.css>`.
Di `planning/index.php` ganti
`https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/6.1.19/index.global.min.js`
menjadi `<?= base_url('assets/calendar/fullcalendar/index.global.min.js') ?>`.

- [ ] **Step 4: Jalankan test**

Run: `php vendor/bin/phpunit tests/unit/UiAssetContractTest.php --filter testSingleFullCalendarVersion`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Views/layouts/main.php app/Views/planning/index.php tests/unit/UiAssetContractTest.php
git commit -m "fix(ui): satukan FullCalendar ke 6.1.11 lokal"
```

---

## Task 9: Ekstrak inisialisasi CKEditor

**Files:**
- Create: `public/assets/js/ckeditor-init.js`
- Create: `app/Views/partials/_ckeditor.php`
- Modify: `app/Views/meetings/form.php`
- Modify: `app/Views/projects/detail.php`
- Modify: `app/Views/tasks/detail.php`
- Modify: `app/Views/tasks/daily_detail.php`
- Modify: `tests/unit/UiAssetContractTest.php` (tambah test)

**Interfaces:**
- Consumes: `partials/_ckeditor` (Task 4) menambahkan `class="ck-rich-editor"`.
- Produces: `assets/js/ckeditor-init.js` yang menginisialisasi semua
  `.ck-rich-editor` dan `#commentEditor` yang ada di halaman.

- [ ] **Step 1: Tambahkan test yang gagal**

```php
public function testCkeditorInitializationIsShared(): void
{
    $this->assertFileExists(FCPATH . 'assets/js/ckeditor-init.js');

    $offenders = [];
    foreach (['meetings/form', 'projects/detail', 'tasks/detail', 'tasks/daily_detail'] as $view) {
        $html = (string) file_get_contents(APPPATH . 'Views/' . $view . '.php');
        if (substr_count($html, 'ClassicEditor') > 0) {
            $offenders[] = $view;
        }
    }
    $this->assertSame([], $offenders, "Inisialisasi CKEditor masih inline di:\n" . implode("\n", $offenders));
}

public function testCkeditorPartialLoadsSharedInit(): void
{
    $html = view('partials/_ckeditor', ['name' => 'comment', 'value' => '<p>Halo</p>']);

    $this->assertStringContainsString('class="ck-rich-editor form-control', $html);
    $this->assertStringContainsString('name="comment"', $html);
    $this->assertStringContainsString('assets/js/ckeditor/ckeditor.js', $html);
    $this->assertStringContainsString('assets/js/ckeditor-init.js', $html);
}
```

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `php vendor/bin/phpunit tests/unit/UiAssetContractTest.php --filter testCkeditorInitializationIsShared`
Expected: FAIL.

- [ ] **Step 3: Buat `ckeditor-init.js` dan partial `_ckeditor.php`**

Pindahkan isi blok `<script>` yang identik di keempat view **apa adanya**:
`DOMContentLoaded` → `document.querySelectorAll('.ck-rich-editor, #commentEditor')`
→ guard `textarea.ckeditorInstance` → `ClassicEditor.create(textarea, { toolbar: [...] })`
→ set `textarea.ckeditorInstance` → bind `form` submit → `updateSourceElement()`.
Berhenti setelah itu: **jangan** muat `ckeditor.js` sendiri dari file ini.

`app/Views/partials/_ckeditor.php`:

```php
<?php
$value       = $value ?? '';
$rows        = $rows ?? 6;
$placeholder = $placeholder ?? null;
?>
<textarea name="<?= esc($name) ?>" rows="<?= (int) $rows ?>" class="ck-rich-editor form-control"<?= $placeholder ? ' placeholder="' . esc($placeholder) . '"' : '' ?>><?= esc($value) ?></textarea>
<script src="<?= base_url('assets/js/ckeditor/ckeditor.js') ?>"></script>
<script src="<?= base_url('assets/js/ckeditor-init.js') ?>"></script>
```

- [ ] **Step 4: Ganti keempat blok di view**

Di setiap view hapus `<script src=".../ckeditor/ckeditor.js">` + 33 baris inline,
ganti dengan:

```php
<script src="<?= base_url('assets/js/ckeditor/ckeditor.js') ?>"></script>
<script src="<?= base_url('assets/js/ckeditor-init.js') ?>"></script>
```

- [ ] **Step 5: Jalankan test dan `php -l`**

Run: `php vendor/bin/phpunit tests/unit/UiAssetContractTest.php --filter 'Ckeditor'`
Expected: PASS (2 tests).

Run: `php -l app\Views\tasks\daily_detail.php` dan tiga lainnya.
Expected: `No syntax errors detected`.

- [ ] **Step 6: Commit**

```bash
git add public/assets/js/ckeditor-init.js app/Views/partials/_ckeditor.php app/Views/meetings/form.php app/Views/projects/detail.php app/Views/tasks/detail.php app/Views/tasks/daily_detail.php tests/unit/UiAssetContractTest.php
git commit -m "refactor(ui): satu inisialisasi CKEditor untuk empat halaman"
```

---

## Task 10: Tutup gelombang

**Files:**
- Modify: `tests/unit/UiAssetContractTest.php` (test terakhir)
- No production change.

**Interfaces:**
- Consumes: semua task sebelumnya.
- Produces: bukti Gelombang 1 selesai.

- [ ] **Step 1: Tambahkan test kelas Soft UI terlarang di layout**

```php
public function testLayoutCarriesNoSoftUiClasses(): void
{
    $layout = $this->layout('main');
    foreach (['bg-gradient', 'text-gradient', 'shadow-primary', 'shadow-blur',
              'border-radius-xl', 'opacity-10', 'font-weight-bolder',
              'bg-gradient-dark', 'g-sidenav'] as $cls) {
        $this->assertStringNotContainsString($cls, $layout, "{$cls} masih ada di layout");
    }
}
```

- [ ] **Step 2: Jalankan seluruh test UI**

Run: `php vendor/bin/phpunit tests/unit/DesignTokenTest.php tests/unit/ViewPartialTest.php tests/unit/UiAssetContractTest.php`
Expected: OK, semua.

- [ ] **Step 3: `php -l` semua view yang disentuh gelombang ini**

Run:

```powershell
@('app\Views\layouts\main.php','app\Views\layouts\auth.php','app\Views\master\index.php','app\Views\planning\index.php','app\Views\meetings\form.php','app\Views\projects\detail.php','app\Views\tasks\detail.php','app\Views\tasks\daily_detail.php') | ForEach-Object { php -l $_ }
```

Expected: delapan kali `No syntax errors detected`.

- [ ] **Step 4: Cek manual Review Focus 1–5**

Buka di browser pada 1280px dan 768px: `/login`, `/dashboard`, `/projects`,
`/master`, `/leaves`, `/leaves/kuota`, `/cuti`.

Catat di pesan commit hasilnya:

- Dashboard, projects, master terbaca (belum cantik — itu Gelombang 2).
- `leaves/kuota`: ubah Kuota satu baris → Simpan → nilai tersimpan.
- Sidebar dibuka di 768px, dilebarkan ke 1440px → drawer menutup sendiri.
- Halaman tanpa data menampilkan pesan, bukan tabel kosong.
- Mode `prefers-reduced-motion` (DevTools → Rendering) → tidak ada transisi.
- `/cuti` di 390px: tampilannya sama seperti sebelum refactor.

- [ ] **Step 5: Cek sisa Soft UI di seluruh view**

Run:

```powershell
Get-ChildItem app\Views -Recurse -Filter *.php | Select-String -SimpleMatch 'bg-gradient','text-gradient','soft-ui'
```

Expected: **masih ada hasil** — itu wajar, view modul baru direstyle di
Gelombang 2/3. Yang harus nol hanya di `layouts/main.php` dan
`layouts/auth.php` (sudah diuji di Step 1).

- [ ] **Step 6: Commit penutup**

```bash
git add tests/unit/UiAssetContractTest.php
git commit -m "test(ui): kontrak gelombang 1 fondasi terkunci"
```

---

## Kriteria keluar Gelombang 1

- [ ] `DesignTokenTest`, `ViewPartialTest`, `UiAssetContractTest`: OK semua.
- [ ] `php -l` bersih untuk semua view yang disentuh.
- [ ] `layouts/main.php` dan `layouts/auth.php`: nol `soft-ui`, nol
      `bg-gradient`, nol `rel=" stylesheet"`, nol font eksternal, nol CDN.
- [ ] `public/assets/fa/`, `soft-ui-dashboard*`, `planningBoard*`, `select2*`,
      `open_sans*`, `nucleo-svg.css`, `perangkat calendar` lama: tidak ada.
- [ ] Tujuh jalur Review Focus diperiksa dan dicatat.
- [ ] PWA `/cuti` tidak berubah.
- [ ] Tidak ada halaman modul yang direstyle (itu Gelombang 2 — kalau ada yang
      ikut berubah, kemungkinan `app.css` menimpa kelas Bootstrap terlalu luas;
      periksa dan sempitkan selektornya).