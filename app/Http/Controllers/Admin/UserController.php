<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * Список всех пользователей.
     */
    public function index()
    {
        $users = User::with('headquarters')->paginate(20);
        return view('admin.users', compact('users'));
    }

    /**
     * Удалить пользователя и все его данные (штаб, шахты, производство — каскадно).
     */
    public function destroy(User $user)
    {
        // Не даём удалить самого себя
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Нельзя удалить самого себя');
        }

        $user->delete(); // каскадное удаление сработает, если в БД настроены внешние ключи с cascadeOnDelete

        return back()->with('success', 'Пользователь и все его данные удалены');
    }

    /**
     * Добавить ресурсы в штаб пользователя.
     */
    public function addResources(Request $request, User $user)
    {
        $request->validate([
            'resource' => 'required|string|in:gold,iron,clay,bricks,steel',
            'amount'   => 'required|integer|min:1|max:1000000',
        ]);

        $headquarters = $user->headquarters;
        if (!$headquarters) {
            return back()->with('error', 'У пользователя нет штаба');
        }

        // Получаем актуальные ресурсы
        $resources = $headquarters->computeCurrentResources();

        // Добавляем нужный ресурс
        $resources[$request->resource] = ($resources[$request->resource] ?? 0) + $request->amount;

        // Сохраняем
        $headquarters->resources = $resources;
        $headquarters->last_updated = now();
        $headquarters->save();

        return back()->with('success', "Добавлено {$request->amount} ед. ресурса «{$request->resource}» пользователю {$user->nickname}");
    }
}