# Task List Eksekusi AI

Turunan dari `PLAN.md`. Setiap task punya tujuan, file target, acceptance criteria, dan cara verifikasi.

**Legenda kesiapan AI:**

| Label | Arti |
|---|---|
| `AI-READY` | AI bisa mengerjakan end-to-end; hasil cukup diverifikasi dengan test/command. |
| `AI+REVIEW` | AI boleh mengerjakan, tetapi hasil visual/keputusan perlu direview manusia. |
| `HUMAN` | Hanya jika benar-benar butuh akses manusia: rekaman video/narasi dan deployment dengan kredensial. |

**Aturan kerja untuk AI:**

1. Kerjakan berurutan sesuai batch di §0; jangan lompat ke P2 sebelum P0 selesai.
2. Satu task = satu perubahan fokus; jangan refactor file di luar daftar tanpa alasan.
3. Selalu jalankan `php artisan test` sebelum menyatakan task selesai.
4. Jangan menyentuh `.env` asli atau kredensial; gunakan `.env.example`.
5. Jangan menghapus fitur ekstra kecuali diminta eksplisit oleh manusia.
6. Laporkan: file yang diubah, command yang dijalankan, hasil test, dan sisa risiko.

**Baseline awal:** 17 test / 89 assertion.
**Status 19 Des 2026:** 23 test / 126 assertion lulus; 17 dari 19 task selesai. T18 versi singkat sudah direkam; versi bernarasi dan T19 (live demo) menunggu/opsional.

---

## 0. Urutan Eksekusi yang Disarankan

| Batch | Task | Kesiapan | Catatan |
|---|---|---|---|
| **Batch 1 (P0)** | T01, T02, T03, T04 | `AI-READY` + `AI+REVIEW` | Gap utama: daftar via API. T02-T04 bisa dikerjakan berurutan dalam satu sesi. |
| **Batch 2 (P0)** | T05 | `AI+REVIEW` | Diputuskan Opsi B: soft delete tetap, kode unik global. |
| **Batch 3 (P1)** | T06, T07, T08, T09 | `AI-READY` | Test tambahan, lokalisasi, seeder, formatting. |
| **Batch 4 (P1)** | T10 | `AI-READY` | AI menjalankan commit; diff dan pesan direview manusia. |
| **Batch 5 (P2)** | T11, T12, T13, T14 | `AI-READY` / `AI+REVIEW` | CI, dokumentasi, koleksi API, hardening. |
| **Batch 6 (P2)** | T15 | `AI+REVIEW` | Layout kartu mobile; perlu cek visual. |
| **Batch 7 (QA)** | T16, T17 | `AI-READY` / `AI+REVIEW` | AI menjalankan uji HTTP/browser dan menyusun bukti; manusia spot-check visual. |
| **Batch 7 (Presentasi)** | T18, T19 | `DONE` / `HUMAN` | T18 versi singkat selesai; narasi dan T19 butuh manusia. |

**Keputusan Batch 2:** strategi kode unik sudah dipilih (Opsi B, lihat T05).

---

## 0.1 Peta Anchor File per Task

> Nomor baris adalah snapshot audit 18 Desember 2026. Jika file berubah, cari **simbolnya** (nama method/class/string), jangan menebak dari nomor baris.

**Aturan anchoring untuk AI:**

1. Hanya ubah file dengan aksi `EDIT` atau `NEW` pada task yang sedang dikerjakan.
2. File beraksi `REFERENCE` hanya boleh dibaca untuk konteks, bukan diubah.
3. Jangan menyentuh `.env` asli; gunakan `.env.example`.
4. Jika anchor tidak ditemukan karena kode sudah berubah, berhenti dan laporkan daripada menebak.
5. Setelah edit, jalankan verifikasi yang tertulis di task.

