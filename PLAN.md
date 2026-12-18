# Plan Penyelesaian Take-Home Test — Katalog Peralatan Kantor

> Dokumen ini adalah satu-satunya plan kerja untuk menyelesaikan, menguji, dan memoles aplikasi katalog peralatan kantor.
>
> - **Status audit awal:** 18 Desember 2026
> - **Status terbaru:** 18 Desember 2026 - seluruh P0/P1 selesai, QC round 2 tuntas, tooling demo Playwright + Chrome DevTools MCP tersedia; lihat §15
> - **Repo:** `C:\wamp64\www\katalog-kantor`
> - **Stack:** Laravel 13, PHP 8.3, Laravel Sanctum, SQLite/MySQL, Blade + Bootstrap lokal
> - **Bukti otomatis terbaru:** `php artisan test` → **31 test lulus, 165 assertion**; `vendor/bin/pint --test` lulus
> - **Temuan utama:** halaman daftar belum mengambil data lewat HTTP ke REST API. **Sudah diperbaiki** pada 18 Desember 2026 (§6.1, T01-T04 di `TASKS.md`).
>
> **Koreksi QC round 2 (18 Des 2026):** sebagian catatan di dokumen ini berasal dari sesi branch `feat/api-single-endpoint`. Branch `feat/api-full-consumption` saat ini memakai **bearer token stateless** (tanpa `statefulApi()`) dan hasil test terbaru adalah **31 test / 165 assertion**. Rujukan terkini: `docs/qa/qc-report-round2.md`.

---

## 1. Ringkasan Eksekutif

Aplikasi sudah berada di jalur yang benar: login dua peran, CRUD peralatan, pembatasan backend, seeder kategori, API JSON, dan tiga skenario test yang diminta sudah tersedia. Yang belum sesuai spesifikasi adalah **cara halaman daftar memperoleh data**. Saat ini `EquipmentController@index` memanggil service dan me-render tabel langsung dari server, padahal requirement mewajibkan halaman daftar melakukan request HTTP ke endpoint REST API.

Prioritas kerja:

1. **P0 — Wajib, penentu lulus:** ubah halaman daftar menjadi API-driven, lengkapi state loading/error/empty, dan pastikan autentikasi session ke `/api/equipments` benar-benar bekerja.
2. **P0 — Wajib:** samakan definisi “kode unik” dengan requirement dan hilangkan risiko duplikasi di level database.
3. **P0 — Wajib:** jalankan CRUD manual + cek desktop/ponsel, simpan bukti.
4. **P1 — Kualitas:** lokalisasi pesan validasi, seeder idempotent, format kode, commit bersih.
5. **P2 - Pembeda:** CI, screenshot/video, dokumentasi traceability, dan catatan penggunaan AI (live demo ditutup).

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
| 6 | Kode unik dan ditolak jika sudah dipakai | ✅ | Opsi B dipilih: soft delete dipertahankan, kode unik global. Unique index dipulihkan lewat migration `2026_12_18_120000_restore_unique_code_on_equipment_table`; validasi tidak lagi memakai `whereNull('deleted_at')`. |
| 7 | Kode, nama, kategori wajib diisi | ✅ | `required` di FormRequest. Status juga diwajibkan; bisa dibuat default `aktif` agar lebih ramah API. |
| 8 | Kategori disiapkan lewat seeder | ✅ | `DatabaseSeeder` membuat 4 kategori. |
| 9 | Halaman daftar peralatan | ✅ | `resources/views/equipments/index.blade.php`. |
| 10 | Form tambah dan ubah | ✅ | `create.blade.php`, `edit.blade.php`, `_form.blade.php`; old input + error per field. |
| 11 | Tidak perlu halaman detail terpisah | ✅ | Halaman `show` dipertahankan sebagai ekstra; tidak melanggar requirement dan tetap stabil. |
| 12 | Endpoint REST API daftar peralatan (JSON) | ✅ | `GET /api/equipments`; test 200 untuk user terautentikasi. |
| 13 | API hanya untuk pengguna terautentikasi | ✅ | `auth:sanctum`; test guest 401. |
| 14 | Request tanpa autentikasi ditolak dengan HTTP sesuai | ✅ | 401 JSON; test `test_unauthenticated_user_gets_401`. |
| 15 | **Halaman daftar mengambil data via HTTP ke endpoint API** | ✅ | Selesai: `index.blade.php` hanya kerangka, `public/js/equipment-list.js` memanggil `GET /api/equipments`; diverifikasi di browser (fetch 200, tanpa error console). |
| 16 | Validasi input di backend | ✅ | FormRequest untuk store/update; API mengembalikan 422. |
| 17 | Pesan validasi ditampilkan | ✅ | `lang/id/validation.php` + `APP_LOCALE=id`; pesan Indonesia tampil di form dan API. |
| 18 | Hasil proses (sukses/gagal) ditampilkan | ✅ | Flash `success`/`error`/`status` + alert auto-hide. |
| 19 | State data kosong | ✅ | Empty state dirender JS; diuji dengan filter tanpa hasil (`empty-state.png`). |
| 20 | State gagal memuat data | ✅ | Error state + pesan koneksi + tombol retry; diuji dengan fetch gagal (`error-state.png`). |
| 21 | Konfirmasi sebelum menghapus | ✅ | Modal Bootstrap `#confirmDialog`; dipakai ulang oleh tombol hapus. |
| 22 | Tampilan menarik, rapi, responsif | ✅ | Diuji otomatis di viewport 360, 390, 768, dan 1440 (tanpa overflow; modal muat di ponsel) plus emulasi iPhone 13 Chromium. Spot-check device fisik/Safari tetap disarankan (`docs/qa/responsive.md`). |
| 23 | Mudah digunakan | ✅ | Navigasi jelas, form label, error inline, modal konfirmasi. |
| 24 | Scope tambahan tidak mengganggu | ✅ | CRUD kategori, detail, dan filter dipertahankan; 31 test lulus. |

