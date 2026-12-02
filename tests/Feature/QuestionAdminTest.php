<?php

namespace Tests\Feature;

use App\Filament\Resources\Questions\Pages\CreateQuestion;
use App\Filament\Resources\Questions\Pages\EditQuestion;
use App\Models\Category;
use App\Models\Level;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class QuestionAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_question_page(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/questions')
            ->assertOk();
    }

    public function test_student_cannot_open_question_page(): void
    {
        $student = User::factory()->create(['status' => User::STATUS_DISETUJUI]);

        $this->actingAs($student)
            ->get('/admin/questions')
            ->assertForbidden();
    }

    public function test_admin_can_create_question_with_four_options(): void
    {
        $this->actingAs($this->admin());

        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);

        Livewire::test(CreateQuestion::class)
            ->fillForm([
                'category_id' => $category->id,
                'teks' => 'Apa arti あ?',
                'penjelasan' => 'あ dibaca a.',
                'options' => [
                    ['teks' => 'huruf a', 'is_correct' => true],
                    ['teks' => 'huruf i', 'is_correct' => false],
                    ['teks' => 'huruf u', 'is_correct' => false],
                    ['teks' => 'huruf e', 'is_correct' => false],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('questions', [
            'category_id' => $category->id,
            'teks' => 'Apa arti あ?',
            'penjelasan' => 'あ dibaca a.',
        ]);

        $this->assertDatabaseCount('question_options', 4);
        $this->assertDatabaseHas('question_options', [
            'teks' => 'huruf a',
            'is_correct' => true,
        ]);
        $this->assertDatabaseHas('question_options', [
            'teks' => 'huruf i',
            'is_correct' => false,
        ]);
    }

    public function test_admin_can_open_question_edit_page(): void
    {
        $this->actingAs($this->admin());

        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);
        $question = Question::create([
            'category_id' => $category->id,
            'teks' => 'Soal lama',
            'penjelasan' => 'Pembahasan lama',
        ]);

        $this->get("/admin/questions/{$question->id}/edit")->assertOk();

        Livewire::test(EditQuestion::class, ['record' => $question->getRouteKey()])
            ->assertFormFieldVisible('teks')
            ->assertFormFieldVisible('penjelasan')
            ->assertFormFieldVisible('options');
    }

    private function admin(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_DISETUJUI,
        ]);
    }
}
