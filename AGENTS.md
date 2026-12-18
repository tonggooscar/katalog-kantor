# AGENTS.md - Katalog Kantor

> **Branch aktif:** `feat/api-full-consumption`
> **Fokus branch:** frontend mengonsumsi **seluruh 12 endpoint API** yang tersedia.

## Ringkasan proyek

Aplikasi Laravel 13 untuk mendata peralatan kantor dengan dua peran:

- **Admin** - tambah, lihat, ubah, hapus peralatan dan kategori.
- **Viewer** - hanya melihat.

Stack: PHP 8.3+, Laravel 13, Laravel Sanctum, MySQL/SQLite, Blade + Bootstrap lokal (tanpa npm/Vite). Asset ada di `public/vendor`.

## Arsitektur branch ini

Branch ini memakai pendekatan **API-first frontend**:

1. Route web hanya mengembalikan **shell HTML**. Tidak ada route web untuk menulis data.
2. Semua data dan aksi diambil JavaScript lewat JSON API.
3. Autentikasi API memakai **bearer token** yang disimpan di `sessionStorage` (`katalog_api_token`).
4. API bersifat **stateless** untuk branch ini: `statefulApi()` sengaja tidak dipakai, sehingga session web tidak menimpa bearer token.
5. Halaman web bersifat publik sebagai shell; data tetap dilindungi endpoint API (`auth:sanctum`).
6. UI menyembunyikan aksi tulis untuk viewer, tetapi pembatasan sebenarnya ada di middleware `admin` pada API.

## Pemetaan konsumsi endpoint

| Endpoint | Pemakai |
|---|---|
| `POST /api/login` | `public/js/auth.js` |
| `POST /api/logout` | `public/js/auth.js` |
| `GET /api/user` | `public/js/api.js` |
| `GET /api/categories` | `equipment-list.js` (filter), `equipment-form.js`, `category-list.js`, `category-form.js` (edit) |
| `POST /api/categories` | `category-form.js` |
| `PUT /api/categories/{id}` | `category-form.js` |
| `DELETE /api/categories/{id}` | `category-list.js` lewat modal konfirmasi |
| `GET /api/equipments` | `equipment-list.js` |
| `GET /api/equipments/{id}` | `equipment-show.js`, `equipment-form.js` (edit) |
| `POST /api/equipments` | `equipment-form.js` |
| `PUT /api/equipments/{id}` | `equipment-form.js` |
| `DELETE /api/equipments/{id}` | `equipment-list.js`, `equipment-show.js` lewat modal konfirmasi |

Tidak ada endpoint API yang tersisa tanpa konsumen di branch ini.

## Struktur file

```text
routes/web.php                  shell halaman saja (tanpa route tulis)
routes/api.php                  12 endpoint JSON
app/Http/Controllers/Web/       controller shell (tanpa query data)
app/Http/Controllers/Api/       controller JSON
public/js/api.js               client API: token, fetch, 401, error, user, flash
public/js/auth.js              login/logout dan render header
public/js/equipment-list.js    daftar + filter + hapus peralatan
public/js/equipment-form.js    tambah/ubah peralatan
public/js/equipment-show.js    detail + hapus peralatan
public/js/category-list.js     daftar + hapus kategori
public/js/category-form.js     tambah/ubah kategori
public/js/katalog.js           modal konfirmasi hapus
resources/views/               shell Blade
tests/Feature/                 feature test API + shell
```

## Menjalankan

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Windows PowerShell:

```powershell
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

`.env.example` memakai SQLite. Database dev bisa SQLite atau MySQL; jangan commit `.env`.

## Akun demo

| Peran | Email | Password |
|---|---|---|
| Admin | `admin@kantor.com` | `password` |
| Viewer | `viewer@kantor.com` | `password` |

## Aturan kerja (jangan dilanggar)

1. Semua request API dari frontend harus lewat `public/js/api.js`, bukan `fetch` mentah.
2. Jangan menambah route web untuk menulis data. CRUD hanya lewat API.
3. Jangan memakai session web untuk autentikasi API di branch ini; pakai bearer token.
4. Jangan menyimpan token di `localStorage` kecuali ada keputusan eksplisit; default `sessionStorage`.
5. Jangan melemahkan middleware `admin`. Menyembunyikan tombol bukan pengamanan.
6. Tangani status: `401` (hapus token, ke login), `403` (pesan akses), `404` (tidak ditemukan), `409` (kategori dipakai), `422` (error per field), `429` (rate limit), `5xx`/offline (state gagal + retry).
7. Gunakan `textContent`/`createElement` untuk data API; jangan `innerHTML`.
8. Semua pesan UI berbahasa Indonesia.
9. Halaman harus tetap punya state loading, kosong, dan gagal.
10. Jangan mengubah perilaku API tanpa memperbarui test.

## Konvensi kode

- Validasi di `FormRequest`, logika bisnis di `app/Services`, controller tipis.
- Pertahankan gaya Bootstrap + `public/css/katalog.css`.
- Format PHP dengan `vendor/bin/pint`.
- JavaScript ditulis sebagai IIFE, tanpa framework dan tanpa dependensi baru.
- Gunakan `KatalogApi.formatDate()` untuk tanggal.

## Pengujian

```bash
php artisan test
vendor/bin/pint --test
```

Baseline branch ini: **31 test lulus**.

Cakupan:

- API tetap diuji penuh (CRUD, 401, 403, 409, 422, duplikat, update kode sama, login API).
- Halaman web diuji sebagai shell: 200, berisi container data, dan **tidak** merender data server-side.

Uji manual branch ini:

1. Login admin lewat halaman login.
2. Pastikan Network tab berisi `/api/login`, `/api/user`, `/api/categories`, `/api/equipments`.
3. Tambah, ubah tanpa ganti kode, dan hapus peralatan.
4. Tambah, ubah, dan hapus kategori.
5. Login viewer: tidak ada tombol tulis; buka `/equipments/create` langsung -> pesan akses ditolak.
6. Logout -> kembali ke login dan token terhapus.

## Tool QA global di mesin ini

Tool berikut terpasang **global di komputer** (bukan dependensi proyek). Jangan menambahkannya ke `composer.json` atau membuat `package.json` proyek hanya untuk itu.

- **Playwright 1.66.1** (`playwright.cmd`) + Chromium Playwright.
- **Chrome DevTools MCP 1.17.0** (`chrome-devtools-mcp.cmd`), memakai Chrome stable di `C:\Program Files\Google\Chrome\Application\chrome.exe`.
- **PowerShell 5.1**: execution policy `CurrentUser` = `RemoteSigned` (18 Des 2026). Shim `.ps1` global npm (`npm`, `npx`, `playwright`, `chrome-devtools-mcp`) sudah bisa dipanggil langsung. Varian `.cmd` tetap tersedia sebagai fallback; jika muncul `SecurityError`, cek `Get-ExecutionPolicy -List` lalu pakai `powershell -ExecutionPolicy Bypass` untuk sekali jalan.
- **Memakai Playwright dari Node:** `$env:NODE_PATH = (npm.cmd root -g)` lalu jalankan skrip `.cjs` dengan `require('playwright')`. ESM tidak menghormati `NODE_PATH`.
- **Rekam demo:** jalankan server `127.0.0.1:8000`, lalu `$env:NODE_PATH = (npm.cmd root -g); node docs/qa/record-demo.cjs`. Hasil WebM ada di `docs/qa/video/`; hentikan server setelah selesai dan bersihkan data `DEMO-*`.
- **Browser smoke test:** dengan server hidup, `$env:NODE_PATH = (npm root -g); node docs/qa/browser-smoke.cjs` (exit 0 = lulus). Untuk uji responsif: buka `docs/qa/screenshots/round2/responsive/` atau jalankan ulang skrip viewport di `docs/qa/video-recording.md`.
- **UI checklist:** dengan server hidup, `$env:NODE_PATH = (npm root -g); node docs/qa/ui-checklist.cjs` - menguji state loading/empty/error, form mobile 422, indikator fokus, target sentuh, dan console Chromium/Edge/Firefox. Screenshot ke `docs/qa/screenshots/round2/ui/`.
- **Mobile emulation:** dengan server hidup, `$env:NODE_PATH = (npm root -g); node docs/qa/mobile-check.cjs` - emulasi iPhone 13, Pixel 5, Galaxy S9+, iPad Mini (viewport/touch/DPR/UA). Screenshot ke `docs/qa/screenshots/round2/mobile/`.
- Panduan lengkap, konfigurasi MCP, dan batasan: `docs/qa/video-recording.md`.

## Larangan

- Jangan commit `.env`, token, atau kredensial.
- Jangan menambah dependensi baru tanpa persetujuan.
- Jangan mengembalikan arsitektur branch ini ke form web/session; itu scope branch `feat/api-single-endpoint`.

## File penting

```text
AGENTS.md
routes/web.php
routes/api.php
public/js/api.js
public/js/auth.js
public/js/equipment-list.js
public/js/equipment-form.js
public/js/equipment-show.js
public/js/category-list.js
public/js/category-form.js
resources/views/layouts/app.blade.php
tests/Feature/EquipmentApiTest.php
tests/Feature/EquipmentWebTest.php
tests/Feature/CategoryTest.php
```
