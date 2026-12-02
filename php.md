# Tabel PHP — MiguNani

Logika, data, dan aturan. Semua masih rencana; file belum dibuat.

| File / folder | Fungsi |
|---|---|
| `routes/web.php` | Daftar URL yang bisa dibuka murid (beranda, belajar, kuis, tes, riwayat) |
| `routes/auth.php` | URL login, daftar, lupa sandi (dibuat Breeze) |
| `app/Models/` | Satu file per tabel: `User`, `UserDevice`, `Level`, `Category`, `Item`, `Question`, `QuestionOption`, `Test`, `TestQuestion`, `Attempt`, `AttemptAnswer` |
| `app/Http/Controllers/` | Logika tiap fitur: `FlashcardController`, `QuizController`, `TypingController`, `WritingController`, `TestController`, `HistoryController` |
| `app/Http/Controllers/Auth/GoogleController.php` | Login lewat akun Google (Socialite) |
| `app/Http/Controllers/LanguageController.php` | Ganti bahasa, simpan ke kolom `locale` |
| `app/Http/Middleware/EnsureAccountApproved.php` | Blokir murid berstatus `menunggu` / `ditolak` |
| `app/Http/Middleware/EnsureDeviceApproved.php` | Blokir device berstatus `menunggu`, tolak saat 2 device sudah disetujui |
| `app/Http/Middleware/SetLocale.php` | Pasang bahasa dari kolom `locale` setiap request |
| `app/Http/Requests/` | Validasi input form |
| `app/Mail/NewRegistrationMail.php` | Email notifikasi pendaftaran baru ke admin |
| `app/Filament/Resources/` | Halaman admin: CRUD level, kategori, item, soal, tes, pengguna |
| `app/Filament/` | Halaman khusus admin: persetujuan akun, persetujuan device, daftar device |
| `database/migrations/` | Pembuat tabel database |
| `database/seeders/` | Akun admin awal + data level/kategori N5–N1 |
| `config/` dan `.env.example` | Setelan aplikasi, database, `MAIL_*`, kunci Google |
| `lang/id/`, `lang/en/`, `lang/ja/` | Semua teks antarmuka (file PHP berisi array terjemahan) |
