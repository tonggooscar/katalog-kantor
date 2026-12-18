# Plan Penyelesaian Take-Home Test — Katalog Peralatan Kantor

> Dokumen ini adalah satu-satunya plan kerja untuk menyelesaikan, menguji, dan memoles aplikasi katalog peralatan kantor.
>
> - **Status audit:** 18 Desember 2026
> - **Repo:** `C:\wamp64\www\katalog-kantor`
> - **Stack:** Laravel 13, PHP 8.3, Laravel Sanctum, SQLite/MySQL, Blade + Bootstrap lokal
> - **Bukti otomatis saat audit:** `php artisan test` → **17 test lulus, 89 assertion**
> - **Temuan utama:** hampir semua fitur inti sudah ada, tetapi **halaman daftar belum mengambil data lewat HTTP ke REST API** (masih server-side render). Ini satu-satunya gap fungsional yang wajib dibereskan.

---

## 1. Ringkasan Eksekutif

Aplikasi sudah berada di jalur yang benar: login dua peran, CRUD peralatan, pembatasan backend, seeder kategori, API JSON, dan tiga skenario test yang diminta sudah tersedia. Yang belum sesuai spesifikasi adalah **cara halaman daftar memperoleh data**. Saat ini `EquipmentController@index` memanggil service dan me-render tabel langsung dari server, padahal requirement mewajibkan halaman daftar melakukan request HTTP ke endpoint REST API.

Prioritas kerja:

1. **P0 — Wajib, penentu lulus:** ubah halaman daftar menjadi API-driven, lengkapi state loading/error/empty, dan pastikan autentikasi session ke `/api/equipments` benar-benar bekerja.
2. **P0 — Wajib:** samakan definisi “kode unik” dengan requirement dan hilangkan risiko duplikasi di level database.
3. **P0 — Wajib:** jalankan CRUD manual + cek desktop/ponsel, simpan bukti.
4. **P1 — Kualitas:** lokalisasi pesan validasi, seeder idempotent, format kode, commit bersih.
5. **P2 — Pembeda:** CI, live demo, screenshot/video, dokumentasi traceability, dan catatan penggunaan AI.

Target akhir: semua checklist P0 hijau, tiga test wajib lulus, bukti QA manual ada, dan repo siap direview dalam sekali jalan.

---

## 2. Interpretasi Requirement & Batas Scope

| Kategori | Isi |
|---|---|
| **Wajib** | Login admin/viewer; admin CRUD peralatan; viewer read-only; pembatasan di backend; field kode/nama/kategori/status; validasi wajib dan kode unik; kategori via seeder; halaman daftar + form tambah/ubah; API JSON terautentikasi; halaman daftar mengambil data via API; UI rapi/responsif; pesan validasi/hasil/empty/load failure; konfirmasi hapus; tiga test otomatis; uji CRUD manual + desktop/ponsel. |
| **Tidak perlu** | Registrasi, lupa password, pencarian, filter, integrasi API eksternal, modul tambahan. |
| **Sudah ada sebagai ekstra** | CRUD kategori, halaman detail peralatan, pencarian + filter kategori/status, statistik ringkas, soft delete, Dockerfile + manifest k8s. |

**Keputusan scope:** jangan menambah fitur baru sebelum P0 selesai. Ekstra yang sudah ada boleh dipertahankan sebagai nilai tambah, tetapi jangan sampai menutupi atau memperlambat perbaikan requirement inti. Jika waktu mepet, panel pencarian/filter dan halaman detail adalah kandidat pertama untuk disederhanakan karena tidak diminta.

---

## 3. Arsitektur yang Sudah Ada

- **Web:** session login (`routes/web.php`, `Web\AuthController`), middleware `auth` + alias `admin`, controller + FormRequest + service + Blade.
- **API:** token login Sanctum (`POST /api/login`), endpoint `GET /api/equipments` dilindungi `auth:sanctum`, tulis data dilindungi middleware `admin`.
- **Otorisasi:** `App\Http\Middleware\EnsureUserIsAdmin` mengembalikan **403 JSON** untuk request API dan **403 HTML** untuk request web. Tombol di UI juga disembunyikan untuk viewer, tetapi backend tetap menolak.
- **Data:** tabel `equipment` (code, name, category_id, status, soft delete), tabel `categories`, kolom `role` di `users`.
- **Validasi:** `StoreEquipmentRequest` dan `UpdateEquipmentRequest`; update memakai `Rule::unique(...)->ignore($this->route('equipment'))` sehingga kode yang tidak diganti tetap lolos.
- **API JSON:** `GET /api/equipments` mengembalikan `{ "data": [...] }` beserta relasi `category`.
- **Test:** `tests/Feature/EquipmentApiTest.php`, `EquipmentWebTest.php`, `CategoryTest.php`.

Catatan teknis penting:

- `config/sanctum.php` memakai `'guard' => ['web']`, sehingga Sanctum bisa memakai session web **jika session tersedia**.
- Namun grup middleware `api` saat ini **belum** memakai `statefulApi()` (lihat `bootstrap/app.php`). Tanpa itu, `fetch('/api/equipments')` dari halaman Blade yang sudah login berpotensi mendapat **401** karena `StartSession` tidak berjalan di grup API.
- Solusi yang direkomendasikan: aktifkan `$middleware->statefulApi();` dan pastikan domain stateful mencakup host aplikasi.

---

## 4. Checklist Status

Legenda:

- ✅ **Selesai** — sudah diimplementasikan dan/atau terbukti lewat test/kode.
- ⚠️ **Perlu dicek/diperbaiki** — ada, tetapi ada catatan atau belum diverifikasi.
- ❌ **Belum** — belum diimplementasikan atau belum ada bukti.

### 4.1 Requirement Inti

| # | Item | Status | Bukti / Catatan |
|---|---|---|---|
| 1 | Login dua peran (admin & viewer) | ✅ | Seeder membuat dua akun; web session + API token. |
| 2 | Admin dapat tambah, lihat, ubah, hapus peralatan | ✅ | Web + API CRUD; test web/API lulus. |
| 3 | Viewer hanya dapat melihat | ✅ | UI menyembunyikan tombol; route tulis dilindungi middleware `admin`. |
| 4 | Pembatasan akses di backend, bukan hanya sembunyikan tombol | ✅ | `EnsureUserIsAdmin` + test 403 untuk create/update/delete. |
| 5 | Field kode, nama, kategori, status aktif/nonaktif | ✅ | Migration, model, form, API. |
| 6 | Kode unik dan ditolak jika sudah dipakai | ⚠️ | Validasi aplikasi menolak duplikat data aktif; **unique index database sudah di-drop** oleh migration `2026_12_18_030922`; kode milik data soft-deleted boleh dipakai lagi. Perlu keputusan, lihat §6.3. |
| 7 | Kode, nama, kategori wajib diisi | ✅ | `required` di FormRequest. Status juga diwajibkan; bisa dibuat default `aktif` agar lebih ramah API. |
| 8 | Kategori disiapkan lewat seeder | ✅ | `DatabaseSeeder` membuat 4 kategori. |
| 9 | Halaman daftar peralatan | ✅ | `resources/views/equipments/index.blade.php`. |
| 10 | Form tambah dan ubah | ✅ | `create.blade.php`, `edit.blade.php`, `_form.blade.php`; old input + error per field. |
| 11 | Tidak perlu halaman detail terpisah | ⚠️ | Halaman `show` ada sebagai ekstra. Tidak melanggar, tetapi menambah scope; boleh dipertahankan atau dihapus. |
| 12 | Endpoint REST API daftar peralatan (JSON) | ✅ | `GET /api/equipments`; test 200 untuk user terautentikasi. |
| 13 | API hanya untuk pengguna terautentikasi | ✅ | `auth:sanctum`; test guest 401. |
| 14 | Request tanpa autentikasi ditolak dengan HTTP sesuai | ✅ | 401 JSON; test `test_unauthenticated_user_gets_401`. |
| 15 | **Halaman daftar mengambil data via HTTP ke endpoint API** | ❌ | **Gap utama.** Saat ini data di-render server-side dari `EquipmentService::paginate()`, bukan `fetch` ke `/api/equipments`. |
| 16 | Validasi input di backend | ✅ | FormRequest untuk store/update; API mengembalikan 422. |
| 17 | Pesan validasi ditampilkan | ⚠️ | Error per field sudah tampil, tetapi `APP_LOCALE=en` dan tidak ada `lang/id`, sehingga pesan default masih bahasa Inggris. |
| 18 | Hasil proses (sukses/gagal) ditampilkan | ✅ | Flash `success`/`error`/`status` + alert auto-hide. |
| 19 | State data kosong | ✅ | Ada empty state di index; setelah refactor API, state ini harus dipindahkan/dihubungkan ke hasil fetch. |
| 20 | State gagal memuat data | ❌ | Belum ada, karena daftar belum memakai fetch. Wajib dibuat bersama P0-1. |
| 21 | Konfirmasi sebelum menghapus | ✅ | Modal Bootstrap `#confirmDialog`; dipakai ulang oleh tombol hapus. |
| 22 | Tampilan menarik, rapi, responsif | ⚠️ | CSS sudah rapi, ada breakpoint 576px dan `.table-responsive`; **belum ada bukti pengecekan di desktop/ponsel**. |
| 23 | Mudah digunakan | ✅ | Navigasi jelas, form label, error inline, modal konfirmasi. |
| 24 | Scope tambahan tidak mengganggu | ⚠️ | Pencarian/filter dan CRUD kategori adalah ekstra yang tidak diminta; pastikan tetap stabil atau sederhanakan. |

### 4.2 Pengujian & QA