| Task | File dan anchor | Aksi |
|---|---|---|
| T01 | `bootstrap/app.php` — `withMiddleware()` L15, `alias()` L16<br>`config/sanctum.php` — `'stateful'` L21, `'guard'` L40<br>`.env.example` — tambah `SANCTUM_STATEFUL_DOMAINS` | EDIT |
| T02 | `app/Http/Controllers/Web/EquipmentController.php` — `index()` L22, `paginate()` L28, `getSummaryStats()` L29, `return view(...)` L32<br>`routes/web.php` — `equipments.index` L26<br>`tests/Feature/EquipmentWebTest.php` — test viewer L48, test admin L91 | EDIT |
| T03 | `resources/views/equipments/index.blade.php` — `page-head` L6, `meta-strip` L17, `isEmpty()` L71, `table-responsive` L83, `@foreach ($equipments)` L96, trigger `#confirmDialog` L121<br>`resources/views/layouts/app.blade.php` — script L81-L83 | EDIT |
| T04 | `public/js/equipment-list.js` — file baru<br>`resources/views/equipments/index.blade.php` — container state (hasil T03)<br>`resources/views/layouts/app.blade.php` — script L81-L83<br>`public/js/katalog.js` — modal konfirmasi L20-L30 (REFERENCE)<br>`routes/api.php` — `GET /equipments` L19 (REFERENCE)<br>`app/Http/Controllers/Web/EquipmentController.php` L32 — sumber flag role | NEW + EDIT |
| T05 | `database/migrations/2026_12_18_030922_drop_unique_code_from_equipment_table.php` — `up()` L14, `dropUnique` L17, `index` L18, `down()` L25<br>`app/Http/Requests/StoreEquipmentRequest.php` — `code` L19-L23<br>`app/Http/Requests/UpdateEquipmentRequest.php` — `code` L19-L25<br>`tests/Feature/EquipmentApiTest.php` — reuse test L105, L139<br>`tests/Feature/EquipmentWebTest.php` — reuse test L137<br>`app/Models/Equipment.php` — `SoftDeletes` (REFERENCE) | EDIT + NEW migration |
| T06 | `tests/Feature/EquipmentApiTest.php` — guest L16, duplikat L52, viewer L75<br>`tests/Feature/EquipmentWebTest.php` — viewer L48, admin L91<br>`app/Http/Requests/StoreEquipmentRequest.php` L15 (REFERENCE)<br>`app/Http/Requests/UpdateEquipmentRequest.php` L15 (REFERENCE) | EDIT test |
| T07 | `lang/id/validation.php` — file baru<br>`.env.example` — `APP_LOCALE`<br>`app/Http/Requests/*.php` — `attributes()`<br>`resources/views/equipments/_form.blade.php` — `@error` (REFERENCE)<br>`resources/views/auth/login.blade.php` — `$errors->first()` (REFERENCE) | NEW + EDIT |
| T08 | `database/seeders/DatabaseSeeder.php` — user L15, L23; kategori L31-L39 | EDIT |
| T09 | Semua file PHP di `app/`, `bootstrap/`, `database/`, `tests/`, `routes/`, `config/` | EDIT format |
| T10 | `.gitignore` (REFERENCE)<br>`git status` / `git diff` | RUN (git) |
| T11 | `.github/workflows/tests.yml` — file baru<br>`composer.json` — script `test` (REFERENCE)<br>`phpunit.xml` — env testing (REFERENCE) | NEW |
| T12 | `README.md` — bagian instalasi, API, test, troubleshooting<br>`PLAN.md` §4, §7.1 (REFERENCE) | EDIT |
| T13 | `docs/api/katalog.postman_collection.json` atau `docs/api/openapi.yaml` — file baru<br>`routes/api.php` L19-L30 (REFERENCE) | NEW |
| T14 | `routes/web.php` — login L18<br>`routes/api.php` — login L10<br>`config/sanctum.php` — `'expiration'` L53<br>`bootstrap/app.php` L15-L23 | EDIT |
| T15 | `resources/views/equipments/index.blade.php` — markup daftar (hasil T03)<br>`public/css/katalog.css` — `.table`, `.row-actions`, media query 575.98px<br>`public/js/equipment-list.js` — render baris (hasil T04) | EDIT |
| T16 | `docs/qa/manual-crud.md` - file baru<br>`PLAN.md` §7.3 (REFERENCE) | RUN + NEW docs/qa |
| T17 | `docs/qa/responsive.md` + folder screenshot<br>`PLAN.md` §7.4 (REFERENCE) | RUN + NEW docs/qa |
| T18 | Video demo (link di README)<br>`PLAN.md` §8.2 (REFERENCE) | DONE (video singkat) |
| T19 | URL demo + akun demo di README<br>`Dockerfile`, `k8s/` (REFERENCE) | HUMAN (deploy) |

