<?php

namespace App\Http\Middleware;

use App\Support\BackendRoleAssignments;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAlumno
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->hasRole(BackendRoleAssignments::ROLE_ALUMNO) || $user->alumno === null) {
            return response()->json([
                'message' => 'Acceso restringido al portal de alumnos.',
            ], 403);
        }

        return $next($request);
    }
}
