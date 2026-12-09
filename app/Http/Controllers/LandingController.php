<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        $plans = Plan::query()
            ->where('is_active', true)
            ->orderBy('price_bdt')
            ->get();

        return view('landing.index', [
            'plans' => $plans,
        ]);
    }
}
