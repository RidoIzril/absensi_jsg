<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class LivenessChallengeService
{
    private const TTL_SECONDS = 180;

    public function create(int $userId, string $mode): array
    {
        abort_unless(in_array($mode, ['check-in', 'check-out'], true), 404);

        $actions = ['left', 'right', 'up'];
        $action = $actions[random_int(0, count($actions) - 1)];
        $token = Str::random(64);

        Cache::put($this->cacheKey($token), [
            'user_id' => $userId,
            'mode' => $mode,
            'action' => $action,
            'created_at' => now()->timestamp,
        ], now()->addSeconds(self::TTL_SECONDS));

        return [
            'token' => $token,
            'actions' => [$action],
            'expires_in' => self::TTL_SECONDS,
        ];
    }

    public function consume(string $token, int $userId, string $mode): bool
    {
        if (!preg_match('/^[A-Za-z0-9]{64}$/', $token)) {
            return false;
        }

        $challenge = Cache::pull($this->cacheKey($token));
        if (!is_array($challenge)) {
            return false;
        }

        return (int) ($challenge['user_id'] ?? 0) === $userId
            && ($challenge['mode'] ?? null) === $mode
            && in_array($challenge['action'] ?? null, ['left', 'right', 'up'], true);
    }

    private function cacheKey(string $token): string
    {
        return 'face_liveness:' . hash('sha256', $token);
    }
}
