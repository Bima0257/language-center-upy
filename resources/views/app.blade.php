<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @php
            $landingComponents = ['Welcome/index', 'Auth/Login/index', 'Auth/Register/index', 'Auth/ConfirmPassword/index', 'Auth/ForgotPassword/index', 'Auth/ResetPassword/index', 'Auth/VerifyEmail/index'];
            $authComponents = ['Auth/Login/index', 'Auth/Register/index', 'Auth/ConfirmPassword/index', 'Auth/ForgotPassword/index', 'Auth/ResetPassword/index', 'Auth/VerifyEmail/index'];
            $isLanding = in_array($page['component'], $landingComponents);
            $isAuth = in_array($page['component'], $authComponents);
            $usesTurnstile = in_array($page['component'], ['Auth/Login/index', 'Auth/Register/index'])
                && (bool) config('services.turnstile.site_key');
        @endphp
        @if($isLanding && !$isAuth)
        <script>
            if (sessionStorage.theme === 'dark') {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        </script>
        @elseif($isAuth)
        <script>
            document.documentElement.classList.remove('dark');
        </script>
        @else
        <script>
            if (localStorage.dashboardTheme === 'dark') {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        </script>
        @endif

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=urbanist:400,500,600,700,800&display=swap" rel="stylesheet" />
        <link href="https://fonts.bunny.net/css?family=lora:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet" />

        @if($usesTurnstile)
        <link rel="preconnect" href="https://challenges.cloudflare.com">
        <link rel="dns-prefetch" href="https://challenges.cloudflare.com">
        @endif

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @if($usesTurnstile)
        <script id="cf-turnstile-script" src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit" async defer></script>
        @endif
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
