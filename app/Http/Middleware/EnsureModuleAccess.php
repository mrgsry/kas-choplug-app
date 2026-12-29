<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleAccess
{
    /**
     * Tolak akses modul yang tidak diizinkan level pengguna.
     * GET/HEAD/OPTIONS butuh minimal "read", metode lain butuh "write".
     * Modul tak dikenal ditolak (fail-closed).
     */
    public function handle(Request $request, Closure $next, string $module): Response
    {
        abort_unless(array_key_exists($module, config('modules', [])), 403, 'Modul tidak dikenali.');

        $user = $request->user();
        abort_unless($user, 403);

        $needsWrite = ! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true);
        $allowed = $needsWrite ? $user->canWrite($module) : $user->canRead($module);

        if (! $allowed) {
            $label = config("modules.$module.label", $module);
            $action = $needsWrite ? 'mengubah data pada modul' : 'membuka modul';

            abort(403, "Anda tidak memiliki izin untuk {$action} {$label}.");
        }

        return $next($request);
    }
}
