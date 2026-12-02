<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

# CineTix - Sistem Pembelian Tiket Bioskop Online
## Ringkasan
Web pemesanan tiket bioskop: katalog film (Now Playing/Upcoming), filter 
jadwal,
seat map interaktif, checkout + pembayaran Midtrans Sandbox, e-ticket QR,
riwayat transaksi, Collectible Stub, dan dashboard admin (CRUD film, studio, 
jadwal).
## Tech stack- Laravel (versi terbaru), PHP 8.2+, MySQL, Blade + Tailwind CSS, Laravel 
Breeze- QR: simplesoftwareio/simple-qrcode; Pembayaran: midtrans/midtrans-php 
(Snap, sandbox)
## Perintah- Jalankan: php artisan serve  dan  npm run dev- Migrasi + data awal: php artisan migrate:fresh --seed- Test: php artisan test
## Aturan wajib- Role disimpan di kolom users.role (user/admin). JANGAN cek domain email.- Akses admin lewat middleware 'admin' pada route group /admin.- Skema database hanya berubah lewat migration baru. Jangan edit migration 
lama yang sudah di-merge.- Logika bisnis (booking, pembayaran) ditaruh di app/Services, bukan di 
controller.- Double booking dicegah di DB: unique (showtime_id, seat_id) di tabel 
booking_seats
+ DB::transaction dengan lockForUpdate.- Kursi ditahan sementara lewat bookings.expires_at (server-side). Timer di 
browser hanya tampilan.- Status booking: pending, paid, cancelled, expired.- Kunci Midtrans hanya dari .env (config/services.php). Jangan hardcode atau 
commit.- Setiap fitur baru wajib ada Feature test untuk jalur utama dan kasus gagal.- Semua teks UI berbahasa Indonesia.

## Alur kerja- Satu fitur = satu branch feature/<nama> = satu PR. Jangan commit ke main.- Sebelum menulis kode, buat rencana (file yang diubah, migrasi, route, test) 
dan tunggu persetujuan.- Setelah selesai: jalankan php artisan test dan laporkan hasilnya apa 
adanya.