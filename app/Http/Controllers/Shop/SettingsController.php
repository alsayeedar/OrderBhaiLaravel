<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\UpdateSettingsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(Request $request): View
    {
        return view('settings.edit', [
            'tenant' => $request->user()->tenant,
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $tenant = $request->user()->tenant;
        $tenant->update($request->validated());

        return redirect()
            ->route('settings.edit')
            ->with('toast', __('Shop settings updated.'));
    }
}
