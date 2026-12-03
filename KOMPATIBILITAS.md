# Dukungan Browser (Kompatibilitas)

Dokumen ini mencatat versi browser minimum yang didukung sistem D-SPORT LIB
serta fitur-fitur yang sengaja diberi fallback. Diperbarui setiap ada
perubahan yang memengaruhi kompatibilitas.

## Target versi minimum

| Browser        | Versi minimum | Kira-kira tahun |
|----------------|---------------|-----------------|
| Chrome / Edge  | 49            | 2016            |
| Firefox        | 52            | 2017            |
| Safari / iOS   | 10.1          | 2017            |
| Android WebView| 49 (Chrome)   | 2016            |

IE (Internet Explorer) dan WebView Android < 4.4 **tidak didukung** karena
memakai CSS Variable, CSS Grid, dan Font Awesome 6 yang memang tidak ada
di browser tersebut.

## Yang sudah diberi fallback

| Fitur | Risiko di browser lama | Perbaikan |
|-------|------------------------|-----------|
| Optional chaining `?.` di JavaScript | **Error fatal → semua interaksi mati** (Chrome < 80, Safari < 13.1) | Ditulis ulang ke pola `if (x) { ... }` / `(x && x.value) \|\| ''` — kini aman sejak Chrome 49 |
| Properti `inset:` (CSS) | Overlay/modal kehilangan posisi (Chrome < 87, Safari < 14.1) | Ditambahkan `top/right/bottom/left` sebagai fallback sebelum `inset:` |
| `aspect-ratio:` pada bingkai video | Area video tumbang (Chrome < 88, Safari < 15) | Fallback `padding-top: 56.25%` + `@supports` untuk browser modern |
| `backdrop-filter:` (efek blur) | Blur tidak muncul (Safari) | Ditambahkan prefix `-webkit-backdrop-filter` |
| `width: min(440px, 100%)` pada modal | Modal tanpa lebar | Fallback `width: 100%; max-width: 440px;` sebelum `min()` |

## Degradasi anggun (tanpa error, hanya efek visual berkurang)

Fitur berikut TIDAK crash di browser lama; tampilan hanya menyesuaikan:

- **`gap` pada flexbox** — spacing antar elemen hilang (Safari < 14.1,
  Chrome < 84). Elemen menempel tapi tetap berfungsi.
- **CSS Grid `minmax()` / `repeat()`** — grid yang tidak dikenal diabaikan,
  konten jatuh ke satu kolom (Chrome < 57).
- **`clamp()`** untuk ukuran font — font jatuh ke nilai bawaan.
- **`position: sticky`** — di Safari lama topbar ikut tergulung.
- **`scrollIntoView({behavior:'smooth'})`** — lompat langsung, tidak halus.
- **`env(safe-area-inset-*)`** — hanya berpengaruh di iPhone dengan notch.

## Catatan caching aset

CSS/JS/gambar dicache browser selama **1 hari** (`max-age=86400`). Saat
aplikasi siap rilis, cache bisa dinaikkan ke 7 hari asalkan setiap perubahan
aset diikuti versi URL, contoh:

```html
<link rel="stylesheet" href="style/style.css?v=2">
<script src="js/dashboard.js?v=2"></script>
```

Tanpa itu, pengunjung bisa melihat versi lama sampai cache kedaluwarsa.