### 4.2 Pengujian & QA

| # | Item | Status | Bukti / Catatan |
|---|---|---|---|
| 1 | Tiga test otomatis wajib tersedia | ✅ | Viewer tidak bisa mengubah, kode duplikat ditolak, update tanpa ganti kode berhasil. |
| 2 | Seluruh test lulus | ✅ | 31 test, 165 assertion. |
| 3 | Test viewer ditolak di backend | ✅ | API: create/update/delete 403; Web: create/edit/update/delete 403. |
| 4 | Test kode duplikat ditolak | ✅ | API create 422 + `assertJsonValidationErrors(['code'])`. |
| 5 | Test update tanpa mengganti kode berhasil | ✅ | API dan web. |
| 6 | Test guest API 401 | ✅ | Sudah ada. |
| 7 | Test validasi field wajib | ✅ | `EquipmentApiTest::test_required_fields_are_validated`. |
| 8 | Test update ke kode milik peralatan lain ditolak | ✅ | `EquipmentApiTest::test_update_to_code_owned_by_another_equipment_is_rejected`. |
| 9 | Uji CRUD manual seluruh fungsi | ✅ | `docs/qa/manual-crud.md`: 28 pemeriksaan HTTP lulus. |
| 10 | Cek tampilan desktop | ✅ | Screenshot di `docs/qa/screenshots/` (`desktop-admin.png`, `desktop-viewer.png`). |
| 11 | Cek tampilan ponsel | ✅ | Viewport 390px direkam via Playwright; emulasi iPhone 13 (viewport, touch, DPR, UA) di Chromium lulus tanpa overflow. Batas: device fisik/Safari belum. |
| 12 | Cek state loading/error/empty secara manual | ✅ | Empty dan error diuji di browser; loading teramati saat fetch berjalan. |
| 13 | Cek aksesibilitas dasar (keyboard, focus, label) | ✅ | Lighthouse `/equipments` Accessibility 100; `aria-live`, `aria-busy`, label, dan Esc modal diuji di browser. Audit WCAG formal tetap opsional. |

### 4.3 Kualitas & Presentasi

