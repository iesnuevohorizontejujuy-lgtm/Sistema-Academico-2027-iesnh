<?php

namespace App\Models;

use App\Enums\EstadoDocumentoAlumno;
use App\Enums\TipoDocumentoAlumno;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class AlumnoDocumento extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $table = 'alumno_documentos';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'alumno_id',
        'tipo_documento',
        'estado',
        'presentado_fisico',
        'observaciones',
        'verificado_por_id',
        'verificado_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo_documento' => TipoDocumentoAlumno::class,
            'estado' => EstadoDocumentoAlumno::class,
            'presentado_fisico' => 'boolean',
            'verificado_at' => 'datetime',
        ];
    }

    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class);
    }

    public function verificadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verificado_por_id');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('archivo_documento')
            ->singleFile()
            ->useDisk('local');
    }
}