| # | Item | Status | Bukti / Catatan |
|---|---|---|---|
| 1 | Tiga test otomatis wajib tersedia | ✅ | Viewer tidak bisa mengubah, kode duplikat ditolak, update tanpa ganti kode berhasil. |
| 2 | Seluruh test lulus | ✅ | 17 test, 89 assertion. |
| 3 | Test viewer ditolak di backend | ✅ | API: create/update/delete 403; Web: create/edit/update/delete 403. |
| 4 | Test kode duplikat ditolak | ✅ | API create 422 + `assertJsonValidationErrors(['code'])`. |
| 5 | Test update tanpa mengganti kode berhasil | ✅ | API dan web. |
| 6 | Test guest API 401 | ✅ | Sudah ada. |
| 7 | Test validasi field wajib | ⚠️ | Belum ada test khusus untuk kode/nama/kategori kosong. |
| 8 | Test update ke kode milik peralatan lain ditolak | ⚠️ | Belum ada; penting untuk membuktikan `ignore()` tidak membuka celah. |
| 9 | Uji CRUD manual seluruh fungsi | ❌ | Belum ada bukti/screenshot. |
| 10 | Cek tampilan desktop | ❌ | Belum ada bukti. |
| 11 | Cek tampilan ponsel | ❌ | Belum ada bukti. |
| 12 | Cek state loading/error/empty secara manual | ❌ | Belum bisa dilakukan sebelum P0-1 selesai. |
| 13 | Cek aksesibilitas dasar (keyboard, focus, label) | ⚠️ | Belum diverifikasi. |

### 4.3 Kualitas & Presentasi

| # | Item | Status | Bukti / Catatan |
|---|---|---|---|
| 1 | README lengkap | ✅ | Instalasi, akun uji, API, test, troubleshooting. |
| 2 | Perubahan sudah di-commit | ❌ | `git status` menunjukkan 5 file modified + 1 migration untracked. |
| 3 | Format kode konsisten | ❌ | `vendor/bin/pint --test` gagal di 8 file. |
| 4 | CI berjalan | ❌ | Belum ada `.github/workflows`; commit `810506a` hanya menambah Dockerfile/k8s. |
| 5 | Live demo | ❌ | Belum ada URL demo. |
| 6 | Screenshot desktop/ponsel | ❌ | Belum ada. |
| 7 | Video demo singkat | ❌ | Belum ada. |
| 8 | Seeder idempotent | ❌ | `User::create`/`Category::create` akan gagal jika seeder dijalankan dua kali. |
| 9 | Validasi berbahasa Indonesia | ❌ | Belum ada `lang/id/validation.php`; `APP_LOCALE=en`. |
| 10 | Hardening keamanan | ⚠️ | Password hash, CSRF, session regenerate, middleware admin sudah ada; belum ada rate limit login. |
| 11 | Dokumentasi API (OpenAPI/Postman) | ❌ | README sudah menjelaskan endpoint, tetapi belum ada file koleksi. |
| 12 | Traceability requirement → kode → test | ❌ | Belum ada tabel eksplisit di README. |
| 13 | Catatan penggunaan AI | ❌ | Belum ada `AI_USAGE.md`. |

---

## 5. Gap Analysis & Prioritas

| Prioritas | Item | Dampak | Estimasi |
|---|---|---|---|
| **P0** | Halaman daftar fetch `/api/equipments` + state loading/error/empty | Memenuhi requirement yang saat ini belum terpenuhi | 3–4 jam |
| **P0** | Aktifkan `statefulApi()` + pastikan session auth bekerja untuk fetch | Tanpa ini, fetch dari Blade akan 401 | 30 menit |
| **P0** | Keputusan kode unik + unique index database | Menghindari duplikasi dan memenuhi arti “kode unik” | 1–2 jam |
| **P0** | Uji CRUD manual + desktop/ponsel + simpan bukti | Requirement pengujian eksplisit | 2–3 jam |
| **P1** | Test tambahan: field wajib, update ke kode lain, duplikat via web | Meningkatkan keyakinan reviewer | 1 jam |
| **P1** | Lokalisasi pesan validasi + `APP_LOCALE=id` | Konsistensi bahasa UI | 45 menit |
| **P1** | Seeder idempotent (`updateOrCreate`) | Aman dijalankan ulang saat demo | 20 menit |
| **P1** | `vendor/bin/pint` + commit bersih | Kesan profesional | 30 menit |
| **P2** | CI GitHub Actions | Menunjukkan disiplin engineering | 45 menit |
| **P2** | Live demo + screenshot + video | Pembeda terbesar saat screening | 2–3 jam |
| **P2** | README traceability + API collection + AI usage log | Memudahkan reviewer menilai | 1–2 jam |

---

## 6. Rencana Implementasi P0

### 6.1 P0-1 — Jadikan halaman daftar API-driven

**Kondisi sekarang:** `Web\EquipmentController@index` memanggil `EquipmentService::paginate()` lalu mengirim `$equipments` ke Blade. Tabel di-render dengan `@foreach`, sehingga tidak ada request HTTP ke API.

**Target alur:**

