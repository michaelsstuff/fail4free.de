<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(): View
    {
        return view('admin.mitglieder.index', [
            'members' => User::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $member): RedirectResponse
    {
        if ($member->is($request->user())) {
            return back()->with('error', 'Du kannst dich nicht selbst bearbeiten.');
        }

        $member->forceFill([
            'is_admin' => $request->boolean('is_admin'),
            'is_active' => $request->boolean('is_active'),
        ])->save();

        return back()->with('status', 'Mitglied aktualisiert.');
    }
}