| # | Item | Status | Bukti / Catatan |
|---|---|---|---|
| 1 | README lengkap | ✅ | Instalasi, akun uji, API, test, troubleshooting. |
| 2 | Perubahan sudah di-commit | ✅ | Commit QC round 2: `597b4e6` (fix) dan `46648e8` (docs). Working tree bersih; belum di-push. |
| 3 | Format kode konsisten | ✅ | `vendor/bin/pint --test` lulus. |
| 4 | CI berjalan | ✅ | `.github/workflows/tests.yml` (test + Pint). Belum dieksekusi di GitHub sampai di-push. |
| 5 | Live demo | ✅ | Ditutup: deployment tidak diminta. CI/CD sudah ada sebagai inisiatif tambahan (`.github/workflows`). |
| 6 | Screenshot desktop/ponsel | ✅ | 6 file di `docs/qa/screenshots/` + `docs/qa/screenshots/round2/` (desktop, error, empty, mobile 390 simulasi). |
| 7 | Video demo singkat | ✅ | Sampel video bisu otomatis tersedia: `docs/qa/record-demo.cjs` → `docs/qa/video/demo-955559.webm` (32,9 dtk) dan `demo-mobile-955559.webm` (5,2 dtk). Narasi suara **dilewati** karena video demo hanya item opsional, bukan requirement. |
| 8 | Seeder idempotent | ✅ | `firstOrCreate`; dijalankan dua kali tanpa error. |
| 9 | Validasi berbahasa Indonesia | ✅ | `lang/id/validation.php`; `APP_LOCALE=id`. |
| 10 | Hardening keamanan | ✅ | Throttle login 5/menit, expiry token 7 hari (`SANCTUM_EXPIRATION`), CSP + security headers, pesan API Indonesia; lihat `docs/qa/qc-report-round2.md`. |
| 11 | Dokumentasi API (OpenAPI/Postman) | ✅ | `docs/api/katalog.postman_collection.json`. |
| 12 | Traceability requirement → kode → test | ✅ | Tabel di `README.md`. |
| 13 | Catatan penggunaan AI | ✅ | `AI_USAGE.md` di root repo. |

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
| **P2** | Screenshot + video (live demo ditutup) | Pembeda saat screening tanpa perlu deployment | 1–2 jam |
| **P2** | README traceability + API collection + AI usage log | Memudahkan reviewer menilai | 1–2 jam |

> **Update 18 Des 2026:** semua item P0 dan P1 selesai. Live demo ditutup karena tidak diminta; item P2 yang tersisa hanya video demo (opsional).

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

- [x] Network tab menunjukkan request `GET /api/equipments` saat halaman daftar dibuka.
- [x] Tidak ada baris peralatan yang di-render server-side di HTML awal.
- [x] Data dari API tampil lengkap: kode, nama, kategori, status, waktu update.
- [x] Viewer tidak melihat tombol tambah/edit/hapus; admin melihatnya.
- [x] 401 mengarah ke login; 500/offline menampilkan state gagal + retry.
- [x] Data kosong menampilkan empty state yang sesuai.
- [x] Tidak ada error console; tidak ada XSS saat nama peralatan berisi karakter HTML.
- [x] `php artisan test` tetap lulus.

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

- [x] Saat request lambat, loading terlihat dan tabel lama tidak menumpuk.
- [x] Saat server dimatikan/DevTools offline, state error muncul, bukan halaman kosong.
- [x] Tombol retry benar-benar memuat ulang data.
- [x] State empty dan error tidak saling tumpang tindih.
- [x] Pesan status dibacakan screen reader (`aria-live`).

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

**Keputusan (18 Des 2026): Opsi B** - soft delete dipertahankan untuk jejak audit, kode tetap unik global, dan unique index database dipulihkan. Validasi memakai `Rule::unique(...)->ignore(...)` tanpa filter `deleted_at`.

**Acceptance criteria:**

- [x] Create dengan kode duplikat → 422 dan tidak ada baris baru.
- [x] Update ke kode milik peralatan lain → 422.
- [x] Update tanpa mengganti kode → 200/redirect sukses.
- [x] Database menolak duplikat (unique index aktif).
- [x] Test lama yang bertentangan diperbarui; seluruh test lulus.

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

