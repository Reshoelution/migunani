<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Level;
use Database\Seeders\MaterialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaterialStructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_material_seeder_creates_levels_and_categories(): void
    {
        $this->seed(MaterialSeeder::class);

        $this->assertDatabaseCount('levels', 5);
        $this->assertDatabaseCount('categories', 25);
        $this->assertDatabaseHas('levels', ['kode' => 'N5']);
        $this->assertDatabaseHas('categories', ['nama' => 'Tata Bahasa']);
    }

    public function test_material_relations(): void
    {
        $level = Level::create(['kode' => 'N5']);
        $category = Category::create(['level_id' => $level->id, 'nama' => 'Hiragana']);
        $item = Item::create([
            'category_id' => $category->id,
            'teks_jepang' => 'あ',
            'cara_baca' => 'a',
            'arti_id' => 'huruf a',
            'arti_en' => 'letter a',
        ]);

        $this->assertTrue($level->categories->contains($category));
        $this->assertTrue($category->items->contains($item));
        $this->assertTrue($item->category->is($category));
    }
}
