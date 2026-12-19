# Rencana Penyusunan Laporan — `P12_24542159_Hilarius Christiano Avin Paliling.pdf`

Dokumen ini menjadi panduan agar seluruh bagian wajib dan rubrik penilaian **P12** terpenuhi lengkap tanpa ada bukti yang terlewat.

> **Wajib:** File PDF diberi nama sesuai format tugas (`P12_NIM_Nama.pdf`), misalnya `P12_24542159_Hilarius Christiano Avin Paliling.pdf`. Tanpa laporan PDF, tugas tidak dinilai.

---

## 1. Pemetaan Rubrik Penilaian ke Isi & Bukti Laporan

| Kriteria & Bobot | Bagian di PDF | Bukti / Screenshot Wajib | Perintah / Sumber Pengambilan Bukti |
| :--- | :--- | :--- | :--- |
| **Mutu Laporan Audit (15%)** | **Halaman 1 — Audit Keamanan 1 Halaman** | Ringkasan eksekutif (≤ 1 halaman): apa yang ditemukan (berbukti), apa yang diperbaiki, alasan tiap port yang dipertahankan, dan **apa yang sengaja dibiarkan beserta alasannya**. | Disusun dari `docs/p12/security-audit.md` |
| **Pengurusan Rahasia (20%)** | **Lampiran A — Audit Rahasia** | 1. Screenshot output `git log` (tidak ada `.env`/`*.key`/`*.pem` di history).<br>2. Bukti perbaikan `GRAFANA_PASS` (`:?` wajib diisi) & rotasi nilai `.env` lokal.<br>3. Lampiran isi `.gitignore` dan `.env.example`. | `git log --all --full-history --stat -- "**/.env" ".env" "*.key" "*.pem"`<br>`git grep -n -E "(GRAFANA_PASS|DB_PASSWORD|APP_KEY)" compose.yaml .env.example`<br>`Get-Content .gitignore` & `Get-Content .env.example` |
| **Dockerfile Non-Root & Terkunci (25%)** | **Lampiran B — Hardening Container** | 1. Diff/potongan `backend/Dockerfile` & `frontend/Dockerfile` (tag spesifik + varian `alpine` + `COPY --chown` + `USER` non-root).<br>2. Isi `.dockerignore` (root, `backend/`, `frontend/`).<br>3. **Screenshot `whoami`** di dalam kedua container (bukan `root`).<br>4. Screenshot aplikasi tetap bisa login & menulis file ke `storage`. | `docker compose exec backend whoami`<br>`docker compose exec frontend whoami`<br>Buka `http://localhost` (login + tampil gambar/pantauan) |
| **Scanning Otomatis (20%)** | **Lampiran C — Pemindaian Trivy** | 1. Isi/tautan `.github/workflows/trivy.yml` (berjalan saat `push` + `schedule` mingguan, `CRITICAL,HIGH`, `ignore-unfixed: true`).<br>2. **Screenshot ringkasan hasil Trivy lokal** untuk filesystem repo, image backend, dan image frontend (serta catatan tindak lanjut jika ada CVE `FIXED`). | `docker run --rm -v "${PWD}:/src" aquasec/trivy:latest fs --severity CRITICAL,HIGH --ignore-unfixed /src`<br>`docker run --rm -v /var/run/docker.sock:/var/run/docker.sock aquasec/trivy:latest image --severity CRITICAL,HIGH --ignore-unfixed jejakbarang-backend:1.0.0`<br>`docker run --rm -v /var/run/docker.sock:/var/run/docker.sock aquasec/trivy:latest image --severity CRITICAL,HIGH --ignore-unfixed jejakbarang-frontend:1.0.0` |
| **Permukaan Terbuka Diperkecil (20%)** | **Lampiran D — Compose Sebelum–Sesudah** | 1. **Screenshot diff `compose.yaml` sebelum–sesudah** (plus catatan penghapusan duplikat `docker-compose.yml`).<br>2. Screenshot `docker compose ps` menunjukkan hanya port `80` (`frontend`) dan `127.0.0.1:3000` (`grafana`) yang terbuka.<br>3. Tabel alasan tiap port yang dipertahankan vs dihapus.<br>4. Screenshot web `http://localhost` & dashboard Grafana `http://localhost:3000` tetap berjalan normal (dan akses `http://localhost:8000` sudah tertutup). | `git diff dev..HEAD -- compose.yaml`<br>`docker compose ps`<br>Browser: `http://localhost` & `http://localhost:3000` |

---

## 2. Struktur Halaman PDF yang Disarankan

1. **Halaman 1 — Laporan Audit Keamanan (Maks. 1 Halaman)**
   - Header singkat: Judul P12, NIM/Nama, tautan repository GitHub & branch/PR P12.
   - Tabel ringkas **Temuan → Perbaikan → Bukti**.
   - Sub-bagian **Sengaja Dibiarkan & Alasannya** (mis. mount `/var/run/docker.sock:ro` pada `cadvisor` yang sudah diisolasi tanpa port host; HTTP port `80` tanpa TLS pada environment lokal; kredensial akun demo pada `DatabaseSeeder.php`; CVE berstatus `unfixed` yang belum memiliki patch upstream).
2. **Lampiran A — Rahasia, `.gitignore`, dan `.env.example`**
   - Output pemeriksaan `git log` / `git grep`, bukti penghapusan fallback `SandiAdminGrafana2026!`, dan isi lengkap `.gitignore` + `.env.example`.
3. **Lampiran B — Hardening Dockerfile, `.dockerignore`, & Bukti `whoami`**
   - Screenshot `whoami` kedua container (bukan `root`), ringkasan diff Dockerfile, isi 3 berkas `.dockerignore`, dan bukti aplikasi tetap berjalan normal.
4. **Lampiran C — Workflow & Ringkasan Trivy Lokal**
   - Potongan `.github/workflows/trivy.yml` dan screenshot ringkasan temuan Trivy lokal (`CRITICAL,HIGH`, `--ignore-unfixed`).
5. **Lampiran D — Perbandingan `compose.yaml` Sebelum–Sesudah**
   - Diff `compose.yaml`, output `docker compose ps`, tabel justifikasi port, serta screenshot `http://localhost` dan `http://localhost:3000` tetap aktif setelah port lain ditutup.

---

## 3. Checklist Anti-Gagal Sebelum Mengumpulkan

- [ ] Tidak ada `USER root` atau menghapus `USER` agar aplikasi jalan (perbaiki izin dengan `COPY --chown` dan direktori runtime writable).
- [ ] Tidak menulis *"tidak ditemukan masalah apa pun"* tanpa bukti pemeriksaan nyata.
- [ ] Semua nilai rahasia di `.env` lokal sudah dirotasi (dan `.env` **tidak** pernah ikut ter-commit atau ter-screenshot nilainya).
- [ ] `docker-compose.yml` duplikat sudah dihapus dan hanya `compose.yaml` yang tersisa.
- [ ] Workflow `.github/workflows/trivy.yml` memiliki pemicu `push` **dan** `schedule` mingguan, dibatasi `CRITICAL` dan `HIGH`, serta `ignore-unfixed: true`.
- [ ] Laporan PDF menyertakan **audit 1 halaman**, **screenshot `whoami`**, **ringkasan Trivy lokal**, **`compose` sebelum–sesudah**, serta lampiran **`.gitignore` dan `.env.example`**.
- [ ] Tautan repository GitHub yang dikumpulkan mengarah ke branch/commit yang sudah memuat seluruh perubahan P12.
