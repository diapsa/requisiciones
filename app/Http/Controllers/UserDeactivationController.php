<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class UserDeactivationController extends Controller
{
    /**
     * Take away a user's access and keep their history. Nobody can deactivate their own account.
     */
    public function store(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No puedes desactivar tu propia cuenta.']);

            return to_route('users.index');
        }

        $user->forceFill([
            'deactivated_at' => now(),
            'remember_token' => Str::random(60),
        ])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Usuario desactivado.']);

        return to_route('users.index');
    }

    /**
     * Give the access back to a deactivated user.
     */
    public function destroy(User $user): RedirectResponse
    {
        $user->forceFill(['deactivated_at' => null])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Usuario activado.']);

        return to_route('users.index');
    }
}
