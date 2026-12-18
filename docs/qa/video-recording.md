# Rekaman Video Demo oleh AI Agent

- **Tanggal:** 18 Desember 2026
- **Mesin:** Windows, Node v24.13.0, npm 11.6.2, Chrome stable
- **Status:** Tool terpasang global dan skrip perekam sudah diuji di laptop ini.

## 1. Tool yang tersedia

| Tool | Versi | Lokasi / cara panggil | Kegunaan |
|---|---|---|---|
| Playwright | 1.66.1 | `playwright.cmd` (global npm) | Otomasi browser, screenshot, **rekam video halaman**. |
| Chromium Playwright | 161.0.8219.4 | `%LOCALAPPDATA%\ms-playwright\chromium-1260` | Browser bawaan Playwright untuk rekaman deterministik. |
| Chrome DevTools MCP | 1.17.0 | `chrome-devtools-mcp.cmd` (stdio MCP) | Inspeksi console/network, performance trace, screenshot, emulation, screencast (halaman). |
| Google Chrome | stable | `C:\Program Files\Google\Chrome\Application\chrome.exe` | Browser yang dipakai MCP; juga untuk rekaman layar bergaya manusia. |
| ffmpeg (bawaan Playwright) | v1013 | `%LOCALAPPDATA%\ms-playwright\ffmpeg-1013\ffmpeg-win64.exe` | Hanya WebM/VP9. **Tidak** punya H.264/MP4 atau encoder audio. |

Global npm prefix: `C:\Users\WINDOWS\AppData\Roaming\npm`.

### 1.1 Jebakan wajib diketahui

1. **PowerShell 5.1**: sejak 18 Des 2026 execution policy `CurrentUser` adalah `RemoteSigned`, sehingga shim `.ps1` npm (`npm`, `npx`, `playwright`, `chrome-devtools-mcp`) bisa dipanggil langsung. Varian `.cmd` tetap tersedia sebagai fallback; jika muncul `SecurityError`, jalankan `Get-ExecutionPolicy -List` atau pakai `powershell -ExecutionPolicy Bypass`.
2. **Memakai Playwright dari skrip Node global:** set `$env:NODE_PATH = (npm.cmd root -g)` sebelum `node`. Ini hanya bekerja untuk CommonJS (`require`). Untuk ESM, pakai `createRequire` atau tulis `.cjs`.
3. Playwright global **bukan** dependensi proyek. Jangan tambahkan ke `composer.json`/`package.json` tanpa keputusan pemilik repo.

## 2. Pilihan pendekatan per kebutuhan

| Kebutuhan | Pendekatan yang disarankan | Output | Butuh manusia? |
|---|---|---|---|
| Demo halaman otomatis dan konsisten | `docs/qa/record-demo.cjs` (Playwright `recordVideo`) | WebM 1280x720 + mobile 390x844 | Tidak |
| Video dengan DevTools/Network tab terlihat | Chrome headed dikemudikan agent + Xbox Game Bar (`Win+G`) atau OBS | MP4 + mikrofon | Sebagian (rekam & narasi) |
| Inspeksi interaktif: console, network, trace, screenshot | Chrome DevTools MCP | Bukti JSON/screenshot/trace | Tidak |
| Narasi suara | Rekam manusia setelah video bisu siap | Audio | Ya |
| Demo presentasi final 2-3 menit | Game Bar/OBS sekali jalan dengan narasi | MP4 | Ya |

**Rekomendasi utama:** pakai Playwright untuk merekam demo halaman bisu secara deterministik, lalu tambahkan narasi. Jika video wajib memperlihatkan Network tab (DVS demo), rekam window Chrome yang sama dengan Game Bar/OBS saat agent menjalankan alur headed.

## 3. Cara merekam dengan Playwright (sudah diuji)

Prasyarat:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Di terminal lain:

```powershell
$env:NODE_PATH = (npm.cmd root -g)
node docs\qa\record-demo.cjs
```

Hasil:

- `docs/qa/video/demo-<stamp>.webm` - alur admin: login, daftar API, tambah, kode duplikat, ubah tanpa ganti kode, batal hapus, konfirmasi hapus, viewer ditolak.
- `docs/qa/video/demo-mobile-<stamp>.webm` - viewer pada 390x844.

Contoh hasil uji di mesin ini: video desktop **28,9 detik** 1280x720 VP9 dan mobile **5,2 detik** 390x844 VP9.

Skrip memakai caption di dalam halaman (`#demo-caption`) agar video bisu tetap mudah dipahami. Video merekam **isi halaman** saja - bukan chrome browser, cursor OS, atau panel DevTools.