1. Pengguna membuka `/equipments`.
2. Server hanya mengirim kerangka halaman, URL API, dan daftar kategori (untuk filter/form).
3. JavaScript memanggil `GET /api/equipments` dengan `Accept: application/json` dan cookie session.
4. Respons JSON dirender menjadi baris tabel.
5. Jika 401 → arahkan ke `/login`; jika error → tampilkan state gagal + tombol coba lagi; jika array kosong → tampilkan empty state.

**Perubahan yang diperlukan:**

| File | Perubahan |
|---|---|
| `bootstrap/app.php` | Tambahkan `$middleware->statefulApi();` agar session web tersedia di grup API. |
| `config/sanctum.php` / `.env` | Pastikan `SANCTUM_STATEFUL_DOMAINS` mencakup `localhost:8000`, `127.0.0.1:8000`, dan domain demo. `APP_URL` harus benar. |
| `app/Http/Controllers/Web/EquipmentController.php` | Hapus pengiriman `$equipments`/`$stats` server-side; cukup kirim `$categories` dan `apiUrl`. Jika filter dipertahankan, kirim juga opsi filter. |
| `resources/views/equipments/index.blade.php` | Ganti tabel `@foreach` dengan container: `[data-equipment-index]`, `[data-api-url]`, `[data-rows]`, `[data-state-loading]`, `[data-state-empty]`, `[data-state-error]`, `[data-retry]`, dan `<noscript>`. |
| `public/js/equipment-list.js` (baru) | Fetch, render aman, state management, retry, 401 handling, tombol admin. |
| `resources/views/layouts/app.blade.php` | Muat script baru dengan `defer` hanya di halaman daftar (atau via `@stack('scripts')`). |

**Kontrak API yang dipakai:**

```http
GET /api/equipments
Accept: application/json
Cookie: <session>
```

```json
{
  "data": [
    {
      "id": 1,
      "code": "EQ-001",
      "name": "Laptop Lenovo",
      "category_id": 1,
      "status": "aktif",
      "category": { "id": 1, "name": "Elektronik & Komputer" }
    }
  ]
}
```

- `200` → render data.
- `401` → session habis/tidak login → redirect `/login`.
- `403` → tampilkan pesan akses ditolak (viewer seharusnya tidak kena untuk GET).
- `5xx`/network error → state gagal + tombol coba lagi.

**Prinsip implementasi JavaScript:**

- Gunakan `credentials: 'same-origin'` (default) dan `cache: 'no-store'`.
- Gunakan `AbortController` agar request lama dibatalkan saat retry/filter berubah.
- **Jangan** memakai `innerHTML` dengan data dari API; gunakan `textContent`/`document.createElement` untuk mencegah XSS.
- Tampilkan skeleton/loading dan set `aria-busy="true"`.
- Set `aria-live="polite"` pada area status.
- Sediakan tombol **Coba lagi** yang memanggil ulang fetch.
- Untuk admin, render tautan Edit dan tombol Hapus; untuk viewer, jangan render aksi tulis.
- Konfirmasi hapus tetap memakai modal Bootstrap dan form web (`DELETE /equipments/{id}`) yang sudah ada; setelah redirect, daftar fetch ulang.

**Acceptance criteria:**

- [ ] Network tab menunjukkan request `GET /api/equipments` saat halaman daftar dibuka.
- [ ] Tidak ada baris peralatan yang di-render server-side di HTML awal.
- [ ] Data dari API tampil lengkap: kode, nama, kategori, status, waktu update.
- [ ] Viewer tidak melihat tombol tambah/edit/hapus; admin melihatnya.
- [ ] 401 mengarah ke login; 500/offline menampilkan state gagal + retry.
- [ ] Data kosong menampilkan empty state yang sesuai.
- [ ] Tidak ada error console; tidak ada XSS saat nama peralatan berisi karakter HTML.
- [ ] `php artisan test` tetap lulus.

> **Gotcha:** Jika `statefulApi()` belum diaktifkan, request fetch dari halaman yang sudah login bisa 401. Ini tidak tertangkap test API karena test memakai `Sanctum::actingAs`. Uji manual lewat browser wajib.

### 6.2 P0-2 — Lengkapi state loading, error, dan empty

Desain state di halaman daftar:

| State | Tampilan | Aksi |
|---|---|---|
| Loading | Skeleton 3–5 baris atau spinner + teks “Memuat data peralatan…” | — |
| Empty | “Belum ada peralatan” + ajakan tambah untuk admin / informasi untuk viewer | Tombol tambah (admin) |
| Error | “Gagal memuat data” + kode status/ringkasan + saran cek koneksi | Tombol **Coba lagi** |
| Unauthorized | “Sesi berakhir, silakan masuk lagi” | Redirect/tautan login |
| Success | Tabel data + ringkasan jumlah | Aksi admin |

**Acceptance criteria:**

