<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        // The e-mail is the identity given by the school: only the school changes it.
        $request->user()->update($request->validate([
            'name' => 'required|string|max:255',
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ().-]{8,}$/'],
        ]));

        return back()->with('success', 'Profil enregistré.');
    }
}
