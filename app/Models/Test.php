<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Test extends Model
{
    protected $fillable = [
        'level_id',
        'judul',
        'durasi_menit',
    ];

    protected function casts(): array
    {
        return [
            'durasi_menit' => 'integer',
        ];
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function questionLinks(): HasMany
    {
        return $this->hasMany(TestQuestion::class);
    }

    /**
     * Soal tes sesuai urutan admin, lengkap dengan pilihan jawabannya.
     *
     * @return Collection<int, Question>
     */
    public function questions(): Collection
    {
        return $this->questionLinks()
            ->with('question.options')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->pluck('question')
            ->filter()
            ->values();
    }
}
