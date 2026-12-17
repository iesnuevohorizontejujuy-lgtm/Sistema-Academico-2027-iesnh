<?php

namespace App\Services\Perfil;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PerfilCooldownService
{
    public const DIAS_COOLDOWN = 21;

    /**
     * @return array{puede_editar_datos_personales: bool, proxima_edicion_datos_personales: ?string}
     */
    public function estado(?CarbonInterface $ultimaActualizacion): array
    {
        if ($ultimaActualizacion === null) {
            return [
                'puede_editar_datos_personales' => true,
                'proxima_edicion_datos_personales' => null,
            ];
        }

        $proximaEdicion = $ultimaActualizacion->copy()->addDays(self::DIAS_COOLDOWN);
        $puedeEditar = now()->greaterThanOrEqualTo($proximaEdicion);

        return [
            'puede_editar_datos_personales' => $puedeEditar,
            'proxima_edicion_datos_personales' => $puedeEditar ? null : $proximaEdicion->toDateString(),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  list<string>  $campos
     */
    public function tieneCambiosEnCampos(Model $model, array $input, array $campos): bool
    {
        foreach ($campos as $campo) {
            if (! array_key_exists($campo, $input)) {
                continue;
            }

            $actual = $model->getAttribute($campo);
            $nuevo = $input[$campo];

            if ($actual instanceof CarbonInterface) {
                $actualNormalizado = $actual->toDateString();
                $nuevoNormalizado = filled($nuevo) ? (string) $nuevo : null;

                if ($actualNormalizado !== $nuevoNormalizado) {
                    return true;
                }

                continue;
            }

            if (is_array($actual) || is_array($nuevo)) {
                if (($actual ?? []) != ($nuevo ?? [])) {
                    return true;
                }

                continue;
            }

            $actualStr = $actual === null ? '' : (string) $actual;
            $nuevoStr = $nuevo === null ? '' : (string) $nuevo;

            if ($actualStr !== $nuevoStr) {
                return true;
            }
        }

        return false;
    }

    public function assertPuedeEditar(?CarbonInterface $ultimaActualizacion): void
    {
        $estado = $this->estado($ultimaActualizacion);

        if (! $estado['puede_editar_datos_personales']) {
            throw ValidationException::withMessages([
                'datos_personales' => [
                    "Solo podés modificar tus datos personales cada 21 días. Próxima fecha habilitada: {$estado['proxima_edicion_datos_personales']}.",
                ],
            ]);
        }
    }

    public function actualizarFotoPerfil(User $user, UploadedFile $archivo): string
    {
        $anterior = $user->foto_perfil;
        $nuevoPath = $archivo->store('avatars', 'public');

        if (
            is_string($anterior)
            && $anterior !== ''
            && ! str_starts_with($anterior, 'http://')
            && ! str_starts_with($anterior, 'https://')
            && Storage::disk('public')->exists($anterior)
        ) {
            Storage::disk('public')->delete($anterior);
        }

        $user->update([
            'foto_perfil' => $nuevoPath,
        ]);

        return Storage::disk('public')->url($nuevoPath);
    }

    public function urlFotoPerfil(?User $user): ?string
    {
        $foto = $user?->foto_perfil;

        if (! is_string($foto) || trim($foto) === '') {
            return null;
        }

        if (str_starts_with($foto, 'http://') || str_starts_with($foto, 'https://')) {
            return $foto;
        }

        return Storage::disk('public')->url($foto);
    }
}
