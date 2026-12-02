# CLAUDE.md

Panduan untuk Claude Code di proyek ini. Baca `PRD.md` sebelum mulai mengerjakan fitur apa pun.

## Proyek
Website belajar bahasa Jepang (JLPT N5–N1), gratis, dibangun dengan Laravel. Fitur: flashcard, kuis pilihan ganda, latihan mengetik, latihan menulis huruf, tes JLPT, halaman admin. Antarmuka tiga bahasa (Indonesia, Inggris, Jepang). Detail lengkap ada di `PRD.md`.

## Tentang Pengguna
Pemilik proyek masih **pemula dalam coding**. Karena itu:
- Jelaskan setiap langkah dengan bahasa Indonesia yang sederhana.
- Sebutkan perintah terminal lengkap yang perlu dijalankan dan di folder mana.
- Jelaskan singkat *kenapa* sebuah file dibuat atau diubah.
- Kerjakan satu fitur kecil per langkah, lalu minta pemilik mencoba sebelum lanjut.
- Jangan memperkenalkan teknologi baru di luar daftar di bawah tanpa bertanya dulu.

## Stack
- Laravel (versi stabil terbaru), PHP, MySQL
- Blade + Tailwind CSS
- Laravel Breeze (autentikasi) + Laravel Socialite (login Google)
- Filament (halaman admin)
- Deploy: Railway
- Editor: Visual Studio Code

## Aturan Kode
- Ikuti konvensi Laravel (nama model tunggal, tabel jamak, controller resource, form request untuk validasi).
- Semua teks yang tampil ke pengguna harus lewat file bahasa (`lang/id`, `lang/en`, `lang/ja`), jangan ditulis langsung di Blade.
- Pilihan bahasa disimpan di kolom `locale` pada tabel `users`.
- Gunakan migration dan seeder untuk perubahan database. Jangan ubah database secara manual.
- Peran hanya `admin` dan `murid`. Lindungi route admin dengan middleware/policy.
- Pendaftaran baru (email dan Google) berstatus `menunggu`. Murid hanya bisa memakai fitur belajar jika statusnya `disetujui` (buat middleware khusus untuk ini).
- Batas 2 device per murid: simpan token device (di cookie awet) sebagai hash di tabel `user_devices`. Setiap device baru berstatus `menunggu` sampai admin menyetujui; tolak permintaan device baru saat sudah ada 2 device disetujui. Admin bisa menyetujui, menolak, dan menghapus device. Logout tidak menghapus device. Berlaku untuk login email dan Google.
- Tampilan harus responsif (mobile-first), sederhana seperti Google Form. Jangan tambahkan animasi atau elemen dekoratif berlebihan.
- Gunakan font yang mendukung huruf Jepang (Noto Sans JP).
- Tidak ada audio, gamifikasi, pembayaran, atau spaced repetition (di luar cakupan).

## Perintah Umum
```bash
composer install                 # pasang dependensi PHP
cp .env.example .env             # salin konfigurasi
php artisan key:generate         # buat APP_KEY
php artisan migrate --seed       # buat tabel + data awal
npm install && npm run dev       # jalankan Vite (Tailwind)
php artisan serve                # jalankan server lokal
php artisan test                 # jalankan tes
```

## Struktur Fitur (urutan pengerjaan)
1. Setup proyek, database, autentikasi (email + Google), peran, persetujuan admin, batas 2 device
2. Struktur materi (level, kategori, item) + admin
3. Flashcard
4. Kuis pilihan ganda + riwayat
5. Latihan mengetik
6. Latihan menulis huruf (kanvas)
7. Tes JLPT
8. Tiga bahasa antarmuka
9. Poles tampilan + deploy Railway

## Deploy (Railway)
- Service Laravel + service MySQL.
- Atur variabel lingkungan di dashboard Railway; jangan commit file `.env`.
- Jalankan `php artisan migrate --force` saat deploy.
- Pastikan `APP_URL` dan redirect URI Google OAuth memakai URL Railway.

## Keamanan
- Jangan pernah commit kunci rahasia (`.env`, client secret Google).
- Validasi semua input. Pertahankan proteksi CSRF bawaan Laravel.
- Admin hanya bisa diakses peran `admin`.

## Saat Ragu
Tanyakan dulu ke pemilik proyek, jangan menebak. Jika sebuah permintaan bertentangan dengan `PRD.md`, sebutkan pertentangannya dan minta keputusan.
