<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\ProfileController;
use App\Services\WeatherService;

class WeatherPrefetch extends Command
{
    protected $signature = 'weather:prefetch';
    protected $description = 'Prefetch weather for users with city/country';

    public function handle()
    {
        $this->info('Weather prefetch started');

        $weatherSvc = app(WeatherService::class);

        // chunk through users to avoid memory spikes
        User::whereNotNull('city')->whereNotNull('country')
            ->select(['id','city','country'])
            ->chunkById(200, function($users) use ($weatherSvc) {
                foreach ($users as $user) {
                    try {
                        $payload = $weatherSvc->fetchAndCache($user->city, $user->country);
                        if ($payload) {
                            $this->line("Prefetched weather for user {$user->id} ({$user->city}, {$user->country})");
                        } else {
                            $this->line("No weather (skipped) for user {$user->id}");
                        }
                        // optional: sleep(1) to avoid API rate limits
                        // sleep(1);
                    } catch (\Throwable $e) {
                        Log::warning("Weather prefetch failed for user {$user->id}: ".$e->getMessage());
                        $this->error("Failed for user {$user->id}: ".$e->getMessage());
                    }
                }
            });

        $this->info('Weather prefetch finished');
        return 0;
    }
}
