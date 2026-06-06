<?php

use App\Http\Controllers\Admin\GameSettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Api\HeadquartersController;
use App\Http\Controllers\Api\MineController;
use App\Http\Controllers\FactoryController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\NicknameController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StorageController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('map');
});

// Гостевые маршруты (регистрация, вход)
Route::middleware('guest')->group(function () {
    Route::get('register', [\App\Http\Controllers\Auth\RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [\App\Http\Controllers\Auth\RegisteredUserController::class, 'store']);

    Route::get('login', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'store']);

    Route::get('forgot-password', [\App\Http\Controllers\Auth\PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [\App\Http\Controllers\Auth\PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('reset-password/{token}', [\App\Http\Controllers\Auth\NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [\App\Http\Controllers\Auth\NewPasswordController::class, 'store'])->name('password.store');
});

// Авторизованные маршруты
Route::middleware('auth')->group(function () {
    Route::get('verify-email', [\App\Http\Controllers\Auth\EmailVerificationPromptController::class, '__invoke'])->name('verification.notice');
    Route::get('verify-email/{id}/{hash}', [\App\Http\Controllers\Auth\VerifyEmailController::class, '__invoke'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('email/verification-notification', [\App\Http\Controllers\Auth\EmailVerificationNotificationController::class, 'store'])->middleware('throttle:6,1')->name('verification.send');
    Route::post('logout', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Профиль
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/dashboard', function () {
        return redirect()->route('map');
    })->name('dashboard');
});

// Защита: авторизация + подтверждённый email (если нужно, можно убрать 'verified')
Route::middleware(['auth', 'verified'])->group(function () {
    // Установка никнейма
    Route::get('/set-nickname', [NicknameController::class, 'create'])->name('nickname.set');
    Route::post('/set-nickname', [NicknameController::class, 'store'])->name('nickname.store');

    // Все маршруты, требующие наличия ника
    Route::middleware('nickname')->group(function () {
        // Карта
        Route::get('/map', [MapController::class, 'index'])->name('map');

        // Склад (отдельная страница)
        Route::get('/storage', [StorageController::class, 'index'])->name('storage');

        // Производство (отдельная страница)
        Route::get('/factory', [FactoryController::class, 'index'])->name('factory');

        // API для игры
        Route::prefix('api')->name('api.')->group(function () {
            // Штабы
            Route::get('/headquarters', [HeadquartersController::class, 'index'])->name('headquarters.index');
            Route::post('/headquarters', [HeadquartersController::class, 'store'])->name('headquarters.store');
            Route::get('/headquarters/{headquarters}/resources', [HeadquartersController::class, 'resources'])->name('headquarters.resources');
            Route::post('/headquarters/{headquarters}/upgrade', [HeadquartersController::class, 'upgrade'])->name('headquarters.upgrade');
            Route::post('/headquarters/buy-factory', [HeadquartersController::class, 'buyFactory'])->name('headquarters.buy-factory');
            Route::post('/headquarters/start-production', [HeadquartersController::class, 'startProduction'])->name('headquarters.start-production');
            Route::post('/headquarters/stop-production/{process}', [HeadquartersController::class, 'stopProduction'])->name('headquarters.stop-production');

            // Шахты
            Route::post('/mines', [MineController::class, 'store'])->name('mines.store');
            Route::post('/mines/{mine}/upgrade', [MineController::class, 'upgrade'])->name('mines.upgrade');
            // Продажа ресурсов
            Route::post('/sell', [MineController::class, 'sell'])->name('sell');
        });
    });
});

// Админские маршруты (только для пользователей с ролью 'admin')
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Настройки игры
    Route::get('/settings', [GameSettingsController::class, 'index'])->name('settings');
    Route::post('/settings', [GameSettingsController::class, 'update']);

    // Управление пользователями
    Route::get('/users', [UserController::class, 'index'])->name('users');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::post('/users/{user}/add-resources', [UserController::class, 'addResources'])->name('users.add-resources');
});