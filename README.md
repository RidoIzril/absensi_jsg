# Absensi JSG — Laravel 12 + Tailwind CSS + MySQL

Aplikasi absensi karyawan berbasis web dengan role Admin, HRD, dan Karyawan. Check-in/check-out memakai HTML5 Geolocation API, validasi radius kantor di server, dan penyimpanan koordinat GPS ke MySQL.

## Persyaratan
- PHP 8.2 atau lebih baru dan ekstensi Laravel umum (OpenSSL, PDO, Mbstring, Tokenizer, XML, Ctype, JSON, BCMath, Fileinfo)
- Composer 2
- Node.js dan npm
- MySQL 8 / MariaDB
- XAMPP dapat digunakan untuk PHP dan MySQL.

## Instalasi Windows (PowerShell)
1. Ekstrak folder project, lalu buka folder `absensi_jsg` di VS Code.
2. Buat database MySQL bernama `absensi_jsg` melalui phpMyAdmin.
3. Jalankan:
   ```bash
   composer install
   copy .env.example .env
   php artisan key:generate
   ```
4. Pastikan konfigurasi database pada `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=absensi_jsg
   DB_USERNAME=root
   DB_PASSWORD=
   ```
5. Jalankan migrasi dan data contoh:
   ```bash
   php artisan migrate --seed
   ```
6. Install frontend dan jalankan Vite:
   ```bash
   npm install
   npm run dev
   ```
7. Buka terminal kedua:
   ```bash
   php artisan serve
   ```
8. Buka `http://127.0.0.1:8000`.

Untuk build aset produksi, jalankan `npm run build`.

## Akun demo
Semua akun demo menggunakan password `password`:
- Admin: `admin@absensijsg.test`
- HRD: `hrd@absensijsg.test`
- Karyawan: `karyawan@absensijsg.test`

Seed awal mengisi titik kantor contoh; sesuaikan koordinat melalui Pengaturan Lokasi Kantor. Segera ganti password demo sebelum aplikasi dipakai sungguhan. Registrasi publik pada contoh ini membuat role `karyawan`; HRD perlu menetapkan departemen melalui menu Karyawan.

## Fitur yang tersedia
- Login, logout, registrasi karyawan, dan role middleware.
- Dashboard berbeda untuk manajemen dan karyawan.
- Data karyawan, departemen, jadwal kerja per departemen.
- Check-in dan check-out manual dengan HTML5 Geolocation.
- Pemeriksaan radius kantor menggunakan perhitungan Haversine di server.
- Menyimpan latitude, longitude, waktu, dan jarak dari titik kantor.
- Pengajuan izin/sakit/cuti dan persetujuan HRD/Admin.
- Riwayat absensi dengan filter tanggal dan pagination.
- Pengaturan titik koordinat kantor dan radius oleh Admin.

## Catatan penting GPS
- Geolocation API hanya tersedia pada secure context: HTTPS atau `localhost`/`127.0.0.1` untuk pengembangan.
- Pengguna harus mengizinkan akses lokasi pada browser dan mengaktifkan layanan lokasi perangkat.
- Browser mengirim koordinat ke backend; backend menghitung jarak dan menentukan valid/tidak.
- Lokasi browser/GPS bukan bukti anti-kecurangan mutlak. Untuk penggunaan produksi, pertimbangkan kebijakan perangkat, audit log, pembatasan percobaan, dan pemantauan anomali.
- Atur latitude, longitude, dan radius kantor di menu **Pengaturan Lokasi Kantor**. Nilai seed awal hanya contoh koordinat Surabaya dan wajib diganti sesuai kantor sebenarnya.

## Batasan starter project
Ini adalah starter project fungsional untuk dikembangkan, bukan sistem HRIS enterprise yang sudah diaudit. Fitur lanjutan seperti ekspor Excel/PDF, kalender hari libur nasional, multi-cabang, notifikasi email, pengaturan shift lintas tengah malam, dan audit log belum disertakan. Pastikan lakukan pengujian dan review keamanan sebelum deployment.
