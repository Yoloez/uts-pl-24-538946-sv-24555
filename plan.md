# Rencana Implementasi (`plan.md`) — Fitur Laporan Keluhan Fasilitas Kamar

Setiap langkah di bawah ini berdiri sendiri, dapat diverifikasi selesai/gagal secara independen, dan direalisasikan sebagai **tepat satu commit**.

1. **Langkah 1 — Spesifikasi PRD, ERD, Kontrak API, dan Rencana Kerja**
   - **Deliverable**: `PRD.md`, `erd.md`, `openapi.yaml`, dan `plan.md`.
   - **Kriteria Selesai**: Keempat berkas terdokumentasi di root repository, memuat acceptance criteria yang bisa diuji, skema constraint database, kontrak response/error OpenAPI, dan 5 langkah kerja.

2. **Langkah 2 — Skema Database & Model (`complaints`)**
   - **Deliverable**: Migrasi tabel `complaints` (`unique` pada `ticket_code`, `foreignId` ke `users` & `rooms`, kolom `nullable` pada `resolved_by` & `resolved_at`), model `Complaint`, serta relasi di `User` dan `Room`.
   - **Kriteria Selesai**: `php artisan migrate` berjalan sukses tanpa error dan struktur tabel sesuai `erd.md`.

3. **Langkah 3 — Penulisan Tes Otomatis Lebih Dulu (TDD Red)**
   - **Deliverable**: `backend/tests/Feature/ComplaintApiTest.php` yang menguji seluruh acceptance criteria (penghuni tanpa kamar ditolak `422`, maksimal 2 keluhan `open` per penghuni sehingga ke-3 ditolak `422`, pembuatan keluhan valid `201`, dan otorisasi `resolve` `403`/`422`/`200`).
   - **Kriteria Selesai**: `php artisan test --filter=ComplaintApiTest` dijalankan dan **GAGAL (merah)** karena endpoint dan controller belum diimplementasikan.

4. **Langkah 4 — Implementasi Backend API (TDD Green)**
   - **Deliverable**: `ComplaintController` (`index`, `store`, `resolve`) dan pendaftaran rute di `backend/routes/api.php` beserta log terstruktur.
   - **Kriteria Selesai**: Tanpa mengubah berkas tes pada Langkah 3, `php artisan test` dijalankan dan seluruh pengujian lulus (**HIJAU / PASS**).

5. **Langkah 5 — Antarmuka Frontend & Verifikasi Docker Compose**
   - **Deliverable**: Tipe `Complaint` (`frontend/src/types/index.ts`), form pengajuan & riwayat keluhan penghuni di `MyRoomView.vue`, serta panel daftar & penyelesaian keluhan admin di `App.vue`.
   - **Kriteria Selesai**: `docker compose up -d --build` berjalan sehat, penghuni dapat mengajukan keluhan dari UI, batas keluhan ke-3 ditolak di UI, dan admin dapat menandai keluhan selesai (`resolved`).