---

## 1. Batch 1 - P0: Halaman Daftar API-Driven

### T01 - Aktifkan autentikasi session untuk endpoint API

- **Kesiapan:** `AI-READY`
- **Prioritas:** P0 (blocker T04)
- **Tujuan:** `fetch('/api/equipments')` dari halaman Blade yang sudah login memakai session cookie, bukan 401.

**File target:**

- `bootstrap/app.php`
- `.env.example` (tambah komentar `SANCTUM_STATEFUL_DOMAINS`)
- `config/sanctum.php` (hanya jika perlu penyesuaian)

**Langkah:**

1. Tambahkan `$middleware->statefulApi();` di `withMiddleware()` pada `bootstrap/app.php`.
2. Pastikan domain stateful mencakup `localhost:8000`, `127.0.0.1:8000`, dan domain demo nanti.
3. Pastikan `config/sanctum.php` tetap memakai `'guard' => ['web']`.
4. Jangan mengubah perilaku token bearer untuk konsumen API eksternal.

**Acceptance criteria:**

- [ ] Login web berhasil, lalu `GET /api/equipments` dari browser mengembalikan 200 JSON.
- [ ] Tanpa login, `GET /api/equipments` tetap 401 JSON.
- [ ] `POST /api/login` dengan email/password tetap mengembalikan bearer token.
- [ ] `php artisan test` tetap 17 test lulus.

**Verifikasi:**

```bash
php artisan test
php artisan route:list --path=api/equipments -v
```

Cek manual di browser: buka `/equipments` setelah login, lihat Network tab.

---

### T02 - Hentikan render daftar dari server, kirim data untuk fetch

- **Kesiapan:** `AI-READY`
- **Prioritas:** P0 (dikerjakan bersama T03/T04)
- **Tujuan:** Controller tidak lagi mengambil daftar peralatan dari database untuk halaman daftar.

**File target:**

- `app/Http/Controllers/Web/EquipmentController.php`
- Test terkait di `tests/Feature/EquipmentWebTest.php` (sesuaikan assertion yang bergantung pada HTML server-rendered)

**Langkah:**

1. Di `index()`, hapus pemanggilan `equipmentService->paginate()` dan `getSummaryStats()` untuk kebutuhan tabel.
2. Tetap kirim `$categories` untuk form filter (jika filter dipertahankan) dan `$apiUrl = route('api.equipments.index')` atau `url('/api/equipments')`.
3. Jika filter/search dipertahankan, kirim nilai filter awal sebagai query string ke JS; jika tidak, hapus parameter terkait dari controller dan view.
4. Pastikan route web `/equipments` tetap dilindungi `auth`.

**Acceptance criteria:**

- [ ] HTML awal `/equipments` tidak lagi berisi baris data peralatan.
- [ ] Controller tetap mengembalikan view dengan status 200.
- [ ] Tidak ada variabel Blade yang hilang (cek `index.blade.php`).
- [ ] Test web yang relevan diperbarui dan lulus.

**Verifikasi:**

```bash
php artisan test tests/Feature/EquipmentWebTest.php
```

---

### T03 - Ubah `index.blade.php` menjadi kerangka dengan state container

- **Kesiapan:** `AI-READY`
- **Prioritas:** P0
- **Tujuan:** Halaman menyediakan container untuk JS: loading, empty, error, data, retry.

**File target:**

- `resources/views/equipments/index.blade.php`
- `resources/views/layouts/app.blade.php` (untuk `@stack('scripts')` jika dipakai)

**Langkah:**

1. Hapus `@foreach ($equipments as $item)` dan tabel server-rendered.
2. Pertahankan header halaman, tombol tambah (khusus admin), dan panel filter jika diputuskan dipertahankan.
3. Tambahkan container:
   - `[data-equipment-index]` dengan `[data-api-url="{{ $apiUrl }}"]`
   - `[data-state-loading]` berisi skeleton/spinner + teks "Memuat data peralatan..."
   - `[data-state-empty]` (tersembunyi default)
   - `[data-state-error]` dengan `[data-error-message]` dan `[data-retry]`
   - `[data-rows]` (tbody/container)
