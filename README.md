# Katalog Kantor

Aplikasi sederhana untuk mendata peralatan kantor. Ada dua cara pakai: lewat halaman web (Blade + Bootstrap) dan lewat API JSON (Laravel Sanctum). Masing-masing punya dua peran, **admin** yang bisa menambah/mengubah/menghapus data, dan **viewer** yang hanya bisa melihat.

> **Branch `feat/api-single-endpoint`:** halaman web memakai Blade + session, dengan route tulis yang dilindungi middleware `admin`. Varian API-first (seluruh frontend mengonsumsi API) ada di branch `feat/api-full-consumption`.

Stack yang dipakai: Laravel 13, PHP 8.3+, SQLite/MySQL, Bootstrap (file-nya sudah ada di `public/vendor`, jadi tidak perlu npm).

## Mulai cepat

```bash
composer install
cp .env.example .env        # Windows: Copy-Item .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Buka `http://localhost:8000`, lalu login dengan `admin@kantor.com` / `password`. Sesuaikan database di `.env` dulu bila tidak memakai SQLite (lihat [Menyiapkan database](#menyiapkan-database)).

## Isi aplikasi

- Login web dengan session, login API dengan bearer token.
- CRUD kategori dan peralatan. Peralatan memakai soft delete, jadi data yang dihapus masih tersimpan di database.
- Kode peralatan unik secara global, termasuk terhadap data yang sudah di-soft-delete. Unique index di database ikut menjaga keunikan ini.
- Kategori yang masih dipakai peralatan tidak bisa dihapus.
- Halaman daftar peralatan mengambil data lewat request HTTP (`fetch`) ke endpoint `GET /api/equipments`, lengkap dengan state loading, kosong, gagal, dan tombol coba lagi.
- Pencarian peralatan berdasarkan kode/nama, plus filter kategori dan status (`aktif` / `nonaktif`).
- Ringkasan jumlah peralatan dan kategori di halaman daftar peralatan.
- Halaman error 403 dan 404 dengan tampilan yang sama seperti halaman lain.
- Pesan validasi berbahasa Indonesia (`lang/id`).
- Login dibatasi 5 percobaan per menit (web dan API).
- Token API dicabut saat logout.
- Koleksi Postman tersedia di `docs/api/katalog.postman_collection.json`.
- 23 test / 126 assertion untuk alur web dan API.

## Keputusan desain

- **Kode peralatan unik global.** Kode yang pernah dipakai, termasuk oleh data yang sudah di-soft-delete, tidak bisa dipakai ulang. Unique index database dan validasi FormRequest sama-sama menjaga ini. Saat mengubah data, aturan `ignore` membuat kode milik peralatan itu sendiri tidak dianggap duplikat.
- **Halaman daftar API-driven.** Blade hanya mengirim kerangka halaman dan URL API; JavaScript (`public/js/equipment-list.js`) mengambil data dari `GET /api/equipments`. Session web dipakai lewat Sanctum (`statefulApi()`), sementara konsumen eksternal tetap bisa memakai bearer token.
- **Pembatasan akses di backend.** Viewer tidak hanya kehilangan tombol: route tulis dilindungi middleware `admin` di web dan API.
- **Soft delete dipertahankan** untuk jejak audit, tetapi tidak lagi membuka celah pemakaian ulang kode.

## Yang perlu disiapkan

- PHP 8.3 atau lebih baru, dengan ekstensi `mbstring`, `openssl`, `pdo`, `tokenizer`, `xml`, `ctype`, `json`, dan `fileinfo`.
- Composer 2.
- Salah satu database: SQLite (paling gampang, tidak perlu server) atau MySQL 8.
- Tidak perlu Node.js/npm karena CSS dan JS sudah disimpan langsung di `public/`.

Cek dulu versi PHP dan Composer:

```bash
php -v
composer -V
```

## Instalasi

Jalankan dari folder project.

1. Install dependensi:

   ```bash
   composer install
   ```

