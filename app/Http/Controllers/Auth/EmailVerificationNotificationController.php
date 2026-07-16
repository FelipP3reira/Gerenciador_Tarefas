<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Autenticado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        $usuario = Autenticado::de($request);

        if ($usuario->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $usuario->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }
}
