# Product Requirements Document (PRD)

## Sistem Pendukung Keputusan Prioritas Evakuasi Korban Bencana Menggunakan Metode AHP-TOPSIS

**Versi:** 1.0  
**Status:** Draft  
**Target Platform:** Web Application  
**Tech Stack:** Laravel 13 + Vue 3 + Inertia.js + Tailwind CSS + MySQL + Leaflet.js + AHP + TOPSIS

---

# 1. Latar Belakang
Saat terjadi bencana alam seperti gempa bumi, banjir, tanah longsor, tsunami, maupun kebakaran, jumlah korban yang membutuhkan pertolongan sering kali melebihi kapasitas tim penyelamat.
Petugas evakuasi harus menentukan korban mana yang harus dievakuasi terlebih dahulu. Keputusan yang hanya berdasarkan pengalaman berpotensi menimbulkan subjektivitas dan inkonsistensi.
Sistem ini dikembangkan untuk membantu menghasilkan rekomendasi prioritas evakuasi berdasarkan beberapa kriteria menggunakan metode **Analytical Hierarchy Process (AHP)** sebagai penentu bobot dan **TOPSIS** sebagai metode perangkingan.

---

# 2. Problem Statement
- Tidak ada standar penentuan prioritas evakuasi.
- Keputusan masih subjektif.
- Banyaknya korban menyebabkan proses evaluasi memakan waktu.
- Sulit menentukan siapa yang paling membutuhkan pertolongan terlebih dahulu.

---

# 3. Tujuan Sistem
- Mengelola data korban bencana.
- Mengelola data lokasi dan kejadian bencana.
- Menghitung bobot kriteria menggunakan AHP.
- Menghasilkan ranking prioritas menggunakan TOPSIS.
- Menampilkan rekomendasi evakuasi secara cepat.
- Menampilkan lokasi korban pada peta.

---

# 4. Target Pengguna
## Administrator
- Login
- Kelola User
- Kelola Kriteria
- Kelola Bobot
- Kelola Jenis Bencana
- Kelola Data Lokasi
- Melihat seluruh hasil SPK

## Petugas Evakuasi
- Login
- Input data korban
- Update kondisi korban
- Menjalankan proses SPK
- Melihat hasil ranking
- Melihat peta lokasi

---

# 5. Ruang Lingkup
## Termasuk
- Login
- Dashboard
- CRUD Korban
- CRUD Lokasi
- CRUD Kriteria
- Perhitungan AHP
- Perhitungan TOPSIS
- Dashboard Ranking
- Peta Lokasi
- Export PDF

## Tidak Termasuk
- AI Vision
- IoT
- Integrasi Drone
- Integrasi data BNPB real-time

---

# 6. Kriteria SPK
| Kode | Kriteria | Jenis |
|------|----------|-------|
| C1 | Tingkat Cedera | Benefit |
| C2 | Usia | Benefit |
| C3 | Tingkat Kesadaran | Benefit |
| C4 | Risiko Lokasi | Benefit |
| C5 | Jarak Tim Evakuasi | Cost |
| C6 | Akses Jalan | Benefit |
| C7 | Kondisi Cuaca | Benefit |

---

# 7. Modul Sistem
- Authentication
- Dashboard
- Master Data
- Data Bencana
- Data Korban
- Data Kriteria
- Perhitungan AHP
- Perhitungan TOPSIS
- Hasil Ranking
- Peta Lokasi
- Laporan PDF

---

# 8. Struktur Database
- users
- disasters
- victims
- criteria
- ahp_matrix
- victim_scores
- rankings

---

# 9. Workflow
```text
Login
  ↓
Input Data Korban
  ↓
Input Penilaian Kriteria
  ↓
Hitung Bobot AHP
  ↓
Hitung TOPSIS
  ↓
Ranking Prioritas
  ↓
Tampilkan Peta
  ↓
Export PDF
```

---

# 10. Algoritma

## AHP
- Matriks Perbandingan
- Normalisasi
- Eigen Vector
- λ Max
- Consistency Index (CI)
- Consistency Ratio (CR)

Output: Bobot Kriteria

## TOPSIS
- Matriks Keputusan
- Normalisasi
- Pembobotan
- Solusi Ideal Positif
- Solusi Ideal Negatif
- Separation Measure
- Nilai Preferensi
- Ranking

---

# 11. Non Functional Requirements
- Waktu proses < 3 detik
- Responsive (Desktop, Tablet, Mobile)
- Authentication & Authorization
- Password Hash
- Availability target 99%

---

# 12. Tech Stack
- Backend: Laravel 13 + PHP 8.3
- Frontend: Vue.js 3 + Inertia.js + Tailwind CSS
- Database: MySQL
- Maps: Leaflet.js + OpenStreetMap
- Charts: Chart.js
- Authentication: Laravel Breeze
- Deployment: Docker + Nginx

---

# 13. Roadmap
1. Authentication & Dashboard
2. CRUD Master Data
3. Implementasi AHP
4. Implementasi TOPSIS
5. Dashboard Analytics
6. Maps
7. Export PDF

---

# 14. Future Scope
- Integrasi API cuaca
- Optimasi rute evakuasi
- WebSocket realtime (Laravel Reverb)
- Multi-kejadian bencana
- Aplikasi mobile petugas

---

# Catatan
Sistem dirancang berbasis **kejadian bencana (incident-based)** sehingga setiap kejadian memiliki banyak korban dan setiap proses perhitungan SPK dilakukan secara terpisah untuk tiap kejadian.