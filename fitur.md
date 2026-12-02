# Tabel per Fitur — MiguNani

Fitur PRD → file utama → teknologi. Semua masih rencana; file belum dibuat.

| Fitur | File utama | Teknologi |
|---|---|---|
| Daftar & login email | `routes/auth.php`, `resources/views/auth/`, `app/Models/User.php` | PHP, Blade |
| Login Google | `GoogleController.php`, `config/services.php` | PHP |
| Persetujuan akun | `EnsureAccountApproved.php`, `pending.blade.php`, Filament, `NewRegistrationMail.php` | PHP, Blade |
| Batas 2 device | `EnsureDeviceApproved.php`, `UserDevice.php`, Filament, `device-pending.blade.php` | PHP, Blade |
| Level, kategori, item | `Level.php`, `Category.php`, `Item.php`, Filament Resources, migrations | PHP |
| Flashcard | `FlashcardController.php`, `views/flashcard/` | PHP, Blade, Tailwind |
| Kuis pilihan ganda | `QuizController.php`, `Question.php`, `QuestionOption.php`, `Attempt.php`, `AttemptAnswer.php`, `views/quiz/` | PHP, Blade, Tailwind |
| Latihan mengetik | `TypingController.php`, `views/typing/` | PHP, Blade, Tailwind |
| Latihan menulis | `WritingController.php`, `views/writing/`, `writing.js` | PHP, Blade, JS (kanvas) |
| Tes JLPT | `TestController.php`, `Test.php`, `TestQuestion.php`, `views/test/`, `test-timer.js` | PHP, Blade, JS |
| Riwayat hasil | `HistoryController.php`, `Attempt.php`, `views/history/` | PHP, Blade |
| Tiga bahasa | `SetLocale.php`, `LanguageController.php`, `lang/*`, partial pemilih bahasa, `users.locale` | PHP, Blade |
