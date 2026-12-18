# Audit Endpoint - EquipmentController & CategoryController

- **Tanggal:** 18 Desember 2026
- **Lingkungan:** Windows, PHP 8.3, MySQL `katalog_kantor`, server `http://127.0.0.1:8000`
- **Skrip:** `docs/qa/api-endpoints.ps1`
- **Output mentah:** `docs/qa/api-endpoints-raw.txt`
- **Hasil akhir:** **43 pemeriksaan, semuanya lulus**; 2 bug ditemukan dan diperbaiki.
- **Catatan branch:** bagian web pada skrip mengasumsikan `feat/api-single-endpoint`. Di `feat/api-full-consumption`, halaman form adalah shell publik (200) dan pembatasan viewer terjadi saat submit API.

## Cara menjalankan

```powershell
php artisan serve --host=127.0.0.1 --port=8000
powershell -NoProfile -ExecutionPolicy Bypass -File .\docs\qa\api-endpoints.ps1
```

Catatan: login dibatasi 5 percobaan per menit. Jika skrip dijalankan berulang dalam satu menit, login bisa mendapat 429 - itu rate limit, bukan kerusakan endpoint.

## Endpoint API yang tersedia

### `Api\EquipmentController`

| Method | Endpoint | Akses | Status diuji |
|---|---|---|---|
| GET | `/api/equipments` | Admin, Viewer | 200; guest 401 |
| POST | `/api/equipments` | Admin | 201; viewer 403; duplikat/field kosong 422 |
| GET | `/api/equipments/{equipment}` | Admin, Viewer | 200; tidak ada 404 |
| PUT | `/api/equipments/{equipment}` | Admin | 200 (kode sama); viewer 403 |
| DELETE | `/api/equipments/{equipment}` | Admin | 200; viewer 403; ulang 404 |

### `Api\CategoryController`

| Method | Endpoint | Akses | Status diuji |
|---|---|---|---|
| GET | `/api/categories` | Admin, Viewer | 200; guest 401 |
| POST | `/api/categories` | Admin | 201; viewer 403; nama duplikat 422 |
| PUT | `/api/categories/{category}` | Admin | 200; nama duplikat 422 |
| DELETE | `/api/categories/{category}` | Admin | 200 (kosong); 409 (masih dipakai); viewer 403 |

Tidak ada endpoint `GET /api/categories/{id}` (show). Ini bukan bug karena daftar kategori sudah lengkap di index, tetapi perlu diketahui jika konsumen API mengharapkan detail per kategori.

## Endpoint web yang memakai controller terkait

### `Web\EquipmentController` (branch single-endpoint - historis)

> Tabel web di bawah menggambarkan branch lama. Di `feat/api-full-consumption` tidak ada route tulis web; halaman form adalah shell publik dan pembatasan viewer terjadi di API.

| Method | Endpoint | Akses | Status diuji |
|---|---|---|---|
| GET | `/equipments` | Admin, Viewer | 200; guest 302 ke login |
| GET | `/equipments/create` | Admin | 200; viewer 403 |
| POST | `/equipments` | Admin | 302 (diuji di `manual-crud.md`) |
| GET | `/equipments/{equipment}` | Admin, Viewer | 200 |
| GET | `/equipments/{equipment}/edit` | Admin | 200; viewer 403 |
| PUT | `/equipments/{equipment}` | Admin | 302 (diuji di `manual-crud.md`) |
| DELETE | `/equipments/{equipment}` | Admin | 302 (diuji di `manual-crud.md`) |

### `Web\CategoryController` (branch single-endpoint - historis)

| Method | Endpoint | Akses | Status diuji |
|---|---|---|---|
| GET | `/categories` | Admin, Viewer | 200 |
| GET | `/categories/create` | Admin | 200; viewer 403 |
| POST | `/categories` | Admin | 302 (diuji di `CategoryTest`) |
| GET | `/categories/{category}/edit` | Admin | 200; viewer 403 |
| PUT | `/categories/{category}` | Admin | 302 (diuji di `CategoryTest`) |
| DELETE | `/categories/{category}` | Admin | 302 (diuji di `CategoryTest`) |

Tidak ada halaman detail kategori terpisah.

## Bug yang ditemukan dan diperbaiki

### 1. Hapus kategori menghapus permanen peralatan yang sudah di-soft-delete

**Repro sebelum perbaikan:**

1. Buat kategori baru.
2. Buat peralatan di kategori itu.
3. Hapus peralatan (soft delete).
4. `DELETE /api/categories/{id}`.
5. Buat peralatan baru dengan kode yang sama.

**Hasil sebelum perbaikan:**

- Langkah 4 mengembalikan **200**.
- Foreign key `cascadeOnDelete` menghapus baris peralatan secara permanen.
- Langkah 5 mengembalikan **201** karena kode lama sudah tidak ada.

Ini bertentangan dengan tujuan soft delete (menjaga jejak audit).

**Penyebab:** `CategoryService::delete()` memakai `$category->equipments()->exists()` yang otomatis mengecualikan data terhapus.

**Perbaikan:** `equipments()->withTrashed()->exists()`.

**Hasil sesudah perbaikan:** langkah 4 mengembalikan **409**; baris peralatan tetap soft-deleted; kode tidak bisa dipakai ulang (**422**). Regression test: `CategoryTest::test_category_with_only_soft_deleted_equipment_cannot_be_deleted`.

### 2. `POST /api/logout` via session mengembalikan 500

**Repro:** login web, ambil token CSRF, lalu kirim `POST /api/logout` dengan cookie session.

**Hasil sebelum perbaikan:** **500** karena `AuthService::revokeCurrentToken()` memanggil `delete()` pada `TransientToken` (token session) yang tidak punya method tersebut.

**Perbaikan:** hanya memanggil `delete()` jika token adalah `PersonalAccessToken`.

**Hasil sesudah perbaikan:** **200**. Regression test: `EquipmentApiTest::test_session_authenticated_user_can_logout_via_api`.

> Bug ini berada di `AuthController`/`AuthService`, di luar dua controller yang diaudit, tetapi ditemukan saat menguji alur API.

## Kesimpulan

- Semua endpoint Equipment dan Category merespons dengan status HTTP yang sesuai; tidak ada endpoint yang diam tanpa respons.
- Pembatasan akses tulis berfungsi di backend untuk viewer (403) di web maupun API.
- Validasi mengembalikan 422, data yang tidak ada 404, kategori terpakai 409.
- Setelah perbaikan saat audit branch single-endpoint: **23 test / 126 assertion lulus**. Kondisi branch `feat/api-full-consumption` saat ini: **28 test / 134 assertion** (lihat `qc-report-round2.md`).
