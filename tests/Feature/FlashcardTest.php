<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Level;
use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesApprovedStudent;
use Tests\TestCase;

class FlashcardTest extends TestCase
{
    use CreatesApprovedStudent;
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/flashcard')->assertRedirect(route('login'));
    }

    public function test_student_from_unapproved_device_is_redirected(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_DISETUJUI]);

        $this->actingAs($user)
            ->get('/flashcard')
            ->assertRedirect(route('device.pending'));
    }

    public function test_level_page_lists_levels(): void
    {
        [$user, $token] = $this->studentWithDevice();
        Level::create(['kode' => 'N5']);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('flashcard.index'))
            ->assertOk()
            ->assertSee('N5');
    }

    public function test_category_page_lists_categories_of_level(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);
        Category::create(['level_id' => $level->id, 'nama' => 'Katakana']);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('flashcard.categories', $level))
            ->assertOk()
            ->assertSee('Hiragana')
            ->assertSee('Katakana');
    }

    public function test_category_from_another_level_returns_404(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $n5 = Level::create(['kode' => 'N5']);
        $n4 = Level::create(['kode' => 'N4']);
        $category = Category::create(['level_id' => $n4->id, 'nama' => 'Hiragana']);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('flashcard.show', [$n5, $category]))
            ->assertNotFound();
    }

    public function test_empty_category_shows_message(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('flashcard.show', [$level, $category]))
            ->assertOk()
            ->assertSee(__('flashcard.empty_items'));
    }

    public function test_first_visit_builds_a_shuffled_deck(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);

        foreach (['あ', 'い', 'う'] as $index => $teks) {
            $this->item($category, $teks, 'baca-'.$index, 'arti-'.$index, 'meaning-'.$index);
        }

        $response = $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('flashcard.show', [$level, $category]));

        $response->assertOk();
        $response->assertSessionHas('flashcard.deck', function (array $deck) use ($category): bool {
            $itemIds = $category->items()->pluck('id')->all();

            return $deck['category_id'] === $category->id
                && count($deck['ids']) === 3
                && array_diff($itemIds, $deck['ids']) === [];
        });
    }

    public function test_card_can_be_flipped_and_navigated(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);
        $first = $this->item($category, 'あ', 'a', 'huruf a', 'letter a');
        $second = $this->item($category, 'い', 'i', 'huruf i', 'letter i');

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->withSession(['flashcard.deck' => [
                'category_id' => $category->id,
                'ids' => [$first->id, $second->id],
            ]]);

        $this->get(route('flashcard.show', [$level, $category, 'kartu' => 0]))
            ->assertOk()
            ->assertSee('あ')
            ->assertDontSee($first->arti_id);

        $this->get(route('flashcard.show', [$level, $category, 'kartu' => 0, 'balik' => 1]))
            ->assertOk()
            ->assertSee($first->arti_id)
            ->assertSee($first->arti_en);

        $this->get(route('flashcard.show', [$level, $category, 'kartu' => 1]))
            ->assertOk()
            ->assertSee('い');
    }

    public function test_card_index_is_clamped_to_the_deck(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);
        $first = $this->item($category, 'あ', 'a', 'huruf a', 'letter a');
        $second = $this->item($category, 'い', 'i', 'huruf i', 'letter i');

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->withSession(['flashcard.deck' => [
                'category_id' => $category->id,
                'ids' => [$first->id, $second->id],
            ]]);

        $this->get(route('flashcard.show', [$level, $category, 'kartu' => 99, 'balik' => 1]))
            ->assertOk()
            ->assertSee($second->arti_id);

        $this->get(route('flashcard.show', [$level, $category, 'kartu' => -3, 'balik' => 1]))
            ->assertOk()
            ->assertSee($first->arti_id);
    }

    public function test_opening_category_list_resets_the_deck(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);
        $item = $this->item($category, 'あ', 'a', 'huruf a', 'letter a');

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->withSession(['flashcard.deck' => [
                'category_id' => $category->id,
                'ids' => [$item->id],
            ]]);

        $this->get(route('flashcard.categories', $level))
            ->assertOk()
            ->assertSessionMissing('flashcard.deck');
    }

    private function item(Category $category, string $teks, string $baca, string $artiId, string $artiEn): Item
    {
        return Item::create([
            'category_id' => $category->id,
            'teks_jepang' => $teks,
            'cara_baca' => $baca,
            'arti_id' => $artiId,
            'arti_en' => $artiEn,
        ]);
    }

}
