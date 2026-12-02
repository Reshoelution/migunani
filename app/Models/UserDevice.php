<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserDevice extends Model
{
    public const COOKIE = 'device_token';

    public const MAX_APPROVED = 2;

    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_DITOLAK = 'ditolak';

    public const REJECT_LIMIT = 'limit';

    protected $fillable = [
        'token_hash',
        'name',
        'status',
        'reject_reason',
        'last_used_at',
    ];

    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function findByToken(User $user, ?string $token): ?self
    {
        if (! $token) {
            return null;
        }

        return $user->devices()->where('token_hash', hash('sha256', $token))->first();
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_DISETUJUI;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_DITOLAK;
    }

    public function wasRejectedForLimit(): bool
    {
        return $this->isRejected() && $this->reject_reason === self::REJECT_LIMIT;
    }

    /**
     * Device yang ditolak karena batas boleh masuk antrean lagi setelah admin menghapus device lama.
     */
    public function requeueIfLimitFreed(): void
    {
        if (! $this->wasRejectedForLimit()) {
            return;
        }

        $approved = $this->user->devices()->where('status', self::STATUS_DISETUJUI)->count();

        if ($approved < self::MAX_APPROVED) {
            $this->forceFill(['status' => self::STATUS_MENUNGGU, 'reject_reason' => null])->save();
        }
    }
}