- [x] Field wajib kosong (kode/nama/kategori) → 422 dengan error per field.
- [x] Update ke kode milik peralatan lain → 422.
- [x] Duplikat kode lewat form web → kembali dengan error validasi dan old input.
- [x] Guest `GET /api/equipments` → 401 JSON.
- [x] Viewer `GET /api/equipments` → 200; viewer `POST/PUT/DELETE` → 403.
- [x] Admin `GET /api/equipments` → 200 dan struktur `data[].category` benar.
- [x] Setelah delete, data tidak muncul di list API (sesuai keputusan soft delete).
- [x] Halaman daftar memuat fetch API (diverifikasi manual di browser).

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
| 1 | Guest membuka web | Buka `/equipments` tanpa login | Redirect ke `/login` | [x] QA |
| 2 | Guest memanggil API | `GET /api/equipments` tanpa token | 401 JSON | [x] QA |
| 3 | Login admin | Login `admin@kantor.com` / `password` | Masuk ke daftar; nama & role tampil | [x] QA |
| 4 | Daftar admin | Buka `/equipments` | Data tampil dari API; tombol tambah/edit/hapus ada | [x] QA + browser |
| 5 | Tambah valid | Isi kode, nama, kategori, status → simpan | Sukses, data muncul, pesan sukses | [x] QA |
| 6 | Tambah field kosong | Kosongkan kode/nama/kategori → simpan | Ditolak; pesan validasi per field; input lama tetap | [x] test API; form web belum diuji langsung |
| 7 | Tambah kode duplikat | Pakai kode yang sudah ada → simpan | Ditolak; pesan “kode sudah dipakai” | [x] QA + test |
| 8 | Ubah tanpa ganti kode | Edit nama/kategori/status, kode tetap → simpan | Berhasil; tidak ada error unik | [x] QA |
| 9 | Ubah ke kode milik data lain | Ganti kode menjadi kode peralatan lain → simpan | Ditolak 422/error validasi | [x] test |
| 10 | Hapus — batal | Klik hapus → modal → Batal | Data tetap ada | [x] browser QC round 2 |
| 11 | Hapus — konfirmasi | Klik hapus → modal → Hapus | Data hilang dari daftar; pesan sukses | [x] QA lewat HTTP; modal belum diuji ulang |
| 12 | Viewer daftar | Login viewer | Data terlihat; tidak ada tombol tambah/edit/hapus | [x] QA + browser |
| 13 | Viewer paksa URL | Buka `/equipments/create` dan `/equipments/{id}/edit` | 403 | [x] QA + browser |
| 14 | Viewer paksa backend | POST/PUT/DELETE ke route web/API | 403; data tidak berubah | [x] QA |
| 15 | Empty state | Kosongkan data (DB fresh) lalu buka daftar | Pesan “Belum ada peralatan” + CTA sesuai role | [x] browser (filter tanpa hasil) |
| 16 | Load failure | Matikan server atau DevTools offline, buka/retry daftar | State gagal + tombol coba lagi | [x] browser (fetch gagal disimulasikan) |
| 17 | Sesi habis | Hapus cookie/expire session lalu buka daftar | Diarahkan ke login, bukan data kosong | [x] browser QC round 2 (token invalid → /login) |
| 18 | Logout | Klik keluar | Kembali ke login; route terproteksi tidak bisa diakses | [x] QA |

> Status diisi berdasarkan bukti: `QA` = `docs/qa/manual-crud.ps1`, `test` = feature test, `browser` = uji browser dengan screenshot. Baris tanpa tanda centang belum diuji langsung dan tetap menjadi sisa pekerjaan verifikasi.

### 7.4 Checklist Responsif & UX

Uji minimal pada viewport:

- 360×640 (ponsel kecil)
- 390×844 (ponsel umum)
- 768×1024 (tablet)
- 1440×900 (desktop)

Yang diperiksa:

