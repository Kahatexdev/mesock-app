# PWA Cuti — Arah Visual "Kartu Absen"

> Perbaikan tampilan PWA karyawan. Admin Soft UI tidak disentuh.
> Tanggal: 1 Desember 2026

## Brief

PWA cuti untuk karyawan pabrik ME Socks. Dipakai satu tangan di HP, sering di
jaringan lambat. Tugas utama: lihat sisa cuti, ajukan, lacak status. Audiens
pekerja shift dan staf; perangkat Android kelas menengah.

## Arah

Bahasa visual dari kartu absen dan buku catatan kerja pabrik: tiket kuota
dengan tepi berlubang dan garis jahit, riwayat seperti buku absen dengan blok
tanggal dan cap status. Bukan template dashboard SaaS.

## Tokens

| Token | Nilai | Pakai |
| :--- | :--- | :--- |
| Ink | `#14213D` | teks utama, CTA, nav aktif |
| Canvas | `#EEF0F3` | latar halaman |
| Paper | `#FFFFFF` | kartu |
| Line | `#D8DDE4` | garis 1px, garis jahit |
| Muted | `#5B6675` | teks sekunder |
| Benang | `#D9A404` | aksen tunggal: kuota, penanda belum dibaca |
| Lunas | `#1F7A5A` | status disetujui |
| Tolak | `#B3392E` | status ditolak |
| Netral | `#5B6675` | status dibatalkan/menunggu |

Satu aksen saja (Benang). Tanpa gradient, tanpa bayangan kartu.

## Type

Satu keluarga: system sans (`system-ui`, `Segoe UI`, `Roboto`, `Helvetica
Neue`, Arial). Angka memakai `tabular-nums`. Skala 11/12/13/16/22/44. Heading
600–700, body 400, meta 12. Tanpa label huruf besar; tanpa eyebrow.

Font baru tidak ditambahkan: PWA harus tetap jalan offline dan tidak ada
build pipeline.

## Layout

- Shell maksimal 480px, padding 16px, nav bawah fixed dengan safe-area.
- Header: wordmark "ME Socks" + "Cuti" muted; aksi notifikasi dan nama user.
- Tiket kuota: paper, border 1px, radius 14, dua notch di tepi kiri/kanan
  pada garis jahit; angka sisa cuti 44px; meta terpakai/menunggu/kuota.
- Riwayat: baris grid `48px 1fr auto` — blok tanggal (hari besar, bulan
  kecil), judul + rentang, cap status.
- CTA: balok Ink penuh, tinggi 52px, teks putih, sentence case.
- Nav bawah: 4 tab; aktif = teks Ink + bar 18×3px di atas ikon.
- Timeline: garis jahit putus-putus vertikal, node bulat; node selesai Ink.

## Komponen

- Cap status: pil border 1px, titik 6px, teks 11px 600, warna teks Ink.
  Warna hanya penanda; label tetap ada.
- Kartu: paper, border 1px, radius 14, padding 16–18, tanpa shadow.
- Form: label 12px 600; kontrol 48px, radius 10, border Line; focus ring Ink.
- Alert: latar paper, border kiri 3px (info Benang, sukses Lunas, error Tolak),
  teks Ink (menimpa `text-white`).
- Empty state: kotak border putus-putus, ajakan bertindak.
- Notifikasi belum dibaca: penanda Benang di kiri judul.

## Layar

- Login: kartu paper di kanvas, wordmark, form 48px, bantuan HRD.
- Dashboard: identitas (nama, tim, NIK), tiket kuota, CTA, 3 riwayat terakhir.
- Riwayat: daftar buku absen.
- Detail: ringkasan + cap, baris ledger, timeline, batal.
- Form: jenis, rentang, lampiran, alasan, kirim.
- Profil: identitas, pasang aplikasi, tautan staff, keluar.
- Notifikasi: daftar, tandai dibaca, tandai semua.

## Gerak

Satu momen saat muat: tiket masuk halus (opacity + 4px) dan angka kuota
"dicap" (scale .96 → 1). 180–280ms; dimatikan pada
`prefers-reduced-motion: reduce`.

## Aksesibilitas

Target sentuh ≥44px; focus-visible outline 2px Ink; kontras teks AA; status
memakai teks; `aria-live` pada flash; `lang="id"`.

## Non-goals

- Tidak mengubah logika, route, atau data.
- Tidak menyentuh layout admin/Soft UI.
- Tidak menambah font/aset baru atau build step.
- Tidak menambah filter riwayat (belum ada datanya di view).

## Verifikasi

- `php -l` pada semua view yang diubah.
- Cek visual di 360px dan 430px: login, dashboard, form, riwayat, detail,
  profil, notifikasi; status, fokus keyboard, dan mode offline.
- Pastikan `prefers-reduced-motion` mematikan animasi.

## Keputusan builder

- Bulan ditampilkan singkat bahasa Indonesia lewat helper `leave_month_short()`.
- Warna status mengikuti kelas badge Bootstrap yang sudah dikeluarkan
  `leave_status_badge()`, ditimpa di scope `.pwa-app`.