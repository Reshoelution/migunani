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

class WritingTest extends TestCase
{
    use CreatesApprovedStudent;
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/menulis')->assertRedirect(route('login'));
    }

    public function test_student_from_unapproved_device_is_redirected(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_DISETUJUI]);

        $this->actingAs($user)
            ->get('/menulis')
            ->assertRedirect(route('device.pending'));
    }

    public function test_level_page_lists_levels(): void
    {
        [$user, $token] = $this->studentWithDevice();
        Level::create(['kode' => 'N5']);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('writing.index'))
            ->assertOk()
            ->assertSee('N5');
    }

    public function test_category_page_lists_categories_with_item_counts(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);
        $this->item($category, 'あ');
        $this->item($category, 'い');

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('writing.categories', $level))
            ->assertOk()
            ->assertSee('Hiragana')
            ->assertSee(trans_choice('writing.item_count', 2));
    }

    public function test_show_page_displays_letters_and_canvas(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);
        $this->item($category, 'あ');
        $this->item($category, 'い');

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('writing.show', [$level, $category]))
            ->assertOk()
            ->assertSee('あ')
            ->assertSee('い')
            ->assertSee(__('writing.pick_letter'))
            ->assertSee(__('writing.clear'))
            ->assertSee('id="writing-canvas"', false);
    }

    public function test_category_from_another_level_returns_404(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $n5 = Level::create(['kode' => 'N5']);
        $n4 = Level::create(['kode' => 'N4']);
        $category = Category::create(['level_id' => $n4->id, 'nama' => 'Hiragana']);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('writing.show', [$n5, $category]))
            ->assertNotFound();
    }

    public function test_empty_category_shows_message(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('writing.show', [$level, $category]))
            ->assertOk()
            ->assertSee(__('writing.empty_items'));
    }

    private function item(Category $category, string $jepang): Item
    {
        return Item::create([
            'category_id' => $category->id,
            'teks_jepang' => $jepang,
            'cara_baca' => 'baca',
            'arti_id' => 'arti',
            'arti_en' => 'meaning',
        ]);
    }
}