2. Buat file `.env` dari contoh yang disediakan:

   ```bash
   # Linux/macOS/Git Bash
   cp .env.example .env

   # Windows CMD
   copy .env.example .env

   # Windows PowerShell
   Copy-Item .env.example .env
   ```

   Kalau di folder project sudah ada `.env` (misalnya dari hasil clone yang ikut ter-commit), tetap sesuaikan isinya dengan database yang mau dipakai. Jangan pakai kredensial contoh di server production.

3. Generate application key:

   ```bash
   php artisan key:generate
   ```

4. Siapkan database (pilih salah satu opsi di bawah), lalu jalankan migrasi dan seeder:

   ```bash
   php artisan migrate --seed
   ```

## Menyiapkan database

### Opsi 1 - SQLite (disarankan untuk coba-coba)

`.env.example` sudah disetel ke SQLite, jadi tinggal buat file databasenya:

```bash
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
```

Kalau lebih suka lewat terminal:

```powershell
# PowerShell
New-Item -ItemType File -Force database\database.sqlite
```

```bash
# Linux/macOS
touch database/database.sqlite
```

Pastikan bagian ini ada di `.env`:

```env
DB_CONNECTION=sqlite
# DB_DATABASE=... boleh dikosongkan, Laravel otomatis memakai database/database.sqlite
```

Lalu migrasi:

```bash
php artisan migrate --seed
```

### Opsi 2 - MySQL

Buat database dan user-nya dulu, contoh lewat MySQL client:

```sql
CREATE DATABASE katalog_kantor CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'katalog'@'localhost' IDENTIFIED BY 'password';
GRANT ALL PRIVILEGES ON katalog_kantor.* TO 'katalog'@'localhost';
FLUSH PRIVILEGES;
```

Ubah `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=katalog_kantor
DB_USERNAME=katalog
DB_PASSWORD=password
```

Kalau sebelumnya sempat menjalankan aplikasi dengan konfigurasi lain, bersihkan cache config dulu:

```bash
php artisan config:clear
```

Baru jalankan migrasi dan seeder:

```bash
php artisan migrate --seed
```

Untuk mengulang dari nol (semua tabel dihapus dan diisi ulang):

```bash
php artisan migrate:fresh --seed
```

Perintah terakhir menghapus seluruh data di database yang sedang dipakai. Hati-hati kalau dijalankan di database yang sudah berisi data penting.

## Akun uji

Seeder membuat dua akun berikut:

| Peran  | Email               | Password   |
|--------|---------------------|------------|
| Admin  | `admin@kantor.com`  | `password` |
| Viewer | `viewer@kantor.com` | `password` |

Seeder juga mengisi empat kategori awal: Elektronik & Komputer, Furnitur Kantor, Alat Tulis Kantor (ATK), dan Jaringan & Komunikasi. Data peralatan belum diisi, jadi admin bisa langsung menambah beberapa lewat menu Peralatan.

Kalau akun ini dipakai di luar lingkungan lokal, ganti password-nya.

## Menjalankan aplikasi

```bash
php artisan serve
```

Buka `http://localhost:8000`. Belum login akan diarahkan ke halaman login. Setelah masuk:

- Admin bisa menambah, mengubah, dan menghapus kategori/peralatan.
- Viewer hanya bisa membuka daftar dan detail. Tombol tambah/edit tidak muncul, dan kalau memaksa akses lewat URL akan mendapat 403.

Kalau ingin diakses dari perangkat lain di jaringan yang sama:

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Halaman daftar mengambil datanya dari `GET /api/equipments`. Setelah login, buka DevTools > Network untuk memastikan request tersebut muncul, dan coba matikan server untuk melihat state gagal + tombol coba lagi.

## Bukti tampilan

Screenshot desktop dan ponsel disimpan di `docs/qa/screenshots/` (diisi dari hasil uji T17):

