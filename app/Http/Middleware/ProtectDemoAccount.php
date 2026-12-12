<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Konto demo jest współdzielone przez wszystkich odwiedzających, więc nie można
 * zmienić jego danych, hasła ani 2FA.
 */
class ProtectDemoAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(
            config('demo.enabled')
                && ! $request->isMethodSafe()
                && $request->is('settings/*', 'user/*', 'forgot-password', 'reset-password'),
            403,
            'W wersji demo nie można zmieniać konta.',
        );

        return $next($request);
    }
}
