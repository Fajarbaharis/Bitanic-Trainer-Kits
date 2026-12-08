<?php

namespace App\Http\Controllers\Auth;

use App\Actions\User\UpdateOwnPasswordAction;
use App\Actions\User\UpdateOwnProfileAction;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $user->load([
            'school',
            'profile.classroom',
            'profile.studentGroup',
            'homeroomClassrooms',
        ]);

        return view('pages.profile.edit', [
            'user' => $user,
            'profile' => $user->profile,
        ]);
    }

    public function update(Request $request, UpdateOwnProfileAction $action): RedirectResponse
    {
        $user = $request->user();
        $emailChanged = strtolower(trim((string) $request->input('email', ''))) !== strtolower((string) $user->email);

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'gender' => ['nullable', 'string', Rule::in(['L', 'P'])],
        ];

        if ($emailChanged) {
            $rules['current_password'] = ['required', 'current_password'];
        }

        $validated = $request->validate($rules, [
            'current_password.required' => 'Kata sandi saat ini wajib diisi untuk mengubah alamat email login.',
            'current_password.current_password' => 'Kata sandi saat ini tidak cocok.',
        ]);

        $action->execute($user, $validated);

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Profil dan informasi kontak Anda berhasil diperbarui.');
    }

    public function updatePassword(Request $request, UpdateOwnPasswordAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()],
        ]);

        $action->execute($request->user(), $validated['password']);

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Kata sandi Anda berhasil diperbarui.');
    }
}
