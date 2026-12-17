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
    const promedio = notas.length > 0 ? (notas.reduce((total, nota) => total + nota, 0) / notas.length).toFixed(1) : '—';

    return (
        <div className="mx-auto max-w-7xl space-y-6 pb-12 pt-2">
            <header className="space-y-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold leading-8 tracking-tight text-foreground">Historial académico</h1>
                        <p className="mt-1 text-sm text-muted-foreground">Registro consolidado de tu carrera finalizada.</p>
                    </div>
                    <a
                        href={analiticoHref}
                        className="inline-flex h-9 w-fit items-center gap-2 rounded-xl border border-border bg-card px-3.5 text-sm font-medium text-foreground shadow-2xs hover:bg-muted"
                    >
                        <Download className="size-4 text-primary" aria-hidden="true" />
                        Descargar Analítico PDF
                    </a>
                </div>
                <dl className="grid grid-cols-1 divide-y divide-border rounded-2xl border border-border bg-surface-subtle/60 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                    <div className="flex items-center gap-3 px-4 py-3.5">
                        <span className="flex size-8 items-center justify-center rounded-xl bg-primary/10 text-primary"><BookOpenCheck className="size-4" aria-hidden="true" /></span>
                        <div><dt className="text-xs font-medium text-muted-foreground">Materias cursadas</dt><dd className="mt-0.5 text-[15px] font-semibold tabular-nums text-foreground">{finalizadas.length}</dd></div>
                    </div>
                    <div className="flex items-center gap-3 px-4 py-3.5">
                        <span className="flex size-8 items-center justify-center rounded-xl bg-primary/10 text-primary"><Award className="size-4" aria-hidden="true" /></span>
                        <div><dt className="text-xs font-medium text-muted-foreground">Materias aprobadas</dt><dd className="mt-0.5 text-[15px] font-semibold tabular-nums text-foreground">{aprobadas}</dd></div>
                    </div>
                    <div className="flex items-center gap-3 px-4 py-3.5">
                        <span className="flex size-8 items-center justify-center rounded-xl bg-primary/10 text-primary"><BarChart3 className="size-4" aria-hidden="true" /></span>
                        <div><dt className="text-xs font-medium text-muted-foreground">Promedio general</dt><dd className="mt-0.5 text-[15px] font-semibold tabular-nums text-foreground">{promedio}</dd></div>
                    </div>
                </dl>
            </header>

            <section aria-labelledby="historial-egresado" className="space-y-4">
                <div>
                    <h2 id="historial-egresado" className="text-lg font-semibold text-foreground">Materias de la carrera</h2>
                    <p className="mt-0.5 text-sm text-muted-foreground">Condiciones finales y calificaciones registradas.</p>
                </div>
                <HistorialTable finalizadas={finalizadas} />
            </section>
        </div>
    );
}
