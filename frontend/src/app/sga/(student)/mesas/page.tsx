import { apiJson } from '@/lib/api';
import { normalizeStudentProfile } from '@/features/student-data/profile';
import { CalendarDays, ClipboardCheck, GraduationCap, LockKeyhole } from 'lucide-react';
import { redirect } from 'next/navigation';
import { CarreraFilter } from '../materias/components/CarreraFilter';
import { MesasAlumnoClient } from './components/MesasAlumnoClient';
import type { InscripcionMesa, MesaExamen } from './types';
import { normalizeInscripcionesMesa, normalizeMesas } from './normalizers';

interface MesasPageProps {
    searchParams: Promise<Record<string, string | string[] | undefined>>;
}

export default async function MesasAlumnoPage({ searchParams }: MesasPageProps) {
    const params = (await searchParams) ?? {};
    const perfilRaw = await apiJson('/alumno/perfil', { cache: 'no-store' });
    const perfil = normalizeStudentProfile(perfilRaw);
    const estadoAlumno = (perfil.estado ?? perfil.alumno?.estado ?? '').toString().trim().toLowerCase();

    if (estadoAlumno === 'egresado') {
        redirect('/sga/dashboard');
    }

    const carreras = perfil.carreras ?? [];
    const queryCarreraId = Array.isArray(params.carrera_id) ? params.carrera_id[0] : params.carrera_id;
    const selectedCarrera =
        carreras.find((carrera) => String(carrera.id) === String(queryCarreraId ?? ''))
        ?? carreras[0]
        ?? null;
    const queryCarrera = selectedCarrera ? `?carrera_id=${selectedCarrera.id}` : '';

    const [mesasRaw, inscripcionesRaw] = await Promise.all([
        apiJson<{
            habilitado?: boolean;
            motivo_bloqueo?: string | null;
            convocatoria?: { nombre?: string } | null;
            carrera?: { id: number; nombre: string } | null;
        }>(`/alumno/mesas-disponibles${queryCarrera}`, { cache: 'no-store' }),
        apiJson('/alumno/mesas/inscripciones', { cache: 'no-store' }),
    ]);

    const habilitado = Boolean(mesasRaw?.habilitado);
    const motivoBloqueo = mesasRaw?.motivo_bloqueo ?? null;
    const mesasDisponibles: MesaExamen[] = normalizeMesas(mesasRaw);
    const misInscripciones: InscripcionMesa[] = normalizeInscripcionesMesa(inscripcionesRaw);
    const cicloLectivo = new Date().getFullYear();
    const carreraActivaId = Number(mesasRaw?.carrera?.id ?? selectedCarrera?.id ?? 0);

    return (
        <div className="mx-auto max-w-7xl space-y-6 pb-12 pt-2">
            <header className="space-y-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <div className="flex flex-wrap items-center gap-3">
                            <h1 className="text-2xl font-semibold leading-8 tracking-tight text-foreground">
                                Mesas de examen
                            </h1>
                            <span
                                className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium ${
                                    habilitado
                                        ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300'
                                        : 'bg-amber-500/15 text-amber-700 dark:text-amber-300'
                                }`}
                            >
                                <span
                                    className={`size-1.5 rounded-full ${habilitado ? 'bg-emerald-500' : 'bg-amber-500'}`}
                                    aria-hidden="true"
                                />
                                {habilitado ? 'Inscripciones habilitadas' : 'Convocatoria cerrada'}
                            </span>
                        </div>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {mesasRaw?.convocatoria?.nombre
                                ? `${mesasRaw.convocatoria.nombre} · Consultá los llamados habilitados y administrá tus inscripciones.`
                                : 'Consultá los llamados habilitados y administrá tus inscripciones a exámenes finales.'}
                        </p>
                    </div>
                    <CarreraFilter carreras={carreras} selectedCarreraId={selectedCarrera?.id ?? null} className="sm:w-80" />
                </div>

                {!habilitado && motivoBloqueo ? (
                    <div className="flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-200">
                        <LockKeyhole className="size-5 shrink-0" aria-hidden="true" />
                        <span>{motivoBloqueo}</span>
                    </div>
                ) : null}

                <dl className="grid grid-cols-1 divide-y divide-border rounded-2xl border border-border bg-surface-subtle/60 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                    <div className="flex items-center gap-3 px-4 py-3.5">
                        <span className="flex size-8 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <CalendarDays className="size-4" aria-hidden="true" />
                        </span>
                        <div>
                            <dt className="text-xs font-medium text-muted-foreground">Mesas disponibles</dt>
                            <dd className="mt-0.5 text-[15px] font-semibold tabular-nums text-foreground">{mesasDisponibles.length}</dd>
                        </div>
                    </div>
                    <div className="flex items-center gap-3 px-4 py-3.5">
                        <span className="flex size-8 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <ClipboardCheck className="size-4" aria-hidden="true" />
                        </span>
                        <div>
                            <dt className="text-xs font-medium text-muted-foreground">Mis inscripciones</dt>
                            <dd className="mt-0.5 text-[15px] font-semibold tabular-nums text-foreground">{misInscripciones.length}</dd>
                        </div>
                    </div>
                    <div className="flex items-center gap-3 px-4 py-3.5">
                        <span className="flex size-8 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <GraduationCap className="size-4" aria-hidden="true" />
                        </span>
                        <div>
                            <dt className="text-xs font-medium text-muted-foreground">Ciclo lectivo</dt>
                            <dd className="mt-0.5 text-[15px] font-semibold tabular-nums text-foreground">{cicloLectivo}</dd>
                        </div>
                    </div>
                </dl>
            </header>

            <MesasAlumnoClient
                mesasDisponibles={mesasDisponibles}
                misInscripciones={misInscripciones}
                carreraId={carreraActivaId}
            />
        </div>
    );
}
