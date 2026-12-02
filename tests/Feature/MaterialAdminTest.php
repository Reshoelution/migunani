<?php

namespace Tests\Feature;

use App\Filament\Resources\Categories\Pages\ManageCategories;
use App\Filament\Resources\Items\Pages\EditItem;
use App\Filament\Resources\Items\Pages\ManageItems;
use App\Filament\Resources\Levels\Pages\ManageLevels;
use App\Models\Attempt;
use App\Models\Category;
use App\Models\Item;
use App\Models\Level;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MaterialAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_material_pages(): void
    {
        $admin = $this->admin();

        Level::create(['kode' => 'N5']);

        $this->actingAs($admin);

        $this->get('/admin/levels')->assertOk();
        $this->get('/admin/categories')->assertOk();
        $this->get('/admin/items')->assertOk();

        $category = Category::create([
            'level_id' => Level::first()->id,
            'nama' => 'Hiragana',
        ]);
        $item = Item::create(['category_id' => $category->id]);

        $this->get('/admin/items')->assertOk();
        $this->get("/admin/items/{$item->id}/edit")->assertOk();
    }

    public function test_student_cannot_open_material_pages(): void
    {
        $student = User::factory()->create(['status' => User::STATUS_DISETUJUI]);

        $this->actingAs($student)
            ->get('/admin/items')
            ->assertForbidden();
    }

    public function test_admin_can_create_level(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(ManageLevels::class)
            ->mountAction('create')
            ->fillForm(['kode' => 'N5'])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('levels', ['kode' => 'N5']);
    }

    public function test_admin_can_create_category(): void
    {
        $this->actingAs($this->admin());

        $level = Level::create(['kode' => 'N5']);

        Livewire::test(ManageCategories::class)
            ->mountAction('create')
            ->fillForm([
                'level_id' => $level->id,
                'nama' => 'Hiragana',
            ])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('categories', [
            'level_id' => $level->id,
            'nama' => 'Hiragana',
        ]);
    }

    public function test_admin_can_create_item_with_category_only(): void
    {
        $this->actingAs($this->admin());

        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);

        Livewire::test(ManageItems::class)
            ->mountAction('create')
            ->assertFormFieldDoesNotExist('teks_jepang')
            ->assertFormFieldDoesNotExist('soal')
            ->assertFormFieldDoesNotExist('pilihan_a')
            ->fillForm(['category_id' => $category->id])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $item = Item::firstOrFail();

        $this->assertSame($category->id, $item->category_id);
        $this->assertSame(Item::INTERAKSI_PILIHAN_GANDA, $item->interaksi);
        $this->assertNull($item->soal);
        $this->assertNull($item->teks_jepang);
        $this->assertNull($item->cara_baca);
        $this->assertNull($item->arti_id);
        $this->assertNull($item->arti_en);
        $this->assertNull($item->question);
    }

    public function test_admin_can_edit_item_and_it_creates_a_quiz_question(): void
    {
        $this->actingAs($this->admin());

        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);
        $item = Item::create(['category_id' => $category->id]);

        Livewire::test(EditItem::class, ['record' => $item->getRouteKey()])
            ->assertFormFieldVisible('soal')
            ->assertFormFieldVisible('pilihan_a')
            ->assertFormFieldDoesNotExist('teks_jepang')
            ->fillForm($this->quizFields($category))
            ->call('save')
            ->assertHasNoFormErrors();

        $item->refresh();

        $this->assertSame(Item::INTERAKSI_PILIHAN_GANDA, $item->interaksi);
        $this->assertSame('Apa arti huruf あ?', $item->soal);
        $this->assertSame('huruf a', $item->pilihan_a);
        $this->assertSame('A', $item->jawaban_benar);
        $this->assertSame('あ dibaca a.', $item->pembahasan);

        $question = $item->question()->with('options')->firstOrFail();

        $this->assertSame($category->id, $question->category_id);
        $this->assertSame('Apa arti huruf あ?', $question->teks);
        $this->assertSame('あ dibaca a.', $question->penjelasan);
        $this->assertCount(4, $question->options);

        $correct = $question->options->where('is_correct', true);

        $this->assertCount(1, $correct);
        $this->assertSame('huruf a', $correct->first()->teks);
    }

    public function test_item_can_be_saved_without_pembahasan(): void
    {
        $this->actingAs($this->admin());

        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);
        $item = Item::create(['category_id' => $category->id]);

        $fields = $this->quizFields($category);
        unset($fields['pembahasan']);

        Livewire::test(EditItem::class, ['record' => $item->getRouteKey()])
            ->fillForm($fields)
            ->call('save')
            ->assertHasNoFormErrors();

        $question = $item->refresh()->question()->firstOrFail();

        $this->assertSame('', $question->penjelasan);
    }

    public function test_editing_item_updates_the_same_question_and_option_rows(): void
    {
        $this->actingAs($this->admin());

        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);
        $item = Item::create(['category_id' => $category->id]);

        Livewire::test(EditItem::class, ['record' => $item->getRouteKey()])
            ->fillForm($this->quizFields($category))
            ->call('save')
            ->assertHasNoFormErrors();

        $question = $item->refresh()->question()->with('options')->firstOrFail();
        $questionId = $question->id;
        $optionIds = $question->options->pluck('id')->sort()->values()->all();

        Livewire::test(EditItem::class, ['record' => $item->getRouteKey()])
            ->fillForm([
                ...$this->quizFields($category),
                'pilihan_b' => 'huruf i (baru)',
                'jawaban_benar' => 'B',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $question = $item->refresh()->question()->with('options')->firstOrFail();

        $this->assertSame($questionId, $question->id);
        $this->assertSame($optionIds, $question->options->pluck('id')->sort()->values()->all());
        $this->assertSame('huruf i (baru)', $question->options->firstWhere('is_correct', true)->teks);
    }

    public function test_question_created_from_item_appears_in_quiz_and_result_shows_answer(): void
    {
        $this->actingAs($this->admin());

        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);
        $item = Item::create(['category_id' => $category->id]);

        Livewire::test(EditItem::class, ['record' => $item->getRouteKey()])
            ->fillForm($this->quizFields($category))
            ->call('save')
            ->assertHasNoFormErrors();

        $question = $item->refresh()->question()->with('options')->firstOrFail();
        $correct = $question->options->firstWhere('is_correct', true);

        $this->get(route('quiz.show', [$level, $category]))
            ->assertOk()
            ->assertSee('Apa arti huruf あ?')
            ->assertSee('huruf a')
            ->assertSee('huruf e');

        $this->post(route('quiz.submit', [$level, $category]), [
            'answers' => [$question->id => $correct->id],
        ])->assertRedirect();

        $attempt = Attempt::query()->latest('id')->firstOrFail();

        $this->get(route('quiz.result', $attempt))
            ->assertOk()
            ->assertSee(__('quiz.correct_answer'))
            ->assertSee('huruf a');
    }

    /**
     * @return array<string, mixed>
     */
    private function quizFields(Category $category): array
    {
        return [
            'category_id' => $category->id,
            'interaksi' => Item::INTERAKSI_PILIHAN_GANDA,
            'soal' => 'Apa arti huruf あ?',
            'pilihan_a' => 'huruf a',
            'pilihan_b' => 'huruf i',
            'pilihan_c' => 'huruf u',
            'pilihan_d' => 'huruf e',
            'jawaban_benar' => 'A',
            'pembahasan' => 'あ dibaca a.',
        ];
    }

    private function admin(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_DISETUJUI,
        ]);
    }
}