| Tampilan | File |
|---|---|
| Daftar peralatan - desktop, admin | `docs/qa/screenshots/desktop-admin.png` |
| Daftar peralatan - desktop, viewer | `docs/qa/screenshots/desktop-viewer.png` |
| Daftar peralatan - ponsel (simulasi media query) | `docs/qa/screenshots/mobile-preview.png` |
| State data kosong / filter tanpa hasil | `docs/qa/screenshots/empty-state.png` |
| State gagal memuat data | `docs/qa/screenshots/error-state.png` |
| Halaman 403 untuk viewer | `docs/qa/screenshots/forbidden-403.png` |

Catatan: tampilan ponsel diverifikasi dengan menerapkan aturan media query mobile dan membatasi lebar konten; emulasi device mode yang sebenarnya masih perlu dicek manusia (`docs/qa/responsive.md`).

## Video demo

- `docs/qa/video/demo-955559.webm` - demo desktop (29 detik).
- `docs/qa/video/demo-mobile-955559.webm` - tampilan ponsel 390px.

Video merekam alur branch `feat/api-single-endpoint`: login session, CRUD admin lewat form web, konfirmasi hapus, viewer read-only, dan viewer yang mencoba mengedit data yang ada mendapat **403 dari backend**. Tidak ada narasi suara.

## Dokumen tambahan

- `docs/api/katalog.postman_collection.json` - koleksi Postman (login, 401, CRUD, duplikat, viewer 403).
- `docs/qa/api-endpoints.md` - audit endpoint Equipment dan Category.
- `docs/qa/manual-crud.md` - hasil uji CRUD manual.
- `docs/qa/responsive.md` - catatan uji responsif.
- `docs/qa/` - skrip uji HTTP, output mentah, dan screenshot.
- `docs/demo-script.md` - skrip dan storyboard video demo.
- `docs/deploy.md` - checklist deploy dan akun demo.
- `TASKS.md` - status pekerjaan dan pembagian tugas AI/manusia.
- `PLAN.md` - rencana lengkap, analisis gap, dan status akhir.
- `AI_USAGE.md` - catatan penggunaan AI dan verifikasinya.

## Mencoba API

Semua endpoint API ada di prefix `/api` dan mengembalikan JSON. Endpoint baca/tulis data wajib memakai bearer token, kecuali `POST /api/login`.

Alur paling cepat: login, simpan token, lalu pakai token itu di header `Authorization`.

### Login dan ambil token

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email":"admin@kantor.com","password":"password"}'
```

Contoh respons:

```json
{
  "message": "Login berhasil",
  "access_token": "1|xxxxxxxxxxxxxxxxxxxxxxxx",
  "token_type": "Bearer",
  "user": {
    "id": 1,
    "name": "Admin Kantor",
    "email": "admin@kantor.com",
    "role": "admin"
  }
}
```

Di PowerShell, `curl` adalah alias untuk `Invoke-WebRequest`, jadi pakai `curl.exe` kalau ingin contoh curl di atas, atau pakai cara native ini:

```powershell
$login = Invoke-RestMethod -Method Post `
  -Uri http://localhost:8000/api/login `
  -ContentType 'application/json' `
  -Body '{"email":"admin@kantor.com","password":"password"}'

$token = $login.access_token
```

### Endpoint yang tersedia

| Method | Endpoint                  | Akses          | Keterangan                                    |
|--------|---------------------------|----------------|-----------------------------------------------|
| POST   | `/api/login`              | Publik         | Mendapatkan token                             |
| POST   | `/api/logout`             | Admin, Viewer  | Menghapus token yang sedang dipakai           |
| GET    | `/api/user`               | Admin, Viewer  | Data user pemilik token                       |
| GET    | `/api/categories`         | Admin, Viewer  | Daftar kategori + jumlah peralatan            |
| POST   | `/api/categories`         | Admin          | Tambah kategori                               |
| PUT    | `/api/categories/{id}`    | Admin          | Ubah kategori                                 |
| DELETE | `/api/categories/{id}`    | Admin          | Hapus kategori (409 kalau masih dipakai)      |
| GET    | `/api/equipments`         | Admin, Viewer  | Daftar peralatan, bisa difilter               |
| GET    | `/api/equipments/{id}`    | Admin, Viewer  | Detail peralatan                              |
| POST   | `/api/equipments`         | Admin          | Tambah peralatan                              |
| PUT    | `/api/equipments/{id}`    | Admin          | Ubah peralatan                                |
| DELETE | `/api/equipments/{id}`    | Admin          | Soft delete peralatan                         |