- [ ] Saat request lambat, loading terlihat dan tabel lama tidak menumpuk.
- [ ] Saat server dimatikan/DevTools offline, state error muncul, bukan halaman kosong.
- [ ] Tombol retry benar-benar memuat ulang data.
- [ ] State empty dan error tidak saling tumpang tindih.
- [ ] Pesan status dibacakan screen reader (`aria-live`).

### 6.3 P0-3 — Samakan definisi kode unik dengan requirement

**Masalah saat ini:**

- Migration awal membuat `code` unik.
- Migration `2026_12_18_030922_drop_unique_code_from_equipment_table.php` menghapus unique index dan menggantinya dengan index biasa.
- Validasi hanya mengecek data dengan `deleted_at IS NULL`, sehingga kode milik data yang sudah di-soft-delete bisa dipakai lagi.
- Tanpa unique index, dua request bersamaan bisa lolos validasi dan menghasilkan duplikat.

**Pilihan keputusan:**

**Opsi A — Rekomendasi: kode unik global, hapus/tidak pakai soft delete.**

- Paling sesuai dengan bunyi requirement “kode unik” dan “tolak kode yang sudah dipakai peralatan lain”.
- Kembalikan unique index database.
- Validasi `unique:equipment,code` tanpa `whereNull('deleted_at')`.
- Update tetap memakai `ignore($this->route('equipment'))`.
- Test “kode soft-deleted boleh dipakai lagi” dihapus/diubah.
- Lebih sederhana untuk reviewer dan menghilangkan race condition.

**Opsi B — Pertahankan soft delete, tetapi kode tetap unik global.**

- Unique index database dipertahankan.
- Data yang dihapus tetap menyimpan kode dan tidak bisa dipakai ulang.
- Validasi tanpa `whereNull`.
- Catalog tetap bisa “menyembunyikan” data terhapus lewat global scope.
- Sedikit lebih rumit, tetapi aman untuk audit trail.

**Opsi C — Pertahankan reuse kode untuk data terhapus.**

- Hanya jika ada alasan bisnis kuat.
- Butuh partial unique index (SQLite/PostgreSQL) atau generated column (MySQL) agar database tetap menjaga keunikan data aktif.
- Wajib didokumentasikan sebagai penyimpangan dari requirement; berisiko dinilai tidak sesuai.

**Rekomendasi:** **Opsi A** atau **B**. Jangan biarkan kondisi sekarang (validasi aplikasi saja, tanpa unique index) karena secara teknis “kode unik” tidak dijamin database.

**Acceptance criteria:**

- [ ] Create dengan kode duplikat → 422 dan tidak ada baris baru.
- [ ] Update ke kode milik peralatan lain → 422.
- [ ] Update tanpa mengganti kode → 200/redirect sukses.
- [ ] Database menolak duplikat (unique index aktif).
- [ ] Test lama yang bertentangan diperbarui; seluruh test lulus.

### 6.4 P0-4 — Uji manual CRUD & responsif

Lihat matriks lengkap di §7.3 dan §7.4. Simpan bukti:

- Screenshot desktop 1440×900 dan mobile 390×844.
- Screenshot state loading, empty, error, dan modal konfirmasi.
- Output terminal `php artisan test`.
- Catatan browser/OS/perangkat yang dipakai.

---

## 7. Rencana Pengujian

### 7.1 Pemetaan tiga test wajib

| Requirement | Test yang ada | Status |
|---|---|---|
| Viewer tidak bisa mengubah data lewat backend | `EquipmentApiTest::test_viewer_cannot_create_update_or_delete_equipment`; `EquipmentWebTest::test_viewer_can_read_catalog_and_categories_but_gets_403_on_write_routes` | ✅ |
| Penambahan dengan kode duplikat ditolak | `EquipmentApiTest::test_duplicate_code_is_rejected` | ✅ |
| Perubahan data tanpa mengganti kode berhasil | `EquipmentApiTest::test_admin_can_create_and_update_equipment_with_same_code`; `EquipmentWebTest::test_admin_can_crud_and_filter_equipments_via_web` | ✅ |

Agar reviewer langsung melihat ketiga skenario, pertimbangkan memecah/menamai ulang test menjadi eksplisit, misalnya:

- `test_viewer_cannot_update_equipment_via_backend`
- `test_create_equipment_with_duplicate_code_is_rejected`
- `test_update_equipment_without_changing_code_succeeds`

### 7.2 Test tambahan yang direkomendasikan

- [ ] Field wajib kosong (kode/nama/kategori) → 422 dengan error per field.
- [ ] Update ke kode milik peralatan lain → 422.
- [ ] Duplikat kode lewat form web → kembali dengan error validasi dan old input.
- [ ] Guest `GET /api/equipments` → 401 JSON.
- [ ] Viewer `GET /api/equipments` → 200; viewer `POST/PUT/DELETE` → 403.
- [ ] Admin `GET /api/equipments` → 200 dan struktur `data[].category` benar.
- [ ] Setelah delete, data tidak muncul di list API (sesuai keputusan soft delete).
- [ ] Halaman daftar memuat fetch API (bisa diuji dengan browser test/Dusk/Playwright, opsional).

