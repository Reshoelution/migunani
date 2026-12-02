<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Level;
use Illuminate\Database\Seeder;

class MaterialSeeder extends Seeder
{
    /**
     * Level JLPT dan kategori awalnya.
     */
    public function run(): void
    {
        $categories = ['Hiragana', 'Katakana', 'Kanji', 'Kosakata', 'Tata Bahasa'];

        foreach (['N5', 'N4', 'N3', 'N2', 'N1'] as $kode) {
            $level = Level::firstOrCreate(['kode' => $kode]);

            foreach ($categories as $nama) {
                Category::firstOrCreate([
                    'level_id' => $level->id,
                    'nama' => $nama,
                ]);
            }
        }
    }
}