Filter daftar peralatan memakai query string:

```bash
curl "http://localhost:8000/api/equipments?search=laptop&category_id=1&status=aktif" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"
```

Parameter yang didukung: `search` (kode atau nama), `category_id`, dan `status` (`aktif`/`nonaktif`). Ketiganya opsional.

### Contoh CRUD

Tambah peralatan (khusus admin):

```bash
curl -X POST http://localhost:8000/api/equipments \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"category_id":1,"code":"EQ-001","name":"Laptop Lenovo ThinkPad","status":"aktif"}'
```

Ubah peralatan:

```bash
curl -X PUT http://localhost:8000/api/equipments/1 \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"status":"nonaktif"}'
```

Hapus peralatan:

```bash
curl -X DELETE http://localhost:8000/api/equipments/1 \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"
```

Tambah kategori:

```bash
curl -X POST http://localhost:8000/api/categories \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"name":"Peralatan Dapur"}'
```

Logout (token yang dipakai langsung dicabut):

```bash
curl -X POST http://localhost:8000/api/logout \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"
```

Beberapa status yang mungkin muncul:

- `401` - belum login atau token salah/kadaluarsa.
- `403` - user viewer mencoba endpoint yang khusus admin.
- `409` - kategori masih dipakai peralatan sehingga tidak bisa dihapus.
- `422` - validasi gagal, misalnya kode peralatan duplikat atau `category_id` tidak ada.
- `429` - terlalu banyak percobaan login (dibatasi 5 per menit per IP).

Kalau memakai viewer, token dari `viewer@kantor.com` bisa dipakai untuk GET, tetapi POST/PUT/DELETE akan dibalas 403.

## Menjalankan tes otomatis

```bash
php artisan test
```

Atau lewat script Composer (menjalankan `config:clear` dulu):

```bash
composer test
```

Saat README ini ditulis, seluruh **23 test / 126 assertion** berjalan. Test memakai SQLite in-memory sesuai `phpunit.xml`, jadi database development tidak ikut berubah dan tidak perlu menyiapkan database khusus untuk testing.

Menjalankan file atau test tertentu:

```bash
php artisan test tests/Feature/EquipmentApiTest.php
php artisan test tests/Feature/EquipmentWebTest.php
php artisan test --filter=test_viewer_cannot_manage_categories
```

Daftar test-nya ada di `tests/Feature`:

- `EquipmentApiTest` - autentikasi token, CRUD API, kode duplikat (termasuk data terhapus), field wajib, struktur respons, logout session, dan pembatasan viewer.
- `CategoryTest` - CRUD kategori lewat web/API, validasi nama unik, kategori yang masih dipakai, dan kategori yang hanya dipakai data soft-deleted.
- `EquipmentWebTest` - redirect tamu, login/logout web, CRUD admin + filter, soft delete, duplikat via form, dan akses viewer (403).

### Uji browser manual (opsional)

Jika Node.js + Playwright tersedia global di mesin Anda, browser bisa diotomasi tanpa menambah dependensi proyek:

```powershell
playwright.cmd codegen http://localhost:8000
```

Chrome DevTools MCP juga bisa dipakai untuk inspeksi console/network. Keduanya opsional dan tidak diperlukan untuk menjalankan aplikasi.

Tiga skenario wajib dari take-home test dipetakan eksplisit:

| Skenario | Test |
|---|---|
| Viewer tidak bisa mengubah data lewat backend | `EquipmentApiTest::test_viewer_cannot_create_update_or_delete_equipment`, `EquipmentWebTest::test_viewer_can_read_catalog_and_categories_but_gets_403_on_write_routes` |
| Penambahan dengan kode duplikat ditolak | `EquipmentApiTest::test_duplicate_code_is_rejected`, `EquipmentWebTest::test_duplicate_code_is_rejected_via_web_form` |
| Perubahan data tanpa mengganti kode berhasil | `EquipmentApiTest::test_admin_can_create_and_update_equipment_with_same_code`, `EquipmentWebTest::test_admin_can_crud_and_filter_equipments_via_web` |