Perintah:

```bash
php artisan test
php artisan test tests/Feature/EquipmentApiTest.php
php artisan test --filter=test_viewer_cannot_create_update_or_delete_equipment
vendor/bin/pint --test
```

### 7.3 Matriks Uji Manual CRUD

| # | Skenario | Langkah | Ekspektasi | Status |
|---|---|---|---|---|
| 1 | Guest membuka web | Buka `/equipments` tanpa login | Redirect ke `/login` | [ ] |
| 2 | Guest memanggil API | `GET /api/equipments` tanpa token | 401 JSON | [ ] |
| 3 | Login admin | Login `admin@kantor.com` / `password` | Masuk ke daftar; nama & role tampil | [ ] |
| 4 | Daftar admin | Buka `/equipments` | Data tampil dari API; tombol tambah/edit/hapus ada | [ ] |
| 5 | Tambah valid | Isi kode, nama, kategori, status → simpan | Sukses, data muncul, pesan sukses | [ ] |
| 6 | Tambah field kosong | Kosongkan kode/nama/kategori → simpan | Ditolak; pesan validasi per field; input lama tetap | [ ] |
| 7 | Tambah kode duplikat | Pakai kode yang sudah ada → simpan | Ditolak; pesan “kode sudah dipakai” | [ ] |
| 8 | Ubah tanpa ganti kode | Edit nama/kategori/status, kode tetap → simpan | Berhasil; tidak ada error unik | [ ] |
| 9 | Ubah ke kode milik data lain | Ganti kode menjadi kode peralatan lain → simpan | Ditolak 422/error validasi | [ ] |
| 10 | Hapus — batal | Klik hapus → modal → Batal | Data tetap ada | [ ] |
| 11 | Hapus — konfirmasi | Klik hapus → modal → Hapus | Data hilang dari daftar; pesan sukses | [ ] |
| 12 | Viewer daftar | Login viewer | Data terlihat; tidak ada tombol tambah/edit/hapus | [ ] |
| 13 | Viewer paksa URL | Buka `/equipments/create` dan `/equipments/{id}/edit` | 403 | [ ] |
| 14 | Viewer paksa backend | POST/PUT/DELETE ke route web/API | 403; data tidak berubah | [ ] |
| 15 | Empty state | Kosongkan data (DB fresh) lalu buka daftar | Pesan “Belum ada peralatan” + CTA sesuai role | [ ] |
| 16 | Load failure | Matikan server atau DevTools offline, buka/retry daftar | State gagal + tombol coba lagi | [ ] |
| 17 | Sesi habis | Hapus cookie/expire session lalu buka daftar | Diarahkan ke login, bukan data kosong | [ ] |
| 18 | Logout | Klik keluar | Kembali ke login; route terproteksi tidak bisa diakses | [ ] |

### 7.4 Checklist Responsif & UX

Uji minimal pada viewport:

- 360×640 (ponsel kecil)
- 390×844 (ponsel umum)
- 768×1024 (tablet)
- 1440×900 (desktop)

Yang diperiksa:

- [ ] Tidak ada horizontal scroll halaman; tabel boleh scroll di dalam `.table-responsive`.
- [ ] Tombol tambah/edit/hapus tetap dapat dijangkau di layar kecil.
- [ ] Form full-width, label dan error tidak terpotong.
- [ ] Modal konfirmasi muat di layar ponsel; tombol Batal/Hapus terlihat.
- [ ] Header/nav tidak pecah atau tumpang tindih.
- [ ] Teks status dan kode tidak overflow.
- [ ] Fokus keyboard terlihat; modal bisa ditutup dengan Esc.
- [ ] Kontras teks cukup; target sentuh tombol memadai.
- [ ] Tidak ada error console di Chrome/Edge/Firefox.

### 7.5 Bukti yang dikumpulkan

- [ ] Screenshot desktop daftar admin.
- [ ] Screenshot desktop daftar viewer (tanpa aksi tulis).
- [ ] Screenshot mobile daftar + form.
- [ ] Screenshot 403 viewer.
- [ ] Screenshot 401 API (curl/Postman).
- [ ] Screenshot state loading, empty, error.
- [ ] Output `php artisan test`.
- [ ] Catatan perangkat/browser.

---

## 8. Rekomendasi Pembeda untuk Rekrutmen

Diurutkan dari yang paling berdampak.

