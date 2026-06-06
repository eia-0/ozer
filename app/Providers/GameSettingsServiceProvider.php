<?php

namespace App\Providers;

use App\Models\GameSetting;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class GameSettingsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (Schema::hasTable('game_settings')) {
            $settings = GameSetting::all()->pluck('value', 'key')->toArray();
            $game = [];
            foreach ($settings as $key => $value) {
                $decoded = json_decode($value, true);
                $game[$key] = $decoded ?? $value;
            }
            Config::set('game', $game);
        }
    }

    public function register(): void
    {
        //
    }
}