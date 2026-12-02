<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Level;
use App\Support\Kana;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TypingController extends Controller
{
    /**
     * Daftar level yang bisa dilatih mengetiknya.
     */
    public function index(): View
    {
        $levels = Level::withCount('categories')->orderByDesc('kode')->get();

        return view('typing.index', ['levels' => $levels]);
    }

    /**
     * Daftar kategori dalam satu level.
     */
    public function categories(Level $level): View
    {
        $categories = $level->categories()->withCount('items')->orderBy('nama')->get();

        return view('typing.categories', [
            'level' => $level,
            'categories' => $categories,
        ]);
    }

    /**
     * Tampilkan semua kata kategori dengan urutan acak.
     */
    public function show(Level $level, Category $category): View
    {
        if ($category->level_id !== $level->id) {
            abort(404);
        }

        return view('typing.show', [
            'level' => $level,
            'category' => $category,
            'items' => $category->items()->get()->shuffle()->values(),
        ]);
    }

    /**
     * Nilai semua jawaban lalu tampilkan ringkasan benar/salah.
     */
    public function submit(Request $request, Level $level, Category $category): View
    {
        if ($category->level_id !== $level->id) {
            abort(404);
        }

        $validated = $request->validate([
            'answers' => ['array'],
            'answers.*' => ['nullable', 'string', 'max:255'],
        ]);

        $items = $category->items()->orderBy('id')->get();

        $benar = 0;
        $rows = [];

        foreach ($items as $item) {
            $given = trim((string) ($validated['answers'][$item->id] ?? ''));

            $isCorrect = $given !== ''
                && Kana::normalize($given) === Kana::normalize($item->cara_baca);

            if ($isCorrect) {
                $benar++;
            }

            $rows[] = [
                'item' => $item,
                'given' => $given,
                'benar' => $isCorrect,
            ];
        }

        return view('typing.result', [
            'level' => $level,
            'category' => $category,
            'rows' => $rows,
            'benar' => $benar,
            'total' => $items->count(),
        ]);
    }
}
