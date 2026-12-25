import { Award, BarChart3, BookOpenCheck, Download } from 'lucide-react';
import { HistorialTable } from './HistorialTable';
import type { HistorialMateria } from '../types';

const APROBADAS = new Set(['Promoción', 'Promocionado', 'Examen Final', 'Aprobado', 'Equivalencia']);

function numero(value: string | number | undefined): number | null {
    if (typeof value === 'number') return Number.isFinite(value) ? value : null;
    if (!value || value === '-') return null;
    const parsed = Number(value.replace(',', '.'));
    return Number.isFinite(parsed) ? parsed : null;
}

export function EgresadoHistorialView({
    historial = [],
    analiticoHref = '/sga/situacion-academica/analitico',
}: {
    historial?: HistorialMateria[];
    analiticoHref?: string;
}) {
    const finalizadas = historial.filter((materia) => materia.estado !== 'Cursando');
    const aprobadas = finalizadas.filter((materia) => APROBADAS.has(materia.condicion ?? materia.estado)).length;
    const notas = finalizadas.map((materia) => numero(materia.nota_final)).filter((nota): nota is number => nota !== null);
    const promedio = notas.length > 0 ? (notas.reduce((total, nota) => total + nota, 0) / notas.length).toFixed(2) : '—';

    return (
        <div className="space-y-6 pb-8 pt-1">
            <header className="space-y-5">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div className="space-y-1">
                        <h1 className="font-display text-[26px] leading-8 text-foreground md:text-[28px]">
                            Historial académico
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Registro consolidado de tu carrera finalizada.
                        </p>
                    </div>
                    <a
                        href={analiticoHref}
                        className="inline-flex h-10 w-fit items-center gap-2 rounded-full border border-border-strong bg-card px-5 text-sm font-semibold text-primary transition-colors hover:bg-muted"
                    >
                        <Download className="size-4 text-secondary" aria-hidden="true" />
                        Descargar Analítico PDF
                    </a>
                </div>
                <dl className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div className="flex items-center justify-between gap-3 rounded-[20px] border border-border bg-card p-5 shadow-2xs">
                        <div>
                            <dt className="text-xs text-muted-foreground">Materias cursadas</dt>
                            <dd className="mt-1 text-2xl font-semibold tabular-nums text-primary">{finalizadas.length}</dd>
                        </div>
                        <span className="flex size-10 items-center justify-center rounded-full bg-muted text-secondary">
                            <BookOpenCheck className="size-5" aria-hidden="true" />
                        </span>
                    </div>
                    <div className="flex items-center justify-between gap-3 rounded-[20px] border border-border bg-card p-5 shadow-2xs">
                        <div>
                            <dt className="text-xs text-muted-foreground">Materias aprobadas</dt>
                            <dd className="mt-1 text-2xl font-semibold tabular-nums text-primary">{aprobadas}</dd>
                        </div>
                        <span className="flex size-10 items-center justify-center rounded-full bg-muted text-secondary">
                            <Award className="size-5" aria-hidden="true" />
                        </span>
                    </div>
                    <div className="flex items-center justify-between gap-3 rounded-[20px] border border-border bg-card p-5 shadow-2xs">
                        <div>
                            <dt className="text-xs text-muted-foreground">Promedio general</dt>
                            <dd className="mt-1 text-2xl font-semibold tabular-nums text-primary">{promedio}</dd>
                        </div>
                        <span className="flex size-10 items-center justify-center rounded-full bg-muted text-secondary">
                            <BarChart3 className="size-5" aria-hidden="true" />
                        </span>
                    </div>
                </dl>
            </header>

            <section aria-labelledby="historial-egresado" className="space-y-4">
                <div>
                    <h2 id="historial-egresado" className="font-display text-lg text-foreground">
                        Materias de la carrera
                    </h2>
                    <p className="mt-0.5 text-sm text-muted-foreground">
                        Condiciones finales y calificaciones registradas.
                    </p>
                </div>
                <HistorialTable finalizadas={finalizadas} analiticoHref={analiticoHref} />
            </section>
        </div>
    );
}
