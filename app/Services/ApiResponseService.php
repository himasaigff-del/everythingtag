<?php

namespace App\Services;

use App\Models\ApiResponse;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class ApiResponseService
{
    /**
     * Call remote API, store payload and return the key.
     *
     * @param  string  $url
     * @param  array   $options  // e.g. ['method'=>'get','query'=>[], 'body'=>[], 'source'=>'geocode']
     * @param  \DateTime|null $expiresAt
     * @return string $key
     */
    public function fetchAndStore(string $url, array $options = [], $expiresAt = null): string
    {
        $method = $options['method'] ?? 'get';
        $source = $options['source'] ?? null;

        // perform HTTP call - adjust headers/auth as needed
        $response = match (strtolower($method)) {
            'post' => Http::post($url, $options['body'] ?? []),
            'put'  => Http::put($url, $options['body'] ?? []),
            'patch'=> Http::patch($url, $options['body'] ?? []),
            default => Http::get($url, $options['query'] ?? []),
        };

        $payload = $response->successful() ? $response->json() : ['error' => true, 'status' => $response->status(), 'body' => $response->body()];

        $key = $options['key'] ?? (string) Str::uuid(); // you may want deterministic key: e.g. hash of request params

        ApiResponse::updateOrCreate(
            ['key' => $key],
            [
                'payload' => $payload,
                'source' => $source,
                'expires_at' => $expiresAt ? Carbon::parse($expiresAt) : null,
            ]
        );

        return $key;
    }

    /**
     * Retrieve a payload by key. Returns null if not found or expired.
     */
    public function getByKey(string $key): ?array
    {
        $row = ApiResponse::where('key', $key)->first();
        if (! $row) {
            return null;
        }

        if ($row->expires_at && $row->expires_at->isPast()) {
            return null; // expired (you could also delete here)
        }

        return $row->payload;
    }
}
