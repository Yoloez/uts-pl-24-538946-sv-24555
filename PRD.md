# PRD — Fitur Laporan Keluhan Fasilitas Kamar (`Room Complaints`)

## 1. Masalah
Penghuni kost saat ini tidak memiliki saluran terstruktur di dalam aplikasi untuk melaporkan kerusakan fasilitas kamar (misalnya AC mati, keran bocor, atau WiFi lambat). Laporan yang dilakukan melalui chat pribadi sering tenggelam, tidak terlacak status penanganannya oleh penghuni maupun admin, dan tidak terikat otomatis dengan unit kamar yang sedang ditempati.

## 2. Penggunanya Siapa
- **Penghuni Kost (Role: `penghuni`)**: Mengajukan laporan keluhan untuk kamar yang sedang ditempatinya dan memantau status penyelesaian laporan (`open` / `resolved`).
- **Administrator Kost (Role: `admin`)**: Melihat seluruh laporan keluhan dari semua kamar dan menandai laporan sebagai selesai (`resolved`) setelah perbaikan dilakukan.

## 3. Out of Scope
- Unggah lampiran foto/video kerusakan.
- Notifikasi push, email, atau integrasi WhatsApp gateway.
- Komentar/balasan percakapan dua arah pada tiket keluhan.
- Pembatalan atau penghapusan laporan oleh penghuni setelah dikirim.

## 4. Acceptance Criteria
1. **Penghuni Tanpa Kamar Ditolak (`422`)**: Penghuni yang belum menempati kamar (`room_id = null`) dan mengirim `POST /api/complaints` harus ditolak dengan status HTTP `422 Unprocessable Entity`.
2. **Batas Maksimal 2 Keluhan `open` Per Penghuni (`422`)**: Satu penghuni hanya boleh memiliki maksimal **2 laporan keluhan berstatus `open`** secara bersamaan. Pengajuan laporan ke-3 ketika 2 laporan sebelumnya masih berstatus `open` harus ditolak dengan status HTTP `422 Unprocessable Entity`.
3. **Pembuatan Keluhan Valid (`201`)**: Penghuni yang aktif menempati kamar dan memiliki kurang dari 2 keluhan `open` dapat mengirim keluhan (`title`, `category`, `description`) dan menerima respons `201 Created` beserta `ticket_code` unik dan `status = open` yang otomatis terikat pada `room_id` miliknya.
4. **Otorisasi & Transisi Status Penyelesaian (`403` / `422` / `200`)**: Hanya `admin` yang dapat memanggil `PATCH /api/complaints/{id}/resolve` untuk mengubah status menjadi `resolved` (`200 OK`). Penghuni yang memanggil endpoint tersebut ditolak `403 Forbidden`, dan permintaan resolve terhadap keluhan yang sudah `resolved` ditolak `422 Unprocessable Entity`.
