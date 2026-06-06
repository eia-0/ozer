<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class StorageController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $headquarters = $user->headquarters;

        // Если штаб есть – вычислим актуальные ресурсы
        $resources = $headquarters ? $headquarters->computeCurrentResources() : [];

        return view('storage', compact('headquarters', 'resources'));
    }
}