- [x] Tidak ada horizontal scroll halaman; tabel boleh scroll di dalam `.table-responsive`. (360/390/768/1440)
- [x] Tombol tambah/edit/hapus tetap dapat dijangkau di layar kecil. (modal 360 muat, tombol terlihat)
- [x] Form full-width, label dan error tidak terpotong. (390px; error 422 berada di dalam viewport)
- [x] Modal konfirmasi muat di layar ponsel; tombol Batal/Hapus terlihat. (360 & 390)
- [x] Header/nav tidak pecah atau tumpang tindih. (lebar header tidak melebihi viewport)
- [x] Teks status dan kode tidak overflow. (main tanpa overflow)
- [x] Fokus keyboard terlihat; modal bisa ditutup dengan Esc. (outline 2px terukur; Esc lulus)
- [x] Kontras teks cukup; target sentuh tombol memadai. (Lighthouse a11y 100; semua target ≥ 24x24)
- [x] Tidak ada error console di Chrome/Edge/Firefox. (ketiganya diuji; favicon 404 diperbaiki)

### 7.5 Bukti yang dikumpulkan

- [x] Screenshot desktop daftar admin.
- [x] Screenshot desktop daftar viewer (tanpa aksi tulis).
- [x] Screenshot mobile daftar + form.
- [x] Screenshot 403 viewer.
- [x] Screenshot 401 API (curl/Postman).
- [x] Screenshot state loading, empty, error.
- [x] Output `php artisan test`.
- [x] Catatan perangkat/browser.

---

## 8. Rekomendasi Pembeda untuk Rekrutmen

Diurutkan dari yang paling berdampak.

| # | Rekomendasi | Kenapa membedakan | Effort |
|---|---|---|---|
| 1 | **Tuntaskan gap API-driven list lebih dulu** | Ini requirement eksplisit; banyak kandidat mungkin hanya server-render. | M |
| 2 | **Buat README dengan traceability matrix** requirement → file → test | Reviewer bisa menilai dalam <5 menit tanpa menebak. | S |
| 3 | ~~Sediakan live demo~~ (ditutup) | Tidak diminta; CI/CD sudah ada sebagai inisiatif tambahan. | - |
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

1. Buka aplikasi lokal, login admin.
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
| Hari 2 sore | Video demo (opsional) + buffer | 1–2 jam |

Total realistis: **12–15 jam kerja**. Jika waktu <8 jam, kerjakan P0 saja dan lewati fitur ekstra.

---

## 10. Definition of Done

- [x] Halaman daftar benar-benar fetch `GET /api/equipments`; tidak ada baris server-rendered.
- [x] Session auth untuk fetch bekerja (tidak 401 setelah login).
- [x] Loading, empty, error, retry, dan 401 state berfungsi (401 diuji dengan respons palsu di browser).
- [x] Kode unik dijamin validasi **dan** database; update tanpa ganti kode berhasil.
- [x] Viewer mendapat 403 di backend untuk semua aksi tulis (web + API).
- [x] Tiga test wajib lulus; test tambahan penting lulus.
- [x] CRUD manual lengkap diuji; bukti screenshot/terminal tersimpan.
- [x] Tampilan desktop dan ponsel diperiksa (360/390/768/1440 + emulasi iPhone 13 Chromium); spot-check device fisik disarankan.
- [x] Konfirmasi hapus: modal diuji ulang di QC round 2 (batal, konfirmasi, Esc).
- [x] Pesan validasi/sukses/gagal/empty tampil jelas.
- [x] `vendor/bin/pint --test` lulus.
- [x] `git status` bersih; commit history rapi.
- [x] README diperbarui (cara jalan, akun, API, test, screenshot, traceability).
- [x] Live demo: tidak diperlukan (ditutup; deployment bukan scope).
- [x] `AI_USAGE.md` diisi jujur.

---

## 11. Penggunaan AI — OpenCode + OpenRouter (Free Tier)

AI cocok dipakai sebagai **co-pilot**, bukan pengganti verifikasi. Setup yang dipakai: **OpenCode** sebagai agent/harness dan **OpenRouter** sebagai penyedia akses model gratis. Dengan free tier, batasi tugas agar tidak kena rate limit/context.

**Model gratis (dicek 18 Desember 2026; daftar bisa berubah kapan saja):**

Di OpenCode (pilih lewat `/models`, model `opencode/<id>`):

