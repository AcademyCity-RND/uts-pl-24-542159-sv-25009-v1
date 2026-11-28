# PRD — Fitur Pantauan Barang (Watchlist) JejakBarang

## 1. Masalah

Pengguna JejakBarang yang ingin mengikuti perkembangan satu atau beberapa pengumuman barang hilang maupun temuan milik orang lain harus mencari ulang barang tersebut di papan publik setiap kali membuka aplikasi. Belum tersedia mekanisme daftar pantauan pribadi beserta catatan singkat untuk menandai progres pengecekan (misalnya sudah ditanyakan ke pos satpam).

## 2. Penggunanya Siapa

- **Pengguna Terautentikasi (`role: user` dan `role: admin`):** Pengguna yang masuk menggunakan Bearer Token Sanctum dapat menambah, melihat, dan menghapus pantauan pada barang aktif milik pengguna lain.
- **Tamu Publik (tanpa login):** Tidak memiliki akses ke fitur pantauan barang.

## 3. Out of Scope

- Pengiriman notifikasi otomatis melalui email, WhatsApp, atau push notification saat status barang berubah.
- Pembuatan halaman MPA baru di luar halaman `index.html` dan `detail.html` yang sudah ada.
- Tampilan jumlah pemantau secara publik pada kartu atau detail barang.
- Perubahan aturan moderasi, klaim penemuan (`item_reports`), atau masa tayang 72 jam (`repost`) yang sudah berjalan.

## 4. Acceptance Criteria

1. **AC-1 (Tambah & Daftar Pantauan):** Pengguna terautentikasi yang bukan pemilik barang memanggil `POST /api/items/{id}/watch` pada barang berstatus `approved` dan belum kedaluwarsa (dengan `note` opsional maksimal 150 karakter) $\rightarrow$ ditanggapi `201 Created`, tersimpan di `item_watches`, dan muncul di `GET /api/watches` (`200 OK`) beserta `meta.count` dan `meta.max_limit: 3`.
2. **AC-2 (Batas Kuota 3 Pantauan):** Jika pengguna sudah memantau 3 barang, permintaan `POST /api/items/{id}/watch` untuk barang ke-4 ditolak `422 Unprocessable Entity` dan jumlah pantauan di database tetap 3. Setelah 1 pantauan dihapus via `DELETE /api/items/{id}/watch` (`200 OK`), slot pantauan baru kembali diterima (`201 Created`).
3. **AC-3 (Larangan Memantau Barang Sendiri):** Pengguna mencoba memantau barang yang ia laporkan sendiri (`lost_item.user_id == user.id`) $\rightarrow$ ditolak `422 Unprocessable Entity`.
4. **AC-4 (Hanya Barang Aktif Belum Kedaluwarsa):** Pengguna mencoba memantau barang berstatus selain `approved` (`pending`, `rejected`, `resolve_requested`, `resolved`) atau barang `approved` yang telah melewati masa tayang 72 jam (`is_expired = true`) $\rightarrow$ ditolak `409 Conflict`.
5. **AC-5 (Anti-Duplikat, Validasi, & Autentikasi):** Memantau barang yang sama dua kali ditolak `409 Conflict` (didukung constraint `UNIQUE(user_id, lost_item_id)` di database); `note` lebih dari 150 karakter ditolak `422 Unprocessable Entity`; `id` barang tidak ada atau pantauan belum dibuat saat `DELETE` ditolak `404 Not Found`; permintaan tanpa token Sanctum ditolak `401 Unauthorized`.
