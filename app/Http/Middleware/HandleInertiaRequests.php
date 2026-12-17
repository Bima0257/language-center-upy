<?php

namespace App\Http\Middleware;

use App\Modules\Identity\Contracts\IdentityContract;
use App\Support\BatasUnggahan;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        if (file_exists($hotFile = public_path('hot'))) {
            $hash = hash_file('xxh128', $hotFile);

            return $hash !== false ? $hash : parent::version($request);
        }

        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $identity = app(IdentityContract::class);
        $permissions = $user ? $identity->effectivePermissionNames($user) : [];
        $portal = $user ? $identity->portalPengguna($user, $permissions) : null;

        return [
            ...parent::share($request),
            'app' => [
                'name' => config('app.name'),
                'version' => config('version.app_version'),
            ],
            'image' => [
                'uploadMaxMb' => BatasUnggahan::maksMb('image'),
                'outputMaxMb' => (int) ceil(config('image.max_kb', 2048) / 1024),
                'maxDimension' => BatasUnggahan::maksDimensi(),
            ],
            'audio' => [
                'uploadMaxMb' => BatasUnggahan::maksMb('audio'),
                'compress' => (bool) config('audio.compress', false),
                'keepSmallMp3Mb' => (int) ceil(config('audio.keep_small_mp3_kb', 8192) / 1024),
            ],
            'auth' => [
                'user' => $user,
                'roles' => $user ? $user->getRoleNames()->values()->all() : [],
                'permissions' => $permissions,
                'portal' => $portal,
            ],
            'flash' => [
                'error' => session('error') ?: (function () use ($request) {
                    $errors = $request->session()->get('errors');
                    if (! $errors) {
                        return null;
                    }
                    $bag = $errors->getBag('default');

                    return $bag->isNotEmpty() ? $bag->first() : null;
                })(),
                'success' => session('success'),
                'simulasi' => session('simulasi'),
            ],
        ];
    }
}