- `SubQ Savant 1.4 Free` - dipakai di sesi pengerjaan ini.
- `DeepSeek V4.1 Flash Free`, `Hy4 flash Free`, `MiMo-V2.6-Flash Free`
- `Nemotron 3.5 Lightning Free`, `Nemotron 3.5 Super VL Free`
- `Muse Ember 1.1 Free`, `Flint 1.1 Free`
- `Big Pickle`, `Iceman Free`
- `Jev 1.13 Free` - model keputusan, bukan model chat.
- Model gratis terbatas lain yang muncul di daftar: `GLM-5.3-Flash Free`, `MiniMax M3.1 Flash Free`, `Nemotron 3 Ultra Free`, `Inkling 2 Small Free`, `Beam Free`, `LongCat 2.5 Free`.

Di OpenRouter (ID bertanda `:free`, atau router `openrouter/free`):

- `openrouter/free` - otomatis memilih model gratis yang cocok.
- `nvidia/nemotron-3-ultra-550b-a55b:free`, `nvidia/nemotron-3.5-super-vl:free`, `nvidia/nemotron-3.5-lightning:free`
- `z-ai/glm-5.3:free`, `recursive/flint-v1.1:free`, `liquid/lfm-3-1.7b:free`
- `google/gemma-4-31b-it:free`, `google/gemma-4-26b-a4b-it:free`
- `scaledown/toolcall:free`, `scaledown/toolcall-fast:free`, `nvidia/nemotron-3-nano-omni-30b-a3b-reasoning:free`
- `perplexity/pplx-decider-v1.3:free` - model keputusan.

**Batasan yang perlu diketahui:**

- OpenRouter free tier: sekitar 20 request/menit dan 50 request/hari; naik ke 1.000/hari setelah membeli kredit $10.
- OpenCode tidak mempublikasikan kuota tetap; beberapa model punya batas harian sendiri (`SubQ Savant 1.4 Free`, `Muse Ember 1.1 Free`, `LongCat 2.5 Free`, dll).
- Kebijakan data berbeda per model: sebagian zero-retention, sebagian menyimpan dan boleh memakai data untuk perbaikan model. Jangan kirim kredensial atau data sensitif.
- Daftar model gratis berubah tanpa pemberitahuan. Cek `opencode.ai/docs/console/models` dan `openrouter.ai/models?max_price=0` sebelum demo.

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

Cantumkan juga batasan: akses gratis lewat OpenRouter di OpenCode, model yang dipakai, dan bagian mana yang direview/diubah manusia. Ini justru menunjukkan proses berpikir, bukan kelemahan.

---

## 12. Keputusan yang Perlu Diambil

1. **Kode unik:** diputuskan **Opsi B** - kode unik global, unique index database dipulihkan, soft delete dipertahankan.
2. **Soft delete:** dipertahankan untuk jejak audit; kode tidak bisa dipakai ulang.
3. **Fitur ekstra:** CRUD kategori, halaman detail, dan filter dipertahankan karena stabil dan sudah dites.
4. **Target demo:** tidak diperlukan; ditutup. Deployment bukan bagian tugas, dan CI/CD adalah inisiatif tambahan.
5. **Batas waktu:** P0 dan P1 selesai. Live demo ditutup; video demo opsional dan narasi suara dilewati (sampel bisu otomatis sudah ada).

---

## 13. Catatan Teknis Terbaru

