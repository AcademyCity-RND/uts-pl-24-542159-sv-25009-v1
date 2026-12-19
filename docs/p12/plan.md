# Plan Implementasi — P12 Security Hardening & Audit

Rencana dikerjakan berurutan dari risiko tertinggi (**rahasia → container → permukaan port → scanning otomatis → dokumen audit**). Setiap langkah berdiri sendiri dan menghasilkan tepat **1 commit**.

## Ringkasan 6 Langkah Kerja

| Langkah | Fokus & Tujuan | Berkas yang Diubah / Ditambah | Kriteria Selesai & Verifikasi |
| :---: | :--- | :--- | :--- |
| **1** | **Dokumen PRD, Plan, & Blueprint Laporan P12** | `docs/p12/PRD.md`, `docs/p12/plan.md`, `docs/p12/REPORT_PLAN.md` | Seluruh dokumen perencanaan P12 terpisah dari P11b dan ter-commit sebelum perubahan konfigurasi keamanan. |
| **2** | **Audit & Perbaikan Rahasia** | `compose.yaml`, `.env.example`, `README.md`, `.env` *(lokal, untracked)* | Audit `git log` (`.env`, `*.key`, `*.pem`) & `git grep` terdokumentasi; fallback `SandiAdminGrafana2026!` dihapus dan diubah ke `${GRAFANA_PASS:?wajib diisi}`; placeholder di `.env.example` & `README.md` dirapikan; nilai rahasia `.env` lokal dirotasi. |
| **3** | **`.dockerignore` & Hardening Dockerfile Non-Root** | `.dockerignore`, `backend/.dockerignore`, `frontend/.dockerignore`, `backend/Dockerfile`, `backend/Caddyfile`, `frontend/Dockerfile`, `frontend/nginx.conf` | `.dockerignore` menutup `.git`, `.env*`, `node_modules`, `vendor`, `tests`, file uji. Image dikunci ke versi spesifik & varian `alpine`. Kedua container berjalan dengan `USER` non-root + `COPY --chown` (listen internal `:8080`). `VITE_API_URL=/api` & `VITE_STORAGE_URL=/storage` diset saat build frontend Docker. Verifikasi: `whoami` non-root & aplikasi tetap bisa baca/tulis `storage`. |
| **4** | **Perkecil Permukaan Port `compose.yaml` & Sinkronisasi Monitoring** | `compose.yaml`, hapus `docker-compose.yml`, `prometheus.yml` | Duplikat `docker-compose.yml` dihapus. `ports:` dihapus pada `backend`, `prometheus`, `cadvisor`, dan `node-exporter`. `grafana` dibatasi `127.0.0.1:3000:3000`. `frontend` memetakan `${FE_PORT:-80}:8080`. Healthcheck backend & target `prometheus.yml` disesuaikan ke `backend:8080`. Verifikasi: `docker compose ps`, healthcheck `healthy`, web & API `http://localhost` berjalan penuh tanpa port `8000`, target Prometheus tetap `UP`. |
| **5** | **Workflow Trivy Otomatis & Scan Lokal** | `.github/workflows/trivy.yml` | Workflow berjalan pada `push` dan `schedule` mingguan (cron), scan filesystem & 2 image Docker dengan `--severity CRITICAL,HIGH` dan `ignore-unfixed: true`. Jalankan Trivy lokal (`aquasec/trivy`) dengan parameter yang sama dan simpan ringkasan temuannya. |
| **6** | **Dokumen Audit Keamanan 1 Halaman** | `docs/p12/security-audit.md` | Maksimal 1 halaman berisi temuan berbukti, perbaikan yang diterapkan, justifikasi setiap port yang dipertahankan, serta hal yang **sengaja dibiarkan beserta alasannya**. |

---

## Rencana Permukaan Port (`compose.yaml` Sebelum vs Sesudah)

| Service | Sebelum | Sesudah | Apakah Tetap Bisa Dipakai? & Alasan |
| :--- | :--- | :--- | :--- |
| **`frontend`** | `80:80` | `${FE_PORT:-80}:8080` | **Dipertahankan.** Satu-satunya pintu masuk HTTP bagi browser (`http://localhost`). Reverse proxy Nginx meneruskan `/api/` dan `/storage/` ke `backend:8080` secara internal. |
| **`grafana`** | `3000:3000` | `127.0.0.1:3000:3000` | **Dipertahankan (dibatasi loopback).** Operator/mahasiswa tetap bisa membuka dashboard Grafana di `http://localhost:3000`, tetapi tidak terbuka ke perangkat lain di jaringan Wi-Fi/LAN. |
| **`backend`** | `8000:80` | *(dihapus)* | **Tetap bisa dipakai lewat `http://localhost/api/...`.** Frontend Docker di-build dengan `VITE_API_URL=/api` dan `VITE_STORAGE_URL=/storage` sehingga tidak lagi menembak `localhost:8000` secara langsung. Menghapus port mencegah *bypass* reverse proxy Nginx. |
| **`database`** | *(tidak ada)* | *(tidak ada)* | Hanya diakses `backend` melalui jaringan internal `jejakbarang_network`. |
| **`prometheus`** | `9090:9090` | *(dihapus)* | Grafana tetap membaca metrik via `http://prometheus:9090` di jaringan internal. Tanpa port host, UI Prometheus tanpa autentikasi tidak terekspos. |
| **`cadvisor`** | `8080:8080` | *(dihapus)* | Prometheus tetap melakukan *scrape* ke `cadvisor:8080` di jaringan internal. Menghapus port host sangat krusial karena cAdvisor me-mount `/var/run/docker.sock:ro`. |
| **`node-exporter`** | `9100:9100` | *(dihapus)* | Prometheus tetap melakukan *scrape* ke `node-exporter:9100` di jaringan internal tanpa mengekspos metrik host ke luar. |

> **Catatan `/metrics` di Nginx:** Rute `location /metrics` pada `frontend/nginx.conf` akan ditutup/dihapus agar metrik internal tidak terbuka ke publik lewat port `80`. Prometheus tetap dapat menarik metrik langsung dari `http://backend:8080/api/metrics`.

## Catatan Penting untuk Pengembangan Lokal Tanpa Docker
- Jika developer menjalankan `pnpm dev` di luar Docker (menggunakan `frontend/.env`), `VITE_API_URL=http://localhost:8000/api` di `frontend/.env.example` tetap dapat dipakai bersama `php artisan serve --port=8000`.
- Konfigurasi `VITE_API_URL=/api` dan `VITE_STORAGE_URL=/storage` disuntikkan khusus pada tahap *build* di `frontend/Dockerfile` (`ENV`/`ARG`), sehingga mode Docker dan mode lokal sama-sama berjalan mulus.
