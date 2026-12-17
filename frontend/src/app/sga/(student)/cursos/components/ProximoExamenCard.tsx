import { BookOpenCheck, CalendarCheck2 } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import type { ExamenAgenda } from '../types';

const DATE_FORMATTER = new Intl.DateTimeFormat('es-AR', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    timeZone: 'UTC',
});

function parseDate(fecha: string): Date {
    return new Date(`${fecha.slice(0, 10)}T00:00:00Z`);
}

function daysUntil(fecha: string): number {
    const now = new Date();
    const todayUtc = Date.UTC(now.getUTCFullYear(), now.getUTCMonth(), now.getUTCDate());
    return Math.ceil((parseDate(fecha).getTime() - todayUtc) / 86_400_000);
}

function plazoLabel(days: number): string {
    if (days < 0) return 'Fecha pasada';
    if (days === 0) return 'Hoy';
    if (days === 1) return 'Mañana';
    return `En ${days} días`;
}

function plazoClass(days: number): string {
    if (days <= 2) {
        return 'border-red-200 bg-red-50 text-red-800 dark:border-red-900 dark:bg-red-950/60 dark:text-red-300';
    }

    if (days <= 7) {
        return 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950/60 dark:text-amber-300';
    }

    return 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300';
}

export function ProximoExamenCard({ examenes = [] }: { examenes?: ExamenAgenda[] }) {
    return (
        <section aria-labelledby="proximas-evaluaciones" className="overflow-hidden rounded-2xl border border-border bg-card">
            <div className="flex items-center justify-between gap-4 border-b border-border px-5 py-5 sm:px-6">
                <div>
                    <h2 id="proximas-evaluaciones" className="flex items-center gap-2 text-base font-semibold text-foreground">
                        <BookOpenCheck className="size-4 text-primary" aria-hidden="true" />
                        Próximas evaluaciones
                    </h2>
                    <p className="mt-1 text-sm text-muted-foreground">Fechas confirmadas para tu curso.</p>
                </div>
                <Badge variant="secondary" className="tabular-nums">{examenes.length}</Badge>
            </div>

            <div className="p-4 sm:p-5">
                {examenes.length > 0 ? (
                    <div className="max-h-96 space-y-2.5 overflow-y-auto pr-1">
                        {examenes.map((examen) => {
                            const days = daysUntil(examen.fecha);
                            const materia = examen.clase?.materia?.nombre ?? examen.materia?.nombre ?? 'Materia sin especificar';

                            return (
                                <article key={examen.id} className="flex min-w-0 items-center gap-3 rounded-xl border border-border bg-surface-subtle p-3.5">
                                    <time
                                        dateTime={examen.fecha}
                                        className="flex size-11 shrink-0 flex-col items-center justify-center rounded-xl border border-border bg-card text-center"
                                    >
                                        <span className="text-[10px] font-semibold uppercase text-muted-foreground">
                                            {new Intl.DateTimeFormat('es-AR', { month: 'short', timeZone: 'UTC' }).format(parseDate(examen.fecha))}
                                        </span>
                                        <span className="text-base font-bold tabular-nums text-foreground">
                                            {parseDate(examen.fecha).getUTCDate()}
                                        </span>
                                    </time>
                                    <div className="min-w-0 flex-1">
                                        <h3 className="truncate text-sm font-semibold text-foreground">{examen.nombre}</h3>
                                        <p className="mt-0.5 truncate text-xs text-muted-foreground">{materia}</p>
                                        <p className="sr-only">{DATE_FORMATTER.format(parseDate(examen.fecha))}</p>
                                    </div>
                                    <span className={`shrink-0 rounded-full border px-2.5 py-1 text-[11px] font-medium ${plazoClass(days)}`}>
                                        {plazoLabel(days)}
                                    </span>
                                </article>
                            );
                        })}
                    </div>
                ) : (
                    <div className="flex flex-col items-center px-5 py-10 text-center">
                        <span className="mb-4 flex size-12 items-center justify-center rounded-full bg-muted text-muted-foreground">
                            <CalendarCheck2 className="size-5" aria-hidden="true" />
                        </span>
                        <h3 className="font-semibold text-foreground">No hay evaluaciones programadas</h3>
                        <p className="mt-1 text-sm text-muted-foreground">Las próximas fechas aparecerán en esta sección.</p>
                    </div>
                )}
            </div>
        </section>
    );
}