| # | Rekomendasi | Kenapa membedakan | Effort |
|---|---|---|---|
| 1 | **Tuntaskan gap API-driven list lebih dulu** | Ini requirement eksplisit; banyak kandidat mungkin hanya server-render. | M |
| 2 | **Buat README dengan traceability matrix** requirement → file → test | Reviewer bisa menilai dalam <5 menit tanpa menebak. | S |
| 3 | **Sediakan live demo** (Railway/Render/Fly) + akun demo | Reviewer bisa langsung mencoba tanpa setup lokal. | M |
| 4 | **Screenshot desktop/mobile + video demo 2–3 menit** | Menunjukkan UI dan alur CRUD secara nyata. | S |
| 5 | **Test diberi nama sesuai requirement** + test tambahan | Membuktikan tiga skenario wajib secara eksplisit. | S |
| 6 | **Aktifkan CI** (`php artisan test` + `pint --test`) | Menunjukkan kualitas dijaga otomatis. | S |
| 7 | **Lokalisasi pesan validasi & 401/403** | UI konsisten bahasa Indonesia, terasa selesai. | S |
| 8 | **Hardening keamanan**: rate limit login, token expiry, security headers | Menunjukkan kesadaran produksi. | S–M |
| 9 | **Seeder idempotent** + akun demo ditampilkan di halaman login | Demo berulang tidak gagal; reviewer mudah masuk. | S |
| 10 | **Decision log** (soft delete vs unique code, session vs token, ekstra fitur) | Menunjukkan kemampuan mengambil trade-off, bukan hanya coding. | S |
| 11 | **AI usage log** yang jujur | Transparansi dan refleksi; nilai plus di proses hiring. | S |
| 12 | **API collection** (Postman/OpenAPI) + contoh 401/403/422 | Memudahkan verifikasi endpoint. | S |
| 13 | **Mobile card layout** untuk daftar, bukan hanya tabel scroll | UX ponsel lebih nyaman. | M |
| 14 | **Hapus/ringkas fitur ekstra** yang tidak diminta jika belum stabil | Fokus dan mengurangi bug surface. | S |
| 15 | **Commit history rapi** + PR description | Menunjukkan cara kerja profesional. | S |
| 16 | **Index database** untuk `category_id`, `status`, `code` | Bukti pemahaman performa. | S |
| 17 | **Aksesibilitas**: `aria-live`, label, focus, modal keyboard | Membedakan dari implementasi “asal jalan”. | S–M |
| 18 | **Hindari jQuery jika tidak perlu** | Bootstrap 5 tidak membutuhkan jQuery; bundle lebih kecil. | S |

### 8.1 Traceability matrix yang disarankan di README

| Requirement | Implementasi | Bukti |
|---|---|---|
| Login dua peran | `routes/web.php`, `Api/AuthController`, `DatabaseSeeder` | Test login web/API |
| Admin CRUD | `Web/EquipmentController`, `Api/EquipmentController`, views | Test CRUD web/API |
| Viewer read-only | `EnsureUserIsAdmin`, route group `admin` | Test 403 |
| Field & validasi | Migration, `Store/UpdateEquipmentRequest` | Test 422 |
| Kategori seeder | `DatabaseSeeder` | Seed output |
| API JSON | `routes/api.php`, `Api/EquipmentController@index` | Test 200/401 |
| Daftar via API | `equipments/index.blade.php`, `public/js/equipment-list.js` | Network tab + screenshot |
| State UI | Blade + JS | Screenshot loading/empty/error |
| Konfirmasi hapus | `layouts/app.blade.php`, `katalog.js` | Screenshot modal |

### 8.2 Demo script 3 menit

1. Buka live demo, login admin.
2. Tunjukkan Network tab: daftar memanggil `GET /api/equipments`.
3. Tambah peralatan; coba kode duplikat; tunjukkan pesan validasi.
4. Edit tanpa mengganti kode; simpan berhasil.
5. Hapus; tunjukkan modal konfirmasi; batalkan lalu konfirmasi.
6. Logout, login viewer; tunjukkan tidak ada tombol tulis.
7. Paksa URL edit → 403; panggil API tulis → 403.
8. Buka mobile viewport; tunjukkan layout rapi.
9. Tunjukkan `php artisan test` lulus.

---

## 9. Timeline yang Disarankan

| Blok | Aktivitas | Estimasi |
|---|---|---|
| Hari 1 pagi | P0-1 API-driven list + `statefulApi()` + state UI | 4 jam |
| Hari 1 siang | P0-3 keputusan unique code + migration + test | 2 jam |
| Hari 1 sore | Test tambahan + `pint` + commit | 2 jam |
| Hari 2 pagi | Manual CRUD + desktop/mobile + perbaikan bug | 3 jam |
| Hari 2 siang | README traceability, screenshot, CI | 2 jam |
| Hari 2 sore | Live demo + video + AI usage log + buffer | 2–3 jam |

Total realistis: **12–15 jam kerja**. Jika waktu <8 jam, kerjakan P0 saja dan lewati fitur ekstra.

---

## 10. Definition of Done

