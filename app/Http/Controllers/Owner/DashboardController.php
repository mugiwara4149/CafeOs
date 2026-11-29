<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;

class DashboardController extends Controller
{
    public function index()
    {
        $cafes = auth()->user()->cafes()->with('rooms.elements')->latest()->get();

        return view('owner.dashboard', compact('cafes'));
    }
}