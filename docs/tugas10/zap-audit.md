# Audit Keamanan DAST — Tugas 10 (OWASP ZAP Baseline Scan)

- **Target Scan:** `http://host.docker.internal` (frontend Nginx port `80` pada `compose.yaml`)
- **Scanner:** `ghcr.io/zaproxy/zaproxy:stable` (`zap-baseline.py -I`)
- **Commit Perbaikan:** `b719397` (`fix(security): tambah security headers dan server_tokens off di Nginx`)
- **Artefak:** [`zap-sebelum.html`](./zap-sebelum.html) (`f9b4c08`) → [`zap-sesudah.html`](./zap-sesudah.html) (`e3a1c4b`)

---

## 1. Pengelompokan Alert Awal (`zap-sebelum.html`)

- **High (0 jenis):** Tidak ditemukan.
- **Medium (3 jenis):**
  1. `Content Security Policy (CSP) Header Not Set` (3)
  2. `Missing Anti-clickjacking Header` (3)
  3. `Sub Resource Integrity Attribute Missing` (3)
- **Low (6 jenis):**
  4. `Cross-Origin-Embedder-Policy Header Missing or Invalid` (2)
  5. `Cross-Origin-Opener-Policy Header Missing or Invalid` (2)
  6. `Cross-Origin-Resource-Policy Header Missing or Invalid` (Systemic)
  7. `Permissions Policy Header Not Set` (Systemic)
  8. `Server Leaks Version Information via "Server" HTTP Response Header Field` (Systemic)
  9. `X-Content-Type-Options Header Missing` (Systemic)
- **Informational (2 jenis):**
  10. `Modern Web Application` (3)
  11. `Storable and Cacheable Content` (Systemic)

---

## 2. Analisis Mendalam 4 Alert Utama

1. **Content Security Policy (CSP) Header Not Set (Medium)**
   - *Arti teknis:* Server tidak mengirim header `Content-Security-Policy` untuk membatasi dari mana skrip, gaya, gambar, atau koneksi API boleh dimuat oleh browser.
   - *Skenario penyalahgunaan di JejakBarang:* Jika terdapat celah injeksi skrip (XSS) pada input laporan barang hilang/temuan atau catatan pantauan, browser akan mengeksekusi skrip dari domain luar secara bebas untuk mencuri token autentikasi Sanctum di `localStorage`.
   - *Prioritas perbaikan:* **Tinggi** — ditambahkan `Content-Security-Policy` di `frontend/nginx.conf` dengan `default-src 'self'`, `script-src 'self'`, `connect-src 'self'`, `frame-ancestors 'self'`.
2. **Missing Anti-clickjacking Header (Medium)**
   - *Arti teknis:* Tidak ada header `X-Frame-Options` maupun direktif `frame-ancestors`, sehingga halaman JejakBarang bisa disematkan di dalam `<iframe>` situs pihak ketiga.
   - *Skenario penyalahgunaan di JejakBarang:* Penyerang dapat membungkus halaman `/login` atau `/admin` di balik *iframe* transparan lalu memancing pengguna/admin mengeklik tombol persetujuan atau penghapusan laporan tanpa sadar (*clickjacking*).
   - *Prioritas perbaikan:* **Tinggi** — ditambahkan `X-Frame-Options "SAMEORIGIN"` dan `frame-ancestors 'self'` di CSP.
3. **X-Content-Type-Options Header Missing (Low, Systemic)**
   - *Arti teknis:* Browser diperbolehkan menebak tipe konten (*MIME sniffing*) di luar header `Content-Type` yang dikirim server.
   - *Skenario penyalahgunaan di JejakBarang:* Berkas gambar atau lampiran yang disajikan melalui `/storage/` berisiko ditafsirkan sebagai skrip/HTML oleh browser lama jika disisipi payload tertentu.
   - *Prioritas perbaikan:* **Sedang** — ditambahkan `X-Content-Type-Options "nosniff"`.
4. **Server Leaks Version Information via "Server" HTTP Response Header Field (Low, Systemic)**
   - *Arti teknis:* Nginx mengirim header `Server: nginx/1.30.9` yang membocorkan perangkat lunak beserta versi persisnya.
   - *Skenario penyalahgunaan di JejakBarang:* Memudahkan penyerang melakukan pengintaian otomatis (*fingerprinting*) untuk mencocokkan eksploitasi spesifik versi Nginx tersebut.
   - *Prioritas perbaikan:* **Sedang** — ditambahkan `server_tokens off;` pada blok `server` di `frontend/nginx.conf`.