### 3.1 Membersihkan sisa data demo

`DELETE` peralatan memakai soft delete, jadi baris `DEMO-*` tetap tersimpan sebagai trashed.

```powershell
php artisan tinker --execute="App\Models\Equipment::withTrashed()->where('code','like','DEMO-%')->forceDelete();"
```

### 3.2 Rate limit

`POST /api/login` dibatasi 5 request per menit. Satu kali `record-demo.cjs` memakai 3 login (admin, viewer desktop, viewer mobile). Menjalankan ulang terlalu cepat bisa menghasilkan 429 - tunggu 60 detik.

## 4. Konversi dan penggabungan audio

ffmpeg bawaan Playwright hanya mendukung WebM/VP9. Untuk MP4, H.264, atau muxing narasi, pasang ffmpeg lengkap (misalnya `winget install Gyan.FFmpeg`) atau gunakan editor video.

Contoh jika ffmpeg lengkap tersedia:

```powershell
ffmpeg -i docs\qa\video\demo-<stamp>.webm -c:v libx264 -pix_fmt yuv420p docs\qa\video\demo.mp4
ffmpeg -i docs\qa\video\demo.mp4 -i narasi.wav -c:v copy -c:a aac -shortest demo-final.mp4
```

WebM bisa langsung diunggah ke YouTube; MP4 lebih kompatibel untuk berbagi.

## 5. Chrome DevTools MCP

Perintah server (stdio, dijalankan oleh klien MCP):

```powershell
chrome-devtools-mcp.cmd --isolated --viewport=1280x720
```

Opsi berguna:

- `--isolated` - profil Chrome sementara, tidak menyentuh profil pribadi.
- `--headless` - tanpa jendela (untuk agent).
- `--viewport=1280x720` - ukuran konsisten.
- `--browserUrl=http://127.0.0.1:9222` - menempel ke Chrome yang sudah berjalan dengan remote debugging.
- `--screencastFps=<n>` - bila memakai tool screencast (hanya halaman, tanpa chrome browser).
- `--categoryNetworkMocks` - aktifkan tool network mocking bila perlu.

Untuk OpenCode, tambahkan ke `mcp.servers` di config global (`~/.config/opencode/opencode.json`) atau project. **Jangan menyalin config asli yang berisi kredensial**; tambahkan entri berikut dengan hati-hati:

```jsonc
{
  "mcp": {
    "servers": {
      "chrome-devtools": {
        "type": "local",
        "command": [
          "node",
          "C:\\Users\\WINDOWS\\AppData\\Roaming\\npm\\node_modules\\chrome-devtools-mcp\\out\\Default\\gen\\src\\bin\\chrome-devtools-mcp.js",
          "--isolated",
          "--viewport=1280x720"
        ]
      }
    }
  }
}
```

MCP ini cocok untuk bukti console/network/trace dan inspeksi interaktif; ia bukan perekam video layar penuh.

## 6. Alur kerja yang direkomendasikan

1. Seed database dan jalankan server `127.0.0.1:8000`.
2. Rekam demo halaman dengan `record-demo.cjs`.
3. Review WebM; ulangi bila ada langkah yang terlewat (ingat rate limit).
4. Tulis/rapikan narasi (pakai `docs/demo-script.md`).
5. Jika perlu Network tab: jalankan Chrome headed, kemudikan dengan agent, rekam window dengan Game Bar/OBS sambil membaca narasi.
6. Rekam suara terpisah, gabungkan (ffmpeg/editor).
7. Unggah (YouTube unlisted/Drive), lalu tautkan di README.
8. Bersihkan data `DEMO-*` dan hentikan server.

## 7. Batasan

- Video Playwright tanpa audio dan tanpa panel DevTools.
- Rendering headless bisa sedikit berbeda dari headed; untuk demo final pertimbangkan `headless: false`.
- Game Bar merekam window aktif; siapkan hanya Chrome + DevTools agar tidak ada notifikasi pribadi.
- Verifikasi visual akhir (kualitas narasi, tempo, estetika) tetap butuh manusia.

## 8. Checklist video final

- [ ] Durasi 2-3 menit.
- [ ] `GET /api/equipments` terlihat (Network tab atau caption jelas).
- [ ] Tiga skenario wajib: viewer ditolak, kode duplikat ditolak, update tanpa ganti kode.
- [ ] Konfirmasi hapus (batal + konfirmasi) terlihat.
- [ ] Narasi jelas dan tidak ada data sensitif.
- [ ] Video diunggah dan link dicatat di README.
