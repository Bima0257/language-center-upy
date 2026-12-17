<?php

use App\Exceptions\PesanPenggunaException;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\EnforceRoutePermission;
use App\Http\Middleware\EnsureDesktopDevice;
use App\Http\Middleware\EnsureExamReady;
use App\Http\Middleware\EnsureExamSessionActive;
use App\Http\Middleware\EnsureGooglePasswordSet;
use App\Http\Middleware\EnsureSessionIsCurrent;
use App\Http\Middleware\EnsureUserActive;
use App\Http\Middleware\EnsureVerified;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\PreventAuthenticatedResponseCaching;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands()
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->authenticateSessions();

        $middleware->web(append: [
            EnsureUserActive::class,
            EnsureSessionIsCurrent::class,
            HandleInertiaRequests::class,
            PreventAuthenticatedResponseCaching::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->redirectUsersTo(fn () => route('dasbor'));

        $middleware->alias([
            'role' => CheckRole::class,
            'route.permission' => EnforceRoutePermission::class,
            'verified.user' => EnsureVerified::class,
            'google.password' => EnsureGooglePasswordSet::class,
            'exam.session.active' => EnsureExamSessionActive::class,
            'exam.desktop' => EnsureDesktopDevice::class,
            'exam.ready' => EnsureExamReady::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->cookie('_logged') && $request->isMethod('GET')) {
                return redirect()->route('login')
                    ->with('error', 'Sesi Anda telah berakhir. Silakan login kembali.')
                    ->withCookie(cookie()->forget('_logged'));
            }

            return redirect()->guest($e->redirectTo($request) ?? route('login'));
        });

        $exceptions->render(function (PesanPenggunaException $e, Request $request) {
            if ($request->expectsJson()) {
                $payload = ['message' => $e->pesanPengguna];

                if ($e->field !== null) {
                    $payload['errors'] = [$e->field => [$e->pesanPengguna]];
                }

                return response()->json($payload, 422);
            }

            $redirect = back()->withInput();

            if ($e->field !== null) {
                return $redirect->withErrors([$e->field => $e->pesanPengguna]);
            }

            return $redirect->with('error', $e->pesanPengguna);
        });

        $exceptions->render(function (QueryException $e, Request $request) {
            report($e);

            $pesan = 'Terjadi kesalahan pada sistem. Silakan coba lagi.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $pesan], 500);
            }

            return back()->with('error', $pesan);
        });

        $exceptions->render(function (InvalidSignatureException $e, Request $request) {
            if (! $request->routeIs('verification.verify')) {
                return null;
            }

            if ($request->user()?->hasVerifiedEmail()) {
                return redirect()->intended(route('dasbor', absolute: false));
            }

            return redirect()
                ->route('verification.notice')
                ->with('error', 'Tautan verifikasi tidak valid atau sudah kedaluwarsa. Silakan kirim ulang email verifikasi.');
        });
    })->create();
