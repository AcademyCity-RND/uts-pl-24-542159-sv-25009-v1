# PRD — P12 Security Hardening & Audit JejakBarang

## 1. Masalah

Pemeriksaan keamanan awal terhadap repositori **JejakBarang** dengan sudut pandang penyerang (*attacker mindset*) menemukan 5 celah nyata:

1. **Kebocoran/Fallback Rahasia:** `compose.yaml` (dan duplikatnya `docker-compose.yml`) memuat fallback password hardcoded `GF_SECURITY_ADMIN_PASSWORD: ${GRAFANA_PASS:-SandiAdminGrafana2026!}`. Selain itu, `README.md` menampilkan contoh `APP_KEY=base64:...` dan `.env.example` memuat nilai contoh password yang menyerupai kredensial aktif.
2. **Container Berjalan sebagai `root` & Image Tidak Terkunci:** `backend/Dockerfile` menggunakan tag mengambang `dunglas/frankenphp:php8.3-bookworm` (Debian penuh) tanpa instruksi `USER`, sedangkan `frontend/Dockerfile` menggunakan tag mengambang `node:22-alpine` dan `nginx:1.27-alpine` serta berjalan sebagai `root`. Jika terjadi *Remote Code Execution* (RCE), penyerang langsung memperoleh hak `root` di dalam container.
3. **`.dockerignore` Belum Lengkap:** `frontend/.dockerignore` belum menutup `.git`, `.github`, dan file pengujian; root repositori juga belum memiliki `.dockerignore`. Berkas sensitif atau metadata Git berisiko ikut terbawa ke *build context* Docker.
4. **Permukaan Port Terlalu Lebar & Duplikasi Konfigurasi:** Terdapat duplikat `compose.yaml` dan `docker-compose.yml`. Sebanyak **6 port host** terbuka ke `0.0.0.0`: `80` (frontend), `8000` (backend langsung), `9090` (Prometheus), `3000` (Grafana), `8080` (cAdvisor dengan mount `/var/run/docker.sock`), dan `9100` (Node Exporter). Selain itu, `frontend/nginx.conf` mengekspos `/metrics` ke publik.
5. **Belum Ada Pemindaian Kerentanan Otomatis:** Belum ada workflow **Trivy** di `.github/workflows/` untuk mendeteksi CVE baru (`CRITICAL`/`HIGH`) secara otomatis pada saat `push` maupun terjadwal mingguan.

## 2. Target & Pengguna

- **Developer & Mahasiswa Praktikan:** Membutuhkan konfigurasi Docker yang aman, *reproducible*, dan tetap mudah dijalankan secara lokal tanpa merusak fitur UTS maupun P11b.
- **Operator / DevOps:** Membutuhkan pemindaian kerentanan otomatis (Trivy), permukaan port minimal, dan kepastian tidak ada rahasia hardcoded di repositori.
- **Penilai Keamanan:** Mengevaluasi penalaran keamanan secara utuh melalui bukti pemeriksaan nyata, hasil `whoami`, output Trivy, diff `compose.yaml`, serta alasan jelas atas hal yang sengaja dibiarkan.

## 3. Out of Scope

- Tidak mengubah logika bisnis aplikasi UTS maupun fitur Pantauan Barang (P11b).
- Tidak memasang sertifikat TLS/HTTPS publik di dalam container (lingkungan praktikum lokal tanpa domain; terminasi TLS diasumsikan berada di *reverse proxy* / *load balancer* produksi).
- Tidak menghapus stack observabilitas P11 (`prometheus`, `grafana`, `cadvisor`, `node-exporter`).
- Tidak menulis ulang riwayat Git (*history rewrite*) apabila audit `git log` membuktikan tidak ada rahasia produksi yang ter-commit.

## 4. Acceptance Criteria

1. **AC-1 (Kebersihan Rahasia):** Tidak ada nilai rahasia atau fallback password hardcoded di kode maupun riwayat Git (`git log` dan `git grep` terdokumentasi). `GRAFANA_PASS` wajib diisi (`:?`) di `compose.yaml`, nilai rahasia di `.env` lokal dirotasi, serta `.gitignore` dan `.env.example` bersih dan terlampir.
2. **AC-2 (Dockerfile Non-Root & Versi Terkunci):** `backend/Dockerfile` dan `frontend/Dockerfile` memakai tag versi spesifik (bukan *floating tag*) bervarian kecil (`alpine`), menerapkan `USER` non-root dengan kepemilikan folder yang benar (`COPY --chown`), dan terbukti lewat `docker compose exec backend whoami` serta `docker compose exec frontend whoami` (bukan `root`), sementara login, daftar barang, dan tulis/upload ke `storage` tetap bekerja.
3. **AC-3 (`.dockerignore` Lengkap):** Tersedia `.dockerignore` di root, `backend/`, dan `frontend/` yang menutup minimal `.git`, `.env`, `.env.*`, `node_modules`, `vendor`, `tests`, dan file pengujian (`phpunit.xml`, `*.test.*`, `*.spec.*`).
4. **AC-4 (Scanning Trivy Otomatis & Lokal):** Berkas `.github/workflows/trivy.yml` ter-commit dengan pemicu `push` dan `schedule` mingguan, dibatasi `--severity CRITICAL,HIGH` serta `ignore-unfixed: true`. Hasil pemindaian Trivy yang sama dijalankan secara lokal dan dilampirkan ringkasannya.
5. **AC-5 (Permukaan Port Compose Minimal & Aplikasi Tetap Jalan):** Duplikat `docker-compose.yml` dihapus; `ports:` pada `backend`, `prometheus`, `cadvisor`, dan `node-exporter` dihapus; hanya `frontend` (`${FE_PORT:-80}:8080`) dan `grafana` (`127.0.0.1:3000:3000`) yang dipertahankan; `/metrics` ditutup di Nginx publik. Frontend di-build dengan `VITE_API_URL=/api` dan `VITE_STORAGE_URL=/storage` sehingga seluruh aplikasi tetap berjalan 100% lewat `http://localhost` tanpa memerlukan port `8000` terbuka.
6. **AC-6 (Laporan Audit 1 Halaman):** Tersedia `docs/p12/security-audit.md` (maksimal 1 halaman) dan laporan PDF `P12_24542159_Hilarius Christiano Avin Paliling.pdf` berisi temuan berbukti, perbaikan, alasan tiap port yang dipertahankan, serta hal yang sengaja dibiarkan beserta alasannya.
