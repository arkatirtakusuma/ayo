# AYO — Aspirasi YOgyakarta

Aplikasi Musrenbang kewilayahan (kelurahan & kecamatan) yang didukung AI matching dan cross-check Perwal Pelimpahan Kewenangan. Dirancang multi-tenant sehingga dapat dipakai beberapa Pemda sekaligus.

## Stack

- Laravel 11 + PHP 8.3
- PostgreSQL 18 + PostGIS + pgvector
- Blade + Livewire (rencana)

## Prasyarat

- PHP 8.3+, Composer
- PostgreSQL 18 dengan ekstensi `postgis` dan `vector`
- Ekstensi PHP: `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `xml`, `curl`

## Instalasi

```bash
git clone <url-repo> ayo
cd ayo
composer install
cp .env.example .env
php artisan key:generate
# Sesuaikan DB_* di .env
php artisan migrate
php artisan db:seed
php artisan serve# ayo
