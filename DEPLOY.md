# Deploy MiguNani ke Railway

Panduan ini untuk pengguna Windows. Jalankan perintah di PowerShell.

## Yang perlu disiapkan

1. Akun [GitHub](https://github.com).
2. Akun [Railway](https://railway.app) yang terhubung ke GitHub.
3. Akun SMTP untuk mengirim email verifikasi, reset sandi, dan notifikasi admin.
   Contoh: Brevo, Mailgun, atau Resend. Jangan memakai email pribadi tanpa
   "app password".
4. Google OAuth client yang sudah dipakai di komputer. Nilainya ada di `.env`
   lokal, jangan dikirim ke siapa pun.

## 1. Masukkan proyek ke GitHub

Folder proyek:
```
C:\Users\albry\OneDrive\Desktop\MiguNani
```

Jalankan:
```powershell
cd "C:\Users\albry\OneDrive\Desktop\MiguNani"
git init
git add .
git commit -m "MiguNani siap deploy"
```

Sebelum push, pastikan `.env` tidak ikut:
```powershell
git status --short
```

`.env` tidak boleh muncul di daftar. Kalau muncul, jangan lanjut. Hubungi saya.

Buat repository baru di GitHub (jangan centang "Add README"), lalu:
```powershell
git branch -M main
git remote add origin https://github.com/USERNAME/migunani.git
git push -u origin main
```

Ganti `USERNAME` dengan nama akun GitHub Anda.

## 2. Buat proyek Railway

1. Buka [railway.app](https://railway.app), login dengan GitHub.
2. Klik **New Project**.
3. Pilih **Deploy from GitHub repo**.
4. Pilih repository `migunani`.
5. Setelah service Laravel dibuat, klik **New** atau **Add** di dalam proyek,
   lalu pilih **Database** > **MySQL**.

Tunggu sampai service MySQL dan Laravel selesai dibuat.

## 3. Isi variabel lingkungan

Klik service Laravel (bukan MySQL), buka tab **Variables**, lalu pilih
**Raw Editor** dan tempel daftar di bawah. Ganti nilai yang bertanda
`GANTI-...`.

```env
APP_NAME=MiguNani
APP_ENV=production
APP_KEY=GANTI-DENGAN-HASIL-KEY-GENERATE
APP_DEBUG=false
APP_URL=https://GANTI-DOMAIN-RAILWAY
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
APP_FALLBACK_LOCALE=en

LOG_CHANNEL=stderr
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database

MAIL_MAILER=smtp
MAIL_HOST=GANTI-SMTP-HOST
MAIL_PORT=587
MAIL_USERNAME=GANTI-SMTP-USERNAME
MAIL_PASSWORD=GANTI-SMTP-PASSWORD
MAIL_FROM_ADDRESS=GANTI-EMAIL-PENGIRIM
MAIL_FROM_NAME=MiguNani

ADMIN_EMAIL=GANTI-EMAIL-ADMIN
ADMIN_PASSWORD=GANTI-KATA-SANDI-KUAT

GOOGLE_CLIENT_ID=GANTI-CLIENT-ID
GOOGLE_CLIENT_SECRET=GANTI-CLIENT-SECRET
GOOGLE_REDIRECT_URI=https://GANTI-DOMAIN-RAILWAY/auth/google/callback
```

Catatan:

- `${{MySQL.MYSQLHOST}}` dan kawan-kawan adalah referensi ke service MySQL.
  Kalau nama service MySQL Anda bukan `MySQL`, ganti `MySQL` dengan nama yang
  terlihat di dashboard Railway.
- Buat `APP_KEY` baru khusus produksi. Di folder proyek, jalankan:
  ```powershell
  & "C:\Users\albry\php85\php.exe" artisan key:generate --show
  ```
  Salin hasil `base64:...` ke `APP_KEY`. Jangan pakai `APP_KEY` lokal.
- `MAIL_PORT=587` cocok untuk kebanyakan penyedia SMTP. Ikuti petunjuk
  penyedia jika berbeda.
- `railway.json` menjalankan `php artisan serve` dengan
  `PHP_CLI_SERVER_WORKERS=4` dan `--no-reload`. Tanpa `--no-reload`, Laravel
  mengabaikan jumlah worker dan kembali ke satu proses, sehingga permintaan
  lain harus menunggu.
- Jangan mengirim nilai variabel ini ke chat atau menyimpannya di GitHub.

## 4. Buat domain Railway

1. Buka service Laravel.
2. Masuk **Settings** > **Networking**.
3. Klik **Generate Domain**.
4. Salin domain, misalnya `migunani-production.up.railway.app`.

Kembali ke **Variables**, ganti:

```env
APP_URL=https://DOMAIN-ANDA
GOOGLE_REDIRECT_URI=https://DOMAIN-ANDA/auth/google/callback
```

Railway akan melakukan deploy ulang setelah variabel diubah.

## 5. Daftarkan redirect Google

1. Buka [Google Cloud Console](https://console.cloud.google.com/apis/credentials).
2. Pilih OAuth client yang dipakai proyek ini.
3. Di **Authorized redirect URIs**, tambahkan:
   ```
   https://DOMAIN-ANDA/auth/google/callback
   ```
4. Simpan. Tunggu 1-5 menit.

Redirect lokal `http://localhost:8000/auth/google/callback` boleh tetap ada
untuk pengembangan.

## 6. Buat akun admin pertama

Setelah deploy pertama berhasil, buka **Shell** di service Laravel Railway,
lalu jalankan sekali:

```bash
php artisan db:seed --force
```

Ini membuat akun admin dari `ADMIN_EMAIL` dan `ADMIN_PASSWORD`, serta materi
contoh. Jangan jalankan berulang kali, karena kata sandi admin akan diatur
ulang.

## 7. Uji

Buka domain Railway, lalu cek:

1. Halaman depan tampil dan pemilih bahasa berfungsi.
2. Daftar dengan email. Cek email verifikasi.
3. Admin menerima email pendaftaran baru.
4. Login admin di `/admin`, lalu setujui akun di menu **Users**.
5. Login dengan Google.
6. Buka flashcard, kuis, mengetik, menulis, dan tes JLPT.
7. Coba dari HP. Tampilan harus rapi dan tidak melebar ke samping.

## Kalau ada masalah

- **Error 500**: buka **Deployments** > **View Logs**. Biasanya `APP_KEY`
  kosong atau koneksi database salah.
- **Tampilan tanpa CSS**: cek log build. Pastikan `npm run build` berhasil.
- **Database tidak terhubung**: cocokkan nama service di referensi
  `${{MySQL...}}` dengan nama service MySQL Anda.
- **Google: redirect_uri_mismatch**: URI di Google Cloud harus sama persis
  dengan `GOOGLE_REDIRECT_URI`, termasuk `https` dan tanpa garis miring di
  akhir.
- **Tidak bisa kirim email**: periksa `MAIL_*` dan log Railway. Notifikasi
  admin tidak akan menggagalkan pendaftaran, tetapi errornya dicatat.
- **Login berulang ke halaman login**: hapus cookie domain Railway di browser,
  lalu coba lagi. Pastikan `APP_URL` memakai `https`.

## Keamanan

- `.env` tidak pernah di-commit.
- `APP_DEBUG=false` di produksi.
- `ADMIN_PASSWORD` harus panjang dan acak.
- Simpan `APP_KEY` di tempat aman. Kalau `APP_KEY` diganti, semua sesi dan
  cookie lama tidak berlaku.
- Aktifkan backup MySQL di Railway jika sudah ada data penting.
