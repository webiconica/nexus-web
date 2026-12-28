<?php

namespace App\Http\Middleware;

use App\Services\ModuleManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleEnabled
{
    public function handle(Request $request, Closure $next, string $moduleKey): Response
    {
        if (ModuleManager::isEnabled($moduleKey)) {
            return $next($request);
        }

        // Rutas públicas (ej. /blog o /catalogo): responder 404 si el módulo está oculto
        if (!$request->is('admin', 'admin/*')) {
            abort(404);
        }

        $name = config("modules.{$moduleKey}.name", 'este módulo');

        if ($request->expectsJson()) {
            return response()->json([
                'error' => "El módulo «{$name}» está desactivado en este sitio.",
            ], 403);
        }

        return redirect()
            ->route('admin.modules.index')
            ->with('error', "El módulo «{$name}» está desactivado. Actívalo aquí si deseas utilizarlo.");
    }
}