---

## 3. Tabel Perbandingan Sebelum & Sesudah

| Tingkat Risiko | Alert | Sebelum (`zap-sebelum.html`) | Sesudah (`zap-sesudah.html`) | Status |
| :--- | :--- | :---: | :---: | :--- |
| **Medium** | `Content Security Policy (CSP) Header Not Set` | 3 | 0 | **Hilang** (diganti CSP aktif) |
| **Medium** | `CSP: script-src unsafe-eval` | 0 | 3 | *Sengaja dipertahankan untuk runtime Vue (`new Function`)* |
| **Medium** | `CSP: style-src unsafe-inline` | 0 | 3 | *Sengaja dipertahankan untuk CSS dinamis* |
| **Medium** | `Missing Anti-clickjacking Header` | 3 | 0 | **Selesai** (`X-Frame-Options` + `frame-ancestors`) |
| **Medium** | `Sub Resource Integrity Attribute Missing` | 3 | 3 | *Sengaja dibiarkan (Google Fonts dinamis)* |
| **Low** | `Cross-Origin-Opener-Policy Header Missing or Invalid` | 2 | 0 | **Selesai** (`same-origin`) |
| **Low** | `Cross-Origin-Resource-Policy Header Missing or Invalid` | Systemic | 0 | **Selesai** (`same-origin`) |
| **Low** | `Permissions Policy Header Not Set` | Systemic | 0 | **Selesai** (`camera=(), microphone=(), geolocation=()`) |
| **Low** | `Server Leaks Version Information via "Server" Header` | Systemic | 0 | **Selesai** (`server_tokens off;`) |
| **Low** | `X-Content-Type-Options Header Missing` | Systemic | 0 | **Selesai** (`nosniff`) |
| **Low** | `Cross-Origin-Embedder-Policy Header Missing or Invalid` | 2 | 3 | *Sengaja dibiarkan (aset Google Fonts)* |
| **Informational** | `Modern Web Application` | 3 | 3 | *Informational (karakteristik Vue)* |
| **Informational** | `Storable and Cacheable Content` | Systemic | Systemic | *Informational (caching aset statis)* |
| **Total Jenis Alert** | **WARN-NEW / PASS (stdout ZAP)** | **9 WARN / 59 PASS** | **5 WARN / 63 PASS** | **Turun 44% jenis WARN** |

---

## 4. Temuan yang Sengaja Dibiarkan & Alasannya

1. **`Sub Resource Integrity Attribute Missing` (Medium):** Dipicu oleh `<link href="https://fonts.googleapis.com/css2?...">` di halaman HTML. CSS Google Fonts dikirim secara dinamis menyesuaikan *User-Agent* browser (perbedaan format font `woff2`/`ttf`), sehingga pemasangan hash SRI statis justru akan mematahkan pemuatan font pada sebagian browser.
2. **`CSP: style-src unsafe-inline` & `CSP: script-src unsafe-eval` (Medium):** Pada `style-src`, `unsafe-inline` diperlukan untuk gaya dinamis komponen Vue/Tailwind. Pada `script-src`, skrip tema *inline* sudah diamankan menggunakan hash SHA-256 (`sha256-RAO47mn55nzC1DP32BeFDLovSlo4U581uKwjC7ijcbQ=`), sedangkan `'unsafe-eval'` tetap dibutuhkan oleh bundle Vue (`main-*.js`) untuk evaluasi ekspresi internal; tanpa `'unsafe-eval'`, browser melempar `Uncaught EvalError` dan aplikasi gagal di-render.
3. **`Cross-Origin-Embedder-Policy Header Missing or Invalid` (Low):** Tidak diaktifkan (`require-corp`) karena dapat memblokir pemuatan *stylesheet* dan font eksternal dari `fonts.googleapis.com` / `fonts.gstatic.com` yang tidak berada di *origin* yang sama.
4. **Temuan `Informational` (`Modern Web Application` & `Storable and Cacheable Content`):** Bersifat informatif untuk menandai penggunaan aplikasi web modern (Vue) dan mekanisme *caching* aset statis `/assets/*` yang memang dibutuhkan untuk performa.
