<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Temporary product boundary while NPShop is being rebuilt around saves.
 * Routes outside this allowlist stay unavailable even if legacy route
 * definitions remain in the application.
 */
class SavesOnlyScope
{
    private const ALLOWED_PATHS = [
        '',
        'login',
        'register',
        'forgot-password',
        'reset-password',
        'reset-password/*',
        'two-factor-challenge',
        'verify-email',
        'verify-email/*',
        'email/verification-notification',
        'confirm-password',
        'logout',
        'auth/onedrive/disconnect',
        'auth/google/redirect',
        'auth/google/callback',
        'login/*',
        'save',
        'save/*',
        'save-upload',
        'save-upload/smart',
        'save-web/download',
        'dashboard',
        'settings',
        'settings/save-storage',
        'devices',
        'devices/*',
        'conta',
        'conta/*',
        'device',
        'device/qrauth',
        'storage/google/connect',
        'storage/google/callback',
        'storage/google/disconnect',
        'storage/onedrive/connect',
        'storage/onedrive/callback',
        'api/auth/login',
        'api/auth/device/*',
        'api/hb/device/auth',
        'api/hb/saves',
        'api/hb/saves/*',
        'api/hb/retro/saves',
        'api/hb/retro/saves/*',
        'api/consoles/auth',
    ];

    public function handle(Request $request, Closure $next)
    {
        $path = trim($request->path(), '/');

        foreach (self::ALLOWED_PATHS as $allowedPath) {
            if (Str::is($allowedPath, $path)) {
                return $next($request);
            }
        }

        abort(404);
    }
}
