# AGENTS.md — Panduan Kerja Agent untuk JejakBarang

## Gambaran Proyek
- **Stack:** Backend Laravel 11 + Sanctum + FrankenPHP (`backend/`), Frontend Vue 3 + Vite MPA + TypeScript (`frontend/`), Database MySQL 8.0 (`compose.yaml`).
- **Dokumen Fitur P11b:** Berada di `docs/` (`docs/PRD.md`, `docs/erd.md`, `docs/openapi.yaml`, `docs/plan.md`). Dokumen UTS terdahulu diarsipkan di `docs-uts/`.

## Konvensi Penting Codebase
- Model `App\Models\LostItem` melindungi kolom `id`, `status`, `approved_at`, `resolved_at`, dan `last_reposted_at` lewat `$guarded`. Pada test atau seeder, assign kolom tersebut secara eksplisit di luar `new LostItem([...])`.
- Seluruh API bisnis yang membutuhkan identitas pengguna memakai middleware `auth:sanctum`.
- Pengujian fitur backend memakai MySQL (`backend/.env.testing`, database `uts_kepl_test`) dengan trait `RefreshDatabase`.

## Disiplin Alur Kerja (Wajib Dipatuhi)
1. **Ikuti `docs/plan.md`:** Kerjakan langkah secara berurutan. Setiap langkah di `docs/plan.md` wajib menjadi tepat 1 commit.
2. **TDD Ketat:** Commit test (`backend/tests/Feature/ItemWatchTest.php`) sebelum commit implementasi backend, dan pastikan test gagal (merah) lebih dulu.
3. **Dilarang Mengubah Test Agar Hijau:** Setelah test merah di-commit, jangan mengedit atau melonggarkan assertion di berkas test tersebut hanya untuk membuatnya lulus.
4. **Verifikasi Sebelum Klaim Selesai:** Jalankan `php artisan test` di `backend/` dan `pnpm run build` / `docker compose` untuk memastikan tidak ada regresi.
