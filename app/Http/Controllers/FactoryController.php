<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class FactoryController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $headquarters = $user->headquarters;

        if (!$headquarters) {
            return view('factory', ['headquarters' => null, 'prices' => []]);
        }

        $prices = [
            'brick' => ['gold' => 1, 'secondary' => 3, 'secondary_name' => 'глины', 'product' => 'кирпич'],
            'steel' => ['gold' => 3, 'secondary' => 10, 'secondary_name' => 'жел. руды', 'product' => 'железо'],
        ];

        return view('factory', compact('headquarters', 'prices'));
    }
}