4. Tambahkan `<noscript>` yang menjelaskan daftar membutuhkan JavaScript atau arahkan ke API.
5. Tambahkan `aria-live="polite"` dan `aria-busy` pada area status.
6. Tambahkan `@push('scripts')` untuk memuat `equipment-list.js` dengan `defer`.

**Acceptance criteria:**

- [ ] HTML awal hanya berisi kerangka + state, bukan data.
- [ ] Elemen state punya atribut data yang jelas dan unik.
- [ ] Tidak ada error Blade saat render.
- [ ] Tampilan tanpa JS tetap memberi pesan yang masuk akal.

**Verifikasi:**

```bash
php artisan test
```

Buka `/equipments` (manual, setelah T04).

---

### T04 - Buat `equipment-list.js`: fetch, render, state, retry, 401

- **Kesiapan:** `AI+REVIEW`
- **Prioritas:** P0
- **Tujuan:** Mengambil data dari `GET /api/equipments` dan merender daftar dengan state yang benar.

**File target:**

- `public/js/equipment-list.js` (baru)
- `resources/views/layouts/app.blade.php` atau `index.blade.php` (`@stack('scripts')`)
- Opsional test: `tests/Feature/EquipmentApiTest.php` untuk kontrak JSON

**Langkah:**

1. Ambil `apiUrl` dari `[data-api-url]`.
2. Fetch dengan `headers: { Accept: 'application/json' }`, `cache: 'no-store'`, `credentials: 'same-origin'`.
3. Gunakan `AbortController`; batalkan request sebelumnya saat retry.
4. Tangani status:
   - `200` -> sembunyikan loading/error, render data atau empty state.
   - `401` -> tampilkan pesan sesi berakhir + tautan login; jangan tampilkan data.
   - `403` -> tampilkan pesan akses ditolak.
   - `5xx`/network error -> tampilkan error + tombol retry.
5. Render baris dengan `document.createElement` dan `textContent` (tanpa `innerHTML` dari data API).
6. Tampilkan kolom: kode, nama, kategori, status, waktu update.
7. Render aksi hanya jika user admin. Kirim flag role dari Blade dengan aman, misalnya `data-is-admin="{{ auth()->user()->isAdmin() ? '1' : '0' }}"`.
8. Tombol hapus memakai modal `#confirmDialog` yang sudah ada (`data-action`, `data-label`, `data-text`).
9. Pastikan tombol retry memanggil ulang fungsi load.
10. Jangan memakai jQuery untuk fitur baru ini.

**Acceptance criteria:**

- [ ] Network tab menunjukkan `GET /api/equipments` saat halaman dibuka.
- [ ] Data tampil lengkap dan aman dari XSS (uji nama `<img src=x onerror=alert(1)>`).
- [ ] Loading tampil saat request lambat dan hilang setelah selesai.
- [ ] Empty state tampil saat API mengembalikan `data: []`.
- [ ] Error state + retry tampil saat server mati/offline.
- [ ] 401 mengarahkan ke login atau menampilkan pesan sesi berakhir.
- [ ] Viewer tidak melihat tombol edit/hapus; admin melihatnya.
- [ ] Tidak ada error console.

**Verifikasi:**

```bash
php artisan test
```

Manual: DevTools Network tab, mode offline, login admin vs viewer.

---

## 2. Batch 2 - P0: Integritas Kode Unik

### T05 - Samakan definisi "kode unik" dan pulihkan jaminan database

- **Kesiapan:** `AI+REVIEW`
- **Prioritas:** P0
- **Keputusan:** Opsi B - soft delete dipertahankan, kode tetap unik global dan dijaga unique index database.

**Konteks:** Migration `2026_12_18_030922_drop_unique_code_from_equipment_table.php` menghapus unique index `code`. Validasi hanya mengecek data aktif (`whereNull('deleted_at')`), sehingga kode data soft-deleted bisa dipakai ulang dan duplikat bisa lolos saat request bersamaan.

