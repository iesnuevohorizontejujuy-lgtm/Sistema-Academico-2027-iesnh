import { BookOpenCheck, CheckCircle2, Clock3, Download, ExternalLink } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import type { InscripcionMateria, OrdenInscripcionMateria } from '../types';

const STATUS_BADGES: Record<string, { label: string; className: string }> = {
    cursando: { label: 'Cursando', className: 'bg-sky-500/12 text-sky-700 dark:text-sky-300' },
    regularizado: { label: 'Regular', className: 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300' },
    promocionado: { label: 'Promocionado', className: 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' },
    libre: { label: 'Libre', className: 'bg-amber-500/15 text-amber-700 dark:text-amber-300' },
    equivalencia: { label: 'Equivalencia', className: 'bg-violet-500/12 text-violet-700 dark:text-violet-300' },
};

export function InscripcionAlert({
    misInscripciones = [],
    ordenes = [],
}: {
    misInscripciones?: InscripcionMateria[];
    ordenes?: OrdenInscripcionMateria[];
}) {
    if (misInscripciones.length === 0 && ordenes.length === 0) {
        return null;
    }

    return (
        <div className="space-y-4">
            {misInscripciones.length > 0 && (
                <section aria-label="Cursadas registradas" className="overflow-hidden rounded-2xl border border-border bg-card">
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-border px-5 py-4">
                        <div className="flex items-center gap-2.5">
                            <span className="flex size-8 items-center justify-center rounded-xl bg-emerald-500/12 text-emerald-700 dark:text-emerald-300">
                                <BookOpenCheck className="size-4" aria-hidden="true" />
                            </span>
                            <div>
                                <h2 className="text-sm font-semibold text-foreground">Cursadas registradas</h2>
                                <p className="text-xs text-muted-foreground">
                                    Materias inscriptas en esta carrera.
                                </p>
                            </div>
                        </div>
                        <span className="rounded-full bg-muted px-2.5 py-0.5 text-xs font-medium tabular-nums text-muted-foreground">
                            {misInscripciones.length}
                        </span>
                    </div>

                    <div className="grid grid-cols-1 divide-y divide-border sm:grid-cols-2 sm:divide-x sm:divide-y-0 lg:grid-cols-3">
                        {misInscripciones.map((insc) => {
                            const status = STATUS_BADGES[insc.estado] ?? {
                                label: insc.estado,
                                className: 'bg-muted text-muted-foreground',
                            };

                            return (
                                <div key={insc.id} className="flex items-center justify-between gap-3 border-b border-border px-5 py-3.5 last:border-b-0">
                                    <div className="min-w-0">
                                        <h3 className="truncate text-sm font-medium text-foreground">
                                            {insc.clase?.materia?.nombre || 'Materia sin nombre'}
                                        </h3>
                                        <p className="mt-0.5 truncate text-xs text-muted-foreground">
                                            {[insc.clase?.curso?.nombre, insc.clase?.curso?.turno, insc.ciclo_lectivo]
                                                .filter(Boolean)
                                                .join(' · ') || 'Comisión asignada'}
                                        </p>
                                    </div>
                                    <div className="flex shrink-0 items-center gap-1.5">
                                        {insc.es_recursada && (
                                            <span className="rounded-full bg-amber-500/15 px-2 py-0.5 text-[11px] font-medium text-amber-700 dark:text-amber-300">
                                                Recursada
                                            </span>
                                        )}
                                        <span className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${status.className}`}>
                                            {status.label}
                                        </span>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </section>
            )}

            {ordenes.length > 0 && (
                <section aria-label="Órdenes de inscripción" className="overflow-hidden rounded-2xl border border-border bg-card">
                    <div className="flex items-center justify-between gap-2 border-b border-border px-5 py-3.5">
                        <h2 className="text-sm font-semibold text-foreground">Órdenes de inscripción</h2>
                        <Badge variant="secondary">{ordenes.length}</Badge>
                    </div>
                    <div className="divide-y divide-border">
                        {ordenes.map((orden) => {
                            const approved = orden.status === 'approved';
                            return (
                                <div key={orden.id} className="flex flex-col gap-2 px-5 py-3 sm:flex-row sm:items-center sm:justify-between">
                                    <div className="min-w-0">
                                        <p className="text-sm font-medium text-foreground">
                                            {(orden.items ?? []).map((i) => i.materia?.nombre).filter(Boolean).join(', ') || `Orden #${orden.id}`}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {orden.exenta_pago
                                                ? 'Matrícula bonificada / exenta'
                                                : `Monto: $${Number(orden.monto).toLocaleString('es-AR')}`}
                                        </p>
                                    </div>
                                    <div className="flex shrink-0 items-center gap-2">
                                        <Badge className={approved ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-amber-500/15 text-amber-700 dark:text-amber-300'}>
                                            {approved ? <CheckCircle2 className="mr-1 size-3" /> : <Clock3 className="mr-1 size-3" />}
                                            {approved ? 'Aprobada' : 'Pendiente de pago'}
                                        </Badge>
                                        {approved ? (
                                            <a
                                                href={`/sga/materias/comprobante/${orden.public_token}`}
                                                className="inline-flex h-8 items-center gap-1.5 rounded-xl border border-border px-3 text-xs font-medium hover:bg-muted"
                                            >
                                                <Download className="size-3.5" /> Comprobante
                                            </a>
                                        ) : orden.checkout_url ? (
                                            <a
                                                href={orden.checkout_url}
                                                className="inline-flex h-8 items-center gap-1.5 rounded-xl bg-primary px-3 text-xs font-medium text-primary-foreground hover:bg-primary/90"
                                            >
                                                <ExternalLink className="size-3.5" /> Pagar en MP
                                            </a>
                                        ) : null}
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </section>
            )}
        </div>
    );
}
