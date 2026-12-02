# PRD — Web Belajar Bahasa Jepang (Laravel)

## 1. Ringkasan
Website gratis untuk belajar bahasa Jepang dengan materi JLPT N5 sampai N1. Pengguna belajar lewat flashcard, kuis pilihan ganda, latihan mengetik, latihan menulis huruf, dan tes JLPT. Seluruh materi ditulis sendiri oleh admin lewat halaman admin. Tampilan sederhana, bersih, seperti Google Form.

## 2. Tujuan
- Menyediakan media belajar bahasa Jepang gratis dan mudah dipakai.
- Mencakup level JLPT N5–N1.
- Bisa dipakai nyaman di HP maupun komputer.
- Admin dapat menambah dan mengubah materi tanpa menyentuh kode.

## 3. Target Pengguna
Pemula total, pelajar persiapan JLPT, calon pekerja/magang ke Jepang, dan anak sekolah.

## 4. Peran Pengguna
| Peran | Hak akses |
|---|---|
| Murid | Belajar (flashcard, kuis, mengetik, menulis, tes JLPT), melihat riwayat hasil sendiri. Akun harus disetujui admin dan hanya bisa dipakai di maksimal 2 device |
| Admin | Semua hak murid + kelola level, materi, soal, tes, pengguna, persetujuan pendaftaran, dan device murid |

Hanya dua peran. Tidak ada peran guru.

## 5. Fitur

### 5.1 Autentikasi
- Daftar dan masuk dengan email + kata sandi.
- Masuk dengan akun Google.
- Lupa kata sandi lewat email.
- Peran (`admin` / `murid`) disimpan di tabel pengguna. Murid adalah peran default.

#### Persetujuan Pendaftaran oleh Admin
- Setiap pendaftaran baru (email maupun Google) berstatus `menunggu`.
- Selama `menunggu`, murid hanya melihat halaman "Akun menunggu persetujuan admin" dan tidak bisa membuka fitur belajar.
- Admin menyetujui atau menolak dari halaman admin. Status: `menunggu`, `disetujui`, `ditolak`.
- Murid yang ditolak melihat pesan bahwa pendaftarannya tidak disetujui.
- Akun admin dibuat lewat seeder, tidak lewat pendaftaran.
- Admin menerima email saat ada pendaftaran baru.

#### Batas 2 Device per Murid
- Satu murid hanya boleh memakai akunnya di maksimal 2 device yang disetujui admin.
- Saat murid yang sudah disetujui masuk dari device baru, sistem membuat penanda device (token acak di cookie yang awet) dan mencatatnya dengan status `menunggu`.
- Selama device berstatus `menunggu`, murid melihat halaman "Device menunggu persetujuan admin" dan belum bisa membuka fitur belajar dari device itu.
- Admin menyetujui atau menolak device dari halaman admin. Status device: `menunggu`, `disetujui`, `ditolak`.
- Device yang ditolak tidak bisa dipakai masuk. Jika sudah ada 2 device disetujui, permintaan device baru otomatis ditolak dengan pesan: "Batas 2 device tercapai. Hubungi admin." Admin menghapus device lama agar ada ruang.
- Keluar akun tidak menghapus device. Slot hanya bebas bila admin menghapus device.
- Admin dapat melihat daftar device tiap murid (nama perangkat/browser, status, terakhir dipakai), menyetujui, menolak, dan menghapusnya.
- Batas berlaku sama untuk login email dan login Google.
- Catatan teknis: di web, "device" dikenali lewat cookie + info browser, bukan identitas perangkat yang pasti. Jika murid menghapus cookie atau memakai browser lain di device yang sama, dihitung sebagai device baru. Itu sebabnya admin perlu bisa mereset device.

### 5.2 Struktur Materi
Level (N5, N4, N3, N2, N1) → Kategori (Hiragana, Katakana, Kanji, Kosakata, Tata Bahasa) → Item materi.

Setiap item materi memiliki:
- Teks Jepang (kana/kanji)
- Cara baca (hiragana/romaji)
- Arti dalam bahasa Indonesia
- Arti dalam bahasa Inggris
- Contoh kalimat (opsional)

### 5.3 Flashcard
- Pilih level dan kategori, lalu kartu tampil dalam urutan acak.
- Kartu bisa dibalik (Jepang ↔ arti).
- Tombol "Berikutnya" / "Sebelumnya".
- Tidak ada audio. Tidak ada spaced repetition (urutan cukup acak).

### 5.4 Kuis Pilihan Ganda
- Pilih level dan kategori.
- Soal dan pilihan jawaban (A–D) diambil dari bank soal, diacak.
- Skor dan pembahasan singkat ditampilkan di akhir.
- Hasil disimpan ke riwayat murid.

### 5.5 Latihan Mengetik
- Sistem menampilkan kata Jepang atau artinya, murid mengetik jawabannya (kana atau romaji).
- Jawaban dicek otomatis, dengan toleransi huruf besar/kecil dan spasi.
- Ringkasan benar/salah di akhir sesi.

### 5.6 Latihan Menulis Huruf
- Menampilkan huruf contoh (hiragana, katakana, atau kanji).
- Murid menulis di kanvas gambar (mouse atau sentuhan jari) dengan tombol "Hapus".
- Tanpa penilaian otomatis. Murid membandingkan sendiri dengan huruf contoh.

### 5.7 Tes JLPT
- Simulasi tes per level (N5–N1) dengan kumpulan soal dan batas waktu.
- Hasil akhir: skor, jumlah benar/salah, dan pembahasan.
- Hasil disimpan ke riwayat murid.

### 5.8 Riwayat Hasil
Murid dapat melihat daftar kuis/tes yang pernah dikerjakan beserta skor dan tanggalnya.