**Keputusan manusia yang diperlukan:**

- **Opsi A (rekomendasi):** kode unik global; hapus ketergantungan pada soft delete untuk reuse kode.
- **Opsi B:** pertahankan soft delete, tetapi kode tetap unik global.
- **Opsi C:** tetap izinkan reuse kode data terhapus (butuh partial unique index/generated column dan didokumentasikan sebagai penyimpangan requirement).

**File target (untuk Opsi A/B):**

- Migration baru untuk mengembalikan unique index `code`.
- `app/Http/Requests/StoreEquipmentRequest.php`
- `app/Http/Requests/UpdateEquipmentRequest.php`
- `tests/Feature/EquipmentApiTest.php`
- `tests/Feature/EquipmentWebTest.php`

**Langkah (Opsi A/B):**

1. Buat migration baru yang menghapus index biasa lalu menambahkan `unique(['code'])`.
2. Hapus `->whereNull('deleted_at')` dari aturan unique di kedua FormRequest.
3. Pastikan update tetap memakai `->ignore($this->route('equipment'))`.
4. Hapus/ubah test yang menyatakan kode soft-deleted boleh dipakai lagi.
5. Tambahkan test: update ke kode milik peralatan lain -> 422.
6. Pastikan tidak ada data duplikat di database sebelum migration; jika ada, dokumentasikan cara membersihkannya.

**Acceptance criteria:**

- [ ] Create kode duplikat -> 422, tidak ada baris baru.
- [ ] Update ke kode peralatan lain -> 422.
- [ ] Update tanpa mengganti kode -> berhasil.
- [ ] Unique index aktif di database.
- [ ] Semua test lulus setelah test lama disesuaikan.
- [ ] Keputusan A/B/C dicatat di `PLAN.md` atau `README.md`.

**Verifikasi:**

```bash
php artisan migrate
php artisan test
```

---

## 3. Batch 3 - P1: Kualitas

### T06 - Tambah test untuk celah yang belum tercakup

- **Kesiapan:** `AI-READY`
- **Prioritas:** P1

**File target:** `tests/Feature/EquipmentApiTest.php`, `tests/Feature/EquipmentWebTest.php`

**Test yang ditambahkan:**

- [ ] Field wajib kosong (`code`, `name`, `category_id`) -> 422 dengan error per field.
- [ ] Update ke kode milik peralatan lain -> 422.
- [ ] Duplikat kode lewat form web -> kembali dengan error validasi dan old input.
- [ ] Viewer `GET /api/equipments` -> 200.
- [ ] Respons index API punya struktur `data[].category` dan `data[].status`.
- [ ] Guest API -> 401 sudah ada; pastikan tetap ada.

**Acceptance criteria:**

- [ ] Semua test baru lulus.
- [ ] Jumlah test bertambah dan tidak ada test lama yang rusak.

**Verifikasi:**

```bash
php artisan test
```

---

### T07 - Lokalisasi pesan validasi dan UI

- **Kesiapan:** `AI-READY`
- **Prioritas:** P1

**File target:**

- `lang/id/validation.php` (baru)
- `lang/id/auth.php` (baru, jika perlu)
- `.env` / `.env.example` (`APP_LOCALE=id`)
- `config/app.php` jika default locale diubah

**Langkah:**

1. Publish atau buat file bahasa Indonesia untuk validation.
2. Tambahkan atribut manusiawi (`attributes`) untuk `code`, `name`, `category_id`, `status`.
3. Set `APP_LOCALE=id` dan `APP_FALLBACK_LOCALE=en`.
4. Pastikan pesan yang tampil di form dan API berbahasa Indonesia.

**Acceptance criteria:**

- [ ] Form menampilkan pesan Indonesia, misalnya "Kode peralatan wajib diisi." dan "Kode peralatan sudah dipakai."
- [ ] JSON 422 API juga berbahasa Indonesia.
- [ ] Test yang mengandalkan pesan bahasa Inggris (jika ada) disesuaikan.

**Verifikasi:**

```bash
php artisan test
php artisan config:clear
```

