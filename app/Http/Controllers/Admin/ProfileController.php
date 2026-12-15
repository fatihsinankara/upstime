<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.profile.edit', ['user' => $request->user()]);
    }

    public function update(ProfileRequest $request): RedirectResponse
    {
        $data = $request->safe()->only(['name', 'email']);

        if (filled($request->validated('password'))) {
            $data['password'] = $request->validated('password');
        }

        $request->user()->update($data);

        return redirect()->route('admin.profile.edit')->with('success', __('admin.profile.updated'));
    }
}
