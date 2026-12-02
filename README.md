# MiguNani

Website belajar bahasa Jepang JLPT N5–N1. Dibuat dengan Laravel, Blade,
Tailwind CSS, Filament, dan Laravel Socialite.

Fitur: flashcard, kuis pilihan ganda, latihan mengetik, latihan menulis huruf,
tes JLPT, riwayat hasil, persetujuan akun dan device oleh admin, serta
antarmuka Indonesia, Inggris, dan Jepang.

## Jalankan di komputer

Dari folder proyek:

```powershell
composer install
Copy-Item .env.example .env
& "C:\Users\albry\php85\php.exe" artisan key:generate
& "C:\Users\albry\php85\php.exe" artisan migrate --seed
npm install
npm run build
& "C:\Users\albry\php85\php.exe" artisan serve
```

Buka `http://localhost:8000`. Panel admin ada di `/admin`.

Akun admin awal memakai `ADMIN_EMAIL` dan `ADMIN_PASSWORD` dari `.env`.
Ganti kata sandinya setelah login pertama.

## Tes

```powershell
& "C:\Users\albry\php85\php.exe" artisan test --compact
```

## Deploy

Panduan lengkap ada di [DEPLOY.md](DEPLOY.md). Ringkasnya: deploy ke Railway,
tambahkan service MySQL, isi variabel lingkungan di dashboard Railway, lalu
jalankan migrasi dan seeder sekali.

Jangan pernah commit `.env` atau kunci Google OAuth.