---

### T08 - Seeder idempotent

- **Kesiapan:** `AI-READY`
- **Prioritas:** P1

**File target:** `database/seeders/DatabaseSeeder.php`

**Langkah:**

1. Ganti `User::create()` dengan `User::updateOrCreate(['email' => ...], [...])`.
2. Ganti `Category::create()` dengan `Category::updateOrCreate(['name' => ...], [...])`.
3. Jangan menimpa password user yang sudah ada secara tidak sengaja; tentukan perilaku (selalu reset di dev atau hanya saat create) dan dokumentasikan.

**Acceptance criteria:**

- [ ] `php artisan db:seed` dua kali berturut-turut tidak error.
- [ ] Tidak ada duplikat user/kategori.
- [ ] Login akun demo tetap berfungsi setelah seed ulang.

**Verifikasi:**

```bash
php artisan migrate:fresh --seed
php artisan db:seed
php artisan test
```

---

### T09 - Rapikan format kode dengan Pint

- **Kesiapan:** `AI-READY`
- **Prioritas:** P1

**Langkah:**

1. Jalankan `vendor/bin/pint`.
2. Review diff; pastikan hanya formatting.
3. Jalankan test ulang.

**Acceptance criteria:**

- [ ] `vendor/bin/pint --test` lulus.
- [ ] `php artisan test` tetap lulus.
- [ ] Tidak ada perubahan perilaku.

**Verifikasi:**

```bash
vendor/bin/pint --test
php artisan test
```

---

## 4. Batch 4 - P1: Commit

### T10 - Commit perubahan dengan rapi

- **Kesiapan:** `AI-READY`
- **Prioritas:** P1

> AI boleh menjalankan `git add` dan `git commit` setelah diff direview. Jangan pernah men-stage `.env` atau file kredensial.

**Langkah:**

1. Review `git status` dan `git diff`.
2. Pastikan `.env` tidak ikut ter-commit (cek `.gitignore`).
3. Stage file per perubahan, lalu commit dengan pesan deskriptif, misalnya:
   - `feat: ambil daftar peralatan dari endpoint API`
   - `fix: jamin keunikan kode peralatan di database`
   - `test: tambah cakupan validasi dan update kode`

**Acceptance criteria:**

- [ ] `git status` bersih.
- [ ] Setiap commit fokus pada satu perubahan.
- [ ] Tidak ada kredensial di commit.

---

## 5. Batch 5 - P2: Engineering & Dokumentasi

### T11 - CI GitHub Actions

- **Kesiapan:** `AI-READY`
- **Prioritas:** P2

**File target:** `.github/workflows/tests.yml` (baru)

**Langkah:**

1. Workflow: `push` + `pull_request`.
2. Setup PHP 8.3, cache Composer, `composer install`.
3. Copy `.env.example` ke `.env`, `php artisan key:generate`.
4. Jalankan `php artisan test` dan `vendor/bin/pint --test`.

**Acceptance criteria:**

- [ ] YAML valid.
- [ ] Workflow lulus di branch bersih.
- [ ] Gagal jika test atau formatting gagal.

---

### T12 - README: traceability matrix dan bagian demo

- **Kesiapan:** `AI-READY` (screenshot diisi dari hasil T17)
- **Prioritas:** P2

**File target:** `README.md`

**Langkah:**

1. Tambahkan tabel requirement -> implementasi -> bukti test.
2. Tambahkan bagian "Halaman daftar memakai API" dengan cara verifikasi di Network tab.
3. Tambahkan placeholder screenshot desktop/mobile yang nanti diisi dari hasil T17.
4. Perbarui jumlah test dan cara menjalankan.
5. Dokumentasikan keputusan kode unik (A/B/C).

**Acceptance criteria:**

- [ ] Reviewer bisa menemukan bukti setiap requirement dalam <5 menit.
- [ ] Isi README sesuai kondisi kode terbaru.

---

### T13 - Koleksi API (Postman/OpenAPI)

- **Kesiapan:** `AI-READY`
- **Prioritas:** P2

**File target:** `docs/api/katalog.postman_collection.json` atau `docs/api/openapi.yaml` (baru)

