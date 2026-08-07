<?php

namespace App\Http\Controllers;

use App\Models\Invite;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InviteRegistrationController extends Controller
{
    public function create(string $token): View
    {
        $invite = $this->usableInviteOrAbort($token);

        return view('auth.einladung', [
            'token' => $token,
            'email' => $invite->email,
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request, string $token): RedirectResponse
    {
        $invite = $this->usableInviteOrAbort($token);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($request, $invite) {
            $user = User::create([
                'name' => $request->name,
                'email' => $invite->email,
                'password' => $request->password,
                'invited_by' => $invite->invited_by,
            ]);

            $invite->update(['accepted_at' => now()]);

            return $user;
        });

        Auth::login($user);

        return redirect(route('start', absolute: false));
    }

    private function usableInviteOrAbort(string $token): Invite
    {
        $invite = Invite::findByToken($token);

        abort_if($invite === null || ! $invite->isUsable(), 404);

        return $invite;
    }
}
