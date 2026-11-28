# 🧺 KARTIKA LAUNDRY - Sistem Manajemen & Lacak Cucian (PHP + MySQL)

Aplikasi web manajemen operasional laundry, pencatatan transaksi, rekap penjualan bulanan otomatis, dan pelacakan cucian real-time untuk **KARTIKA LAUNDRY** (Padamara, Purbalingga).

---

## 📍 Informasi Outlet:
- **Nama Outlet**: KARTIKA LAUNDRY
- **Alamat**: Jl. MT. Haryono No.57, Desa Karangsentul, Kec. Padamara, Kabupaten Purbalingga, Jawa Tengah
- **No. WhatsApp**: +62 812-2780-0060 (081227800060)
- **Jam Operasional**: Senin–Sabtu 08.00–20.00 WIB | Minggu 13.00–19.00 WIB

---

## 🛠️ Tech Stack:
- **Bahasa**: PHP (Native, PDO)
- **Database**: MySQL (`laundry_db`)
- **Frontend / Desain**: Tailwind CSS CDN, Font Awesome Icons, Plus Jakarta Sans Font
- **Cocok untuk**: Laragon, XAMPP, maupun PHP Built-in Server

---

## 🌟 Fitur Utama:

### 1. 📊 Rekap Transaksi & Penjualan Bulanan Otomatis (`/admin/reports`)
- **Tanpa Rekap Tulis Manual**: Seluruh transaksi masuk, selesai, dan piutang direkap otomatis per bulan.
- **Ringkasan Keuangan**:
  - Total Omset / Uang Masuk (Lunas)
  - Total Tagihan Belum Lunas (Piutang)
  - Total Volume Berat Cucian (Kg) & Total Potong Pakaian (Pcs)
  - Rincian per Jenis Layanan (Cuci Setrika, Bed Cover, Karpet, dll).
- **Export Excel / CSV**: Download data pembukuan bulanan format .csv / Excel langsung siap pakai.
- **Cetak Laporan / Print PDF**: Format rapi siap cetak untuk arsip pemilik laundry.

### 2. 🔢 Pencatatan Berat (Kg) & Jumlah Potong Baju (Pcs)
- Saat membuat nota baru, admin mencatat **berat timbangan (kg)** sekaligus **jumlah helai pakaian (pcs)** agar tidak ada baju tertukar atau tercecer.

### 3. 📲 Notifikasi WhatsApp & Lacak Status Cucian (`/track`)
- **Notifikasi 1-Klik**: Admin dapat langsung mengirim pesan WhatsApp otomatis saat cucian **siap diambil / siap diantar**.
- **Lacak Mandiri**: Pelanggan mengecek status cucian langsung lewat website cukup dengan memasukkan nomor invoice/nota.

### 4. 💼 Dashboard Kasir & POS Admin (`/admin/orders`)
- **Kredensial Admin**: Atur `KARTIKA_ADMIN_USER` dan `KARTIKA_ADMIN_PASSWORD` sebagai environment variables sebelum login.
- **1-Klik Status**: Sedang Diproses ➔ Siap Diambil / Diantar ➔ Selesai.
- **1-Klik Pembayaran**: Belum Lunas ⇋ Lunas.

### Konfigurasi Rahasia
- Atur `KARTIKA_ADMIN_USER` dan `KARTIKA_ADMIN_PASSWORD` di environment Laragon sebelum login admin.
- Untuk versi Node.js, atur juga `SESSION_SECRET` dengan nilai acak minimal 32 karakter.
- `BANK_ACCOUNT_NUMBER` dan `BANK_ACCOUNT_HOLDER` opsional; informasi transfer hanya tampil jika keduanya diatur.
- Jangan commit database lokal, dump SQL, atau file `.env`; gunakan `.gitignore` yang sudah disediakan.

---

## 🚀 Cara Menjalankan Aplikasi:

### Opsi 1: Menggunakan PHP Built-in Server (Paling Cepat)
Double-klik file **`jalankan-server.bat`**, atau buka terminal:
```bash
cd "C:\Users\MyBook Hype\Downloads\sprint-laundry"
php -S localhost:8000 index.php
```
Akses di browser: [http://localhost:8000](http://localhost:8000)

### Opsi 2: Menggunakan Laragon / XAMPP
1. Pastikan database `laundry_db` sudah di-import dari file `laundry_db.sql`.
2. Jika diletakkan di `C:\laragon\www\kartika-laundry`:
   - Akses: [http://localhost/kartika-laundry](http://localhost/kartika-laundry) atau [http://kartika-laundry.test](http://kartika-laundry.test)

---

## 🌐 Navigasi Halaman:
- **Lacak Cucian Publik**: [http://localhost:8000/track](http://localhost:8000/track)
- **Portal Login Admin**: [http://localhost:8000/admin/login](http://localhost:8000/admin/login)
- **Kelola Pesanan**: [http://localhost:8000/admin/orders](http://localhost:8000/admin/orders)
- **Rekap Penjualan**: [http://localhost:8000/admin/reports](http://localhost:8000/admin/reports)
