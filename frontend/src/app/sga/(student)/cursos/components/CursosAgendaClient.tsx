'use client';

import { usePathname, useRouter, useSearchParams } from 'next/navigation';
import { BookOpenCheck, CalendarDays, ClipboardList, GraduationCap } from 'lucide-react';
import { CalendarioSemanal } from './CalendarioSemanal';
import { ProximoExamenCard } from './ProximoExamenCard';
import { TrabajoPracticoCard } from './TrabajoPractico';
import type { CursoAgenda } from '../types';

const EMPTY_COURSES: CursoAgenda[] = [];

function nombreCurso(curso: CursoAgenda): string {
    return curso.division || curso.nombre || 'Curso sin nombre';
}

function cantidadClases(curso: CursoAgenda): number {
    return Object.values(curso.horarios ?? {}).reduce((total, clases) => total + (clases?.length ?? 0), 0);
}

export default function CursosAgendaClient({ cursos = EMPTY_COURSES }: { cursos?: CursoAgenda[] }) {
    const router = useRouter();
    const pathname = usePathname();
    const searchParams = useSearchParams();
    const cursosSeguros = Array.isArray(cursos) ? cursos : EMPTY_COURSES;
    const cursoParam = searchParams.get('curso');
    const cursoActual = cursosSeguros.find((curso) => String(curso.id) === cursoParam) ?? cursosSeguros[0] ?? null;

    const seleccionarCurso = (curso: CursoAgenda) => {
        const params = new URLSearchParams(searchParams.toString());

        if (curso.id !== undefined) {
            params.set('curso', String(curso.id));
        } else {
            params.delete('curso');
        }

        const query = params.toString();
        router.replace(query ? `${pathname}?${query}` : pathname, { scroll: false });
    };

    if (!cursoActual) {
        return (
            <div className="mx-auto max-w-7xl space-y-6 pb-12 pt-2">
                <header>
                    <h1 className="text-2xl font-semibold leading-8 tracking-tight text-foreground">Mis cursos</h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Consultá tus horarios, evaluaciones y actividades del ciclo lectivo.
                    </p>
                </header>
                <section className="flex flex-col items-center rounded-2xl border border-dashed border-border bg-card px-6 py-14 text-center">
                    <span className="mb-4 flex size-12 items-center justify-center rounded-full bg-muted text-muted-foreground">
                        <GraduationCap className="size-5" aria-hidden="true" />
                    </span>
                    <h2 className="font-semibold text-foreground">Todavía no tenés cursos asignados</h2>
                    <p className="mt-1 max-w-md text-sm leading-6 text-muted-foreground">
                        Cuando Administración confirme tu inscripción, el cronograma aparecerá en esta sección.
                    </p>
                </section>
            </div>
        );
    }

    const clases = cantidadClases(cursoActual);
    const examenes = cursoActual.examenes?.length ?? 0;
    const actividades = cursoActual.tps?.length ?? 0;
    const tieneActividades = actividades > 0;

    return (
        <div className="mx-auto max-w-7xl space-y-6 pb-12 pt-2">
            <header className="space-y-4">
                <div>
                    <div className="flex flex-wrap items-center gap-3">
                        <h1 className="text-2xl font-semibold leading-8 tracking-tight text-foreground">
                            Mis cursos
                        </h1>
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/12 px-2.5 py-0.5 text-xs font-medium text-emerald-700 dark:text-emerald-300">
                            <span className="size-1.5 rounded-full bg-emerald-500" aria-hidden="true" />
                            Cursada activa
                        </span>
                    </div>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Organizá tu semana y consultá las próximas actividades de tu cursada.
                    </p>
                </div>

                <dl className="grid grid-cols-1 divide-y divide-border rounded-2xl border border-border bg-surface-subtle/60 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                    <div className="flex items-center gap-3 px-4 py-3.5">
                        <span className="flex size-8 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <CalendarDays className="size-4" aria-hidden="true" />
                        </span>
                        <div>
                            <dt className="text-xs font-medium text-muted-foreground">Clases semanales</dt>
                            <dd className="mt-0.5 text-[15px] font-semibold tabular-nums text-foreground">{clases}</dd>
                        </div>
                    </div>
                    <div className="flex items-center gap-3 px-4 py-3.5">
                        <span className="flex size-8 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <BookOpenCheck className="size-4" aria-hidden="true" />
                        </span>
                        <div>
                            <dt className="text-xs font-medium text-muted-foreground">Próximas evaluaciones</dt>
                            <dd className="mt-0.5 text-[15px] font-semibold tabular-nums text-foreground">{examenes}</dd>
                        </div>
                    </div>
                    <div className="flex items-center gap-3 px-4 py-3.5">
                        <span className="flex size-8 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <ClipboardList className="size-4" aria-hidden="true" />
                        </span>
                        <div>
                            <dt className="text-xs font-medium text-muted-foreground">Actividades prácticas</dt>
                            <dd className="mt-0.5 text-[15px] font-semibold tabular-nums text-foreground">{actividades}</dd>
                        </div>
                    </div>
                </dl>
            </header>

            {cursosSeguros.length > 1 ? (
                <nav aria-label="Seleccionar curso" className="overflow-x-auto border-b border-border">
                    <div className="flex min-w-max gap-6">
                        {cursosSeguros.map((curso, index) => {
                            const isActive = String(curso.id ?? index) === String(cursoActual.id ?? 0);

                            return (
                                <button
                                    key={curso.id ?? index}
                                    type="button"
                                    onClick={() => seleccionarCurso(curso)}
                                    aria-current={isActive ? 'page' : undefined}
                                    className={`relative pb-3 pt-1 text-sm transition-colors focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 ${
                                        isActive
                                            ? 'font-semibold text-primary after:absolute after:inset-x-0 after:bottom-0 after:h-[2px] after:bg-primary'
                                            : 'font-medium text-muted-foreground hover:text-foreground'
                                    }`}
                                >
                                    {nombreCurso(curso)}
                                </button>
                            );
                        })}
                    </div>
                </nav>
            ) : null}

            <section aria-labelledby="cronograma-semanal" className="overflow-hidden rounded-2xl border border-border bg-card">
                <div className="flex flex-col gap-2 border-b border-border px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div className="min-w-0">
                        <h2 id="cronograma-semanal" className="text-lg font-semibold text-foreground">Cronograma semanal</h2>
                        <p className="mt-1 text-sm text-muted-foreground">Horarios y aulas de tu semana de cursada.</p>
                    </div>
                    <span className="w-fit max-w-full truncate rounded-full bg-muted px-3 py-1 text-xs font-medium text-muted-foreground">
                        {nombreCurso(cursoActual)}
                    </span>
                </div>
                <div className="p-4 sm:p-6">
                    <CalendarioSemanal horarios={cursoActual.horarios} />
                </div>
            </section>

            <div className={tieneActividades ? 'grid gap-6 lg:grid-cols-2' : 'grid gap-6'}>
                <ProximoExamenCard examenes={cursoActual.examenes} />
                {tieneActividades ? <TrabajoPracticoCard tps={cursoActual.tps} /> : null}
            </div>
        </div>
    );
}
