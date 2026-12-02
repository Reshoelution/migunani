<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Item extends Model
{
    public const INTERAKSI_PILIHAN_GANDA = 'pilihan_ganda';

    protected $fillable = [
        'category_id',
        'soal',
        'interaksi',
        'pilihan_a',
        'pilihan_b',
        'pilihan_c',
        'pilihan_d',
        'jawaban_benar',
        'pembahasan',
        'teks_jepang',
        'cara_baca',
        'arti_id',
        'arti_en',
        'contoh',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Soal kuis yang dibuat dari item ini.
     */
    public function question(): HasOne
    {
        return $this->hasOne(Question::class);
    }
}
