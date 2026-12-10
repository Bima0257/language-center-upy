<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PreventAuthenticatedResponseCaching
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $tipeKonten = (string) $response->headers->get('Content-Type');
        $adalahHalaman = $tipeKonten === ''
            || str_contains($tipeKonten, 'text/html')
            || str_contains($tipeKonten, 'application/json');

        if ($adalahHalaman && Auth::guard('web')->check()) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        return $response;
    }
}
