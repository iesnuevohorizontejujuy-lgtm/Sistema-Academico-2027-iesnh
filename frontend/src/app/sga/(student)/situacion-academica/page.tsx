import { apiJson } from '@/lib/api';
import { normalizeStudentProfile } from '@/features/student-data/profile';
import { Award, BookOpenCheck, Clock3, Download } from 'lucide-react';
import { CarreraFilter } from '../materias/components/CarreraFilter';
import { EgresadoHistorialView } from './components/EgresadoHistorialView';
import { SituacionAcademicaTabs } from './components/SituacionAcademicaTabs';
import type { HistorialMateria, SituacionAcademicaResponse } from './types';

interface SituacionAcademicaProps {
    searchParams: Promise<Record<string, string | string[] | undefined>>;
}

function mapEstadoMateria(estadoAcademico: string, condicionFinal: string | null): { estado: string; condicion: string } {
    const norm = estadoAcademico.trim().toLowerCase();

    if (norm === 'cursando') {
        return { estado: 'Cursando', condicion: 'Cursando' };
    }
    if (norm === 'regular_vigente') {
        return { estado: 'Regularizado', condicion: 'Regularizado' };
    }
    if (norm === 'aprobada') {
        return { estado: 'Aprobado', condicion: condicionFinal || 'Aprobado' };
    }

    return { estado: 'Pendiente', condicion: condicionFinal || 'Pendiente' };
}

export default async function SituacionAcademica({ searchParams }: SituacionAcademicaProps) {
    const params = (await searchParams) ?? {};
    const perfilRaw = await apiJson('/alumno/perfil', { next: { tags: ['alumno-perfil'] } });
    const perfil = normalizeStudentProfile(perfilRaw);
    const carreras = perfil.carreras ?? [];
    const queryCarreraId = Array.isArray(params.carrera_id) ? params.carrera_id[0] : params.carrera_id;
    const selectedCarrera =
        carreras.find((c) => String(c.id) === String(queryCarreraId ?? ''))
        ?? carreras[0]
        ?? null;
    const queryCarrera = selectedCarrera ? `?carrera_id=${selectedCarrera.id}` : '';

    const situacion = await apiJson<SituacionAcademicaResponse>(
        `/alumno/situacion-academica${queryCarrera}`,
        { next: { tags: ['alumno-historial'] } },
    );

    const historial: HistorialMateria[] = (situacion?.modulos ?? []).flatMap((modulo) =>
        (modulo.materias ?? []).map((mat) => {
            const mapped = mapEstadoMateria(mat.estado_academico, mat.condicion_final);
            return {
                id: mat.materia_id,
                materia: mat.nombre,
                modulo: modulo.nombre,
                anio_cursada: mat.anio,
                estado: mapped.estado,
                condicion: mapped.condicion,
                nota_final: mat.nota_final !== null ? mat.nota_final : '-',
            };
        }),
    );

    const estadoAlumno = (perfil.estado ?? perfil.alumno?.estado ?? '').toString().trim().toLowerCase();
    const analiticoHref = selectedCarrera
        ? `/sga/situacion-academica/analitico?carrera_id=${selectedCarrera.id}`
        : '/sga/situacion-academica/analitico';

    if (estadoAlumno === 'egresado') {
        return <EgresadoHistorialView historial={historial} analiticoHref={analiticoHref} />;
    }

    const enCurso = historial.filter((materia) => materia.estado === 'Cursando');
    const finalizadas = historial.filter((materia) => materia.estado !== 'Cursando');
    const aprobadas = situacion?.resumen?.aprobadas ?? 0;
    const pendientesFinal = situacion?.resumen?.regulares_vigentes ?? 0;

    return (
        <div className="mx-auto max-w-7xl space-y-6 pb-12 pt-2">
            <header className="space-y-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div className="flex flex-wrap items-center gap-3">
                            <h1 className="text-2xl font-semibold leading-8 tracking-tight text-foreground">
                                Situación académica
                            </h1>
                            <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/12 px-2.5 py-0.5 text-xs font-medium text-emerald-700 dark:text-emerald-300">
                                <span className="size-1.5 rounded-full bg-emerald-500" aria-hidden="true" />
                                Estudiante activo
                            </span>
                        </div>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {situacion?.carrera?.nombre
                                ? `${situacion.carrera.nombre} · ${situacion.carrera.plan_nombre} (Avance: ${situacion.resumen?.porcentaje_avance ?? 0}%)`
                                : 'Consultá tu rendimiento actual, calificaciones e historial de materias.'}
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <CarreraFilter carreras={carreras} selectedCarreraId={selectedCarrera?.id ?? null} className="sm:w-72" />
                        <a
                            href={analiticoHref}
                            className="inline-flex h-9 items-center gap-2 rounded-xl border border-border bg-card px-3.5 text-sm font-medium text-foreground shadow-2xs hover:bg-muted"
                        >
                            <Download className="size-4 text-primary" aria-hidden="true" />
                            Descargar Analítico PDF
                        </a>
                    </div>
                </div>

                <dl className="grid grid-cols-1 divide-y divide-border rounded-2xl border border-border bg-surface-subtle/60 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                    <div className="flex items-center gap-3 px-4 py-3.5">
                        <span className="flex size-8 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <Clock3 className="size-4" aria-hidden="true" />
                        </span>
                        <div>
                            <dt className="text-xs font-medium text-muted-foreground">Materias en curso</dt>
                            <dd className="mt-0.5 text-[15px] font-semibold tabular-nums text-foreground">{enCurso.length}</dd>
                        </div>
                    </div>
                    <div className="flex items-center gap-3 px-4 py-3.5">
                        <span className="flex size-8 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <Award className="size-4" aria-hidden="true" />
                        </span>
                        <div>
                            <dt className="text-xs font-medium text-muted-foreground">Materias aprobadas</dt>
                            <dd className="mt-0.5 text-[15px] font-semibold tabular-nums text-foreground">{aprobadas}</dd>
                        </div>
                    </div>
                    <div className="flex items-center gap-3 px-4 py-3.5">
                        <span className="flex size-8 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <BookOpenCheck className="size-4" aria-hidden="true" />
                        </span>
                        <div>
                            <dt className="text-xs font-medium text-muted-foreground">Finales pendientes</dt>
                            <dd className="mt-0.5 text-[15px] font-semibold tabular-nums text-foreground">{pendientesFinal}</dd>
                        </div>
                    </div>
                </dl>
            </header>

            <SituacionAcademicaTabs enCurso={enCurso} finalizadas={finalizadas} />
        </div>
    );
}
