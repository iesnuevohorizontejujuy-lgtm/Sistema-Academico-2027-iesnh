import { CheckCircle2, ClipboardList, FileText } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import type { TrabajoPracticoAgenda } from '../types';

export function TrabajoPracticoCard({ tps = [] }: { tps?: TrabajoPracticoAgenda[] }) {
    return (
        <section aria-labelledby="actividades-practicas" className="overflow-hidden rounded-2xl border border-border bg-card">
            <div className="flex items-center justify-between gap-4 border-b border-border px-5 py-5 sm:px-6">
                <div>
                    <h2 id="actividades-practicas" className="flex items-center gap-2 text-base font-semibold text-foreground">
                        <ClipboardList className="size-4 text-primary" aria-hidden="true" />
                        Actividades prácticas
                    </h2>
                    <p className="mt-1 text-sm text-muted-foreground">Trabajos asociados a las materias del curso.</p>
                </div>
                <Badge variant="secondary" className="tabular-nums">{tps.length}</Badge>
            </div>

            <div className="p-4 sm:p-5">
                {tps.length > 0 ? (
                    <div className="max-h-96 space-y-2.5 overflow-y-auto pr-1">
                        {tps.map((tp) => (
                            <article key={tp.id} className="flex min-w-0 items-center gap-3 rounded-xl border border-border bg-surface-subtle p-3.5">
                                <span className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                                    <FileText className="size-4" aria-hidden="true" />
                                </span>
                                <div className="min-w-0 flex-1">
                                    <h3 className="truncate text-sm font-semibold text-foreground">{tp.nombre}</h3>
                                    <p className="mt-0.5 truncate text-xs text-muted-foreground">{tp.materia.nombre}</p>
                                </div>
                                <span className="shrink-0 rounded-full border border-border bg-card px-2.5 py-1 text-[11px] font-medium text-muted-foreground">
                                    Actividad
                                </span>
                            </article>
                        ))}
                    </div>
                ) : (
                    <div className="flex flex-col items-center px-5 py-10 text-center">
                        <span className="mb-4 flex size-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                            <CheckCircle2 className="size-5" aria-hidden="true" />
                        </span>
                        <h3 className="font-semibold text-foreground">No hay actividades publicadas</h3>
                        <p className="mt-1 text-sm text-muted-foreground">Los nuevos trabajos aparecerán en esta sección.</p>
                    </div>
                )}
            </div>
        </section>
    );
}
