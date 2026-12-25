import { Clock3, MapPin } from 'lucide-react';
import type { HorarioClase, HorariosSemanales } from '../types';

const DIAS_BASE = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes'] as const;

function normalizarDiaClave(dia: string): string {
    return dia
        .trim()
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '');
}

function obtenerClasesPorDia(horarios: HorariosSemanales, diaObjetivo: string): HorarioClase[] {
    const objetivo = normalizarDiaClave(diaObjetivo);
    for (const [clave, lista] of Object.entries(horarios)) {
        if (normalizarDiaClave(clave) === objetivo && Array.isArray(lista)) {
            return lista;
        }
    }
    return [];
}

function formatTime(time?: string): string {
    return time ? time.slice(0, 5) : '—';
}

export function CalendarioSemanal({ horarios = {} }: { horarios?: HorariosSemanales }) {
    const tieneSabado = obtenerClasesPorDia(horarios, 'Sábado').length > 0;
    const dias = tieneSabado ? [...DIAS_BASE, 'Sábado'] : [...DIAS_BASE];

    return (
        <div className={tieneSabado ? 'grid gap-3 md:grid-cols-6' : 'grid gap-3 md:grid-cols-5'}>
            {dias.map((dia) => {
                const clases = obtenerClasesPorDia(horarios, dia);

                return (
                    <section key={dia} aria-labelledby={`dia-${dia}`} className="min-w-0 overflow-hidden rounded-[16px] border border-border bg-muted/60">
                        <div className="flex items-center justify-between border-b border-border bg-card px-3 py-2.5">
                            <h3 id={`dia-${dia}`} className="text-xs font-semibold uppercase tracking-[0.06em] text-foreground">
                                {dia}
                            </h3>
                            <span className="font-mono text-[11px] tabular-nums text-muted-foreground">{clases.length}</span>
                        </div>

                        <div className="space-y-2 p-2 md:min-h-44">
                            {clases.length > 0 ? clases.map((clase) => (
                                <article key={clase.id} className="rounded-xl border border-border bg-card p-3">
                                    <h4 className="line-clamp-2 text-sm font-semibold leading-5 text-foreground">
                                        {clase.materia?.nombre ?? 'Materia'}
                                    </h4>
                                    {clase.docente ? (
                                        <p className="mt-1 truncate text-xs text-muted-foreground">{clase.docente}</p>
                                    ) : null}
                                    <dl className="mt-3 space-y-1.5 text-xs text-muted-foreground">
                                        <div className="flex items-center gap-2">
                                            <Clock3 className="size-3.5 shrink-0 text-secondary" aria-hidden="true" />
                                            <dt className="sr-only">Horario</dt>
                                            <dd className="font-mono tabular-nums">
                                                {formatTime(clase.hora_inicio)}–{formatTime(clase.hora_fin)}
                                            </dd>
                                        </div>
                                        {clase.aula ? (
                                            <div className="flex min-w-0 items-center gap-2">
                                                <MapPin className="size-3.5 shrink-0 text-secondary" aria-hidden="true" />
                                                <dt className="sr-only">Aula</dt>
                                                <dd className="truncate">{clase.aula}</dd>
                                            </div>
                                        ) : null}
                                    </dl>
                                </article>
                            )) : (
                                <div className="flex min-h-20 items-center justify-center rounded-lg border border-dashed border-border bg-background/50 px-3 text-center md:min-h-36">
                                    <p className="text-xs text-muted-foreground">Sin clases</p>
                                </div>
                            )}
                        </div>
                    </section>
                );
            })}
        </div>
    );
}
