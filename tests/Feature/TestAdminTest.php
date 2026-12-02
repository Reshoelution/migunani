<?php

namespace Tests\Feature;

use App\Filament\Resources\Tests\Pages\ManageTests;
use App\Models\Category;
use App\Models\Level;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TestAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_test_page(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/tests')
            ->assertOk();
    }

    public function test_student_cannot_open_test_page(): void
    {
        $student = User::factory()->create(['status' => User::STATUS_DISETUJUI]);

        $this->actingAs($student)
            ->get('/admin/tests')
            ->assertForbidden();
    }

    public function test_admin_can_create_test_with_a_question(): void
    {
        $this->actingAs($this->admin());

        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);
        $question = $category->questions()->create([
            'teks' => 'Apa arti あ?',
            'penjelasan' => 'あ dibaca a.',
        ]);

        Livewire::test(ManageTests::class)
            ->mountAction('create')
            ->fillForm([
                'level_id' => $level->id,
                'judul' => 'Tes N5 1',
                'durasi_menit' => 90,
                'questionLinks' => [
                    ['question_id' => $question->id],
                ],
            ])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('tests', [
            'level_id' => $level->id,
            'judul' => 'Tes N5 1',
            'durasi_menit' => 90,
        ]);

        $this->assertDatabaseHas('test_questions', [
            'question_id' => $question->id,
            'urutan' => 1,
        ]);
    }

    public function test_admin_cannot_add_the_same_question_twice(): void
    {
        $this->actingAs($this->admin());

        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);
        $question = $category->questions()->create([
            'teks' => 'Apa arti あ?',
            'penjelasan' => 'あ dibaca a.',
        ]);

        Livewire::test(ManageTests::class)
            ->mountAction('create')
            ->fillForm([
                'level_id' => $level->id,
                'judul' => 'Tes N5 1',
                'durasi_menit' => 90,
                'questionLinks' => [
                    ['question_id' => $question->id],
                    ['question_id' => $question->id],
                ],
            ])
            ->callMountedAction();

        $this->assertDatabaseCount('tests', 0);
    }

    private function admin(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_DISETUJUI,
        ]);
    }
}
