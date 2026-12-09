<?php

namespace App\Http\Controllers\Auth;

use App\Concerns\ProfileValidationRules;
use App\Enums\Gender;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Google sign-ups fill in WA, gender, birth date and username (USER_FLOWS 1). */
class CompleteProfileController extends Controller
{
    use ProfileValidationRules;

    public function edit(Request $request): Response|RedirectResponse
    {
        if ($request->user()->profileIsComplete()) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('auth/CompleteProfile', [
            'user' => $request->user()->only('name', 'username', 'phone_wa', 'email'),
            'genders' => Gender::options(),
            'canSetPassword' => $request->user()->password === null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => $this->nameRules(),
            ...$this->personalRules($user->id),
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], $this->profileMessages());

        $user->fill([
            'name' => $data['name'],
            'username' => strtolower($data['username']),
            'phone_wa' => $data['phone_wa'],
            'gender' => $data['gender'],
            'birth_date' => $data['birth_date'],
        ]);
        // FR-AUTH-03: a Google account may set a password.
        if (! empty($data['password']) && $user->password === null) {
            $user->password = $data['password'];
        }
        $user->save();

        $this->toast('Profil lengkap. Selamat belajar!');

        return redirect()->intended(route('dashboard'));
    }
}
