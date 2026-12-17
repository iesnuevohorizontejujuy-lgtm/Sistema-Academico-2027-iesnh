<?php

namespace App\Contracts\Actas;

use App\Models\MesaExamen;
use Illuminate\Support\Collection;

interface ActaVolanteInscriptosProvider
{
    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function resolveForMesa(MesaExamen $mesa, ?string $condicion = null): Collection;
}
