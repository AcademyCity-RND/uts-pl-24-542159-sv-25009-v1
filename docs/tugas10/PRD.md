# PRD — Tugas 10: Pengujian Dinamis (DAST) dengan OWASP ZAP Baseline Scan

## 1. Masalah

Pada Tugas 9 (P12), repositori dan *container image* **JejakBarang** telah diaudit dari sisi dalam (kode, *lockfile*, `Dockerfile`, `compose.yaml`). Namun aplikasi yang berjalan belum diuji dari sisi luar (*black-box* / perspektif penyerang melalui browser) menggunakan pemindai DAST (**OWASP ZAP Baseline Scan**). Pemeriksaan konfigurasi [frontend/nginx.conf](../../frontend/nginx.conf) saat ini menunjukkan respons HTTP belum menyertakan header keamanan (*security headers* seperti `Content-Security-Policy`, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`) dan masih berpotensi membocorkan versi server Nginx (`Server: nginx/...`).

## 2. Target & Pengguna

- **Developer & Mahasiswa Praktikan:** Memahami kerentanan yang terlihat dari sisi klien/browser pada aplikasi Laravel + Vue yang berjalan di Docker Compose, lalu memperbaikinya tanpa merusak fungsionalitas frontend maupun API.
- **Penilai Keamanan:** Mengevaluasi kemampuan analisis risiko (High, Medium, Low, Informational), perbaikan nyata di kode/konfigurasi yang ter-commit, pembuktian sebelum–sesudah lewat ZAP Baseline Scan, serta penalaran atas temuan yang sengaja dibiarkan.

## 3. Out of Scope

- Tidak menjalankan ZAP *Active Scan* agresif yang dapat merusak data atau melakukan *brute-force* terhadap layanan lokal.
- Tidak memasang sertifikat TLS/HTTPS publik di dalam container lokal (pengujian berjalan melalui HTTP lokal `http://host.docker.internal`; terminasi TLS diasumsikan berada di *reverse proxy* / *load balancer* produksi).
- Tidak mengubah logika bisnis aplikasi UTS maupun fitur Pantauan Barang (P11b).

## 4. Acceptance Criteria

1. **AC-1 (Aplikasi & Target ZAP Terjangkau):** Seluruh stack Laravel + Vue berjalan via `docker compose up -d` pada port frontend `80` (`http://localhost`), dan ZAP Baseline Scan (`zap-baseline.py -t http://host.docker.internal -r zap-sebelum.html -I`) berhasil memindai halaman frontend beserta endpoint yang terjangkau dan menghasilkan `docs/tugas10/zap-sebelum.html`.
2. **AC-2 (Klasifikasi & Analisis Minimal 3 Alert):** Seluruh alert pada `zap-sebelum.html` dikelompokkan menurut tingkat risikonya (`High`, `Medium`, `Low`, `Informational`), dan minimal **3 alert** dijelaskan dengan bahasa sendiri (arti teknis, skenario penyalahgunaan di JejakBarang, dan tingkat prioritas perbaikannya).
3. **AC-3 (Perbaikan Nyata Ter-commit):** Minimal **2 temuan** (prioritas *Medium*/*Low* seperti header keamanan yang hilang dan penyembunyian versi server di `frontend/nginx.conf` atau header backend) diperbaiki dan di-commit ke repositori, tanpa memutus rendering halaman Vue maupun panggilan `/api/` dan `/storage/`.
4. **AC-4 (Verifikasi Scan Ulang):** Image di-*build* ulang (`docker compose up -d --build`), dipindai kembali dengan perintah ZAP yang sama menjadi `docs/tugas10/zap-sesudah.html`, dan terbukti terjadi penurunan jumlah/jenis alert yang ditargetkan pada *Summary of Alerts*.
5. **AC-5 (Laporan PDF Tugas 10):** Tersedia laporan `Tugas10_24542159_Hilarius Christiano Avin Paliling.pdf` berisi analisis temuan, tabel perbandingan sebelum–sesudah, tautan commit perbaikan, alasan temuan yang sengaja dibiarkan, screenshot terminal saat scan, serta halaman *Summary of Alerts* dari `zap-sebelum.html` dan `zap-sesudah.html`.
