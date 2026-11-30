<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MfaController extends Controller
{
    public function edit(Request $request): Response
    {
        if (! config('fortify.mfa_enabled')) {
            return Inertia::render('settings/mfa', ['authenticationRequired' => false, 'enabled' => false, 'qr' => null, 'recoveryCodes' => []]);
        }
        $user = $request->user();

        return Inertia::render('settings/mfa', [
            'authenticationRequired' => true,
            'enabled' => $user->two_factor_confirmed_at !== null,
            'qr' => $user->two_factor_secret ? $user->twoFactorQrCodeSvg() : null,
            'recoveryCodes' => $user->two_factor_confirmed_at ? $user->recoveryCodes() : [],
        ]);
    }
}
