<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NicknameController extends Controller
{
    public function create()
    {
        return view('nickname.set');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nickname' => [
                'required',
                'string',
                'alpha_dash',
                'min:3',
                'max:30',
                Rule::unique('users', 'nickname'),
            ],
        ]);

        // Временное решение: прямое присвоение и сохранение
        $user = auth()->user();
        $user->nickname = $request->nickname;
        $user->save();

        return redirect()->route('map');
    }
}