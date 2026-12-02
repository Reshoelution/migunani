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

class TypingTest extends TestCase
{
    use CreatesApprovedStudent;
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/mengetik')->assertRedirect(route('login'));
    }

    public function test_student_from_unapproved_device_is_redirected(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_DISETUJUI]);

        $this->actingAs($user)
            ->get('/mengetik')
            ->assertRedirect(route('device.pending'));
    }

    public function test_category_page_lists_categories_with_item_counts(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);
        $this->item($category, 'ねこ', 'neko');
        $this->item($category, 'いぬ', 'inu');

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('typing.categories', $level))
            ->assertOk()
            ->assertSee('Hiragana')
            ->assertSee(trans_choice('typing.item_count', 2));
    }

    public function test_submit_accepts_kana_and_romaji(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Kosakata']);
        $neko = $this->item($category, '猫', 'ねこ');
        $inu = $this->item($category, '犬', 'いぬ');

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->post(route('typing.submit', [$level, $category]), [
                'answers' => [
                    $neko->id => 'NEKO',
                    $inu->id => 'い ぬ',
                ],
            ])
            ->assertOk()
            ->assertViewHas('benar', 2)
            ->assertViewHas('total', 2);
    }

    public function test_wrong_answer_is_shown_in_result(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Kosakata']);
        $neko = $this->item($category, '猫', 'ねこ');

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->post(route('typing.submit', [$level, $category]), [
                'answers' => [$neko->id => 'salah'],
            ])
            ->assertOk()
            ->assertViewHas('benar', 0)
            ->assertSee('salah')
            ->assertSee('ねこ');
    }

    public function test_submit_without_answers_does_not_error(): void
    {
        [$user, $token] = $this->studentWithDevice();
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Kosakata']);
        $this->item($category, '猫', 'ねこ');

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->post(route('typing.submit', [$level, $category]))
            ->assertOk()
            ->assertViewHas('benar', 0);
    }

    private function item(Category $category, string $jepang, string $baca): Item
    {
        return Item::create([
            'category_id' => $category->id,
            'teks_jepang' => $jepang,
            'cara_baca' => $baca,
            'arti_id' => 'arti',
            'arti_en' => 'meaning',
        ]);
    }
}
