<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GameSetting;
use Illuminate\Http\Request;

class GameSettingsController extends Controller
{
    public function index()
    {
        $settings = GameSetting::all()->keyBy('key');
        return view('admin.settings', compact('settings'));
    }

    public function update(Request $request)
    {
        foreach ($request->except('_token') as $key => $value) {
            $setting = GameSetting::where('key', $key)->first();
            if ($setting) {
                // Если значение массив – кодируем, иначе храним как есть
                $setting->value = is_array($value) ? json_encode($value) : $value;
                $setting->save();
            }
        }

        // Очищаем кэш конфига, чтобы изменения вступили в силу сразу
        \Illuminate\Support\Facades\Artisan::call('config:clear');

        return back()->with('success', 'Настройки обновлены');
    }
}