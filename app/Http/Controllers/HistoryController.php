<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoryController extends Controller
{
    /**
     * Riwayat kuis/tes milik murid yang sedang masuk.
     */
    public function index(Request $request): View
    {
        $attempts = $request->user()->attempts()
            ->whereNotNull('waktu_selesai')
            ->latest('id')
            ->paginate(15);

        return view('history.index', ['attempts' => $attempts]);
    }
}
