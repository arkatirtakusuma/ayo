<div align="center">
  <img src="public/images/screenshot-aplikasi.jpeg" alt="AYO Aspirasi Yogyakarta" width="100%" style="border-radius: 10px; margin-bottom: 20px;" />
  <h1>AYO<br>Aspirasi Yang Otentik</h1>
  <p><strong>Platform Perencanaan Pembangunan Daerah (Musrenbang) Berbasis Data & Kecerdasan Buatan</strong></p>

  <!-- Badges -->
  <a href="https://laravel.com"><img src="https://img.shields.io/badge/Laravel-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel"></a>
  <a href="https://www.php.net"><img src="https://img.shields.io/badge/PHP_8.3-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP"></a>
  <a href="https://www.postgresql.org"><img src="https://img.shields.io/badge/PostgreSQL-316192?style=for-the-badge&logo=postgresql&logoColor=white" alt="PostgreSQL"></a>
  <a href="https://postgis.net"><img src="https://img.shields.io/badge/PostGIS-336791?style=for-the-badge&logo=postgresql&logoColor=white" alt="PostGIS"></a>
  <a href="https://tailwindcss.com"><img src="https://img.shields.io/badge/Tailwind_CSS_v4-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white" alt="Tailwind"></a>
  <a href="https://alpinejs.dev"><img src="https://img.shields.io/badge/Alpine.js-8BC0D0?style=for-the-badge&logo=alpine.js&logoColor=white" alt="Alpine.js"></a>
  <img src="https://img.shields.io/badge/AI-pgvector_768d-purple?style=for-the-badge" alt="AI pgvector">
</div>

<br>

<h2 align="center">"Dirancang untuk Warga, Bukan untuk Birokrat"</h2>

**AYO (Aspirasi Yang Otentik)** adalah aplikasi Musrenbang kewilayahan (kelurahan & kecamatan) yang didukung oleh *AI Matching* dan *cross-check* Perwal Pelimpahan Kewenangan. Dirancang sebagai **Multi-tenant SaaS**, aplikasi ini dapat digunakan oleh beberapa Pemerintah Daerah (Pemda) sekaligus dengan terminologi wilayah yang adaptif (contoh: Kemantren/Kelurahan untuk Kota, Kapanewon/Kalurahan untuk Kabupaten).

## ✨ Fitur Utama
- **Multi-tenant & Multi-terminologi**: Mendukung penyesuaian istilah wilayah sesuai daerah.
- **Alur Usulan End-to-End**: Warga -> Kelurahan -> Kecamatan -> SKPD -> Bappeda.
- **Smart Matching (AI)**: Menggunakan `pgvector` untuk mendeteksi kesamaan usulan (duplikasi) secara cerdas.
- **Manajemen SLA**: Pemantauan tenggat waktu (SLA) otomatis di setiap tahapan birokrasi.
- **Notifikasi Terpusat**: Notifikasi *real-time* via *bell dropdown* untuk operator.
- **Verifikasi Berlapis**: 
  - Verifikasi Bukti Dukung (Bappeda)
  - Verifikasi Penolakan SKPD (Re-routing/Rekap Kota)
  - Persetujuan Perpanjangan SLA (Bappeda)

## 🛠 Stack Teknologi

- **Backend**: Laravel 11 + PHP 8.3
- **Database**: PostgreSQL 18 + PostGIS (Data Spasial) + pgvector (AI Embedding)
- **Frontend**: Blade Templating + Tailwind CSS v4 + Alpine.js 3 + Lucide Icons + Tom Select
- **Bundler**: Vite

## 📋 Prasyarat

- PHP 8.3+, Composer
- Node.js & NPM
- PostgreSQL 18 dengan ekstensi `postgis` dan `vector`
- Ekstensi PHP: `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `xml`, `curl`

## 🚀 Instalasi

```bash
# 1. Clone repositori
git clone https://github.com/arkatirtakusuma/ayo.git
cd ayo

# 2. Install dependensi backend
composer install

# 3. Install dependensi frontend
npm install

# 4. Setup environment
cp .env.example .env
php artisan key:generate

# 5. Sesuaikan kredensial database di file .env (DB_*)
# Pastikan database sudah dibuat dan ekstensi postgis & vector terpasang.

# 6. Migrasi database & isi data simulasi
php artisan migrate:fresh --seed

# 7. Build asset frontend
npm run build

# 8. Jalankan server lokal
php artisan serve

```

## 🗺️ Status Pengembangan
Saat ini proyek berada pada fase 5E.3 (Selesai) dan sedang menuju 5E.4 (Rekap Kota).
Alur inti birokrasi, verifikasi dokumen, penolakan, dan perpanjangan SLA sudah berfungsi dengan baik dan teruji.
