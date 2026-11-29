# Entity Relationship Diagram (ERD) — Fitur Laporan Keluhan (`complaints`)

## 1. Diagram Relasi

```mermaid
erDiagram
    USERS ||--o{ COMPLAINTS : "submits (user_id)"
    USERS ||--o{ COMPLAINTS : "resolves (resolved_by)"
    ROOMS ||--o{ COMPLAINTS : "receives (room_id)"

    USERS {
        bigint id PK
        string name
        string email UK
        enum role "admin | penghuni"
        bigint room_id FK "nullable"
    }

    ROOMS {
        bigint id PK
        string room_number UK
        string type
        enum status "available | full | maintenance"
    }

    COMPLAINTS {
        bigint id PK
        string ticket_code UK "NOT NULL, UNIQUE (max 30)"
        bigint user_id FK "NOT NULL -> users.id (CASCADE)"
        bigint room_id FK "NOT NULL -> rooms.id (CASCADE)"
        string title "NOT NULL (max 150)"
        enum category "listrik | air | internet | perabotan | lainnya (NOT NULL)"
        text description "NOT NULL"
        enum status "open | resolved (NOT NULL, DEFAULT open)"
        bigint resolved_by FK "NULLABLE -> users.id (SET NULL)"
        timestamp resolved_at "NULLABLE"
        timestamp created_at
        timestamp updated_at
    }
```

## 2. Spesifikasi Kolom & Constraint Database (`complaints`)

| Kolom | Tipe Data | Constraint Database | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PRIMARY KEY`, `AUTO_INCREMENT` | Identifier unik laporan keluhan |
| `ticket_code` | `VARCHAR(30)` | `NOT NULL`, `UNIQUE` | Kode tiket unik (format: `CMP-YYYYMMDD-XXXX`) |
| `user_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FOREIGN KEY` -> `users(id)` `ON DELETE CASCADE` | Penghuni yang membuat laporan |
| `room_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FOREIGN KEY` -> `rooms(id)` `ON DELETE CASCADE` | Kamar terkait yang dilaporkan |
| `title` | `VARCHAR(150)` | `NOT NULL` | Judul singkat keluhan |
| `category` | `ENUM('listrik','air','internet','perabotan','lainnya')` | `NOT NULL` | Kategori fasilitas bermasalah |
| `description` | `TEXT` | `NOT NULL` | Rincian keluhan fasilitas |
| `status` | `ENUM('open','resolved')` | `NOT NULL`, `DEFAULT 'open'` | Status penanganan keluhan |
| `resolved_by` | `BIGINT UNSIGNED` | `NULLABLE`, `FOREIGN KEY` -> `users(id)` `ON DELETE SET NULL` | Admin yang menyelesaikan keluhan |
| `resolved_at` | `TIMESTAMP` | `NULLABLE` | Waktu keluhan diselesaikan |
| `created_at` | `TIMESTAMP` | `NULLABLE` | Waktu pembuatan |
| `updated_at` | `TIMESTAMP` | `NULLABLE` | Waktu pembaruan terakhir |

## 3. Penegakan Aturan di Database
- **Unique Constraint**: `ticket_code` dijamin unik pada level tabel (`unique('ticket_code')`) untuk mencegah duplikasi nomor tiket.
- **Referential Integrity (Foreign Key)**: `user_id` dan `room_id` wajib merujuk ke entitas valid di `users` dan `rooms` (`cascadeOnDelete`), sedangkan `resolved_by` bersifat `nullable` dengan `nullOnDelete` agar riwayat keluhan tetap aman bila akun admin dihapus.
- **Nullability**: Kolom inti (`ticket_code`, `user_id`, `room_id`, `title`, `category`, `description`, `status`) bersifat `NOT NULL`; hanya `resolved_by` dan `resolved_at` yang `NULLABLE`.
