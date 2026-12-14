<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\SignatureUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Each person uploads the image of their own signature; the PDF prints it once they send or authorize.
 */
class SignatureController extends Controller
{
    /**
     * Show the signature of whoever is signed in, to see how it looks.
     */
    public function show(Request $request): StreamedResponse
    {
        $disk = Storage::disk(User::SignatureDisk);
        $path = $request->user()->signature_path;

        abort_if($path === null || ! $disk->exists($path), 404);

        return $disk->response($path);
    }

    /**
     * Save a new signature in place of the previous one.
     */
    public function update(SignatureUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $previousPath = $user->signature_path;

        $user->signature_path = $request->file('signature')->store('signatures', User::SignatureDisk) ?: null;
        $user->save();

        if ($previousPath !== null) {
            Storage::disk(User::SignatureDisk)->delete($previousPath);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Se guardó tu firma.']);

        return to_route('profile.edit');
    }

    /**
     * Remove the signature; from then on the PDF only says when they sent or authorized.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->signature_path !== null) {
            Storage::disk(User::SignatureDisk)->delete($user->signature_path);
            $user->signature_path = null;
            $user->save();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Se quitó tu firma.']);

        return to_route('profile.edit');
    }
}
