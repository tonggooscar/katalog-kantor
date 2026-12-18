# AGENTS.md - Katalog Kantor

> **Branch aktif:** `feat/api-single-endpoint`
> **Fokus branch:** UI hanya mengonsumsi **satu** endpoint API, yaitu `GET /api/equipments`.

## Ringkasan proyek

Aplikasi Laravel 13 untuk mendata peralatan kantor dengan dua peran:

- **Admin** - tambah, lihat, ubah, hapus peralatan dan kategori.
- **Viewer** - hanya melihat.

Stack: PHP 8.3+, Laravel 13, Laravel Sanctum, MySQL/SQLite, Blade + Bootstrap lokal (tanpa npm/Vite). Asset ada di `public/vendor`.

## Aturan branch ini (jangan dilanggar)

1. Satu-satunya request API dari frontend adalah `GET /api/equipments` di `public/js/equipment-list.js`.
2. CRUD tetap memakai session web + form Blade + redirect, bukan fetch.
3. Jangan memindahkan form/aksi ke API di branch ini. Implementasi konsumsi penuh ada di branch terpisah `feat/api-full-consumption`.
4. Pembatasan akses tulis tetap di backend: middleware `admin` di grup route web dan API. Jangan hanya menyembunyikan tombol.
5. Endpoint API lain tetap boleh ada dan dites; aturannya hanya soal apa yang **dikonsumsi UI**.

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

## Arsitektur

- `routes/web.php` - halaman dan CRUD web (session auth).
- `routes/api.php` - JSON API (`auth:sanctum`, tulis data lewat middleware `admin`).
- `app/Http/Controllers/Web/` - controller Blade.
- `app/Http/Controllers/Api/` - controller JSON.
- `app/Http/Requests/` - validasi store/update.
- `app/Services/` - logika bisnis (`AuthService`, `CategoryService`, `EquipmentService`).
- `resources/views/` - halaman Blade.
- `public/js/equipment-list.js` - satu-satunya konsumen API di UI.
- `public/js/katalog.js` - modal konfirmasi hapus dan alert.

## Endpoint API yang tersedia

Semua ada dan berfungsi, tetapi hanya yang bertanda **(dikonsumsi UI)** dipakai frontend:

- Auth: `POST /api/login`, `POST /api/logout`, `GET /api/user`
- Kategori: `GET /api/categories`, `POST /api/categories`, `PUT /api/categories/{id}`, `DELETE /api/categories/{id}`
- Peralatan: `GET /api/equipments` **(dikonsumsi UI)**, `GET /api/equipments/{id}`, `POST /api/equipments`, `PUT /api/equipments/{id}`, `DELETE /api/equipments/{id}`

Halaman daftar peralatan mengambil data dari `GET /api/equipments`; halaman lain memakai data server-side.

## Konvensi kode

- Validasi selalu di `FormRequest`, bukan di controller.
- Logika bisnis di `app/Services`, controller tetap tipis.
- Gunakan `textContent`/`document.createElement` untuk data dari API; jangan `innerHTML`.
- Pertahankan gaya CSS/Blade yang sudah ada (Bootstrap + `public/css/katalog.css`).
- Pesan UI berbahasa Indonesia.
- Jangan mengubah perilaku API tanpa memperbarui test.
- Format dengan Pint: `vendor/bin/pint`.

## Pengujian

```bash
php artisan test
vendor/bin/pint --test
```

Baseline branch ini: **23 test / 126 assertion lulus**.

Skenario wajib yang harus tetap lulus:

- Viewer tidak bisa mengubah data lewat backend.
- Kode peralatan duplikat ditolak.
- Update peralatan tanpa mengganti kode berhasil.

Uji manual halaman daftar: login, buka Network tab, pastikan ada request `GET /api/equipments` dan tabel terisi.

## Larangan

- Jangan commit `.env`, token, atau kredensial.
- Jangan melemahkan middleware `admin` atau membuat tombol tersembunyi sebagai satu-satunya proteksi.
- Jangan menambah dependensi baru tanpa persetujuan.
- Jangan mengerjakan ulang arsitektur branch ini menjadi full-API; itu scope branch lain.

## File penting

```text
routes/web.php
routes/api.php
app/Http/Controllers/Web/EquipmentController.php
app/Http/Controllers/Api/EquipmentController.php
app/Http/Middleware/EnsureUserIsAdmin.php
resources/views/equipments/index.blade.php
public/js/equipment-list.js
tests/Feature/EquipmentWebTest.php
tests/Feature/EquipmentApiTest.php
TASKS.md
PLAN.md
```
