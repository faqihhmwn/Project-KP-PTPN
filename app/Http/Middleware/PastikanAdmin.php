<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hanya admin yang boleh lewat: tamu diarahkan ke login, akun unit ditolak (403).
 *
 * Interface AuthenticatesRequests membuat Laravel menjalankannya sebelum route model
 * binding, sehingga keberadaan sebuah ID tidak bisa ditebak dari jawaban 404.
 */
class PastikanAdmin implements AuthenticatesRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('admin')->check()) {
            Auth::shouldUse('admin');

            return $next($request);
        }

        abort_if(Auth::guard('web')->check(), 403, 'Halaman ini khusus untuk admin.');

        throw new AuthenticationException(redirectTo: route('login'));
    }
}
