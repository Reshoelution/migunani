<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\AttemptAnswer;
use App\Models\Category;
use App\Models\Level;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QuizController extends Controller
{
    /**
     * Daftar level yang bisa dikerjakan kuisnya.
     */
    public function index(): View
    {
        $levels = Level::withCount('categories')->orderByDesc('kode')->get();

        return view('quiz.index', ['levels' => $levels]);
    }

    /**
     * Daftar kategori dalam satu level.
     */
    public function categories(Request $request, Level $level): View
    {
        $request->session()->forget('quiz.started_at');

        $categories = $level->categories()->withCount('questions')->orderBy('nama')->get();

        return view('quiz.categories', [
            'level' => $level,
            'categories' => $categories,
        ]);
    }

    /**
     * Tampilkan semua soal kategori dengan urutan soal dan pilihan yang diacak.
     */
    public function show(Request $request, Level $level, Category $category): View
    {
        if ($category->level_id !== $level->id) {
            abort(404);
        }

        $limit = max(1, min(140, (int) ($level->kuis_jumlah_soal ?: 140)));

        $questions = $category->questions()->with('options')->get()
            ->shuffle()
            ->take($limit)
            ->map(function (Question $question): Question {
                $question->setRelation('options', $question->options->shuffle()->values());

                return $question;
            });

        if ($questions->isNotEmpty()) {
            $request->session()->put('quiz.started_at', [
                'category_id' => $category->id,
                'at' => now()->toDateTimeString(),
                'question_ids' => $questions->pluck('id')->all(),
            ]);
        }

        return view('quiz.show', [
            'level' => $level,
            'category' => $category,
            'questions' => $questions,
        ]);
    }

    /**
     * Nilai jawaban, simpan hasil ke riwayat, lalu tampilkan pembahasan.
     */
    public function submit(Request $request, Level $level, Category $category): RedirectResponse
    {
        if ($category->level_id !== $level->id) {
            abort(404);
        }

        $validated = $request->validate([
            'answers' => ['array'],
            'answers.*' => ['nullable', 'integer'],
        ]);

        $answers = $validated['answers'] ?? [];

        $started = $request->session()->pull('quiz.started_at');
        $startedForCategory = is_array($started) && (int) ($started['category_id'] ?? 0) === $category->id;
        $startedAt = $startedForCategory && isset($started['at'])
            ? Carbon::parse($started['at'])
            : now();

        $questionIds = $startedForCategory ? ($started['question_ids'] ?? []) : [];

        $query = $category->questions()->with('options');

        if ($questionIds !== []) {
            $query->whereIn('id', $questionIds);
        }

        $questions = $query->get();

        if ($questions->isEmpty()) {
            return redirect()->route('quiz.categories', $level);
        }

        $benar = 0;
        $rows = [];

        foreach ($questions as $question) {
            $selected = $question->options->firstWhere('id', (int) ($answers[$question->id] ?? 0));
            $correct = $question->options->firstWhere('is_correct', true);
            $isCorrect = $selected !== null && $correct !== null && $selected->id === $correct->id;

            if ($isCorrect) {
                $benar++;
            }

            $rows[] = [
                'question_id' => $question->id,
                'option_id' => $selected?->id,
                'benar' => $isCorrect,
            ];
        }

        $attempt = DB::transaction(function () use ($request, $level, $category, $questions, $benar, $rows, $startedAt): Attempt {
            $attempt = $request->user()->attempts()->create([
                'jenis' => Attempt::JENIS_KUIS,
                'referensi' => $level->kode.' · '.$category->nama,
                'category_id' => $category->id,
                'skor' => (int) round($benar / $questions->count() * 100),
                'total_soal' => $questions->count(),
                'jumlah_benar' => $benar,
                'waktu_mulai' => $startedAt,
                'waktu_selesai' => now(),
            ]);

            $attempt->answers()->createMany($rows);

            return $attempt;
        });

        return redirect()->route('quiz.result', $attempt);
    }

    /**
     * Hasil dan pembahasan satu percobaan kuis.
     */
    public function result(Request $request, Attempt $attempt): View
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);

        $attempt->load(['answers.question.options']);

        $answers = $attempt->answers
            ->filter(fn (AttemptAnswer $answer): bool => $answer->question !== null)
            ->map(function (AttemptAnswer $answer): array {
                $question = $answer->question;

                return [
                    'answer' => $answer,
                    'question' => $question,
                    'selected' => $question->options->firstWhere('id', $answer->option_id),
                    'correct' => $question->options->firstWhere('is_correct', true),
                ];
            })
            ->values();

        return view('quiz.result', [
            'attempt' => $attempt,
            'answers' => $answers,
        ]);
    }
}
