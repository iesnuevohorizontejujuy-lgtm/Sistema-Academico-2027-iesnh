import { apiJson } from '@/lib/api';
import { CareerBanner } from '@/features/sga-shell/components/career-banner';
import { normalizeStudentProfile } from '@/features/student-data/profile';
import { LockKeyhole } from 'lucide-react';
import { redirect } from 'next/navigation';
import { Badge } from '@/components/ui/badge';
import type { SituacionAcademicaResponse } from '../situacion-academica/types';
import { MesasAlumnoClient } from './components/MesasAlumnoClient';
import type {
  ConvocatoriaMesaInfo,
  FichaPermisoResumen,
  InscripcionMesa,
  MesaExamen,
} from './types';
import { normalizeInscripcionesMesa, normalizeMesas } from './normalizers';

interface MesasPageProps {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}

export default async function MesasAlumnoPage({ searchParams }: MesasPageProps) {
  const params = (await searchParams) ?? {};
  const perfilRaw = await apiJson('/alumno/perfil', { cache: 'no-store' });
  const perfil = normalizeStudentProfile(perfilRaw);
  const estadoAlumno = (perfil.estado ?? perfil.alumno?.estado ?? '')
    .toString()
    .trim()
    .toLowerCase();

  if (estadoAlumno === 'egresado') {
    redirect('/sga/dashboard');
  }

  const carreras = perfil.carreras ?? [];
  const queryCarreraId = Array.isArray(params.carrera_id)
    ? params.carrera_id[0]
    : params.carrera_id;
  const selectedCarrera =
    carreras.find((carrera) => String(carrera.id) === String(queryCarreraId ?? '')) ??
    carreras[0] ??
    null;
  const queryCarrera = selectedCarrera ? `?carrera_id=${selectedCarrera.id}` : '';

  const [mesasRaw, inscripcionesRaw, situacionRaw] = await Promise.all([
    apiJson<{
      habilitado?: boolean;
      motivo_bloqueo?: string | null;
      convocatoria?: ConvocatoriaMesaInfo | null;
      carrera?: { id: number; nombre: string } | null;
    }>(`/alumno/mesas-disponibles${queryCarrera}`, { cache: 'no-store' }),
    apiJson<{ inscripciones?: unknown; fichas?: FichaPermisoResumen[] }>(
      '/alumno/mesas/inscripciones',
      { cache: 'no-store' },
    ),
    apiJson<SituacionAcademicaResponse>(`/alumno/situacion-academica${queryCarrera}`, {
      cache: 'no-store',
    }).catch(() => null),
  ]);

  const habilitado = Boolean(mesasRaw?.habilitado);
  const motivoBloqueo = mesasRaw?.motivo_bloqueo ?? null;
  const convocatoria = mesasRaw?.convocatoria ?? null;
  const mesasDisponibles: MesaExamen[] = normalizeMesas(mesasRaw);
  const misInscripciones: InscripcionMesa[] = normalizeInscripcionesMesa(inscripcionesRaw);
  const fichas: FichaPermisoResumen[] = Array.isArray(inscripcionesRaw?.fichas)
    ? inscripcionesRaw.fichas
    : [];
  const cicloLectivo = new Date().getFullYear();
  const carreraActivaId = Number(mesasRaw?.carrera?.id ?? selectedCarrera?.id ?? 0);
  const convocatoriaLabel = convocatoria?.nombre?.trim() || `Ciclo Lectivo ${cicloLectivo}`;

  return (
    <div className="space-y-5 pb-8">
      <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <div className="lg:col-span-7">
          <CareerBanner
            carreras={carreras}
            activeCarreraId={selectedCarrera?.id ?? null}
            fallbackTitle="Mesas de examen"
            academicYear={cicloLectivo}
            aprobadas={situacionRaw?.resumen?.aprobadas ?? 0}
            totalMaterias={situacionRaw?.resumen?.total_materias ?? 0}
          />
        </div>

        <div className="flex flex-wrap items-center justify-between gap-3 lg:col-span-5 lg:pt-4">
          <div>
            <h1 className="font-display text-xl text-primary sm:text-2xl">Mesas de examen</h1>
            <p className="text-xs text-muted-foreground">{convocatoriaLabel}</p>
          </div>
          <Badge variant={habilitado ? 'success' : 'warning'} className="text-[11px]">
            {habilitado ? 'HABILITADA' : 'CERRADA'}
          </Badge>
        </div>
      </div>

      {!habilitado && motivoBloqueo ? (
        <div className="flex items-start gap-3 rounded-[20px] border border-border border-l-4 border-l-warning bg-card p-4 text-sm shadow-2xs">
          <LockKeyhole className="mt-0.5 size-4 shrink-0 text-warning" aria-hidden="true" />
          <span className="text-foreground">{motivoBloqueo}</span>
        </div>
      ) : null}

      <MesasAlumnoClient
        mesasDisponibles={mesasDisponibles}
        misInscripciones={misInscripciones}
        fichas={fichas}
        convocatoria={convocatoria}
        carreraId={carreraActivaId}
      />
    </div>
  );
}
