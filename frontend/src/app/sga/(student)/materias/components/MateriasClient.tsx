'use client';

import { useState } from 'react';
import {
    AlertTriangle,
    ArrowRight,
    BookOpen,
    Check,
    Clock,
    Loader2,
    Lock,
    ShoppingCart,
    UserRound,
} from 'lucide-react';
import { useRouter } from 'next/navigation';
import { toast } from 'sonner';
import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { checkoutMateriasAction } from '../actions';
import type {
    ClaseDisponible,
    MateriaBloqueada,
    MateriaDisponible,
    PeriodoInscripcion,
} from '../types';

interface MateriasClientProps {
    materias: MateriaDisponible[];
    bloqueadas?: MateriaBloqueada[];
    carreraId: number;
    practicaPagada: boolean;
    periodo: PeriodoInscripcion | null;
}

export function MateriasClient({
    materias = [],
    bloqueadas = [],
    carreraId,
    practicaPagada,
    periodo,
}: MateriasClientProps) {
    const router = useRouter();
    const [selectedClauses, setSelectedClauses] = useState<Record<number, number>>({});
    const [carritoIds, setCarritoIds] = useState<number[]>([]);
    const [materiaModal, setMateriaModal] = useState<MateriaDisponible | null>(null);
    const [submitting, setSubmitting] = useState(false);

    const resolverClaseParaMateria = (materia: MateriaDisponible): ClaseDisponible | null => {
        const clases = materia.clases_disponibles ?? [];
        if (clases.length === 0) return null;
        const pickedId = selectedClauses[materia.materia_id];
        return clases.find((c) => c.clase_id === pickedId) ?? clases[0];
    };

    const toggleCarrito = (materiaId: number) => {
        setCarritoIds((prev) =>
            prev.includes(materiaId) ? prev.filter((id) => id !== materiaId) : [...prev, materiaId],
        );
    };

    const ejecutarCheckout = async (items: Array<{ materia_id: number; clase_id: number }>) => {
        if (!carreraId || items.length === 0) {
            toast.error('Seleccioná al menos una materia con comisión disponible.');
            return;
        }

        setSubmitting(true);
        const result = await checkoutMateriasAction(carreraId, items);
        setSubmitting(false);

        if (!result.success) {
            toast.error(result.error || 'No se pudo procesar la inscripción.');
            return;
        }

        setMateriaModal(null);
        setCarritoIds([]);

        if (result.checkoutUrl && !result.alreadyPaid) {
            toast.info('Redirigiendo a Mercado Pago para completar el pago…');
            window.location.assign(result.checkoutUrl);
            return;
        }

        toast.success('Inscripción registrada correctamente.');
        router.refresh();
    };

    const confirmarIndividual = async () => {
        if (!materiaModal) return;
        const clase = resolverClaseParaMateria(materiaModal);
        if (!clase) {
            toast.error('No hay comisión habilitada para esta materia.');
            return;
        }

        await ejecutarCheckout([{ materia_id: materiaModal.materia_id, clase_id: clase.clase_id }]);
    };

    const confirmarCarrito = async () => {
        const items = carritoIds.flatMap((materiaId) => {
            const mat = materias.find((m) => m.materia_id === materiaId);
            const clase = mat ? resolverClaseParaMateria(mat) : null;
            return clase ? [{ materia_id: materiaId, clase_id: clase.clase_id }] : [];
        });

        await ejecutarCheckout(items);
    };

    const tienePracticaSinPagar = !practicaPagada && materias.some((m) => m.es_practica_profesional);

    return (
        <div className="space-y-6">
            {tienePracticaSinPagar && (
                <div className="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-200">
                    <AlertTriangle className="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                    <div>
                        <p className="font-semibold">Práctica profesional pendiente de pago</p>
                        <p className="mt-0.5 text-xs leading-5">
                            Podés inscribirte a la práctica profesional ahora, pero deberás abonarla en Administración antes de realizar las prácticas en sede física y recibir la calificación final.
                        </p>
                    </div>
                </div>
            )}

            {carritoIds.length > 0 && (
                <div className="sticky top-16 z-20 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-primary/30 bg-card px-5 py-3.5 shadow-sm">
                    <div className="flex items-center gap-2.5 text-sm">
                        <ShoppingCart className="size-4 text-primary" aria-hidden="true" />
                        <span>
                            <strong>{carritoIds.length}</strong>{' '}
                            {carritoIds.length === 1 ? 'materia seleccionada' : 'materias seleccionadas'}
                            {periodo && periodo.modo_cobro !== 'gratuito' && Number(periodo.monto) > 0
                                ? ` · Arancel de referencia $${Number(periodo.monto).toLocaleString('es-AR')}`
                                : ''}
                        </span>
                    </div>
                    <Button type="button" onClick={confirmarCarrito} disabled={submitting} className="rounded-xl">
                        {submitting ? <Loader2 className="mr-2 size-4 animate-spin" /> : null}
                        Confirmar selección
                    </Button>
                </div>
            )}

            <section aria-label="Materias disponibles" className="space-y-3">
                {materias.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-border bg-card px-6 py-12 text-center">
                        <BookOpen className="mx-auto size-8 text-muted-foreground/50" aria-hidden="true" />
                        <h2 className="mt-3 text-base font-semibold text-foreground">No hay materias disponibles</h2>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Ya registraste todas las materias habilitadas para este ciclo lectivo.
                        </p>
                    </div>
                ) : (
                    <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                        {materias.map((materia) => {
                            const clases = materia.clases_disponibles ?? [];
                            const seleccionada = resolverClaseParaMateria(materia);
                            const enCarrito = carritoIds.includes(materia.materia_id);
                            const bloqueadaOrden = Boolean(materia.en_orden_pendiente);

                            return (
                                <article
                                    key={materia.materia_id}
                                    className="flex flex-col justify-between rounded-2xl border border-border bg-card p-5"
                                >
                                    <div>
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <span className="text-xs font-medium text-muted-foreground">
                                                {materia.modulo || `${materia.anio}° Año`}
                                            </span>
                                            <div className="flex items-center gap-1.5">
                                                {materia.es_recursada && (
                                                    <Badge className="bg-amber-500/15 text-amber-700 dark:text-amber-300">
                                                        Recursada
                                                    </Badge>
                                                )}
                                                {materia.es_practica_profesional && (
                                                    <Badge variant="outline">Práctica</Badge>
                                                )}
                                            </div>
                                        </div>

                                        <h3 className="mt-2 text-base font-semibold leading-snug text-foreground">
                                            {materia.nombre}
                                        </h3>

                                        {clases.length > 0 && (
                                            <div className="mt-3 space-y-2">
                                                {clases.length > 1 && (
                                                    <select
                                                        aria-label={`Comisión para ${materia.nombre}`}
                                                        value={seleccionada?.clase_id ?? ''}
                                                        onChange={(e) =>
                                                            setSelectedClauses((prev) => ({
                                                                ...prev,
                                                                [materia.materia_id]: Number(e.target.value),
                                                            }))
                                                        }
                                                        className="h-9 w-full rounded-xl border border-border bg-background px-3 text-xs"
                                                    >
                                                        {clases.map((c) => (
                                                            <option key={c.clase_id} value={c.clase_id}>
                                                                {c.curso_nombre || `Comisión #${c.clase_id}`} ({c.turno || 'General'})
                                                            </option>
                                                        ))}
                                                    </select>
                                                )}

                                                {seleccionada && (
                                                    <div className="space-y-1 rounded-xl bg-surface-subtle p-2.5 text-xs text-muted-foreground">
                                                        {seleccionada.docente && (
                                                            <div className="flex items-center gap-1.5">
                                                                <UserRound className="size-3.5 text-primary" />
                                                                <span className="truncate">{seleccionada.docente}</span>
                                                            </div>
                                                        )}
                                                        {(seleccionada.horarios ?? []).map((h, i) => (
                                                            <div key={i} className="flex items-center gap-1.5">
                                                                <Clock className="size-3.5 text-primary" />
                                                                <span>
                                                                    {h.dia_semana} {h.hora_inicio?.slice(0, 5)}–{h.hora_fin?.slice(0, 5)}
                                                                    {h.aula ? ` · ${h.aula}` : ''}
                                                                </span>
                                                            </div>
                                                        ))}
                                                    </div>
                                                )}
                                            </div>
                                        )}
                                    </div>

                                    <div className="mt-4 flex items-center gap-2 pt-2">
                                        {clases.length === 0 ? (
                                            <span className="text-xs text-muted-foreground">Sin comisión con cupo disponible</span>
                                        ) : bloqueadaOrden ? (
                                            <span className="text-xs font-medium text-amber-600">En orden pendiente de pago</span>
                                        ) : (
                                            <>
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant={enCarrito ? 'secondary' : 'outline'}
                                                    onClick={() => toggleCarrito(materia.materia_id)}
                                                    className="rounded-xl"
                                                >
                                                    {enCarrito ? <Check className="mr-1 size-3.5" /> : null}
                                                    {enCarrito ? 'En selección' : 'Sumar'}
                                                </Button>
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    className="flex-1 rounded-xl"
                                                    onClick={() => setMateriaModal(materia)}
                                                >
                                                    Elegir materia
                                                    <ArrowRight className="ml-1 size-3.5" />
                                                </Button>
                                            </>
                                        )}
                                    </div>
                                </article>
                            );
                        })}
                    </div>
                )}
            </section>

            {bloqueadas.length > 0 && (
                <section aria-label="Materias bloqueadas por correlativas" className="rounded-2xl border border-border bg-card p-5">
                    <div className="flex items-center gap-2">
                        <Lock className="size-4 text-muted-foreground" aria-hidden="true" />
                        <h2 className="text-sm font-semibold text-foreground">
                            Bloqueadas por correlativas ({bloqueadas.length})
                        </h2>
                    </div>
                    <div className="mt-3 divide-y divide-border">
                        {bloqueadas.map((b) => (
                            <div key={b.materia_id} className="flex flex-wrap items-center justify-between gap-2 py-2.5 text-sm">
                                <span className="font-medium text-foreground">{b.nombre}</span>
                                <span className="text-xs text-muted-foreground">
                                    Requiere:{' '}
                                    {(b.correlativas_faltantes ?? [])
                                        .map((c) => `${c.nombre} (${c.condicion})`)
                                        .join(', ')}
                                </span>
                            </div>
                        ))}
                    </div>
                </section>
            )}

            <AlertDialog open={materiaModal !== null} onOpenChange={(open) => !open && setMateriaModal(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Confirmar inscripción</AlertDialogTitle>
                        <AlertDialogDescription>
                            Vas a inscribirte a <strong>{materiaModal?.nombre}</strong> en{' '}
                            <strong>modalidad Regular</strong>.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel disabled={submitting}>Cancelar</AlertDialogCancel>
                        <Button type="button" onClick={confirmarIndividual} disabled={submitting}>
                            {submitting ? <Loader2 className="mr-2 size-4 animate-spin" /> : null}
                            Confirmar inscripción
                        </Button>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </div>
    );
}
