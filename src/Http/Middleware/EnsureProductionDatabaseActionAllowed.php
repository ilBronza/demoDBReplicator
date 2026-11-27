<?php

namespace IlBronza\DemoDBReplicator\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProductionDatabaseActionAllowed
{
    public static function environmentAllowed(): bool
    {
        return app()->environment('production') && config('app.env') === 'production';
    }

    public function handle(Request $request, Closure $next, ?string $operation = null): Response
    {
        abort_unless(static::environmentAllowed(), 404);
        if ($operation === 'replication') {
            abort_unless(config('dbreplicator.productionReplication') === true, 404);
        }

        $user = $request->user();
        abort_unless($user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole([
            'superadmin',
        ]), 403);

        return $next($request);
    }
}
