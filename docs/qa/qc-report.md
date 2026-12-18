# QC Report - Katalog Kantor

- **Tanggal:** 18 Desember 2026
- **Branch:** `feat/api-full-consumption` (dibandingkan dengan `feat/api-single-endpoint`)
- **Lingkungan:** Windows, PHP 8.3, MySQL `katalog_kantor`, Chromium in-app
- **Hasil akhir:** `php artisan test` = **20 test / 95 assertion lulus**; `vendor/bin/pint --test` lulus; seluruh file JS lolos `node --check`.

> **Update QC round 2 (18 Des 2026):** angka di atas adalah hasil round 1. Kondisi terbaru: **28 test / 134 assertion**, lihat `qc-report-round2.md`.

## Cakupan pemeriksaan

- Test suite PHP dan format kode.
- Sintaks seluruh file `public/js/*.js`.
- Pencarian dead code, `innerHTML`, dan `TODO/FIXME`.
- Daftar route web dan API.
- Review manual controller web/API, service, request, model, migration, Blade, dan JavaScript.
- Uji browser: login (benar/salah), daftar, tambah, ubah tanpa ganti kode, hapus dengan modal (batal/konfirmasi), CRUD kategori, viewer read-only, 404, dan state error.
- Uji HTTP endpoint Equipment dan Category (lihat `api-endpoints.md`).

## Temuan yang sudah diperbaiki

| # | Temuan | Dampak | Perbaikan |
|---|---|---|---|
| 1 | Hapus kategori ikut menghapus permanen peralatan soft-deleted (cascade FK) | Tinggi - kehilangan data audit | `CategoryService` memakai `withTrashed()`; 409 dipertahankan |
| 2 | `POST /api/logout` via session 500 (`TransientToken::delete`) | Tinggi | Hanya hapus jika token `PersonalAccessToken`; regression test |
| 3 | Login dengan password salah menampilkan "Sesi berakhir" | Sedang | 401 hanya dianggap session-expired jika ada bearer token |
| 4 | Form login tanpa JS bisa mengirim password lewat query GET | Sedang | Form memakai `method="post"` + `<noscript>`; JS tetap `preventDefault` |
| 5 | `categories.name` divalidasi unik di aplikasi, tetapi tidak di database | Sedang | Migration unique index + pengecekan duplikat |
| 6 | Halaman detail menampilkan tombol Edit/Hapus sebelum data berhasil dimuat | Rendah | Tombol baru ditampilkan setelah `GET` sukses |
| 7 | Pesan 429 berbahasa Inggris | Rendah | Frontend memetakan 429 ke pesan Indonesia |
| 8 | Daftar kategori tidak membatalkan request lama | Rendah | `AbortController` |
| 9 | URL filter peralatan tidak berubah setelah filter | Rendah | `history.replaceState` menyimpan query |
| 10 | Error hapus kategori memakai `window.alert` | Rendah | Pesan dirender ke alert box halaman |
| 11 | Guest yang membuka 404/403 langsung dilempar ke login | Rendah | Error page ditandai `data-public-error` |
| 12 | Dead code: `EquipmentService::paginate`, `getSummaryStats`, `CategoryService::getAll` | Rendah | Dihapus |
| 13 | Input login tanpa `autocomplete` | Rendah | `username` dan `current-password` |

## Kekurangan yang masih terbuka

| # | Kekurangan | Tingkat | Catatan / saran |
|---|---|---|---|
| 1 | Tidak ada automated test untuk JavaScript/browser | Sedang | Saat ini verifikasi JS lewat uji manual browser. Pertimbangkan Playwright/Dusk jika ada waktu. |
| 2 | Token API tidak punya masa berlaku atau abilities | Sedang | `config/sanctum.php` expiration null. Set expiry atau revoke token untuk demo. |
| 3 | `GET /api/equipments` mengembalikan seluruh data tanpa pagination | Sedang | Cukup untuk data kecil; tambahkan pagination jika data besar. |
| 4 | Token di `sessionStorage` rentan jika terjadi XSS | Sedang | Kode menghindari `innerHTML`, tetapi belum ada CSP. Pertimbangkan header CSP saat deploy. |
| 5 | Shell halaman publik; guest sempat melihat kerangka sebelum redirect | Rendah | By design SPA-like. Bisa sembunyikan `main` sampai user termuat. |
| 6 | Verifikasi mobile masih simulasi media query | Rendah | Perlu spot-check device mode/HP asli. |
| 7 | Tidak ada cara purge data soft-deleted | Rendah | Kode lama tidak bisa dipakai ulang. Tambahkan force-delete hanya jika dibutuhkan. |
| 8 | Masih memakai jQuery untuk modal | Rendah | Bootstrap 5 tidak butuh jQuery; bisa dihapus saat refactor. |
| 9 | Raw API 429/404 tetap berbahasa Inggris | Rendah | Frontend sudah memetakan 429; konsumen API mentah akan melihat pesan default. |
| 10 | `users.role` berupa string bebas tanpa constraint | Rendah | Validasi/enum di database bisa ditambahkan. |
| 11 | Password akun demo lemah | Rendah | Hanya untuk demo; wajib diganti sebelum publik. |
| 12 | `PLAN.md`/`TASKS.md` awalnya ditulis untuk branch single-endpoint | Info | README dan AGENTS branch full-consumption sudah menjelaskan perbedaannya. |

## Bukti

```text
php artisan test           -> 20 passed, 95 assertions
vendor/bin/pint --test     -> passed
node --check public/js/*   -> OK
php artisan route:list     -> 9 route web shell + 12 route API
```

Catatan: tidak ada `TODO`, `FIXME`, atau pemakaian `innerHTML` di kode aplikasi.
