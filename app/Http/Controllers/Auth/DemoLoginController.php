<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DemoLoginController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless(config('orderbhai.demo_mode'), 404);

        $demoOwner = User::query()
            ->where('email', 'owner@orderbhai.test')
            ->firstOrFail();

        Auth::login($demoOwner);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
