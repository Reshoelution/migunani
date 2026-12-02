<?php

namespace App\Http\Middleware;

use App\Models\UserDevice;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeviceApproved
{
    private const COOKIE_MINUTES = 60 * 24 * 365 * 5;

    /**
     * Kenali device lewat cookie, blokir jika belum disetujui admin.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->isAdmin()) {
            return $next($request);
        }

        $device = UserDevice::findByToken($user, $request->cookie(UserDevice::COOKIE));

        if ($device) {
            $device->forceFill(['last_used_at' => now()])->save();

            if ($device->isApproved()) {
                return $next($request);
            }

            $device->requeueIfLimitFreed();

            return redirect()->route('device.pending');
        }

        $token = Str::random(64);
        $overLimit = $user->devices()->where('status', UserDevice::STATUS_DISETUJUI)->count() >= UserDevice::MAX_APPROVED;

        $user->devices()->create([
            'token_hash' => hash('sha256', $token),
            'name' => $this->deviceName($request),
            'status' => $overLimit ? UserDevice::STATUS_DITOLAK : UserDevice::STATUS_MENUNGGU,
            'reject_reason' => $overLimit ? UserDevice::REJECT_LIMIT : null,
            'last_used_at' => now(),
        ]);

        return redirect()
            ->route('device.pending')
            ->withCookie(cookie(UserDevice::COOKIE, $token, self::COOKIE_MINUTES));
    }

    /**
     * Nama device sederhana dari user agent browser.
     */
    private function deviceName(Request $request): string
    {
        $agent = $request->userAgent() ?? '';

        $browser = match (true) {
            str_contains($agent, 'Edg') => 'Edge',
            str_contains($agent, 'Firefox') => 'Firefox',
            str_contains($agent, 'Chrome') => 'Chrome',
            str_contains($agent, 'Safari') => 'Safari',
            default => 'Browser lain',
        };

        $platform = match (true) {
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'iPhone'), str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => 'Perangkat lain',
        };

        return $browser.' di '.$platform;
    }
}
