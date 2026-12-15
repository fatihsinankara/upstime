<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        $values = [];

        foreach (array_keys(Setting::defaults()) as $key) {
            $values[$key] = Setting::get($key);
        }

        return view('admin.settings.edit', ['values' => $values]);
    }

    public function update(SettingRequest $request): RedirectResponse
    {
        Setting::set($request->validated());

        return redirect()->route('admin.settings.edit')->with('success', __('admin.settings.saved'));
    }
}
