<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VerifikasiKodeEmailController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'digits:6'],
        ]);

        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        if (! $user->verifikasiKodeEmail($data['kode'])) {
            throw ValidationException::withMessages([
                'kode' => 'Kode verifikasi salah atau sudah kedaluwarsa. Kirim ulang kode lalu coba lagi.',
            ]);
        }

        event(new Verified($user));

        return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
    }
}
