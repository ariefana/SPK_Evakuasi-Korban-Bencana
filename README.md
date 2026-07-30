# SPK Penentuan Prioritas Evakuasi Korban Bencana (AHP - TOPSIS)

Sistem Pendukung Keputusan (SPK) berbasis web untuk menentukan prioritas evakuasi korban bencana secara dinamis menggunakan gabungan metode **Analytical Hierarchy Process (AHP)** untuk pembobotan kriteria dan **TOPSIS** untuk perangkingan tingkat kegawatan korban.

Aplikasi ini dibangun menggunakan arsitektur **Single Page Application (SPA)** modern dengan kombinasi teknologi **Laravel 11**, **Vue 3 (Composition API)**, **Inertia.js**, **Tailwind CSS**, dan peta interaktif **Leaflet.js**.

---

## 🛠️ Fitur Utama

1.  **Dashboard Reaktif**: Statistik korban (Total Korban, Menunggu, Proses, Selesai) secara riil beserta diagram donat (*donut chart*) reaktif berbasis SVG.
2.  **Manajemen Kejadian Bencana**: CRUD riwayat bencana alam dengan pengamanan *restricted delete* (bencana tidak dapat dihapus jika masih memiliki data korban terdaftar).
3.  **Manajemen Data Korban & Pemetaan GIS**: Penginputan profil korban beserta penentuan lokasi GPS melalui marker *drag-and-drop* pada peta Leaflet.js (OpenStreetMap) dan pengisian 7 kriteria SPK.
4.  **Kalkulator Pembobotan AHP**: Penentuan kepentingan antar kriteria dengan slider interaktif (skala Saaty 1-9) dilengkapi pendeteksi otomatis rasio konsistensi (*Consistency Ratio* / CR). Bobot hanya dapat disimpan jika $CR < 0.10$.
5.  **Visualisasi Langkah TOPSIS**: Transparansi perhitungan matematis di frontend yang menampilkan tabel matriks keputusan awal ($X_{ij}$), matriks normalisasi ($R_{ij}$), matriks terbobot ($V_{ij}$), dan pencarian solusi ideal positif/negatif.
6.  **Peta Hasil Perangkingan & Cetak Laporan**: Marker visual korban pada peta dengan skala warna kedaruratan (Merah: Tinggi/Kritis, Kuning: Sedang, Hijau: Rendah) beserta tombol cetak laporan PDF instan berformat A4 bersih.
7.  **Pembatasan Hak Akses (RBAC)**: Pemisahan tegas wewenang antara akun **Administrator** (kelola bencana & bobot AHP) dan **Petugas Lapangan** (kelola korban, peta koordinat, dan cetak PDF).

---

## 📋 Prasyarat Sistem

Sebelum menjalankan aplikasi, pastikan komputer Anda telah terinstal:
*   PHP >= 8.2 (disarankan menggunakan Laragon atau XAMPP terbaru)
*   Composer
*   Node.js (versi LTS) & NPM
*   MySQL / MariaDB Server

---

## 🚀 Panduan Instalasi & Menjalankan Aplikasi

Ikuti langkah-daskah di bawah ini untuk menjalankan projek di server lokal Anda:

### 1. Clone Repositori
```bash
git clone https://github.com/USERNAME/spk_uas.git
cd spk_uas
```

### 2. Instal Dependensi
Instal pustaka backend (PHP) dan frontend (Node.js):
```bash
# Instal dependensi PHP Laravel
composer install

# Instal dependensi JavaScript Vue/Vite
npm install
```

### 3. Konfigurasi Environment (`.env`)
Salin berkas `.env.example` menjadi `.env`:
```bash
cp .env.example .env
```
Buka berkas `.env` dan sesuaikan koneksi database Anda (biasanya port `3306` dengan user `root` tanpa password):
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=spk_database
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Generate Application Key
```bash
php artisan key:generate
```

### 5. Inisialisasi Database (Migrasi & Seeder)
Buat database baru bernama `spk_database` di server MySQL lokal Anda (melalui phpMyAdmin, HeidiSQL, dll). Setelah itu, jalankan migrasi tabel beserta data awal (*seeder*):
```bash
php artisan migrate:fresh --seed
```
*Perintah di atas akan otomatis membuat akun pengujian, data bencana awal, 7 kriteria default (C1-C7), data korban simulator area Bantul, dan matriks AHP berpasangan.*

### 6. Kompilasi Aset Frontend
Jalankan server kompilasi aset Vite (untuk masa pengembangan):
```bash
npm run dev
```

### 7. Jalankan Server Laravel
Buka terminal baru di folder yang sama dan jalankan server lokal PHP:
```bash
php artisan serve
```
Aplikasi kini dapat diakses melalui browser di alamat: **[http://127.0.0.1:8000](http://127.0.0.1:8000)**

---

## 🔑 Akun Akses Pengujian (Quick Login)

Halaman login telah dilengkapi fitur tombol masuk cepat. Kredensial akun pengujian default adalah sebagai berikut:

*   **Administrator (Admin)**
    *   **Email**: `admin@evakuasi.id`
    *   **Password**: `password`
*   **Petugas Lapangan (Petugas)**
    *   **Email**: `petugas@evakuasi.id`
    *   **Password**: `password`
