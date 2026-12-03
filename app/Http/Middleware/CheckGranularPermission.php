<?php

namespace App\Http\Middleware;

use App\Support\PermissionCatalog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckGranularPermission
{
    public function handle(Request $request, Closure $next, string $permissions): Response
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        $required = array_values(array_filter(array_map('trim', explode('|', $permissions))));
        if (! PermissionCatalog::userHasAnyPermission($user, $required)) {
            abort(403, 'Anda tidak memiliki izin akses untuk modul atau tindakan ini.');
        }

        return $next($request);
    }
}
