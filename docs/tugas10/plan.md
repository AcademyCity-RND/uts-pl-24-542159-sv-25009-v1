# Plan Implementasi — Tugas 10: OWASP ZAP Baseline Scan & Hardening HTTP

Rencana dikerjakan berurutan agar riwayat Git menunjukkan jejak yang rapi: **dokumen rencana → scan awal (`zap-sebelum.html`) → perbaikan kode/Nginx → rebuild & scan ulang (`zap-sesudah.html`) → dokumentasi analisis**.

## Ringkasan 5 Langkah Kerja

| Langkah | Fokus & Tujuan | Berkas yang Diubah / Ditambah | Kriteria Selesai & Verifikasi |
| :---: | :--- | :--- | :--- |
| **1** | **Dokumen PRD, Plan, & Blueprint Laporan Tugas 10** | `docs/tugas10/PRD.md`, `docs/tugas10/plan.md`, `docs/tugas10/REPORT_PLAN.md` | Dokumen perencanaan tersimpan rapi di branch `feature/tugas10-zap-scan` sebelum scan dan perbaikan dijalankan. |
| **2** | **Jalankan Aplikasi & Scan ZAP Pertama (`zap-sebelum.html`)** | `docs/tugas10/zap-sebelum.html` | `docker compose up -d` berjalan sehat; frontend (`http://localhost`) & API (`/api/health`) dapat dibuka; ZAP Baseline Scan via Docker (`http://host.docker.internal`) selesai dan menghasilkan `zap-sebelum.html` dengan temuan nyata. |
| **3** | **Analisis Temuan & Perbaikan Minimal 2 Alert** | `frontend/nginx.conf` *(dan/atau konfigurasi backend bila diperlukan)* | Minimal 3 alert dianalisis; minimal 2 temuan diperbaiki (mis. `server_tokens off;`, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, dan `Content-Security-Policy` yang kompatibel dengan Vue/Vite) lalu di-commit. |
| **4** | **Build Ulang, Uji Fungsional, & Scan ZAP Ulang (`zap-sesudah.html`)** | `docs/tugas10/zap-sesudah.html` | `docker compose up -d --build` berhasil; frontend, login, gambar `/storage/`, dan API tetap bekerja normal; scan ulang menghasilkan `zap-sesudah.html` dengan penurunan alert yang terverifikasi. |
| **5** | **Ringkasan Perbandingan & Penyusunan Laporan PDF** | `docs/tugas10/zap-audit.md` | Tabel perbandingan sebelum–sesudah, tautan commit perbaikan, dan alasan temuan yang sengaja dibiarkan terdokumentasi sebagai bahan laporan `Tugas10_NIM_Nama.pdf`. |

---

## Perintah Eksekusi (Windows PowerShell)

1. **Nyalakan aplikasi & pastikan port `80` aktif:**
   ```powershell
   docker compose up -d --build
   docker compose ps
   ```
2. **Jalankan ZAP Baseline Scan (simpan ke `docs/tugas10/`):**
   ```powershell
   docker run --rm -v "${PWD}\docs\tugas10:/zap/wrk/:rw" -t ghcr.io/zaproxy/zaproxy:stable zap-baseline.py -t http://host.docker.internal -r zap-sebelum.html -I
   ```
3. **Setelah perbaikan di-commit & di-build ulang (`docker compose up -d --build`), jalankan scan ulang:**
   ```powershell
   docker run --rm -v "${PWD}\docs\tugas10:/zap/wrk/:rw" -t ghcr.io/zaproxy/zaproxy:stable zap-baseline.py -t http://host.docker.internal -r zap-sesudah.html -I
   ```

> **Catatan:** Port frontend pada `compose.yaml` adalah **`80`** (`${FE_PORT:-80}:8080`), sehingga target ZAP adalah `http://host.docker.internal` (setara `:80`), bukan `:8080`.
