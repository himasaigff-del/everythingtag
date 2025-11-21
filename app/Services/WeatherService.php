<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;
use App\Models\ApiResponse;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class WeatherService
{
    public function fetchAndCache(string $city, string $country = '')
    {
        $location = trim($city . ($country ? ",{$country}" : ''));
        $key = 'weather_' . md5($location);

        // prefer DB cache
        try {
            $row = ApiResponse::where('key', $key)->first();
            if ($row && (! $row->expires_at || $row->expires_at->isFuture())) {
                return $row->payload;
            }
        } catch (\Throwable $e) {
            Log::warning('DB read failed: '.$e->getMessage());
        }

        // call OpenWeather
        $url = config('services.openweather.url');
        $keyApi = config('services.openweather.key');
        if (!$url || !$keyApi || !$city) return null;

        try {
            $res = Http::get($url, ['q' => $location, 'appid' => $keyApi, 'units' => 'metric']);
        } catch (\Throwable $e) {
            Log::error('OpenWeather request failed: '.$e->getMessage());
            return null;
        }
        if (! $res->successful()) {
            Log::warning('OpenWeather non-200: '.$res->status());
            return null;
        }

        $body = $res->json();
        /*
        * Extract precipitation safely:
        * OpenWeather current weather may include:
        *  - $body['rain']['1h'] (mm in last 1 hour)
        *  - $body['rain']['3h'] (mm in last 3 hours)
        *  - same for snow in $body['snow']
        */
        $precipMM = null;
        $precipType = null;

        // prefer 1h rain, then 3h rain; if no rain, check snow
        if (!empty($body['rain']['1h'])) {
            $precipMM = (float) $body['rain']['1h'];
            $precipType = 'rain';
        } elseif (!empty($body['rain']['3h'])) {
            // convert 3h total to approximate 1h by dividing (optional)
            $precipMM = (float) $body['rain']['3h'] / 3;
            $precipType = 'rain';
        } elseif (!empty($body['snow']['1h'])) {
            $precipMM = (float) $body['snow']['1h'];
            $precipType = 'snow';
        } elseif (!empty($body['snow']['3h'])) {
            $precipMM = (float) $body['snow']['3h'] / 3;
            $precipType = 'snow';
        } else {
            // no precipitation key present -> 0 mm (or keep null if you prefer)
            $precipMM = 0.0;
            $precipType = null;
        }
        $payload = [
            'location'=> $location,
            'temperature_c'=> isset($body['main']['temp']) ? round($body['main']['temp'],1) : null,
            'condition_main'=> $body['weather'][0]['main'] ?? null,
            'condition_desc'=> $body['weather'][0]['description'] ?? null,
            'icon'=> $body['weather'][0]['icon'] ?? null,
            'humidity'=> $body['main']['humidity'] ?? null, 
            'icon'=> $body['weather'][0]['icon'] ?? null,
            'wind_speed_m_s'=> $body['wind']['speed'] ?? null,
            'clouds_pct'=> $body['clouds']['all'] ?? null,
            'precip_mm_1h' => $precipMM,                             // <-- added
            'precip_type' => $precipType, 
            'raw'=> $body,
            'fetched_at'=> Carbon::now()->toDateTimeString(),
            
        ];

        // store DB cache
        try {
            ApiResponse::updateOrCreate(
                ['key' => $key],
                ['payload' => $payload, 'source' => 'openweather', 'expires_at' => Carbon::now()->addHour()]
            );
        } catch (\Throwable $e) {
            Log::warning('DB write failed: '.$e->getMessage());
        }

        return $payload;
    }
}
