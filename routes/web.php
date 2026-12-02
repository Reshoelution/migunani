<?php

use App\Http\Controllers\FlashcardController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\TestController;
use App\Http\Controllers\TypingController;
use App\Http\Controllers\WritingController;
use App\Models\UserDevice;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
});

Route::post('/language', [LanguageController::class, 'update'])->name('language.update');

Route::get('/pending', function () {
    $user = auth()->user();

    if ($user->isAdmin() || $user->isApproved()) {
        return redirect()->route('dashboard');
    }

    return view('pending');
})->middleware('auth')->name('pending');

Route::get('/device-pending', function () {
    $user = auth()->user();
    $device = UserDevice::findByToken($user, request()->cookie(UserDevice::COOKIE));

    if ($device?->isApproved()) {
        return redirect()->route('dashboard');
    }

    $device?->requeueIfLimitFreed();

    return view('device-pending', ['device' => $device]);
})->middleware(['auth', 'approved'])->name('device.pending');

Route::middleware(['auth', 'verified', 'approved', 'device'])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::get('/flashcard', [FlashcardController::class, 'index'])->name('flashcard.index');
    Route::get('/flashcard/{level}', [FlashcardController::class, 'categories'])->name('flashcard.categories');
    Route::get('/flashcard/{level}/{category}', [FlashcardController::class, 'show'])->name('flashcard.show');

    Route::get('/kuis', [QuizController::class, 'index'])->name('quiz.index');
    Route::get('/kuis/hasil/{attempt}', [QuizController::class, 'result'])->name('quiz.result');
    Route::get('/kuis/{level}', [QuizController::class, 'categories'])->name('quiz.categories');
    Route::get('/kuis/{level}/{category}', [QuizController::class, 'show'])->name('quiz.show');
    Route::post('/kuis/{level}/{category}', [QuizController::class, 'submit'])->name('quiz.submit');

    Route::get('/tes', [TestController::class, 'index'])->name('test.index');
    Route::post('/tes/{test}/mulai', [TestController::class, 'start'])->name('test.start');
    Route::get('/tes/kerjakan/{attempt}', [TestController::class, 'take'])->name('test.take');
    Route::post('/tes/kerjakan/{attempt}', [TestController::class, 'submit'])->name('test.submit');
    Route::get('/tes/hasil/{attempt}', [TestController::class, 'result'])->name('test.result');

    Route::get('/mengetik', [TypingController::class, 'index'])->name('typing.index');
    Route::get('/mengetik/{level}', [TypingController::class, 'categories'])->name('typing.categories');
    Route::get('/mengetik/{level}/{category}', [TypingController::class, 'show'])->name('typing.show');
    Route::post('/mengetik/{level}/{category}', [TypingController::class, 'submit'])->name('typing.submit');

    Route::get('/menulis', [WritingController::class, 'index'])->name('writing.index');
    Route::get('/menulis/{level}', [WritingController::class, 'categories'])->name('writing.categories');
    Route::get('/menulis/{level}/{category}', [WritingController::class, 'show'])->name('writing.show');

    Route::get('/riwayat', [HistoryController::class, 'index'])->name('history.index');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