- [ ] Halaman daftar benar-benar fetch `GET /api/equipments`; tidak ada baris server-rendered.
- [ ] Session auth untuk fetch bekerja (tidak 401 setelah login).
- [ ] Loading, empty, error, retry, dan 401 state berfungsi.
- [ ] Kode unik dijamin validasi **dan** database; update tanpa ganti kode berhasil.
- [ ] Viewer mendapat 403 di backend untuk semua aksi tulis (web + API).
- [ ] Tiga test wajib lulus; test tambahan penting lulus.
- [ ] CRUD manual lengkap diuji; bukti screenshot/terminal tersimpan.
- [ ] Tampilan desktop & ponsel diperiksa; tidak ada overflow/error console.
- [ ] Konfirmasi hapus berfungsi (batal & konfirmasi).
- [ ] Pesan validasi/sukses/gagal/empty tampil jelas.
- [ ] `vendor/bin/pint --test` lulus.
- [ ] `git status` bersih; commit history rapi.
- [ ] README diperbarui (cara jalan, akun, API, test, screenshot, traceability).
- [ ] Live demo (jika ada) memakai build terbaru dan akun demo.
- [ ] `AI_USAGE.md` diisi jujur.

---

## 11. Penggunaan AI — Sailresearch Free Tier

AI cocok dipakai sebagai **co-pilot**, bukan pengganti verifikasi. Dengan akun free tier, batasi tugas agar tidak kena rate limit/context:

**Gunakan AI untuk:**

- Menyusun test case dan matriks QA.
- Mereview keamanan route/middleware dan validasi.
- Membuat skeleton state UI (loading/error/empty) lalu direview manual.
- Menulis dokumentasi, traceability matrix, dan pesan validasi bahasa Indonesia.
- Menganalisis error test dan menyarankan perbaikan.
- Menyusun CI workflow.

**Jangan:**

- Menempelkan kredensial, token, atau data pribadi ke prompt.
- Menyalin kode AI tanpa menjalankan test.
- Meminta AI mengubah banyak file sekaligus tanpa diff yang bisa direview.

**Format log yang disarankan (`AI_USAGE.md`):**

| Tanggal | Tugas | Prompt ringkas | Output yang dipakai | Verifikasi |
|---|---|---|---|---|
| 18/12/2026 | Test duplikat kode | “Buat feature test Laravel untuk kode duplikat” | Test API | `php artisan test` |
| 18/12/2026 | State error daftar | “Buat vanilla JS fetch dengan loading/error/retry” | `equipment-list.js` | Manual offline test |

Cantumkan juga batasan: free tier, model yang dipakai, dan bagian mana yang direview/diubah manusia. Ini justru menunjukkan proses berpikir, bukan kelemahan.

---

## 12. Keputusan yang Perlu Diambil

1. **Kode unik:** pilih Opsi A/B (global unik) atau C (reuse kode data terhapus). Rekomendasi: A/B.
2. **Soft delete:** dipertahankan atau dihapus? Jika dipertahankan, pastikan kode tetap unik global.
3. **Fitur ekstra:** pertahankan CRUD kategori, detail, dan filter, atau sederhanakan? Rekomendasi: pertahankan jika sudah stabil, tetapi jangan menambah fitur baru.
4. **Target demo:** Railway, Render, Fly, atau server sendiri? Rekomendasi: Railway/Render dengan MySQL/PostgreSQL.
5. **Batas waktu:** jika <8 jam, fokus P0 + tiga test + bukti manual; P2 ditunda.

---

## 13. Catatan Audit Teknis

- `php artisan test` lulus 17 test / 89 assertion pada 18 Des 2026.
- `vendor/bin/pint --test` gagal pada 8 file: `Api/EquipmentController.php`, `StoreEquipmentRequest.php`, `UpdateEquipmentRequest.php`, `AppServiceProvider.php`, `bootstrap/app.php`, `DatabaseSeeder.php`, `EquipmentApiTest.php`, `EquipmentWebTest.php`.
- `git status`: 5 file modified (`README.md`, dua FormRequest, dua test) + 1 migration untracked (`drop_unique_code...`). Commit sebelum submit.
- Tidak ada folder `.github/workflows`; CI belum benar-benar ada.
- `.env` lokal memakai MySQL (`katalog_kantor`) dengan kredensial lokal; README menyarankan SQLite. Pastikan environment demo konsisten dan `.env` tidak ter-commit.
- `APP_NAME=Laravel`, `APP_LOCALE=en`, tidak ada `lang/id`; pesan validasi default berbahasa Inggris.
- Seeder memakai `create()` sehingga tidak idempotent.
- Grup middleware API belum memakai `statefulApi()`; ini blocker halus untuk fetch session dari Blade.

---

## 14. Penutup

Jika hanya satu hal yang dikerjakan dari dokumen ini, kerjakan **§6.1**: ubah halaman daftar menjadi API-driven dengan state loading/error/empty yang benar. Itu satu-satunya requirement inti yang saat ini belum terpenuhi. Setelah itu, rapikan keunikan kode, jalankan uji manual, dan tutup dengan bukti screenshot + README yang memetakan requirement ke implementasi. Kombinasi kepatuhan spesifikasi, bukti pengujian, dan presentasi yang rapi akan memberi nilai pembeda yang jauh lebih kuat daripada menambah fitur baru.
