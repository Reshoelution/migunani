<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\AttemptAnswer;
use App\Models\Question;
use App\Models\Test;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TestController extends Controller
{
    /**
     * Daftar tes JLPT yang bisa dikerjakan.
     */
    public function index(): View
    {
        $tests = Test::with('level')->withCount('questionLinks')->orderBy('level_id')->orderBy('judul')->get();

        return view('test.index', ['tests' => $tests]);
    }

    /**
     * Mulai percobaan baru, lalu buka halaman pengerjaan.
     */
    public function start(Request $request, Test $test): RedirectResponse
    {
        $questions = $test->questions();

        if ($questions->isEmpty()) {
            return redirect()->route('test.index')->with('error', __('test.empty_questions'));
        }

        $attempt = $request->user()->attempts()->create([
            'jenis' => Attempt::JENIS_TES,
            'test_id' => $test->id,
            'referensi' => $test->level->kode.' · '.$test->judul,
            'skor' => 0,
            'total_soal' => $questions->count(),
            'jumlah_benar' => 0,
            'waktu_mulai' => now(),
        ]);

        return redirect()->route('test.take', $attempt);
    }

    /**
     * Halaman pengerjaan dengan hitung mundur.
     */
    public function take(Request $request, Attempt $attempt): View|RedirectResponse
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);

        if ($attempt->waktu_selesai !== null) {
            return redirect()->route('test.result', $attempt);
        }

        abort_if($attempt->test === null, 404);

        $remaining = $this->remainingSeconds($attempt);

        if ($remaining <= 0) {
            $this->finish($attempt, []);

            return redirect()->route('test.result', $attempt);
        }

        $questions = $attempt->test->questions()->map(function (Question $question): Question {
            $question->setRelation('options', $question->options->shuffle()->values());

            return $question;
        });

        return view('test.show', [
            'attempt' => $attempt,
            'test' => $attempt->test,
            'questions' => $questions,
            'remaining' => $remaining,
        ]);
    }

    /**
     * Nilai jawaban lalu simpan ke riwayat.
     */
    public function submit(Request $request, Attempt $attempt): RedirectResponse
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);

        if ($attempt->waktu_selesai !== null) {
            return redirect()->route('test.result', $attempt);
        }

        abort_if($attempt->test === null, 404);

        // Toleransi 30 detik untuk auto-submit saat timer menyentuh nol.
        if ($this->remainingSeconds($attempt) < -30) {
            $this->finish($attempt, []);

            return redirect()->route('test.result', $attempt);
        }

        $validated = $request->validate([
            'answers' => ['array'],
            'answers.*' => ['nullable', 'integer'],
        ]);

        $this->finish($attempt, $validated['answers'] ?? []);

        return redirect()->route('test.result', $attempt);
    }

    /**
     * Hasil dan pembahasan satu percobaan tes.
     */
    public function result(Request $request, Attempt $attempt): View|RedirectResponse
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);

        if ($attempt->waktu_selesai === null) {
            return redirect()->route('test.take', $attempt);
        }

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

        return view('test.result', [
            'attempt' => $attempt,
            'answers' => $answers,
        ]);
    }

    /**
     * Sisa waktu dalam detik; negatif berarti sudah lewat batas.
     */
    private function remainingSeconds(Attempt $attempt): int
    {
        $deadline = $attempt->waktu_mulai->copy()->addMinutes($attempt->test->durasi_menit);

        return (int) now()->diffInSeconds($deadline, false);
    }

    /**
     * Hitung skor, simpan jawaban, dan tandai percobaan selesai.
     *
     * @param  array<int, int|string|null>  $answers
     */
    private function finish(Attempt $attempt, array $answers): void
    {
        $questions = $attempt->test->questions();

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

        DB::transaction(function () use ($attempt, $questions, $benar, $rows): void {
            $fresh = Attempt::query()->whereKey($attempt->getKey())->lockForUpdate()->first();

            if ($fresh === null || $fresh->waktu_selesai !== null) {
                return;
            }

            $fresh->update([
                'skor' => $questions->isEmpty() ? 0 : (int) round($benar / $questions->count() * 100),
                'total_soal' => $questions->count(),
                'jumlah_benar' => $benar,
                'waktu_selesai' => now(),
            ]);

            $fresh->answers()->createMany($rows);
        });
    }
}