- `php artisan test`: **31 test / 165 assertion lulus**.
- `vendor/bin/pint --test`: lulus.
- `git status`: bersih. Commit QC round 2: `597b4e6` (fix) dan `46648e8` (docs); belum di-push. Commit sebelumnya: `7321991` (fitur) dan `2cfc2ed` (dokumentasi).
- CI: `.github/workflows/tests.yml` tersedia, belum dieksekusi di GitHub.
- `.env` lokal memakai MySQL dan `APP_LOCALE=id`; `.env` tidak di-commit.
- Seeder idempotent (`firstOrCreate`).
- API memakai bearer token stateless (`statefulApi()` tidak dipakai) di branch full-consumption; fetch dari halaman Blade mengirim `Authorization: Bearer` dari `sessionStorage` (terverifikasi di browser).
- Unique index `equipment.code` aktif; soft delete dipertahankan.
- Login dibatasi 5 percobaan per menit.
- QC round 2 (18 Des 2026): 31 test / 165 assertion, Pint lulus, 8 file JS valid; laporan di `docs/qa/qc-report-round2.md`.
- Tooling global mesin: Playwright 1.66.1 + Chromium dan Chrome DevTools MCP 1.17.0; execution policy PowerShell `CurrentUser` = `RemoteSigned`. Panduan: `docs/qa/video-recording.md`.
- Browser smoke: `docs/qa/browser-smoke.cjs` (16 pemeriksaan Playwright, exit 0/1) lulus.
- UI checklist: `docs/qa/ui-checklist.cjs` (16 pemeriksaan: state, form mobile 422, fokus, target sentuh, Chromium/Edge/Firefox) lulus.
- Responsif: viewport 360/390/768/1440 + emulasi iPhone 13 Chromium lulus tanpa overflow; screenshot di `docs/qa/screenshots/round2/responsive/`.
- A11y diperbaiki: indikator fokus 2px dan target sentuh `.link-action` ≥ 24px; favicon SVG ditambahkan untuk menghilangkan 404 di Edge.
- Sisa verifikasi: spot-check mobile di device asli, pagination API (keputusan produk), dan E2E/CI browser (opsional). Narasi video dilewati.

---

## 14. Penutup

Requirement inti sudah terpenuhi: halaman daftar mengambil data dari REST API, akses tulis dibatasi backend, kode unik dijaga validasi dan database, serta tiga skenario test wajib lulus bersama bukti QA. Sampel video demo bisu sudah tersedia; narasi suara dilewati karena tidak diminta. Sisa opsional: spot-check visual di ponsel asli.

---

## 15. Status Akhir Pengerjaan

| Area | Status | Bukti |
|---|---|---|
| API-driven daftar peralatan | Selesai | `equipment-list.js`, Network tab 200, `PLAN.md` §4.1 |
| State loading/empty/error/retry/401 | Selesai | Screenshot `docs/qa/screenshots/` |
| Kode unik + unique index | Selesai | Migration restore, 31 test lulus |
| Pembatasan viewer di backend | Selesai | Test 403 web/API + browser |
| Audit endpoint Equipment/Category | Selesai | `docs/qa/api-endpoints.md` (43 pemeriksaan, 2 bug diperbaiki) |
| Kategori via seeder | Selesai | `DatabaseSeeder` idempotent |
| Validasi & pesan Indonesia | Selesai | `lang/id`, `APP_LOCALE=id` |
| Test otomatis | Selesai | 31 test / 165 assertion |
| Uji CRUD HTTP | Selesai | 28 pemeriksaan lulus |
| Tampilan desktop | Selesai | Screenshot admin/viewer |
| Tampilan ponsel | Selesai (emulasi) | 24/24 PASS di iPhone 13, Pixel 5, Galaxy S9+, iPad Mini via Playwright; device fisik/Safari belum diuji |
| CI | Selesai (file) | Belum dijalankan di GitHub |
| Format kode & commit | Selesai | Pint lulus; QC round 2 di-commit (`597b4e6`, `46648e8`), belum di-push |
| Video demo | Selesai (opsional) | `docs/qa/record-demo.cjs`; sampel bisu tersedia, narasi suara dilewati |
| Live demo | Tidak diperlukan (ditutup) | Deployment bukan scope; CI/CD ekstra sudah ada |
| Modal konfirmasi & sesi habis | Selesai | Diuji ulang di QC round 2 (batal, konfirmasi, Esc, 401 redirect) |
| Tool QA global | Selesai | Playwright 1.66.1, Chrome DevTools MCP 1.17.0, `RemoteSigned` |
| QC round 2 | Selesai | 31 test / 165 assertion; `docs/qa/qc-report-round2.md` |
| Pagination API | Selesai | `page`/`per_page` + meta, kontrol halaman UI, runtime 12/12 PASS |

Detail per task dan cara menjalankannya ada di `TASKS.md`.
