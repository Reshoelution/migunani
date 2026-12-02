<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Level;
use Illuminate\View\View;

class WritingController extends Controller
{
    /**
     * Daftar level yang bisa dilatih menulisnya.
     */
    public function index(): View
    {
        $levels = Level::withCount('categories')->orderByDesc('kode')->get();

        return view('writing.index', ['levels' => $levels]);
    }

    /**
     * Daftar kategori dalam satu level.
     */
    public function categories(Level $level): View
    {
        $categories = $level->categories()->withCount('items')->orderBy('nama')->get();

        return view('writing.categories', [
            'level' => $level,
            'categories' => $categories,
        ]);
    }

    /**
     * Tampilkan huruf contoh dan kanvas latihan.
     */
    public function show(Level $level, Category $category): View
    {
        if ($category->level_id !== $level->id) {
            abort(404);
        }

        return view('writing.show', [
            'level' => $level,
            'category' => $category,
            'items' => $category->items()->orderBy('id')->get(),
        ]);
    }
}
