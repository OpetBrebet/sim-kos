# SIM-KOS (Sistem Informasi Manajemen Kos)

Aplikasi web CRUD berbasis PHP Native dan PostgreSQL untuk mengelola operasional harian indekos. Dibuat untuk Tugas Proyek Fase 4 Mata Kuliah Basis Data, Kelompok 5 Paralel Praktikum P3.

## Anggota Kelompok

1. M. Ridwan Assayyidi Nasution (`M0403251020`)
2. Kenan Rainer Rajaguguk (`M0403251088`)
3. Gheren Ramandra Saputra (`M0403251136`)

## Prasyarat

- PHP 8.1 dengan ekstensi `pdo_pgsql` dan `pgsql` di `php.ini`
- PostgreSQL 14+

## Instalasi & Menjalankan Aplikasi

### 1. Siapkan Basis Data PostgreSQL

Buat database baru lalu impor skema dan data dari `database/sim_kos.sql`
```bash
createdb -U postgres proyek
psql -U postgres -d proyek -f database/sim_kos.sql
```

### 2. Konfigurasi Koneksi (Opsional)

Default `config/db.php`:

- Host: `127.0.0.1`
- Port: `5432`
- Database: `proyek`
- User: `postgres`
- Password: `""`

Atau atur lewat env

```bash
export SIMKOS_DB_HOST=127.0.0.1
export SIMKOS_DB_PORT=5432
export SIMKOS_DB_NAME=proyek
export SIMKOS_DB_USER=postgres
export SIMKOS_DB_PASS=password
```

### 3. Jalankan Server PHP

Dari dalam folder `sim-kos`

```bash
# Akses lokal saja (http://127.0.0.1:8088)
php -S 127.0.0.1:8088
```

Atau agar dapat diakses jaringan yang sama

```bash
php -S 0.0.0.0:8088
```
