<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Profil pribadi: nama, kontak, dan kata sandi milik user yang sedang login. */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            'student' => $user->student,
            'lecturer' => $user->lecturer,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], ['password.confirmed' => 'Konfirmasi kata sandi tidak sama.']);

        DB::transaction(function () use ($user, $data) {
            $userData = ['name' => $data['name'], 'email' => $data['email']];

            if (! empty($data['password'])) {
                $userData['password'] = $data['password'];
            }

            $user->update($userData);

            if ($user->student) {
                $user->student->update(['phone' => $data['phone'] ?? null, 'address' => $data['address'] ?? null]);
            }

            if ($user->lecturer) {
                $user->lecturer->update(['phone' => $data['phone'] ?? null]);
            }
        });

        return redirect()->route('profile.edit')->with('success', 'Profil berhasil diperbarui.');
    }
}
