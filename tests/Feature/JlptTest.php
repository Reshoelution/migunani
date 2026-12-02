<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Category;
use App\Models\Level;
use App\Models\Question;
use App\Models\Test;
use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesApprovedStudent;
use Tests\TestCase;

class JlptTest extends TestCase
{
    use CreatesApprovedStudent;
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/tes')->assertRedirect(route('login'));
    }

    public function test_student_from_unapproved_device_is_redirected(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_DISETUJUI]);

        $this->actingAs($user)
            ->get('/tes')
            ->assertRedirect(route('device.pending'));
    }

    public function test_index_lists_tests_with_duration_and_question_count(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $question = $this->question($level, 'Soal satu');
        $this->test($level, [$question]);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('test.index'))
            ->assertOk()
            ->assertSee('Tes N5')
            ->assertSee(trans_choice('test.question_count', 1))
            ->assertSee(trans_choice('test.duration', 90));
    }

    public function test_start_creates_an_attempt_and_opens_the_test(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $question = $this->question($level, 'Soal satu');
        $test = $this->test($level, [$question]);

        $response = $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->post(route('test.start', $test));

        $attempt = Attempt::firstOrFail();

        $response->assertRedirect(route('test.take', $attempt));

        $this->assertDatabaseHas('attempts', [
            'id' => $attempt->id,
            'user_id' => $user->id,
            'jenis' => Attempt::JENIS_TES,
            'test_id' => $test->id,
            'referensi' => 'N5 · Tes N5',
            'total_soal' => 1,
            'waktu_selesai' => null,
        ]);
    }

    public function test_start_without_questions_returns_an_error(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $test = $this->test($level, []);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->post(route('test.start', $test))
            ->assertRedirect(route('test.index'))
            ->assertSessionHas('error', __('test.empty_questions'));

        $this->assertDatabaseCount('attempts', 0);
    }

    public function test_take_page_shows_questions_options_and_timer(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $question = $this->question($level, 'Apa arti あ?');
        $test = $this->test($level, [$question]);

        $attempt = $this->attempt($user, $test);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('test.take', $attempt))
            ->assertOk()
            ->assertSee('Apa arti あ?')
            ->assertSee('name="answers['.$question->id.']"', false)
            ->assertSee('data-seconds="', false)
            ->assertSee(__('test.time_left'));
    }

    public function test_student_cannot_open_another_students_attempt(): void
    {
        [$owner, $ownerToken] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $question = $this->question($level, 'Soal satu');
        $test = $this->test($level, [$question]);
        $attempt = $this->attempt($owner, $test);

        [$other, $otherToken] = $this->studentWithDevice();

        $this->actingAs($other)
            ->withCookie(UserDevice::COOKIE, $otherToken)
            ->get(route('test.take', $attempt))
            ->assertForbidden();

        $this->actingAs($other)
            ->withCookie(UserDevice::COOKIE, $otherToken)
            ->get(route('test.result', $attempt))
            ->assertForbidden();
    }

    public function test_finished_attempt_redirects_take_page_to_result(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $question = $this->question($level, 'Soal satu');
        $test = $this->test($level, [$question]);

        $attempt = $this->attempt($user, $test);
        $attempt->update(['waktu_selesai' => now(), 'skor' => 0]);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('test.take', $attempt))
            ->assertRedirect(route('test.result', $attempt));
    }

    public function test_expired_attempt_is_finalized_with_zero_score(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $first = $this->question($level, 'Soal satu');
        $second = $this->question($level, 'Soal dua');
        $test = $this->test($level, [$first, $second]);

        $attempt = $this->attempt($user, $test, now()->subMinutes(91));

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('test.take', $attempt))
            ->assertRedirect(route('test.result', $attempt));

        $attempt->refresh();

        $this->assertNotNull($attempt->waktu_selesai);
        $this->assertSame(0, $attempt->skor);
        $this->assertDatabaseCount('attempt_answers', 2);
        $this->assertDatabaseHas('attempt_answers', [
            'attempt_id' => $attempt->id,
            'question_id' => $first->id,
            'option_id' => null,
            'benar' => false,
        ]);
    }

    public function test_answers_submitted_after_the_deadline_are_rejected(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $question = $this->question($level, 'Soal satu');
        $test = $this->test($level, [$question]);
        $correct = $question->options()->where('is_correct', true)->firstOrFail();

        $attempt = $this->attempt($user, $test, now()->subMinutes(95));

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->post(route('test.submit', $attempt), [
                'answers' => [$question->id => $correct->id],
            ])
            ->assertRedirect(route('test.result', $attempt));

        $attempt->refresh();

        $this->assertNotNull($attempt->waktu_selesai);
        $this->assertSame(0, $attempt->skor);
        $this->assertDatabaseHas('attempt_answers', [
            'attempt_id' => $attempt->id,
            'question_id' => $question->id,
            'option_id' => null,
            'benar' => false,
        ]);
    }

    public function test_submitting_answers_saves_attempt_and_result(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $first = $this->question($level, 'Soal satu');
        $second = $this->question($level, 'Soal dua');
        $test = $this->test($level, [$first, $second]);

        $correctFirst = $first->options()->where('is_correct', true)->firstOrFail();
        $wrongSecond = $second->options()->where('is_correct', false)->firstOrFail();

        $attempt = $this->attempt($user, $test);

        $response = $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->post(route('test.submit', $attempt), [
                'answers' => [
                    $first->id => $correctFirst->id,
                    $second->id => $wrongSecond->id,
                ],
            ]);

        $response->assertRedirect(route('test.result', $attempt));

        $this->assertDatabaseHas('attempts', [
            'id' => $attempt->id,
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

        $this->get(route('test.result', $attempt))
            ->assertOk()
            ->assertSee('50%')
            ->assertSee('Pembahasan Soal satu')
            ->assertSee(__('test.correct'))
            ->assertSee(__('test.wrong'));

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->post(route('test.submit', $attempt))
            ->assertRedirect(route('test.result', $attempt));

        $this->assertDatabaseCount('attempt_answers', 2);
    }

    public function test_student_may_retake_the_same_test(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $question = $this->question($level, 'Soal satu');
        $test = $this->test($level, [$question]);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->post(route('test.start', $test));

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->post(route('test.start', $test));

        $this->assertDatabaseCount('attempts', 2);
    }

    public function test_history_links_a_test_attempt_to_the_test_result(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $question = $this->question($level, 'Soal satu');
        $test = $this->test($level, [$question]);

        $attempt = $this->attempt($user, $test);
        $attempt->update(['waktu_selesai' => now(), 'skor' => 0]);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('history.index'))
            ->assertOk()
            ->assertSee('N5 · Tes N5')
            ->assertSee(route('test.result', $attempt));
    }

    private function question(Level $level, string $teks): Question
    {
        $category = Category::firstOrCreate(['level_id' => $level->id, 'nama' => 'Hiragana']);

        $question = $category->questions()->create([
            'teks' => $teks,
            'penjelasan' => 'Pembahasan '.$teks,
        ]);

        foreach ([['huruf a', true], ['huruf i', false], ['huruf u', false], ['huruf e', false]] as [$optionText, $isCorrect]) {
            $question->options()->create([
                'teks' => $optionText,
                'is_correct' => $isCorrect,
            ]);
        }

        return $question;
    }

    /**
     * @param  array<int, Question>  $questions
     */
    private function test(Level $level, array $questions): Test
    {
        $test = Test::create([
            'level_id' => $level->id,
            'judul' => 'Tes N5',
            'durasi_menit' => 90,
        ]);

        foreach ($questions as $index => $question) {
            $test->questionLinks()->create([
                'question_id' => $question->id,
                'urutan' => $index + 1,
            ]);
        }

        return $test;
    }

    private function attempt(User $user, Test $test, $startedAt = null): Attempt
    {
        return $user->attempts()->create([
            'jenis' => Attempt::JENIS_TES,
            'test_id' => $test->id,
            'referensi' => $test->level->kode.' · '.$test->judul,
            'skor' => 0,
            'total_soal' => $test->questionLinks()->count(),
            'jumlah_benar' => 0,
            'waktu_mulai' => $startedAt ?? now(),
        ]);
    }
}
