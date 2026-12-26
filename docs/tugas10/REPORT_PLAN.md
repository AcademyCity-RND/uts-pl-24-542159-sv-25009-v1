# Rencana Penyusunan Laporan — `Tugas10_24542159_Hilarius Christiano Avin Paliling.pdf`

Dokumen ini memetakan rubrik penilaian **Tugas 10 (OWASP ZAP Baseline Scan)** ke isi laporan dan tangkapan layar yang perlu dikumpulkan.

## 1. Pemetaan Rubrik Penilaian ke Isi & Bukti

| Kriteria & Bobot | Bagian di Laporan PDF | Bukti / Screenshot Wajib |
| :--- | :--- | :--- |
| **Scan Berjalan pada Aplikasi Sendiri (20%)** | **Pelaksanaan Scan Awal** | 1. Screenshot `docker compose ps` & aplikasi terbuka di `http://localhost`.<br>2. **Screenshot terminal saat menjalankan ZAP Baseline Scan** (`zap-sebelum.html`).<br>3. Halaman **Summary of Alerts** dari `zap-sebelum.html` (memperlihatkan target `http://host.docker.internal`). |
| **Analisis Temuan (30%)** | **Pengelompokan & Analisis Alert** | 1. Pengelompokan seluruh alert berdasarkan risiko (`High`, `Medium`, `Low`, `Informational`).<br>2. Penjelasan **minimal 3 alert** dengan bahasa sendiri: arti teknis, bagaimana bisa disalahgunakan pada JejakBarang, dan seberapa penting diperbaiki. |
| **Perbaikan Nyata (25%)** | **Implementasi Perbaikan & Commit** | 1. Cuplikan kode/diff perbaikan (mis. `frontend/nginx.conf`: `server_tokens off;`, header keamanan CSP, `X-Frame-Options`, `X-Content-Type-Options`, dll).<br>2. Tautan/hash **commit** perbaikan di GitHub.<br>3. Bukti aplikasi tetap berjalan normal di browser setelah perbaikan. |
| **Perbandingan Sebelum & Sesudah (15%)** | **Verifikasi Scan Ulang** | 1. **Screenshot terminal saat scan ulang** (`zap-sesudah.html`).<br>2. Halaman **Summary of Alerts** dari `zap-sesudah.html`.<br>3. **Tabel perbandingan jumlah & jenis alert** sebelum vs sesudah. |
| **Mutu Laporan (10%)** | **Penalaran Risiko & Kerapian** | 1. Penjelasan temuan yang **sengaja dibiarkan beserta alasannya** (mis. HSTS/Secure cookie pada HTTP lokal tanpa domain/TLS).<br>2. Kelengkapan berkas dikumpulkan: `zap-sebelum.html`, `zap-sesudah.html`, tautan repo, dan PDF `Tugas10_NIM_Nama.pdf`. |

## 2. Checklist Sebelum Mengumpulkan

- [ ] `zap-sebelum.html` dan `zap-sesudah.html` menunjukkan target asli aplikasi (`http://host.docker.internal`) dan ter-commit/dikumpulkan.
- [ ] Minimal 3 alert dianalisis mendalam dengan bahasa sendiri.
- [ ] Minimal 2 temuan diperbaiki nyata di repo dan ter-commit sebelum scan ulang.
- [ ] Screenshot terminal (scan awal & scan ulang) serta *Summary of Alerts* (sebelum & sesudah) masuk ke PDF.
- [ ] Ada bagian khusus yang menjelaskan temuan yang sengaja dibiarkan beserta alasannya.
