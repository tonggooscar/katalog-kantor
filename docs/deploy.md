# Panduan Deploy dan Akun Demo

> **Status 18 Des 2026:** DITUTUP. Deployment tidak diminta pada tugas ini; CI/CD adalah inisiatif tambahan dan sudah tersedia. Dokumen ini disimpan sebagai panduan opsional.

Referensi opsional untuk T19 (ditutup). Eksekusi deploy, jika nanti diinginkan, tetap butuh akun, kredensial, dan akses infrastruktur.

## Opsi target

| Target | Cocok untuk | Catatan |
|---|---|---|
| Railway / Render | Demo cepat | Pasang MySQL/PostgreSQL, set env, jalankan migrasi lewat shell/command. |
| Fly.io | Demo dengan Docker | Butuh volume untuk storage jika ada upload. |
| VPS + Docker | Kontrol penuh | Pakai `Dockerfile` yang ada, tambahkan reverse proxy/TLS. |
| Kubernetes | Menunjukkan kemampuan ops | Manifes sudah tersedia di `k8s/`, tetapi belum ada Ingress/TLS dan job migrasi. |

## Environment variable minimum

| Variabel | Nilai demo | Catatan |
|---|---|---|
| `APP_NAME` | `Katalog Kantor` | Tampil di UI. |
| `APP_ENV` | `production` | Jangan `local`. |
| `APP_DEBUG` | `false` | Wajib false agar error tidak membocorkan detail. |
| `APP_KEY` | hasil `php artisan key:generate --show` | Jangan commit. |
| `APP_URL` | URL demo HTTPS | Dipakai Sanctum dan asset URL. |
| `APP_LOCALE` | `id` | Pesan validasi Indonesia. |
| `DB_CONNECTION` | `mysql` / `pgsql` | Sesuai penyedia. |
| `DB_HOST` | host database | Di k8s: `db-laravel`. |
| `DB_PORT` | `3306` / `5432` | |
| `DB_DATABASE` | nama database | |
| `DB_USERNAME` | user database | |
| `DB_PASSWORD` | password kuat | Simpan di secret, bukan repo. |
| `SESSION_DRIVER` | `database` | Tabel session sudah dimigrasi. |
| `SANCTUM_STATEFUL_DOMAINS` | domain demo | Tanpa `https://`, mis. `demo.example.com`. |
| `SESSION_DOMAIN` | domain demo | Sesuaikan cookie. |

## Langkah deploy umum

1. Build image atau deploy source.
2. Set seluruh environment variable di atas.
3. Jalankan:
   ```bash
   php artisan migrate --force
   php artisan db:seed --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
4. Pastikan `storage/` dan `bootstrap/cache/` dapat ditulis.
5. Jika ada file publik dari storage: `php artisan storage:link`.
6. Buka URL demo, login, dan jalankan smoke test.

## Smoke test setelah deploy

- [ ] `GET /login` tampil dan CSS/JS termuat tanpa 404.
- [ ] Login admin berhasil.
- [ ] Halaman daftar memanggil `GET /api/equipments` dan mengembalikan 200.
- [ ] Tambah, ubah tanpa ganti kode, dan hapus berhasil.
- [ ] Kode duplikat ditolak dengan pesan validasi.
- [ ] Login viewer: tombol aksi tidak ada; paksa URL edit -> 403.
- [ ] Guest ke `GET /api/equipments` -> 401 JSON.
- [ ] Logout berhasil.
- [ ] Tampilan ponsel tidak overflow.
- [ ] `APP_DEBUG=false`: halaman error tidak menampilkan stack trace.

## Akun demo

Isi setelah deploy:

| Peran | Email | Password |
|---|---|---|
| Admin | `admin@kantor.com` | (ganti dari default sebelum publik) |
| Viewer | `viewer@kantor.com` | (ganti dari default sebelum publik) |

Seeder memakai `firstOrCreate`, jadi menjalankan ulang tidak menimpa password yang sudah diganti.

## Catatan khusus Kubernetes

Manifes yang ada: `k8s/deployment.yaml`, `k8s/database.yaml`, `k8s/hpa.yaml`.

- Secret `laravel-secret` harus berisi `APP_KEY`, `APP_ENV`, `APP_DEBUG`, `APP_URL`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, dan variabel session/Sanctum.
- Deployment belum menjalankan migrasi otomatis. Jalankan manual:
  ```bash
  kubectl exec -it deploy/laravel-app-deployment -c kontainer-laravel -- php artisan migrate --force
  kubectl exec -it deploy/laravel-app-deployment -c kontainer-laravel -- php artisan db:seed --force
  ```
- Service web masih `NodePort`; untuk demo publik sebaiknya tambahkan Ingress + TLS.
- HPA membutuhkan metrics-server.
- Image `rezamarkus/app-laravel:latest` di manifest harus diganti dengan image hasil build Anda.
- Init container menyalin `public/` ke volume bersama; pastikan asset baru ikut terbawa.
- `Dockerfile` memakai `php:8.5-fpm`. Composer menetapkan `^8.3`, jadi 8.5 kompatibel, tetapi uji dulu di lingkungan Anda.

## Keamanan sebelum demo publik

- [ ] Ganti password akun demo.
- [ ] `APP_DEBUG=false`.
- [ ] `APP_KEY` unik dan tidak dibagikan.
- [ ] Jangan commit `.env` atau secret.
- [ ] Batasi akses database.
- [ ] Hapus data uji yang mengandung informasi nyata.
- [ ] Pertimbangkan masa berlaku token Sanctum untuk demo.

## Rollback

1. Kembalikan deployment ke image sebelumnya.
2. Jika migrasi terakhir bermasalah: `php artisan migrate:rollback --step=1`.
3. Cek log: `storage/logs/laravel.log` atau `kubectl logs`.
