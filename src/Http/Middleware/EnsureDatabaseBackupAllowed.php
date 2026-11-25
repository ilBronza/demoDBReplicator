<?php

namespace IlBronza\DemoDBReplicator\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDatabaseBackupAllowed
{
    public static function environmentAllowed(): bool
    {
        return app()->environment('production') && config('app.env') === 'production';
    }

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(static::environmentAllowed(), 404);

        $user = $request->user();
        abort_unless($user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole([
            'superadmin',
        ]), 403);

        return $next($request);
    }
}
