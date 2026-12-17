<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Localidad;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocalidadController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $localidades = Localidad::query()
            ->when($search !== '', function ($query) use ($search): void {
                $escaped = addcslashes($search, '%_\\');
                $query->where('nombre', 'like', "%{$escaped}%");
            })
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'departamento', 'provincia', 'codigo_postal']);

        return response()->json([
            'data' => $localidades,
        ]);
    }
}
