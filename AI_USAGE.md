# Catatan Penggunaan AI

Dokumen ini mencatat bagian mana yang dikerjakan dengan bantuan AI, bagaimana hasilnya diverifikasi, dan bagian mana yang tetap membutuhkan manusia.

## Ringkasan

- **Tanggal sesi:** 18 Desember 2026
- **Lingkungan:** OpenCode (agent) + OpenRouter (akses model gratis / free tier)
- **Model gratis:** sesi ini memakai `SubQ Savant 1.4 Free` dari OpenCode; OpenRouter menyediakan model `:free` (mis. `openrouter/free`, `z-ai/glm-5.3:free`) sebagai alternatif. Daftar lengkap di `PLAN.md` §11.
- **Tujuan:** audit repo, menyusun plan, implementasi gap, menulis test, QA, dan dokumentasi.
- **Prinsip:** AI dipakai sebagai co-pilot; setiap perubahan diverifikasi dengan `php artisan test`, `vendor/bin/pint --test`, atau pemeriksaan browser.

## Log per area

| Area | Kontribusi AI | Verifikasi manusia/mesin |
|---|---|---|
| Perencanaan | Audit repo, `PLAN.md`, `TASKS.md`, prioritas P0/P1/P2 | Scope dan keputusan bisnis ditinjau kandidat |
| API-driven list | Frontend API-first dengan bearer token, refactor controller, `equipment-list.js`, state loading/empty/error/retry/401 | 31 feature test + browser (fetch 200, tanpa error console) |
| Integritas kode | Migration unique index, validasi tanpa `whereNull`, test duplikat dan update | `php artisan test` dan `php artisan migrate` |
| Test | Test field wajib, update ke kode lain, duplikat web, struktur respons | 31 test / 165 assertion lulus |
| QA | Skrip HTTP `docs/qa/manual-crud.ps1`, 28 pemeriksaan, screenshot browser | Output mentah di `docs/qa/manual-crud-raw.txt` |
| Responsif | Review CSS, simulasi media query mobile, menemukan bug selector `td` | Screenshot dan catatan di `docs/qa/responsive.md`; spot-check device mode disarankan |
| Dokumentasi | README, koleksi Postman, skrip demo, panduan deploy | Ditinjau kandidat sebelum submit |
| Format & CI | Pint, workflow GitHub Actions | `pint --test` lulus; CI belum dijalankan sampai di-push |

## Yang tetap dikerjakan manusia

- Merekam video demo bernarasi (dilewati; video hanya opsional).
- Melakukan deploy live demo dan menyediakan akun demo.
- Spot-check tampilan di device mode ponsel asli.
- Menentukan keputusan bisnis (misalnya strategi soft delete vs kode unik).
- Review akhir dan penilaian estetika.

## Prompt yang dipakai (ringkas)

1. "Buatkan 1 dokumen plan sesuai requirement..."
2. "Dari PLAN.md, buatkan task list yang perlu diperbaiki dan dikerjakan AI model."
3. "Tambahkan file anchoring ke TASKS.md."
4. "Kerjakan semuanya; stop di bagian HUMAN dan beri reminder."
5. "Update dokumentasi untuk task yang sudah selesai."

## Higiene

- Tidak ada kredensial, token, atau data pribadi yang dikirim ke prompt.
- `.env` tidak ikut di-commit.
- Kode hasil AI tidak diterima begitu saja: setiap batch dijalankan terhadap test suite dan diperiksa diff-nya.

## Template untuk sesi AI lain

| Tanggal | Alat/model | Tugas | Prompt ringkas | Output yang dipakai | Verifikasi |
|---|---|---|---|---|---|
| (isi) | (mis. OpenRouter free tier via OpenCode) | (isi) | (isi) | (isi) | (isi) |

> Catatan: akses model gratis lewat OpenRouter di OpenCode bisa memiliki batas konteks/rate limit. Pecah tugas menjadi bagian kecil, jangan menempelkan secret, dan selalu verifikasi output.
