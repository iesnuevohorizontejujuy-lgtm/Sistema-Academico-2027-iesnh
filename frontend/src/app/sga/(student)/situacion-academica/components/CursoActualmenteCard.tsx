import { BarChart3, ClipboardCheck } from 'lucide-react';
import type { HistorialMateria } from '../types';

function asistenciaClass(value: number): string {
    if (value >= 80) return 'bg-success';
    if (value >= 65) return 'bg-warning';
    return 'bg-destructive';
}

function notaClass(value: string | number): string {
    if (value === '-' || value === '') return 'text-muted-foreground';
    return Number(value) >= 6 ? 'text-success' : 'text-destructive';
}

export function CursoActualmenteCard({ materia }: { materia: HistorialMateria }) {
    const asistencia = Math.min(100, Math.max(0, materia.asistencia_porcentaje ?? 0));
    const notas = materia.notas_detalle ?? [];

    return (
        <article className="flex min-w-0 flex-col rounded-[20px] border border-border bg-card p-6 shadow-2xs transition-colors hover:border-border-strong">
            <div className="flex min-w-0 items-start justify-between gap-3">
                <div className="min-w-0">
                    <h3 className="truncate text-base font-semibold text-foreground" title={materia.materia}>{materia.materia}</h3>
                    <p className="mt-1 font-mono text-xs text-muted-foreground">Ciclo {materia.anio_cursada ?? '—'}</p>
                </div>
                <span className="shrink-0 rounded-full bg-secondary-container/20 px-2.5 py-0.5 text-xs font-semibold text-secondary">Cursando</span>
            </div>

            <div className="mt-5">
                <div className="mb-2 flex items-center justify-between gap-3 text-xs">
                    <span className="flex items-center gap-1.5 font-medium text-muted-foreground"><BarChart3 className="size-3.5 text-secondary" aria-hidden="true" />Asistencia</span>
                    <span className="font-mono font-semibold tabular-nums text-foreground">{asistencia}%</span>
                </div>
                <div
                    role="progressbar"
                    aria-label={`Asistencia en ${materia.materia}`}
                    aria-valuemin={0}
                    aria-valuemax={100}
                    aria-valuenow={asistencia}
                    className="h-2 overflow-hidden rounded-full bg-muted"
                >
                    <div className={`h-full rounded-full ${asistenciaClass(asistencia)}`} style={{ width: `${asistencia}%` }} />
                </div>
            </div>

            <div className="mt-5 border-t border-border pt-4">
                <h4 className="flex items-center gap-1.5 text-xs font-medium text-muted-foreground"><ClipboardCheck className="size-3.5 text-secondary" aria-hidden="true" />Calificaciones parciales</h4>
                {notas.length > 0 ? (
                    <dl className="mt-3 grid grid-cols-2 gap-2">
                        {notas.map((nota, index) => (
                            <div key={`${nota.nombre}-${index}`} className="min-w-0 rounded-xl bg-muted p-3">
                                <dt className="truncate text-[10px] text-muted-foreground" title={nota.nombre}>{nota.nombre}</dt>
                                <dd className={`mt-1 font-mono text-base font-semibold tabular-nums ${notaClass(nota.valor)}`}>{nota.valor}</dd>
                            </div>
                        ))}
                    </dl>
                ) : (
                    <p className="mt-3 text-xs text-muted-foreground">Todavía no hay calificaciones publicadas.</p>
                )}
            </div>
        </article>
    );
}
