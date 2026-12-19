# Laporan Audit Keamanan — JejakBarang (P12)

**Branch:** `feature/p12-security-hardening` | **Stack:** Laravel 11 + FrankenPHP Alpine, Vue 3 + Nginx Alpine, MySQL 8.0, Prometheus/Grafana

## 1. Ringkasan Temuan & Perbaikan

| Area | Temuan Awal (Berbukti) | Perbaikan & Verifikasi |
| :--- | :--- | :--- |
| **Rahasia** | Fallback hardcoded `GF_SECURITY_ADMIN_PASSWORD: ${GRAFANA_PASS:-SandiAdminGrafana2026!}` di `compose.yaml` & `docker-compose.yml`; contoh `APP_KEY`/sandi di `README.md` & `.env.example`. Audit `git log` (`.env`, `*.key`, `*.pem`) bersih. | Nilai `.env` lokal (`DB_PASSWORD`, `DB_ROOT_PASSWORD`, `GRAFANA_PASS`) dirotasi & disinkronkan ke volume; fallback diubah ke `${GRAFANA_PASS:?wajib diisi}`; placeholder `README.md`/`.env.example` dirapikan (`fac1a3b`). `git grep` bersih. |
| **Dockerfile & `.dockerignore`** | `backend/Dockerfile` (`php8.3-bookworm`, `950MB`) & `frontend/Dockerfile` (`node:22-alpine`, `nginx:1.27-alpine`) memakai *floating tag* dan berjalan sebagai `root`. `frontend/.dockerignore` belum menutup `.git`/file uji; root belum punya `.dockerignore`; `bootstrap/cache/*.php` dev sempat terbawa ke image prod. | Multi-stage backend `composer:2.11.4` → `dunglas/frankenphp:1.14.2-php8.3-alpine` (**`311MB`**, turun 67%) dengan `USER appuser`; frontend `node:22.24.0-alpine3.25` → `nginx:1.30.9-alpine` (`102MB`) dengan `USER nginx` + `COPY --chown`. `.dockerignore` (root, `backend/`, `frontend/`) dilengkapi & `bootstrap/cache/*.php` dibersihkan (`877e935`). Terbukti `whoami`: `appuser` & `nginx`, uji tulis storage `WRITE_OK`. |
| **Permukaan Port** | Duplikat `docker-compose.yml` ada; **6 port host** terbuka ke `0.0.0.0` (`80`, `8000`, `9090`, `3000`, `8080` cAdvisor dengan `docker.sock`, `9100`); `/metrics` terekspos di Nginx. | `docker-compose.yml` dihapus; `ports:` pada `backend`, `prometheus`, `cadvisor`, dan `node-exporter` dihapus (`bf640d1`). `/metrics` ditutup dari Nginx. Frontend Docker memakai `VITE_API_URL=/api` & `VITE_STORAGE_URL=/storage`. Verifikasi: port `8000`/`9090`/`8080` tertutup, login & `/health` via port `80` `200`, 4 target Prometheus internal `up`. |
| **Scanning Otomatis** | Belum ada workflow Trivy di `.github/workflows/`. | Ditambah `.github/workflows/trivy.yml` (`push`, `pull_request`, `schedule` mingguan Senin 02:00 UTC, `CRITICAL,HIGH`, `ignore-unfixed: true`) (`d1d46d3`). Scan lokal `aquasec/trivy:0.77.0` dijalankan (ringkasan di bawah). |

## 2. Port yang Dipertahankan & Alasannya

- **`frontend` — `${FE_PORT:-80}:8080`:** Satu-satunya pintu masuk HTTP publik ke aplikasi (`http://localhost`). Nginx meneruskan `/api/` dan `/storage/` secara internal ke `backend:8080`.
- **`grafana` — `127.0.0.1:3000:3000`:** Dibatasi khusus antarmuka loopback lokal agar dashboard monitoring tetap bisa dibuka praktikan tanpa terbuka ke perangkat lain di jaringan LAN/Wi-Fi.

## 3. Ringkasan Pemindaian Trivy Lokal (`CRITICAL,HIGH`, `--ignore-unfixed`)

- **Lockfile (`composer.lock`):** `0 CRITICAL`, `3 HIGH` — `laravel/framework v11.57.0` (`CVE-2026-142610`, `CVE-2026-142612`, `GHSA-5vg9-5847-vvmq`; patch hanya di `12.x`/`13.x`).
- **Lockfile (`pnpm-lock.yaml`):** `0 CRITICAL`, `1 HIGH` — `follow-redirects 1.16.1` → fixed `1.16.2` (`CVE-2026-116689`, dependensi transitif `axios`).
- **Image `jejakbarang-backend:1.0.0` (Alpine 3.25.1):** `0 CRITICAL`, `3 HIGH` OS (`busybox`/`busybox-binsh`/`ssl_client` `1.38.0-r9` → `1.38.0-r12`, `CVE-2026-124747`), `3 HIGH` composer (sama dengan `composer.lock`), **`0` temuan pada binary `frankenphp`**.
- **Image `jejakbarang-frontend:1.0.0` (Alpine 3.24.4):** `0 CRITICAL`, `9 HIGH` OS (`busybox`/`busybox-binsh`/`ssl_client` `1.37.0-r31` → `1.37.0-r32`/`r33`/`r35`: `CVE-2026-124747`, `CVE-2026-140044`, `CVE-2026-38754`).

## 4. Yang Sengaja Dibiarkan & Alasannya

1. **Mount `/var/run/docker.sock:ro` pada `cadvisor`:** Wajib untuk membaca metrik container (P11). Risiko dimitigasi dengan mode *read-only* (`:ro`) dan penghapusan port host `8080` sehingga hanya dapat diakses Prometheus di jaringan internal Docker.
2. **HTTP port `80` tanpa TLS di `frontend`:** Lingkungan praktikum/lokal tanpa domain publik; pada deployment produksi, terminasi HTTPS dilakukan di *reverse proxy*/*edge* di depan container.
3. **Kredensial akun demo di `DatabaseSeeder.php`:** Hanya dipakai untuk pengujian & demonstrasi lokal/CI (bukan akun produksi).
4. **Upgrade `laravel/framework` 11 → 12/13 (3 HIGH Trivy):** Memerlukan *major upgrade* yang berpotensi menimbulkan *breaking change* pada aplikasi UTS; dijadwalkan sebagai pekerjaan evolusi terpisah.
5. **Temuan `follow-redirects` (1 HIGH) & `busybox` (OS HIGH) di Trivy:** `follow-redirects` tidak dieksekusi oleh browser pada bundle statis Nginx (hanya utilitas HTTP Node.js), sedangkan fitur `wget FTP resume`/`httpd` pada `busybox` tidak digunakan/diekspos. Keduanya dicatat sebagai *follow-up* pembaruan patch dan terus dipantau lewat workflow Trivy mingguan.
