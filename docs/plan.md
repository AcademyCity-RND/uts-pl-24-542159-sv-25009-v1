# Plan Implementasi — Fitur Pantauan Barang (`item_watches`)

Setiap langkah di bawah berdiri sendiri, memiliki kriteria selesai/gagal yang dapat diuji langsung tanpa membuka langkah lain, dan menghasilkan tepat **1 commit**.

## Langkah 1 — Spesifikasi, Bentuk Data, Kontrak API, dan Rencana Kerja
- **Tujuan:** Menetapkan seluruh spesifikasi sebelum menulis migrasi, tes, maupun kode fitur.
- **Berkas:** `docs/PRD.md`, `docs/erd.md`, `docs/openapi.yaml`, `docs/plan.md`, `AGENTS.md`.
- **Kriteria Selesai:** Keempat dokumen di `docs/` lengkap, konsisten terhadap satu sama lain (`docs/PRD.md` $\le$ 1 halaman dengan 4 bagian wajib dan minimal 3 AC yang bisa gagal), dan ter-commit sebelum kode apa pun ditulis.
- **Verifikasi:** Periksa isi berkas dan pastikan commit pertama P11b hanya berisi dokumen di atas.

## Langkah 2 — Migrasi Database `item_watches`
- **Tujuan:** Menyediakan tabel `item_watches` beserta penegakan constraint relasional (`FK`), `UNIQUE(user_id, lost_item_id)`, dan `note` yang nullable di MySQL.
- **Berkas:** `backend/database/migrations/2026_11_27_000001_create_item_watches_table.php`.
- **Kriteria Selesai:** Migrasi berhasil dijalankan naik (`migrate`), dibatalkan (`migrate:rollback --step=1`), dan dinaikkan kembali (`migrate`) dengan exit code `0`.
- **Verifikasi:** `cd backend && php artisan migrate --env=testing && php artisan migrate:rollback --step=1 --env=testing && php artisan migrate --env=testing`.

## Langkah 3 — Penulisan Feature Test Acceptance Criteria (TDD Merah)
- **Tujuan:** Mengunci perilaku AC-1 sampai AC-5 serta constraint unik database dalam test suite otomatis sebelum implementasi endpoint dibuat.
- **Berkas:** `backend/tests/Feature/ItemWatchTest.php`.
- **Kriteria Selesai:** Seluruh test dapat dieksekusi oleh PHPUnit tanpa syntax error dan test endpoint HTTP gagal (**MERAH**) karena rute/controller belum ada.
- **Verifikasi:** `cd backend && php artisan test --filter=ItemWatchTest`.

## Langkah 4 — Implementasi Backend API Sesuai Kontrak (TDD Hijau)
- **Tujuan:** Mengimplementasikan model, validasi request, controller ber-locking transaksi, dan rute API agar kontrak `docs/openapi.yaml` terpenuhi.
- **Berkas:** `backend/app/Models/ItemWatch.php`, `backend/app/Models/User.php`, `backend/app/Models/LostItem.php`, `backend/app/Http/Requests/StoreItemWatchRequest.php`, `backend/app/Http/Controllers/Api/ItemWatchController.php`, `backend/routes/api.php`.
- **Kriteria Selesai:** Seluruh test `ItemWatchTest` dan suite test UTS eksisting lulus **HIJAU 100%** tanpa mengubah satu baris pun berkas `backend/tests/Feature/ItemWatchTest.php`.
- **Verifikasi:** `cd backend && php artisan test` dan `git diff HEAD~1 -- backend/tests/` kosong.

## Langkah 5 — Integrasi Frontend MPA dan Verifikasi Docker Compose
- **Tujuan:** Menghubungkan antarmuka Vue 3 pada halaman detail dan beranda publik ke API pantauan barang serta memverifikasi layanan berjalan penuh di Docker Compose.
- **Berkas:** `frontend/src/types/api.ts`, `frontend/src/views/ItemDetailView.vue`, `frontend/src/views/PublicDashboard.vue`.
- **Kriteria Selesai:** Build frontend TypeScript/Vite sukses tanpa error, `docker compose up -d --build` berstatus healthy/running, serta alur tambah pantauan, penolakan pantauan ke-4 (`422`), daftar pantauan di beranda, dan hapus pantauan berfungsi langsung dari browser.
- **Verifikasi:** `cd frontend && pnpm run build`, kemudian `docker compose up -d --build` dan uji alur di `http://localhost`.
