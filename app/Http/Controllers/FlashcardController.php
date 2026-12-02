<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\Level;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FlashcardController extends Controller
{
    private const DECK_KEY = 'flashcard.deck';

    /**
     * Daftar level yang bisa dipilih.
     */
    public function index(): View
    {
        $levels = Level::withCount('categories')->orderByDesc('kode')->get();

        return view('flashcard.index', ['levels' => $levels]);
    }

    /**
     * Daftar kategori dalam satu level. Membuka halaman ini memulai sesi baru.
     */
    public function categories(Request $request, Level $level): View
    {
        $request->session()->forget(self::DECK_KEY);

        $categories = $level->categories()->withCount('items')->orderBy('nama')->get();

        return view('flashcard.categories', [
            'level' => $level,
            'categories' => $categories,
        ]);
    }

    /**
     * Tampilkan satu kartu dari tumpukan yang diacak di sesi.
     */
    public function show(Request $request, Level $level, Category $category): View|RedirectResponse
    {
        if ($category->level_id !== $level->id) {
            abort(404);
        }

        $ids = $category->items()->pluck('id')->all();

        if ($ids === []) {
            return view('flashcard.show', [
                'level' => $level,
                'category' => $category,
                'item' => null,
                'total' => 0,
                'position' => 0,
                'flipped' => false,
            ]);
        }

        $deck = $request->session()->get(self::DECK_KEY);

        if (! is_array($deck) || (int) ($deck['category_id'] ?? 0) !== $category->id) {
            $deck = [
                'category_id' => $category->id,
                'ids' => collect($ids)->shuffle()->values()->all(),
            ];

            $request->session()->put(self::DECK_KEY, $deck);
        }

        $total = count($deck['ids']);
        $position = max(0, min($total - 1, $request->integer('kartu', 0)));
        $item = Item::find($deck['ids'][$position]);

        if (! $item) {
            $request->session()->forget(self::DECK_KEY);

            return redirect()->route('flashcard.show', [$level, $category]);
        }

        return view('flashcard.show', [
            'level' => $level,
            'category' => $category,
            'item' => $item,
            'total' => $total,
            'position' => $position,
            'flipped' => $request->boolean('balik'),
        ]);
    }
}
