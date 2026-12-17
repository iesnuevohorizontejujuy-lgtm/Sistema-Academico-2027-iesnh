<?php

namespace App\Models;

use App\Enums\EstadoDocumentoAlumno;
use App\Enums\TipoDocumentoAlumno;
use App\Observers\AlumnoObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

#[ObservedBy(AlumnoObserver::class)]
class Alumno extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $table = 'alumnos';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'odij_id',
        'dni',
        'cuil',
        'apellido',
        'nombre',
        'email',
        'telefono',
        'telefono_alternativo',
        'fecha_nacimiento',
        'sexo',
        'estado_civil',
        'nacionalidad',
        'anio_egreso',
        'domicilio',
        'domicilio_detalle',
        'localidad_id',
        'estado',
        'datos_personales_actualizados_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'odij_id' => 'integer',
            'fecha_nacimiento' => 'date',
            'anio_egreso' => 'integer',
            'domicilio_detalle' => 'array',
            'datos_personales_actualizados_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function localidad(): BelongsTo
    {
        return $this->belongsTo(Localidad::class);
    }

    public function alumnoCarreras(): HasMany
    {
        return $this->hasMany(AlumnoCarrera::class);
    }

    public function carreras(): BelongsToMany
    {
        return $this->belongsToMany(Carrera::class, 'alumno_carrera')
            ->withPivot(['plan_estudio_id', 'cohorte', 'estado', 'origen_alta'])
            ->withTimestamps();
    }

    public function alumnoCursos(): HasMany
    {
        return $this->hasMany(AlumnoCurso::class);
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(AlumnoDocumento::class);
    }

    public function cursadas(): HasMany
    {
        return $this->hasMany(Cursada::class);
    }

    public function analiticos(): HasMany
    {
        return $this->hasMany(Analitico::class);
    }

    public function ordenesInscripcionMaterias(): HasMany
    {
        return $this->hasMany(OrdenInscripcionMateria::class);
    }

    public function fichasPermisoExamen(): HasMany
    {
        return $this->hasMany(FichaPermisoExamen::class);
    }

    public function inscripcionesMesa(): HasMany
    {
        return $this->hasMany(InscripcionMesa::class);
    }

    public function tramites(): HasMany
    {
        return $this->hasMany(TramiteAcademico::class);
    }

    public function cambiosCarrera(): HasMany
    {
        return $this->hasMany(AlumnoCarreraCambio::class);
    }

    public function legajoCompleto(): bool
    {
        $documentos = $this->relationLoaded('documentos')
            ? $this->documentos
            : $this->documentos()->get();

        $porTipo = $documentos->keyBy(
            fn (AlumnoDocumento $doc): string => $doc->tipo_documento instanceof TipoDocumentoAlumno
                ? $doc->tipo_documento->value
                : (string) $doc->tipo_documento
        );

        foreach (TipoDocumentoAlumno::cases() as $tipo) {
            /** @var AlumnoDocumento|null $documento */
            $documento = $porTipo->get($tipo->value);

            if ($documento === null || $documento->estado !== EstadoDocumentoAlumno::Verificado) {
                return false;
            }
        }

        return true;
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('legajo_documentos')
            ->useDisk('local');
    }
}