**Isi minimal:**

- Login admin dan viewer.
- `GET /api/equipments` (200 dengan token, 401 tanpa token).
- Create/update/delete peralatan sebagai admin.
- Create sebagai viewer (403).
- Create kode duplikat (422).

**Acceptance criteria:**

- [ ] Koleksi bisa diimpor.
- [ ] Variabel `base_url` dan `token` jelas.
- [ ] Contoh respons error terdokumentasi.

---

### T14 - Hardening keamanan ringan

- **Kesiapan:** `AI-READY`
- **Prioritas:** P2 (opsional)

**File target:** `routes/web.php`, `routes/api.php`, `bootstrap/app.php`

**Langkah:**

1. Tambahkan `throttle` pada `POST /login` dan `POST /api/login`.
2. Pertimbangkan masa berlaku token API (`config/sanctum.php` `expiration`).
3. Pastikan route tulis tetap di grup `admin`; jangan hanya mengandalkan UI.
4. Jangan menambah dependensi baru tanpa persetujuan.

**Acceptance criteria:**

- [ ] Login gagal berulang mendapat 429.
- [ ] Test lulus.
- [ ] Perilaku normal tidak berubah.

---

### T15 - Layout kartu untuk daftar di ponsel

- **Kesiapan:** `AI+REVIEW`
- **Prioritas:** P2 (opsional)

**Tujuan:** di bawah breakpoint tertentu, baris tabel berubah menjadi kartu vertikal yang mudah dibaca.

**File target:** `resources/views/equipments/index.blade.php`, `public/css/katalog.css`, `public/js/equipment-list.js`

**Acceptance criteria:**

- [ ] Pada 360px dan 390px tidak perlu scroll horizontal untuk membaca data.
- [ ] Aksi admin tetap terlihat dan bisa disentuh.
- [ ] Desktop tidak berubah.
- [ ] Dicek dengan browser tool atau screenshot; hasil visual direview manusia.

---

## 6. Batch 7 - QA dan Presentasi (AI-assisted)

### T16 - Uji manual CRUD lengkap

- **Kesiapan:** `AI-READY`
- **Prioritas:** P0 (requirement eksplisit)

Gunakan matriks 18 skenario di `PLAN.md` §7.3. Simpan hasil per skenario (lulus/gagal + catatan).

**Cara AI mengerjakan:**

1. Jalankan aplikasi: `php artisan serve` di background (atau gunakan APP_URL yang aktif).
2. Untuk skenario web, ambil halaman form, ekstrak token CSRF, lalu kirim POST/PUT/DELETE dengan cookie session yang sama (PowerShell `Invoke-WebRequest`/`curl.exe`, atau HTTP client lain).
3. Untuk skenario API, login lewat `POST /api/login` dan pakai bearer token.
4. Jika browser tool tersedia di sesi, gunakan untuk skenario yang butuh klik/visual; jika tidak, catat sebagai butuh spot-check manusia.
5. Tulis hasil ke `docs/qa/manual-crud.md`: skenario, perintah, status HTTP, respons ringkas, lulus/gagal.
6. Bug yang ditemukan langsung diperbaiki jika kecil, atau dibuatkan task baru.

**Acceptance criteria:**

- [ ] Semua skenario dicatat.
- [ ] Bug yang ditemukan dibuatkan task baru atau diperbaiki.
- [ ] Bukti tersimpan di `docs/qa/`.
- [ ] Hanya temuan visual/ambigu yang diserahkan ke manusia.

---

### T17 - Cek tampilan desktop dan ponsel

- **Kesiapan:** `AI+REVIEW`
- **Prioritas:** P0 (requirement eksplisit)

Viewport: 360x640, 390x844, 768x1024, 1440x900.

**Cara AI mengerjakan:**

1. Jika browser tool tersedia, buka aplikasi, set viewport, ambil screenshot, dan baca console.
2. Jika tidak tersedia, review CSS/markup responsif (`.table-responsive`, media query 575.98px) dan dokumentasikan bagian yang belum bisa diverifikasi visual.
3. Simpan screenshot di `docs/qa/screenshots/` dan catatan di `docs/qa/responsive.md`.
4. Serahkan hanya penilaian estetika akhir ke manusia.

