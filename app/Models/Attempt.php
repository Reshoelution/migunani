<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attempt extends Model
{
    public const JENIS_KUIS = 'kuis';

    public const JENIS_TES = 'tes';

    protected $fillable = [
        'jenis',
        'referensi',
        'category_id',
        'test_id',
        'skor',
        'total_soal',
        'jumlah_benar',
        'waktu_mulai',
        'waktu_selesai',
    ];

    protected function casts(): array
    {
        return [
            'skor' => 'integer',
            'total_soal' => 'integer',
            'jumlah_benar' => 'integer',
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(Test::class);
    }

    /**
     * Halaman hasil yang sesuai jenis percobaan (kuis atau tes).
     */
    public function resultRoute(): string
    {
        return $this->jenis === self::JENIS_TES ? 'test.result' : 'quiz.result';
    }

    public function answers(): HasMany
    {
        return $this->hasMany(AttemptAnswer::class);
    }
}