### 5.9 Halaman Admin
- CRUD level, kategori, dan item materi.
- CRUD soal kuis dan pilihan jawabannya.
- CRUD tes JLPT dan soal di dalamnya.
- Impor materi massal lewat file CSV (opsional, bila memudahkan).
- Kelola pengguna (lihat daftar, ubah peran).
- Persetujuan pendaftaran: daftar murid berstatus `menunggu` dengan tombol Setujui / Tolak (ada penanda jumlah yang menunggu).
- Persetujuan device: daftar device berstatus `menunggu` dengan tombol Setujui / Tolak (ada penanda jumlah yang menunggu).
- Kelola device murid: lihat device terdaftar beserta status dan hapus device tertentu.

### 5.10 Tiga Bahasa Antarmuka
- Indonesia, Inggris, dan Jepang.
- Pilihan bahasa di header; disimpan di kolom `locale` pada tabel `users`.
- Teks antarmuka memakai file bahasa Laravel (`lang/id`, `lang/en`, `lang/ja`).
- Isi materi tetap bilingual (arti Indonesia dan Inggris), bukan terjemahan otomatis.

## 6. Yang Tidak Termasuk
Audio pelafalan, gamifikasi (poin, streak, papan peringkat), pembayaran/langganan, spaced repetition, peran guru, penilaian otomatis tulisan tangan.

## 7. Desain & UX
- Gaya sederhana seperti Google Form: latar hitam, header abu-abu, kartu rapi, satu warna aksen.
- Responsif: HP dan komputer sama pentingnya (mobile-first).
- Font yang mendukung huruf Jepang (misalnya Noto Sans JP).
- Navigasi jelas: Beranda, Belajar, Kuis, Tes, Riwayat, (Admin).

## 8. Teknis
| Bagian | Pilihan |
|---|---|
| Framework | Laravel (versi stabil terbaru) |
| Bahasa | PHP |
| Tampilan | Blade + Tailwind CSS (sederhana, tanpa framework JS berat) |
| Autentikasi | Laravel Breeze + Laravel Socialite (Google) |
| Admin | Filament (agar CRUD cepat tanpa banyak kode) |
| Database | MySQL |
| Lokalisasi | File bahasa bawaan Laravel |
| Deploy | Railway (Laravel + MySQL) |
| IDE | Visual Studio Code |
| Pengembangan | Claude Code (lihat `CLAUDE.md`) |

### Model data (garis besar)
- `users` (nama, email, password, google_id, role, status [menunggu/disetujui/ditolak], locale)
- `user_devices` (user_id, token_hash, nama_perangkat, status [menunggu/disetujui/ditolak], terakhir_dipakai)
- `levels` (kode N5–N1)
- `categories` (level_id, nama)
- `items` (category_id, teks_jepang, cara_baca, arti_id, arti_en, contoh)
- `questions` (category_id, level_id, teks, penjelasan)
- `question_options` (question_id, teks, is_correct)
- `tests` (level_id, judul, durasi_menit)
- `test_questions` (test_id, question_id, urutan)
- `attempts` (user_id, jenis [kuis/tes], referensi, skor, waktu mulai/selesai)
- `attempt_answers` (attempt_id, question_id, option_id, benar/salah)

## 9. Non-Fungsional
- Halaman terbuka cepat di HP dengan koneksi biasa.
- Kata sandi di-hash, proteksi CSRF bawaan Laravel aktif.
- Admin hanya bisa diakses oleh peran `admin`.
- Gratis sepenuhnya untuk pengguna akhir.

## 10. Rencana Rilis
Tidak ada target tanggal (fleksibel). Fitur dibangun langsung lengkap, dikerjakan bertahap dengan urutan yang disarankan:
1. Setup proyek, database, autentikasi (email + Google), peran admin/murid, persetujuan pendaftaran oleh admin, batas 2 device
2. Struktur materi + halaman admin
3. Flashcard
4. Kuis pilihan ganda + riwayat
5. Latihan mengetik
6. Latihan menulis huruf
7. Tes JLPT
8. Tiga bahasa antarmuka
9. Poles tampilan, uji di HP, deploy ke Railway

## 11. Deploy
- Platform: Railway (service Laravel + service MySQL).
- Variabel lingkungan (`APP_KEY`, `APP_URL`, `DB_*`, `MAIL_*` untuk email reset sandi dan notifikasi admin, kunci Google OAuth) diisi di dashboard Railway.
- Jalankan `php artisan migrate --force` saat deploy.
- Daftarkan URL Railway sebagai Authorized redirect URI di Google Cloud Console.

## 12. Asumsi (mohon dikoreksi bila salah)
- Login wajib untuk memakai fitur belajar, supaya riwayat hasil bisa disimpan.
- Riwayat hasil kuis/tes tetap ada meski tanpa gamifikasi.
- Admin memakai Filament; sisi murid memakai Blade biasa.
- Database MySQL. Hosting yang disebutkan (googiehost.com) tidak dipakai untuk produksi; produksi di Railway.
- Latihan menulis huruf hanya kanvas latihan, tanpa pengenalan tulisan tangan.
- "Persetujuan admin" berlaku untuk pendaftaran akun dan setiap device baru. Device baru berstatus `menunggu` sampai admin menyetujui; maksimal 2 device disetujui per murid.
- Admin tidak dibatasi jumlah device.

## 13. Pertanyaan Terbuka
- Soal tes JLPT memakai bank soal yang sama dengan kuis, atau tiap tes punya soal sendiri?
- Berapa jumlah soal dan durasi untuk tiap tes JLPT?
- Apakah murid boleh mengulang tes tanpa batas?
- Perlu halaman "Tentang" atau panduan pemakaian?
- Warna aksen apa yang dipakai?