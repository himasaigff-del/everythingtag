<?php

namespace App\Http\Controllers;
use App\Models\ApiResponse;
use App\Models\UserDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Services\WeatherService;
 // base controller

// New imports for weather + cache + http
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Carbon\Carbon;

class ProfileController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function edit()
    {
        $user = Auth::user();
        $details = $user->detail ?? new UserDetail(['user_id' => $user->id]);

        // Try to supply weather to the view (may be null)
        $weather = $this->getWeatherForUser($user);

        // Provide $lastGeocode if you use it elsewhere (keeps backward compatibility)
        $lastGeocode = $lastGeocode ?? null;

        return view('profile.edit', compact('user', 'details', 'weather', 'lastGeocode'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required','string','max:255'],
            'phone_no' => ['nullable','string','max:30'],
            'gender' => ['nullable','in:male,female,other'],
            'date_of_birth' => ['nullable','date'],
            'city' => ['nullable','string','max:120'],
            'country' => ['nullable','string','max:120'],
            'profile_picture' => ['nullable','image','max:51200'],
            'occupation' => 'nullable|string|max:191',
            'bio' => 'nullable|string|max:4000',
            'height_cm' => 'nullable|integer|min:30|max:300',
            'height_in' => 'nullable|numeric|min:12|max:120',
            'weight_kg' => 'nullable|numeric|min:20|max:500',
            'weight_lbs' => 'nullable|numeric|min:44|max:1100',
            'has_medical_condition' => 'nullable|boolean',
            'medical_condition_note' => 'nullable|string|max:2000',
            'fitness_level' => 'nullable|integer|min:1|max:10',
            'weight_change_5kg' => 'nullable|boolean',
            'sport_frequency' => 'nullable|in:never,1-2,3-4,5+',
            'motivations' => 'nullable|array',
            'motivations.*' => 'string|max:191',
            'eating_habits' => 'nullable|in:very_healthy,moderately_healthy,unhealthy',
            'alcohol_frequency' => 'nullable|in:never,weekly,daily_one_two,many_days',
            'smoking_frequency' => 'nullable|in:never,occasionally,daily',
            'caffeine_frequency' => 'nullable|in:never,occasionally,daily',
            'protein_supplements' => 'nullable|boolean',
            'enough_sleep' => 'nullable|boolean',
            'often_tired' => 'nullable|boolean',
            'profile_private' => 'nullable|boolean',
            'consent_anonymized_data' => 'nullable|boolean',
        ]);

        // normalize booleans and arrays explicitly
        $normalized = [
            'has_medical_condition' => $request->boolean('has_medical_condition'),
            'weight_change_5kg' => $request->boolean('weight_change_5kg'),
            'protein_supplements' => $request->boolean('protein_supplements'),
            'enough_sleep' => $request->boolean('enough_sleep'),
            'often_tired' => $request->boolean('often_tired'),
            'profile_private' => $request->boolean('profile_private'),
            'consent_anonymized_data' => $request->boolean('consent_anonymized_data'),
            // motivations: store as JSON if present
            'motivations' => $request->input('motivations', []),
        ];

        // fields that belong to the users table
        $userFields = [
            'name',
            'phone_no',
            'gender',
            'date_of_birth',
            'city',
            'country',
        ];

        $userData = [];
        foreach ($userFields as $f) {
            if (array_key_exists($f, $validated)) {
                $userData[$f] = $validated[$f];
            }
        }

        // fields that belong to user_details table — explicitly pick them
        $detailFields = [
            'occupation','bio','height_cm','height_in','weight_kg','weight_lbs',
            'has_medical_condition','medical_condition_note','fitness_level',
            'weight_change_5kg','sport_frequency','motivations','eating_habits',
            'alcohol_frequency','smoking_frequency','caffeine_frequency',
            'protein_supplements','enough_sleep','often_tired',
            'profile_private','consent_anonymized_data'
        ];

        $detailData = [];
        foreach ($detailFields as $f) {
            if (array_key_exists($f, $validated) || array_key_exists($f, $normalized)) {
                $detailData[$f] = $normalized[$f] ?? $validated[$f] ?? null;
            }
        }

        // add request meta
        $detailData['last_ip'] = $request->ip();
        $detailData['last_user_agent'] = $request->header('User-Agent');

        // handle file upload first (but don't save DB yet)
        if ($request->hasFile('profile_picture')) {
            $file = $request->file('profile_picture');
            if ($file->getError() !== UPLOAD_ERR_OK) {
                return back()->withErrors(['profile_picture' => 'Upload failed (PHP error '.$file->getError().')']);
            }

            // delete previous
            if (!empty($user->profile_picture) && Storage::disk('public')->exists($user->profile_picture)) {
                Storage::disk('public')->delete($user->profile_picture);
            }

            $filename = Str::random(24) . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('profile_pictures', $filename, 'public');
            $userData['profile_picture'] = $path;
        }

        // persist inside a transaction for consistency
        DB::beginTransaction();
        try {
            // update user
            if (!empty($userData)) {
                $user->fill($userData);
                $user->save();
            }

            // update or create details (ensure UserDetail model has $fillable or guarded = [])
            UserDetail::updateOrCreate(
                ['user_id' => $user->id],
                $detailData
            );

            DB::commit();

            // Optionally: if city/country changed we could prefetch weather here
            // $this->getWeatherForUser($user);

            return redirect()->route('profile.edit')->with('success', 'Profile updated successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Profile update failed for user '.$user->id.': '.$e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return back()->withErrors(['general' => 'Unable to update profile. Please try again later.']);
        }
    }

    //
    // -------------------- Weather-related methods --------------------
    //

    /**
     * Fetch normalized weather for a user (uses cache TTL = 1 hour).
     * Returns normalized array or null.
     */
    // add at top with other imports

    public function getWeatherForUser($user): ?array
    {
        // delegate to the WeatherService which fetches & caches in DB
        $weatherSvc = app(WeatherService::class);
        return $weatherSvc->fetchAndCache($user->city ?? '', $user->country ?? '');
    }


    /**
     * AJAX endpoint for client polling — returns JSON weather for current user.
     */


public function weatherJson(Request $request)
{
    $user = Auth::user();

    // prefer client query, then user DB fields
    $city = trim((string) $request->query('city', $user->city ?? ''));
    $country = trim((string) $request->query('country', $user->country ?? ''));

    // Log received values for debugging
    Log::info("weatherJson called — user_id: ".($user->id ?? 'guest').", city: '{$city}', country: '{$country}'");

    if (empty($city) && empty($country)) {
        return response()->json(['error' => 'No city/country set. Provide ?city=...&country=... or set in profile.'], 422);
    }

    $svc = app(\App\Services\WeatherService::class);
    $payload = $svc->fetchAndCache($city, $country);

    if (! $payload) {
        Log::warning("Weather provider failed for location: {$city},{$country}");
        return response()->json([
            'error' => 'Failed to fetch weather from provider',
            'debug' => [
                'city' => $city,
                'country' => $country,
            ]
        ], 502);
    }

    return response()->json(['weather' => $payload]);
}


    /**
     * Call OpenWeather API and normalize the response.
     * Uses OpenWeather endpoint like in your Postman snippet.
     */
    protected function fetchWeatherFromApi(string $city, string $country = ''): ?array
    {
        $url = config('services.openweather.url');
        $key = config('services.openweather.key');

        if (empty($key) || empty($url) || empty($city)) {
            Log::warning('OpenWeather config missing or empty city');
            return null;
        }

        $q = $city . ($country ? ',' . $country : '');

        try {
            $res = Http::get($url, [
                'q' => $q,
                'appid' => $key,
                'units' => 'metric',
            ]);
        } catch (\Throwable $e) {
            Log::error('OpenWeather request failed: '.$e->getMessage());
            return null;
        }

        if (! $res->successful()) {
            Log::warning('OpenWeather non-200: '.$res->status().' body:'.substr($res->body(), 0, 300));
            return null;
        }

        $body = $res->json();
        // detect precipitation (OpenWeather keys)
        $precip_mm_1h = null;
        $precip_type = null;
        if (!empty($body['rain']['1h'])) {
            $precip_mm_1h = (float) $body['rain']['1h'];
            $precip_type = 'rain';
        } elseif (!empty($body['snow']['1h'])) {
            $precip_mm_1h = (float) $body['snow']['1h'];
            $precip_type = 'snow';
        }
        // Normalize:
        $normalized = [
            'location' => $q,
            'temperature_c' => isset($body['main']['temp']) ? round($body['main']['temp'], 1) : null,
            'feels_like_c' => $body['main']['feels_like'] ?? null,
            'humidity' => $body['main']['humidity'] ?? null,
            'pressure' => $body['main']['pressure'] ?? null,
            'condition_main' => $body['weather'][0]['main'] ?? null,
            'condition_desc' => $body['weather'][0]['description'] ?? null,
            'icon' => $body['weather'][0]['icon'] ?? null,
            'wind_speed_m_s' => $body['wind']['speed'] ?? null,
            'clouds_pct' => $body['clouds']['all'] ?? null,
            'raw' => $body,
            'fetched_at' => Carbon::now()->toDateTimeString(),
        ];

        return $normalized;
    }

    /**
     * Session cache retrieve for weather
     */
    /**
 * Prefer DB-backed cache (api_responses table) and fall back to session.
 */
public function getCachedWeather(string $key): ?array
{
    // DB first
    try {
        $row = ApiResponse::where('key', $key)->first();
        if ($row) {
            if ($row->expires_at && $row->expires_at->isPast()) {
                // expired: remove and return null
                $row->delete();
                return null;
            }
            return $row->payload;
        }
    } catch (\Throwable $e) {
        Log::warning('DB cache read failed: '.$e->getMessage());
        // fall through to session fallback
    }

    // Session fallback
    $stored = Session::get('weather_cache_'.$key);
    if (! $stored) return null;
    if (! empty($stored['expires_at']) && Carbon::parse($stored['expires_at'])->isPast()) {
        Session::forget('weather_cache_'.$key);
        return null;
    }
    return $stored['payload'] ?? null;
}

/**
 * Store cache in DB (api_responses) and fallback to session if DB fails.
 */
protected function storeCachedWeather(string $key, array $payload, $expiresAt = null): void
{
    $expires = $expiresAt ? Carbon::parse($expiresAt) : null;

    // DB write
    try {
        ApiResponse::updateOrCreate(
            ['key' => $key],
            [
                'payload' => $payload,
                'source' => 'openweather',
                'expires_at' => $expires,
            ]
        );
        return;
    } catch (\Throwable $e) {
        Log::warning('DB cache write failed: '.$e->getMessage());
        // fall through to session fallback
    }

    // Session fallback
    Session::put('weather_cache_'.$key, [
        'payload' => $payload,
        'expires_at' => $expires ? $expires->toDateTimeString() : null,
    ]);
}


    // -------------------- end weather methods --------------------
}
