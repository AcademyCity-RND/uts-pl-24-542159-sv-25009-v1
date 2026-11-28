# ERD & Bentuk Data — Fitur Pantauan Barang (`item_watches`)

## 1. Diagram Relasi Entitas

```mermaid
erDiagram
    users ||--o{ lost_items : "melaporkan (user_id)"
    users ||--o{ item_watches : "memantau (user_id)"
    lost_items ||--o{ item_watches : "dipantau pada (lost_item_id)"

    users {
        bigint id PK
        string name
        string email UK
        enum role
    }

    lost_items {
        bigint id PK
        bigint user_id FK
        string item_name
        enum category
        enum status
        timestamp approved_at
    }

    item_watches {
        bigint id PK
        bigint user_id FK "NOT NULL, CASCADE"
        bigint lost_item_id FK "NOT NULL, CASCADE"
        varchar_150 note "NULLABLE"
        timestamp created_at
        timestamp updated_at
    }
```

## 2. Definisi Tabel `item_watches`

| Kolom | Tipe SQL | Nullability | Default | Key & Constraint | Keterangan |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | `PRIMARY KEY` | Identitas unik entri pantauan |
| `user_id` | `BIGINT UNSIGNED` | `NOT NULL` | — | `FK -> users(id) ON DELETE CASCADE`, `INDEX`, bagian dari `UNIQUE` | Pemilik daftar pantauan |
| `lost_item_id` | `BIGINT UNSIGNED` | `NOT NULL` | — | `FK -> lost_items(id) ON DELETE CASCADE`, bagian dari `UNIQUE` | Barang yang dipantau |
| `note` | `VARCHAR(150)` | `NULLABLE` | `NULL` | — | Catatan singkat pribadi opsional |
| `created_at` | `TIMESTAMP` | `NULLABLE` | `NULL` | — | Waktu mulai memantau |
| `updated_at` | `TIMESTAMP` | `NULLABLE` | `NULL` | — | Waktu pembaruan catatan |

## 3. Constraint Database & Pemisahan Tanggung Jawab

| Aturan | Lokasi Penegakan | Mekanisme Teknis |
| :--- | :--- | :--- |
| User dan barang harus valid & ikut terhapus saat induk dihapus | **Database** | `FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE` dan `FOREIGN KEY (lost_item_id) REFERENCES lost_items(id) ON DELETE CASCADE` |
| Satu user tidak boleh memantau barang yang sama dua kali | **Database** + Aplikasi | `UNIQUE KEY item_watches_user_item_unique (user_id, lost_item_id)` + validasi awal `409 Conflict` |
| Catatan pribadi bersifat opsional maksimal 150 karakter | **Database** + Aplikasi | `VARCHAR(150) NULL` + `StoreItemWatchRequest` (`nullable`, `string`, `max:150`) |
| Kuota maksimal 3 pantauan aktif per user | **Aplikasi** | `DB::transaction` dengan `User::lockForUpdate()` sebelum menghitung pantauan dan menyimpan |
| Dilarang memantau barang milik sendiri (`user_id == owner`) | **Aplikasi** | Pemeriksaan kepemilikan pada controller $\rightarrow$ `422 Unprocessable Entity` |
| Hanya barang `approved` dan belum kedaluwarsa ($\le$ 72 jam) | **Aplikasi** | Pemeriksaan `status === 'approved' && !$item->is_expired` $\rightarrow$ `409 Conflict` |
