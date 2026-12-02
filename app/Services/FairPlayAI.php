<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Talks to the FairPlay-RL Python service (fairplay_ai/api.py).
 * Every method returns null if the service is not running, so the website
 * falls back to its normal first-come-first-served behaviour instead of breaking.
 */
class FairPlayAI
{
    protected static function url(string $path): string
    {
        return rtrim(env('FAIRPLAY_AI_URL', 'http://127.0.0.1:5000'), '/') . $path;
    }

    public static function allocate(int $userId, int $sportId, int $locationId, string $date, string $timeSlot): ?array
    {
        return self::call('post', '/allocate', [
            'user_id' => $userId,
            'sport_id' => $sportId,
            'location_id' => $locationId,
            'date' => substr($date, 0, 10),
            'time_slot' => $timeSlot,
        ]);
    }

    public static function recommend(int $userId, int $k = 5): ?array
    {
        return self::call('get', "/recommend/{$userId}", ['k' => $k]);
    }

    public static function anomalies(): ?array
    {
        return self::call('get', '/anomalies');
    }

    protected static function call(string $method, string $path, array $data = []): ?array
    {
        try {
            $response = Http::timeout(15)->{$method}(self::url($path), $data);
            return $response->successful() ? $response->json() : null;
        } catch (\Throwable $e) {
            Log::warning('FairPlay AI service unavailable: ' . $e->getMessage());
            return null;
        }
    }
}
