import { BookOpenCheck, CalendarDays, CheckCircle2 } from 'lucide-react';

interface TituloCardProps {
    cicloLectivo: number;
    disponibles: number;
    inscripciones: number;
    inscripcionAbierta: boolean;
}

export function TituloCard({
    cicloLectivo,
    disponibles,
    inscripciones,
    inscripcionAbierta,
}: TituloCardProps) {
    return (
        <header className="space-y-4">
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div className="flex flex-wrap items-center gap-3">
                        <h1 className="text-2xl font-semibold leading-8 tracking-tight text-foreground">
                            Inscripción a materias
                        </h1>
                        <span
                            className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium ${
                                inscripcionAbierta
                                    ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300'
                                    : 'bg-amber-500/15 text-amber-700 dark:text-amber-300'
                            }`}
                        >
                            <span
                                className={`size-1.5 rounded-full ${inscripcionAbierta ? 'bg-emerald-500' : 'bg-amber-500'}`}
                                aria-hidden="true"
                            />
                            {inscripcionAbierta ? 'Período habilitado' : 'Período cerrado'}
                        </span>
                    </div>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Revisá tu cursada actual y elegí las materias que vas a cursar durante el ciclo lectivo.
                    </p>
                </div>
            </div>

            <dl className="grid grid-cols-1 divide-y divide-border rounded-2xl border border-border bg-surface-subtle/60 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                <div className="flex items-center gap-3 px-4 py-3.5">
                    <span className="flex size-8 items-center justify-center rounded-xl bg-primary/10 text-primary">
                        <CalendarDays className="size-4" aria-hidden="true" />
                    </span>
                    <div>
                        <dt className="text-xs font-medium text-muted-foreground">Ciclo lectivo</dt>
                        <dd className="mt-0.5 text-[15px] font-semibold tabular-nums text-foreground">{cicloLectivo}</dd>
                    </div>
                </div>
                <div className="flex items-center gap-3 px-4 py-3.5">
                    <span className="flex size-8 items-center justify-center rounded-xl bg-primary/10 text-primary">
                        <CheckCircle2 className="size-4" aria-hidden="true" />
                    </span>
                    <div>
                        <dt className="text-xs font-medium text-muted-foreground">Cursadas registradas</dt>
                        <dd className="mt-0.5 text-[15px] font-semibold tabular-nums text-foreground">{inscripciones}</dd>
                    </div>
                </div>
                <div className="flex items-center gap-3 px-4 py-3.5">
                    <span className="flex size-8 items-center justify-center rounded-xl bg-primary/10 text-primary">
                        <BookOpenCheck className="size-4" aria-hidden="true" />
                    </span>
                    <div>
                        <dt className="text-xs font-medium text-muted-foreground">Materias disponibles</dt>
                        <dd className="mt-0.5 text-[15px] font-semibold tabular-nums text-foreground">{disponibles}</dd>
                    </div>
                </div>
            </dl>
        </header>
    );
}
