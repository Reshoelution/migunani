<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['level_id', 'nama'];

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }
}
