# LabaRugi: Aplikasi Laporan Profit/Loss Berbasis Chart of Account (COA)

Aplikasi full-stack untuk mengelola Kategori COA, Chart of Account (COA), dan Transaksi keuangan, lalu menghasilkan laporan Profit/Loss bulanan yang dapat diekspor ke file Excel (`.xlsx`).

## Arsitektur & Stack

- **Backend (`backend/`)**: Laravel 12 (PHP 8.2+), MySQL (lokal) / PostgreSQL (Neon cloud), Laravel Sanctum (Bearer token), Maatwebsite Excel (`^4.0`).
- **Frontend (`frontend/`)**: Nuxt 3 + Vue 3 + Tailwind CSS (project terpisah, berkomunikasi ke backend melalui REST API dengan CORS).

## Struktur Folder

```text
tes_magang/
├── backend/    # REST API Laravel 12
├── frontend/   # Aplikasi web Nuxt 3
└── README.md
```

## Prasyarat (Lokal)

- PHP >= 8.2 (ekstensi `pdo_mysql`, `gd`, `zip` aktif)
- Composer >= 2.x
- MySQL >= 8.0 (Laragon / MariaDB)
- Node.js >= 20.x dan npm

## Cara Instalasi & Menjalankan Lokal

### 1. Setup Backend (Laravel)

1. Buat database MySQL kosong bernama `profit_loss_coa`:

```sql
CREATE DATABASE IF NOT EXISTS profit_loss_coa;
```

2. Masuk ke folder `backend`, salin `.env`, pasang dependensi, dan generate key:

```bash
cd backend
cp .env.example .env
composer install
php artisan key:generate
```

3. Sesuaikan konfigurasi database dan URL frontend di `backend/.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=profit_loss_coa
DB_USERNAME=root
DB_PASSWORD=

FRONTEND_URL=http://localhost:3000
```

4. Jalankan migration dan seeder (membuat akun admin, 5 kategori, 8 COA, transaksi Jan-Mar 2022 sesuai contoh soal, serta data tahun 2026):

```bash
php artisan migrate --seed
```

5. Jalankan server backend:

```bash
php artisan serve
```

Backend berjalan di `http://localhost:8000` (API di `http://localhost:8000/api`).

### 2. Setup Frontend (Nuxt 3)

1. Buka terminal baru, masuk ke folder `frontend`, salin `.env`, dan pasang dependensi:

```bash
cd frontend
cp .env.example .env
npm install
```

2. Pastikan `frontend/.env` mengarah ke URL API backend:

```dotenv
NUXT_PUBLIC_API_BASE_URL=http://localhost:8000/api
```

3. Jalankan server pengembangan Nuxt:

```bash
npm run dev
```

Frontend berjalan di `http://localhost:3000`.

## Akun Demo (Seeder)

- **Email**: `admin@example.com`
- **Password**: `password`

## Daftar Endpoint API

Semua endpoint memakai prefix `/api` dan format JSON. Kecuali `POST /api/login`, semua endpoint wajib mengirim header `Authorization: Bearer <token>`.

| Method | Endpoint | Deskripsi |
| --- | --- | --- |
| POST | `/api/register` | Daftar akun baru dan mendapatkan Bearer token Sanctum |
| POST | `/api/login` | Login dan mendapatkan Bearer token Sanctum |
| GET | `/api/me` | Data user yang sedang login |
| POST | `/api/logout` | Revoke token aktif |
| GET, POST | `/api/coa-categories` | Daftar & tambah kategori COA |
| GET, PUT, DELETE | `/api/coa-categories/{id}` | Detail, ubah, hapus kategori (ditolak 422 jika masih dipakai COA) |
| GET, POST | `/api/coas` | Daftar & tambah COA (kode unik) |
| GET, PUT, DELETE | `/api/coas/{id}` | Detail, ubah, hapus COA (ditolak 422 jika masih dipakai transaksi) |
| GET, POST | `/api/transactions` | Daftar (dukung filter `start_date`, `end_date`, `coa_id`, `search`) & tambah transaksi |
| GET, PUT, DELETE | `/api/transactions/{id}` | Detail, ubah, hapus transaksi |
| GET | `/api/reports/profit-loss?start=YYYY-MM&end=YYYY-MM` | Laporan Profit/Loss per bulan |
| GET | `/api/reports/profit-loss/export?start=YYYY-MM&end=YYYY-MM` | Unduh laporan Profit/Loss dalam format `.xlsx` |

## Menjalankan Pengujian

### Backend (PHPUnit)

```bash
cd backend
php artisan test
```

### Frontend (Production Build Check)

```bash
cd frontend
npm run build
```
