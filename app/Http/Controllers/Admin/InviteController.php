<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\InviteMail;
use App\Models\Invite;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InviteController extends Controller
{
    public function index(): View
    {
        $invites = Invite::with('invitedBy')->latest()->get();

        return view('admin.einladungen.index', [
            'invites' => $invites,
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
        ]);

        $this->sendInvite($data['email'], $request->user());

        return back()->with('status', 'Einladung an '.$data['email'].' verschickt.');
    }

    public function resend(Invite $invite): RedirectResponse
    {
        abort_if($invite->isAccepted(), 400);

        $email = $invite->email;
        $invite->delete();

        $this->sendInvite($email, request()->user());

        return back()->with('status', 'Einladung an '.$email.' erneut verschickt.');
    }

    public function destroy(Invite $invite): RedirectResponse
    {
        abort_if($invite->isAccepted(), 400);

        $invite->delete();

        return back()->with('status', 'Einladung widerrufen.');
    }

    private function sendInvite(string $email, User $invitedBy): void
    {
        [$invite, $plainToken] = Invite::issue($email, $invitedBy);

        Mail::to($email)->send(new InviteMail($invite, $plainToken));
    }
}
