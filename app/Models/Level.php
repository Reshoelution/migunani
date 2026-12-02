<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Level extends Model
{
    protected $fillable = ['kode', 'kuis_jumlah_soal'];

    protected function casts(): array
    {
        return [
            'kuis_jumlah_soal' => 'integer',
        ];
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    /**
     * URL publik memakai kode level (mis. /flashcard/N5), bukan id.
     */
    public function getRouteKeyName(): string
    {
        return 'kode';
    }
}
