<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Category;
use App\Models\Level;
use App\Models\Question;
use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesApprovedStudent;
use Tests\TestCase;

class QuizTest extends TestCase
{
    use CreatesApprovedStudent;
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/kuis')->assertRedirect(route('login'));
    }

    public function test_student_from_unapproved_device_is_redirected(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_DISETUJUI]);

        $this->actingAs($user)
            ->get('/kuis')
            ->assertRedirect(route('device.pending'));
    }

    public function test_level_page_lists_levels(): void
    {
        [$user, $token] = $this->studentWithDevice();
        Level::create(['kode' => 'N5']);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('quiz.index'))
            ->assertOk()
            ->assertSee('N5');
    }

    public function test_category_page_lists_categories_with_question_counts(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);
        $this->question($category, 'Soal satu', [['a', true], ['i', false], ['u', false], ['e', false]]);
        $this->question($category, 'Soal dua', [['a', true], ['i', false], ['u', false], ['e', false]]);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('quiz.categories', $level))
            ->assertOk()
            ->assertSee('Hiragana')
            ->assertSee(trans_choice('quiz.question_count', 2));
    }

    public function test_category_from_another_level_returns_404(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $n5 = Level::create(['kode' => 'N5']);
        $n4 = Level::create(['kode' => 'N4']);
        $category = Category::create(['level_id' => $n4->id, 'nama' => 'Hiragana']);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('quiz.show', [$n5, $category]))
            ->assertNotFound();
    }

    public function test_empty_category_shows_message(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('quiz.show', [$level, $category]))
            ->assertOk()
            ->assertSee(__('quiz.empty_questions'));
    }

    public function test_quiz_page_shows_questions_and_all_options(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);
        $question = $this->question($category, 'Apa arti あ?', [
            ['huruf a', true],
            ['huruf i', false],
            ['huruf u', false],
            ['huruf e', false],
        ]);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('quiz.show', [$level, $category]))
            ->assertOk()
            ->assertSee($question->teks)
            ->assertSee('name="answers['.$question->id.']"', false)
            ->assertDontSee('data-correct', false)
            ->assertSee('<span class="font-semibold">1.</span>', false)
            ->assertSee('huruf a')
            ->assertSee('huruf i')
            ->assertSee('huruf u')
            ->assertSee('huruf e');
    }

    public function test_submitting_answers_saves_attempt_and_result(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);

        $first = $this->question($category, 'Apa arti あ?', [
            ['huruf a', true],
            ['huruf i', false],
            ['huruf u', false],
            ['huruf e', false],
        ]);
        $second = $this->question($category, 'Apa arti い?', [
            ['huruf a', false],
            ['huruf i', true],
            ['huruf u', false],
            ['huruf e', false],
        ]);

        $correctFirst = $first->options()->where('is_correct', true)->firstOrFail();
        $wrongSecond = $second->options()->where('is_correct', false)->firstOrFail();

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token);

        $response = $this->post(route('quiz.submit', [$level, $category]), [
            'answers' => [
                $first->id => $correctFirst->id,
                $second->id => $wrongSecond->id,
            ],
        ]);

        $attempt = Attempt::firstOrFail();

        $response->assertRedirect(route('quiz.result', $attempt));

        $this->assertDatabaseHas('attempts', [
            'id' => $attempt->id,
            'user_id' => $user->id,
            'jenis' => Attempt::JENIS_KUIS,
            'referensi' => 'N5 · Hiragana',
            'skor' => 50,
            'total_soal' => 2,
            'jumlah_benar' => 1,
        ]);

        $this->assertDatabaseHas('attempt_answers', [
            'attempt_id' => $attempt->id,
            'question_id' => $first->id,
            'option_id' => $correctFirst->id,
            'benar' => true,
        ]);

        $this->assertDatabaseHas('attempt_answers', [
            'attempt_id' => $attempt->id,
            'question_id' => $second->id,
            'option_id' => $wrongSecond->id,
            'benar' => false,
        ]);

        $this->get(route('quiz.result', $attempt))
            ->assertOk()
            ->assertSee('50%')
            ->assertSee($first->penjelasan)
            ->assertSee($second->penjelasan)
            ->assertSee(__('quiz.correct'))
            ->assertSee(__('quiz.wrong'));
    }

    public function test_option_from_another_question_is_counted_as_wrong(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);

        $first = $this->question($category, 'Soal satu', [
            ['a', true],
            ['i', false],
            ['u', false],
            ['e', false],
        ]);
        $second = $this->question($category, 'Soal dua', [
            ['a', false],
            ['i', true],
            ['u', false],
            ['e', false],
        ]);

        $secondCorrect = $second->options()->where('is_correct', true)->firstOrFail();

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token);

        $this->post(route('quiz.submit', [$level, $category]), [
            'answers' => [
                $first->id => $secondCorrect->id,
                $second->id => $secondCorrect->id,
            ],
        ]);

        $attempt = Attempt::firstOrFail();

        $this->assertSame(50, $attempt->skor);
        $this->assertDatabaseHas('attempt_answers', [
            'attempt_id' => $attempt->id,
            'question_id' => $first->id,
            'option_id' => null,
            'benar' => false,
        ]);
    }

    public function test_student_cannot_view_another_students_result(): void
    {
        [$owner, $ownerToken] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);

        $attempt = $owner->attempts()->create([
            'jenis' => Attempt::JENIS_KUIS,
            'referensi' => 'N5 · Hiragana',
            'category_id' => $category->id,
            'skor' => 100,
            'total_soal' => 1,
            'jumlah_benar' => 1,
            'waktu_mulai' => now(),
            'waktu_selesai' => now(),
        ]);

        [$other, $otherToken] = $this->studentWithDevice();

        $this->actingAs($other)
            ->withCookie(UserDevice::COOKIE, $otherToken)
            ->get(route('quiz.result', $attempt))
            ->assertForbidden();
    }

    public function test_history_lists_only_the_current_students_attempts(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);

        $user->attempts()->create([
            'jenis' => Attempt::JENIS_KUIS,
            'referensi' => 'N5 · Hiragana',
            'category_id' => $category->id,
            'skor' => 80,
            'total_soal' => 5,
            'jumlah_benar' => 4,
            'waktu_mulai' => now(),
            'waktu_selesai' => now(),
        ]);

        $other = User::factory()->create(['status' => User::STATUS_DISETUJUI]);
        $other->attempts()->create([
            'jenis' => Attempt::JENIS_KUIS,
            'referensi' => 'N5 · Katakana',
            'category_id' => null,
            'skor' => 20,
            'total_soal' => 5,
            'jumlah_benar' => 1,
            'waktu_mulai' => now(),
            'waktu_selesai' => now(),
        ]);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('history.index'))
            ->assertOk()
            ->assertSee('N5 · Hiragana')
            ->assertSee('80%')
            ->assertDontSee('N5 · Katakana');
    }

    public function test_history_shows_empty_message(): void
    {
        [$user, $token] = $this->studentWithDevice();

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('history.index'))
            ->assertOk()
            ->assertSee(__('history.empty'));
    }

    public function test_history_does_not_list_unfinished_attempts(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);

        $user->attempts()->create([
            'jenis' => Attempt::JENIS_TES,
            'referensi' => 'N5 · Belum selesai',
            'skor' => 0,
            'total_soal' => 10,
            'jumlah_benar' => 0,
            'waktu_mulai' => now(),
        ]);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('history.index'))
            ->assertOk()
            ->assertDontSee('N5 · Belum selesai')
            ->assertSee(__('history.empty'));
    }

    public function test_submitting_without_answers_still_shows_result(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);
        $this->question($category, 'Apa arti あ?', [
            ['huruf a', true],
            ['huruf i', false],
            ['huruf u', false],
            ['huruf e', false],
        ]);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token);

        $response = $this->post(route('quiz.submit', [$level, $category]));

        $attempt = Attempt::firstOrFail();

        $response->assertRedirect(route('quiz.result', $attempt));

        $this->assertSame(0, $attempt->skor);
        $this->assertDatabaseHas('attempt_answers', [
            'attempt_id' => $attempt->id,
            'option_id' => null,
            'benar' => false,
        ]);

        $this->get(route('quiz.result', $attempt))
            ->assertOk()
            ->assertSee(__('quiz.no_answer'));
    }

    public function test_quiz_shows_at_most_the_level_question_limit(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5', 'kuis_jumlah_soal' => 2]);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);

        foreach (range(1, 3) as $number) {
            $this->question($category, 'Soal '.$number, [
                ['a', true],
                ['i', false],
                ['u', false],
                ['e', false],
            ]);
        }

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('quiz.show', [$level, $category]))
            ->assertOk()
            ->assertViewHas('questions', fn ($questions): bool => $questions->count() === 2);
    }

    public function test_submission_scores_only_the_questions_shown(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5', 'kuis_jumlah_soal' => 1]);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);

        foreach (range(1, 2) as $number) {
            $this->question($category, 'Soal '.$number, [
                ['a', true],
                ['i', false],
                ['u', false],
                ['e', false],
            ]);
        }

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token);

        $this->get(route('quiz.show', [$level, $category]))->assertOk();
        $this->post(route('quiz.submit', [$level, $category]));

        $attempt = Attempt::firstOrFail();

        $this->assertSame(1, $attempt->total_soal);
        $this->assertCount(1, $attempt->answers);
    }

    public function test_result_hides_explanation_when_empty(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);

        $question = $category->questions()->create([
            'teks' => 'Soal tanpa pembahasan',
            'penjelasan' => '',
        ]);

        foreach (['a', 'i', 'u', 'e'] as $index => $teks) {
            $question->options()->create([
                'teks' => $teks,
                'is_correct' => $index === 0,
            ]);
        }

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token);

        $this->post(route('quiz.submit', [$level, $category]));

        $attempt = Attempt::firstOrFail();

        $this->get(route('quiz.result', $attempt))
            ->assertOk()
            ->assertDontSee(__('quiz.explanation'));
    }

    private function question(Category $category, string $teks, array $options): Question
    {
        $question = $category->questions()->create([
            'teks' => $teks,
            'penjelasan' => 'Pembahasan '.$teks,
        ]);

        foreach ($options as [$optionText, $isCorrect]) {
            $question->options()->create([
                'teks' => $optionText,
                'is_correct' => $isCorrect,
            ]);
        }

        return $question;
    }
}
