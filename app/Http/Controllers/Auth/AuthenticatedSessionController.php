<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $user = $request->user();

        if ($user && ! $user->is_super_admin && (! $user->tenant || $user->tenant->isSuspended())) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => __('This shop is suspended. Contact support.')]);
        }

        $request->session()->regenerate();

        if ($user && $user->is_super_admin) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function demoLogin(Request $request): RedirectResponse
    {
        abort_unless(app()->environment(['local', 'testing']) || config('orderbhai.demo_mode'), 404);

        $demoEmails = [
            'admin@orderbhai.test',
            'owner@orderbhai.test',
            'manager@orderbhai.test',
            'staff@orderbhai.test',
            'packer@orderbhai.test',
            'sadia@orderbhai.test',
            'sadia-staff@orderbhai.test',
        ];

        $validated = $request->validate([
            'email' => ['required', 'email', Rule::in($demoEmails)],
        ]);

        $user = User::query()->where('email', $validated['email'])->first();

        if (! $user) {
            return redirect()->route('login')
                ->withErrors(['email' => __('Demo accounts are not seeded yet.')]);
        }

        if (! $user->is_super_admin && (! $user->tenant || $user->tenant->isSuspended())) {
            return redirect()->route('login')
                ->withErrors(['email' => __('This shop is suspended. Contact support.')]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        if ($user->is_super_admin) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