**Acceptance criteria:**

- [ ] Screenshot desktop daftar admin dan viewer.
- [ ] Screenshot mobile daftar dan form.
- [ ] Screenshot modal konfirmasi di mobile.
- [ ] Tidak ada overflow, elemen terpotong, atau error console.
- [ ] Hasil dicatat di `docs/qa/`.
- [ ] Batasan (mis. browser tool tidak tersedia) ditulis jujur.

---

### T18 - Video demo 2-3 menit

- **Kesiapan:** `HUMAN` (rekaman) + `AI-READY` (persiapan)
- **Prioritas:** P2
- **Status 19 Des 2026:** versi singkat tanpa narasi sudah direkam ulang dan sesuai branch single-endpoint (viewer mendapat 403). Acceptance 2-3 menit bernarasi belum dikerjakan.

Ikuti skrip demo di `PLAN.md` §8.2: login admin, tunjukkan Network tab, tambah, duplikat, edit tanpa ganti kode, hapus + konfirmasi, login viewer, 403, mobile, test.

**Pembagian kerja:** AI menyiapkan skrip, storyboard, urutan langkah, dan teks narasi. Perekaman layar + narasi tetap dilakukan manusia karena butuh suara dan aplikasi yang berjalan di mesin sendiri.

**Acceptance criteria:**

- [ ] Video menunjukkan tiga skenario wajib.
- [ ] Ada bukti request API di Network tab.
- [ ] Durasi 2-3 menit, suara/jelas terbaca.

---

### T19 - Live demo

- **Kesiapan:** `HUMAN` (deploy) + `AI-READY` (persiapan)
- **Prioritas:** P2

**Pembagian kerja:** AI boleh menyiapkan checklist environment, me-review `Dockerfile`/`k8s/`, menulis panduan deploy, dan menyusun command migrasi + seeder. Eksekusi deploy tetap manusia karena butuh akun, kredensial, dan akses infrastruktur.

**Acceptance criteria:**

- [ ] Deploy ke Railway/Render/Fly/VM dengan database.
- [ ] `APP_KEY`, koneksi DB, dan seeder dijalankan.
- [ ] Akun demo tersedia dan password didokumentasikan.
- [ ] URL demo dicek ulang sebelum submit.

---

## 7. Ringkasan Checklist Cepat

### P0 - wajib

- [x] T01 stateful API
- [x] T02 controller index
- [x] T03 kerangka view
- [x] T04 JS fetch + state
- [x] T05 kode unik + unique index (Opsi B: soft delete dipertahankan, kode unik global)
- [x] T16 uji CRUD lewat HTTP (28 pemeriksaan lulus)
- [x] T17 cek desktop/ponsel (desktop visual; mobile simulasi CSS - lihat `docs/qa/responsive.md`)

### P1 - kualitas

- [x] T06 test tambahan (23 test total)
- [x] T07 lokalisasi (`lang/id`, `APP_LOCALE=id`)
- [x] T08 seeder idempotent
- [x] T09 Pint
- [x] T10 commit

### P2 - pembeda

- [x] T11 CI
- [x] T12 README traceability
- [x] T13 koleksi API
- [x] T14 hardening (throttle login)
- [x] T15 layout mobile kartu
- [ ] T18 video demo bernarasi 2-3 menit (versi singkat 29 detik sudah ada di `docs/qa/video/`)
- [ ] T19 live demo (persiapan selesai: `docs/deploy.md`; deploy butuh kredensial manusia)

---

## 8. Definition of Done Global

- [ ] `php artisan test` lulus (jumlah test >= baseline + test baru).
- [ ] `vendor/bin/pint --test` lulus.
- [ ] Halaman daftar terbukti memanggil `GET /api/equipments` di Network tab.
- [ ] State loading, empty, error, retry, dan 401 berfungsi.
- [ ] Kode duplikat ditolak konsisten di web, API, dan database.
- [ ] Viewer mendapat 403 di backend untuk semua aksi tulis.
- [ ] Bukti uji manual dan screenshot tersedia.
- [ ] `git status` bersih dan README diperbarui.