## Traceability requirement

| Requirement | Implementasi | Bukti |
|---|---|---|
| Login dua peran | `routes/web.php`, `Api/AuthController`, `DatabaseSeeder` | `EquipmentWebTest` login/logout, `EquipmentApiTest` token |
| Admin CRUD peralatan | `Web/EquipmentController`, `Api/EquipmentController`, `equipments/*` | Test CRUD web dan API |
| Viewer read-only, dibatasi backend | `EnsureUserIsAdmin`, grup route `admin` | Test 403 create/update/delete |
| Field kode, nama, kategori, status | `create_equipment_table`, `Equipment`, `_form.blade.php` | Migration + form |
| Kode wajib dan unik | `Store/UpdateEquipmentRequest`, unique index | Test duplikat dan field wajib |
| Kategori via seeder | `DatabaseSeeder` | `php artisan migrate --seed` |
| Endpoint API JSON terautentikasi | `routes/api.php`, `Api/EquipmentController@index` | Test 200 dan 401 |
| Halaman daftar memakai API | `equipments/index.blade.php`, `public/js/equipment-list.js` | Network tab `GET /api/equipments` |
| State loading/empty/error | Blade + `equipment-list.js` | Uji manual/browser |
| Konfirmasi hapus | `layouts/app.blade.php`, `public/js/katalog.js` | Modal `#confirmDialog` |

## Struktur folder yang penting

```text
app/
  Http/Controllers/Web/   controller untuk halaman Blade
  Http/Controllers/Api/   controller untuk JSON API
  Http/Requests/          aturan validasi (store/update)
  Http/Middleware/        EnsureUserIsAdmin (alias middleware "admin")
  Models/                 User, Category, Equipment
  Services/               logika bisnis (auth, kategori, peralatan)
resources/views/          halaman Blade (auth, equipments, categories, errors)
routes/web.php            route halaman web
routes/api.php            route API
database/migrations/      skema tabel
database/seeders/         akun uji dan kategori awal
lang/id/                  pesan validasi dan autentikasi bahasa Indonesia
public/js/                katalog.js (modal konfirmasi), equipment-list.js (fetch daftar)
public/vendor/            Bootstrap, Bootstrap Icons, jQuery (lokal, tanpa CDN)
docs/api/                 koleksi Postman
docs/qa/                  bukti uji manual dan responsif
tests/Feature/            feature test
.github/workflows/        CI (test + cek format)
```

## Kalau ada masalah

- **Login web gagal dengan 419** - session/CSRF bermasalah. Coba `php artisan config:clear`, hapus cookie lama, lalu ulangi login.
- **Login dibalas 429** - batas 5 percobaan per menit. Tunggu satu menit lalu coba lagi.
- **Halaman malah kembali ke login** - session hilang atau kedaluwarsa. Login ulang; cookie session harus diaktifkan.
- **SQLite: "Database file does not exist"** - file `database/database.sqlite` belum dibuat. Ulangi langkah pembuatan file di atas.
- **API selalu 401** - cek header `Authorization: Bearer <token>`. Token baru didapat dari `POST /api/login`; token lama tetap berlaku sampai di-logout, jadi jangan heran kalau tabel `personal_access_tokens` berisi beberapa baris.
- **API 401 setelah logout** - token memang sudah dicabut. Login lagi untuk mendapat token baru.
- **Perubahan `.env` tidak terasa** - jalankan `php artisan config:clear` dan hentikan lalu jalankan ulang `php artisan serve`.
- **Data uji ingin direset** - `php artisan migrate:fresh --seed`.

Folder `k8s/` dan `Dockerfile` disiapkan untuk kebutuhan deployment, bukan bagian dari alur development harian di atas.
