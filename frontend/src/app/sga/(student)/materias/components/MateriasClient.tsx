'use client';

import { useState } from 'react';
import type { ReactNode } from 'react';
import Link from 'next/link';
import {
  AlertTriangle,
  BookOpen,
  CalendarX2,
  Check,
  CheckCircle2,
  Clock3,
  Download,
  ExternalLink,
  FileText,
  Loader2,
  Plus,
  UserRound,
  Users,
  X,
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
import { cn } from '@/lib/utils';
import { checkoutMateriasAction } from '../actions';
import type {
  ClaseDisponible,
  MateriaBloqueada,
  MateriaDisponible,
  OrdenInscripcionMateria,
  PeriodoInscripcion,
} from '../types';

interface MateriasClientProps {
  materias: MateriaDisponible[];
  bloqueadas?: MateriaBloqueada[];
  inscriptasCount?: number;
  ordenes?: OrdenInscripcionMateria[];
  carreraId: number;
  careerBanner: ReactNode;
  habilitado: boolean;
  motivoBloqueo?: string | null;
  cicloLectivo: number;
  practicaPagada: boolean;
  periodo: PeriodoInscripcion | null;
  initialTab?: 'habilitadas' | 'inhabilitadas';
}

function formatTurno(turno?: string | null): string | null {
  if (!turno) return null;
  const key = turno.trim().toLowerCase();
  const map: Record<string, string> = {
    manana: 'Mañana',
    mañana: 'Mañana',
    tarde: 'Tarde',
    noche: 'Noche',
    vespertino: 'Vespertino',
  };
  return map[key] ?? turno.charAt(0).toUpperCase() + turno.slice(1);
}

export function MateriasClient({
  materias = [],
  bloqueadas = [],
  inscriptasCount = 0,
  ordenes = [],
  carreraId,
  careerBanner,
  habilitado,
  motivoBloqueo = null,
  cicloLectivo,
  practicaPagada,
  periodo,
  initialTab = 'habilitadas',
}: MateriasClientProps) {
  const router = useRouter();
  const [activeTab, setActiveTab] = useState<'habilitadas' | 'inhabilitadas'>(initialTab);
  const [rightTab, setRightTab] = useState<'inscripcion' | 'comprobantes'>('inscripcion');
  const [selectedClauses, setSelectedClauses] = useState<Record<number, number>>({});
  const [carritoIds, setCarritoIds] = useState<number[]>([]);
  const [materiaModal, setMateriaModal] = useState<MateriaDisponible | null>(null);
  const [bloqueadaModal, setBloqueadaModal] = useState<MateriaBloqueada | null>(null);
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
    setRightTab('inscripcion');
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

  const tienePracticaSinPagar =
    habilitado && !practicaPagada && materias.some((m) => m.es_practica_profesional);
  const inscriptasHref = carreraId
    ? `/sga/materias/inscriptas?carrera_id=${carreraId}`
    : '/sga/materias/inscriptas';
  const periodoTexto = periodo?.nombre?.trim() || `Ciclo Lectivo ${cicloLectivo}`;
  const requierePagoPeriodo = Boolean(
    periodo && periodo.modo_cobro !== 'gratuito' && Number(periodo.monto) > 0,
  );
  const ordenesPendientes = ordenes.filter((o) => o.status !== 'approved');

  return (
    <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
      {/* Columna izquierda (~65% -> 8 cols) */}
      <div className="space-y-5 lg:col-span-8">
        {careerBanner}

        {ordenesPendientes.length > 0 && (
          <div
            role="region"
            aria-label="Inscripciones a materias pendientes de pago"
            className="space-y-2.5"
          >
            {ordenesPendientes.map((orden) => {
              const nombres = (orden.items ?? [])
                .map((it) => it.materia?.nombre)
                .filter((n): n is string => Boolean(n));

              return (
                <div
                  key={orden.id}
                  className="flex flex-col gap-3 rounded-[20px] border border-border border-l-4 border-l-warning bg-card p-4 shadow-2xs sm:flex-row sm:items-center sm:justify-between"
                >
                  <div className="min-w-0 space-y-1">
                    <div className="flex flex-wrap items-center gap-2">
                      <Clock3 className="size-4 shrink-0 text-warning" aria-hidden="true" />
                      <p className="text-sm font-semibold text-foreground">
                        Inscripción pendiente de pago ·{' '}
                        {orden.periodo_inscripcion?.nombre || periodoTexto}
                      </p>
                      {Number(orden.monto) > 0 && (
                        <span className="rounded-full bg-muted px-2.5 py-0.5 text-xs font-semibold tabular-nums text-primary">
                          ${Number(orden.monto).toLocaleString('es-AR')}
                        </span>
                      )}
                    </div>
                    <p className="text-xs leading-5 text-muted-foreground">
                      <strong className="font-semibold text-foreground">
                        Materias ({nombres.length || 1}):
                      </strong>{' '}
                      {nombres.join(', ') || `Orden #${orden.id}`} — Si saliste de Mercado Pago sin
                      completar el pago, podés reintentarlo desde acá sin duplicar la orden.
                    </p>
                  </div>

                  {orden.checkout_url && (
                    <a
                      href={orden.checkout_url}
                      className="inline-flex h-9 shrink-0 items-center justify-center gap-1.5 rounded-full bg-primary px-4 text-xs font-semibold text-primary-foreground transition-colors motion-reduce:transition-none hover:bg-primary-container focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    >
                      <ExternalLink className="size-3.5" aria-hidden="true" />
                      Reintentar pago
                    </a>
                  )}
                </div>
              );
            })}
          </div>
        )}

        {/* Una sola línea compacta de estado */}
        <div className="flex flex-wrap items-center gap-x-3 gap-y-2 px-1 text-sm text-muted-foreground">
          <span>
            Período: <strong className="font-semibold text-foreground">{periodoTexto}</strong>
          </span>
          <span aria-hidden="true" className="text-border-strong">
            ·
          </span>
          <span className="inline-flex items-center gap-2">
            <span>Inscripción:</span>
            <Badge variant={habilitado ? 'success' : 'warning'} className="text-[11px]">
              {habilitado ? 'HABILITADA' : 'CERRADA'}
            </Badge>
          </span>
          <span aria-hidden="true" className="text-border-strong">
            ·
          </span>
          <span>
            Disponibles:{' '}
            <strong className="font-semibold tabular-nums text-foreground">
              {materias.length}
            </strong>
          </span>
        </div>

        {tienePracticaSinPagar && (
          <div className="flex items-start gap-3 rounded-[20px] border border-border border-l-4 border-l-warning bg-card p-4 text-sm shadow-2xs">
            <AlertTriangle className="mt-0.5 size-4 shrink-0 text-warning" aria-hidden="true" />
            <p className="text-xs leading-5 text-muted-foreground">
              <strong className="font-semibold text-foreground">
                Práctica profesional pendiente de pago:
              </strong>{' '}
              podés inscribirte ahora, pero deberás abonarla en Administración antes de las prácticas y calificación final.
            </p>
          </div>
        )}

        {/* 3 pestañas horizontales con subrayado inferior y contador circular */}
        <div
          className="flex items-center gap-5 overflow-x-auto border-b border-border sm:gap-6"
          role="tablist"
          aria-label="Estado de materias"
        >
          <button
            type="button"
            role="tab"
            aria-selected={activeTab === 'habilitadas'}
            onClick={() => setActiveTab('habilitadas')}
            className={cn(
              'inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2 pb-2.5 text-sm font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
              activeTab === 'habilitadas'
                ? 'border-primary text-primary'
                : 'border-transparent text-muted-foreground hover:text-foreground',
            )}
          >
            <span>Habilitadas</span>
            <span
              className={cn(
                'inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full px-1.5 text-[11px] font-semibold leading-none tabular-nums',
                activeTab === 'habilitadas'
                  ? 'bg-primary text-primary-foreground'
                  : 'bg-muted text-muted-foreground',
              )}
            >
              {materias.length}
            </span>
          </button>

          <button
            type="button"
            role="tab"
            aria-selected={activeTab === 'inhabilitadas'}
            onClick={() => setActiveTab('inhabilitadas')}
            className={cn(
              'inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2 pb-2.5 text-sm font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
              activeTab === 'inhabilitadas'
                ? 'border-primary text-primary'
                : 'border-transparent text-muted-foreground hover:text-foreground',
            )}
          >
            <span>Inhabilitadas</span>
            <span
              className={cn(
                'inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full px-1.5 text-[11px] font-semibold leading-none tabular-nums',
                activeTab === 'inhabilitadas'
                  ? 'bg-primary text-primary-foreground'
                  : 'bg-muted text-muted-foreground',
              )}
            >
              {bloqueadas.length}
            </span>
          </button>

          <Link
            href={inscriptasHref}
            className="inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2 border-transparent pb-2.5 text-sm font-semibold text-muted-foreground transition-colors motion-reduce:transition-none hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
          >
            <span>Materias inscriptas</span>
            <span className="inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-muted px-1.5 text-[11px] font-semibold leading-none tabular-nums text-muted-foreground">
              {inscriptasCount}
            </span>
          </Link>
        </div>

        {/* Contenido según pestaña */}
        {!habilitado && activeTab === 'habilitadas' ? (
          <section className="flex flex-col items-start gap-4 rounded-[20px] border border-border border-l-4 border-l-warning bg-card p-6 shadow-2xs sm:flex-row sm:items-center">
            <span className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-warning-container text-on-warning-container">
              <CalendarX2 className="size-5" aria-hidden="true" />
            </span>
            <div className="space-y-1">
              <h2 className="font-display text-lg text-foreground">Inscripción no habilitada</h2>
              <p className="text-sm leading-6 text-muted-foreground">
                {motivoBloqueo ||
                  'Las materias estarán disponibles cuando Administración habilite el próximo período y matrícula.'}
              </p>
            </div>
          </section>
        ) : activeTab === 'habilitadas' ? (
          <section key="habilitadas" aria-label="Materias disponibles" className="sga-panel-enter">
            {materias.length === 0 ? (
              <div className="rounded-[20px] border border-dashed border-border bg-card px-6 py-12 text-center">
                <BookOpen className="mx-auto size-7 text-muted-foreground/50" aria-hidden="true" />
                <p className="mt-3 text-sm font-medium text-foreground">
                  No hay materias disponibles para inscribirse
                </p>
                <p className="mt-1 text-xs text-muted-foreground">
                  Ya registraste las materias habilitadas de este período.
                </p>
              </div>
            ) : (
              <div className="grid grid-cols-1 gap-3.5 md:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                {materias.map((materia) => {
                  const clases = materia.clases_disponibles ?? [];
                  const enCarrito = carritoIds.includes(materia.materia_id);
                  const bloqueadaOrden = Boolean(materia.en_orden_pendiente);
                  const eyebrow = [
                    materia.modulo || `${materia.anio}° Año`,
                    materia.regimen || null,
                  ]
                    .filter(Boolean)
                    .join(' · ');
                  const subtitle = [
                    materia.codigo || null,
                    materia.regimen_aprobacion || null,
                  ]
                    .filter(Boolean)
                    .join(' · ');
                  const comisionLabel =
                    clases.length === 0
                      ? 'Sin comisión habilitada'
                      : bloqueadaOrden
                        ? 'En orden pendiente de pago'
                        : clases.length > 1
                          ? `${clases.length} comisiones disponibles`
                          : clases[0]?.curso_nombre || 'Comisión habilitada';

                  return (
                    <article
                      key={materia.materia_id}
                      className={cn(
                        'sga-card-interactive flex flex-col justify-between gap-3.5 rounded-[20px] border bg-card p-5 shadow-2xs',
                        enCarrito
                          ? 'border-secondary'
                          : 'border-border hover:border-border-strong',
                      )}
                    >
                      <div className="space-y-2.5">
                        <div className="flex items-start justify-between gap-3">
                          <div className="min-w-0 space-y-1">
                            <span className="block truncate text-xs font-semibold text-secondary">
                              {eyebrow}
                            </span>
                            <h3 className="text-sm font-semibold leading-snug text-foreground">
                              {materia.nombre}
                            </h3>
                            <p className="truncate text-xs text-muted-foreground">
                              {subtitle || 'Regular'}
                            </p>
                          </div>

                          <div className="shrink-0">
                            {materia.es_recursada ? (
                              <Badge variant="warning" className="text-[11px]">
                                Recursada
                              </Badge>
                            ) : materia.es_practica_profesional ? (
                              <Badge variant="info" className="text-[11px]">
                                Práctica
                              </Badge>
                            ) : (
                              <Badge variant="success" className="text-[11px]">
                                Disponible
                              </Badge>
                            )}
                          </div>
                        </div>

                        <p className="truncate text-xs text-muted-foreground">{comisionLabel}</p>
                      </div>

                      {clases.length > 0 && !bloqueadaOrden && (
                        <div className="flex flex-wrap items-center justify-between gap-2 border-t border-border/60 pt-3">
                          <button
                            type="button"
                            onClick={() => toggleCarrito(materia.materia_id)}
                            aria-label={
                              enCarrito
                                ? `Quitar ${materia.nombre} de la selección`
                                : `Sumar ${materia.nombre} a la selección`
                            }
                            aria-pressed={enCarrito}
                            className={cn(
                              'inline-flex h-9 shrink-0 items-center justify-center gap-1.5 rounded-full border px-3 text-xs font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                              enCarrito
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'border-border-strong bg-card text-primary hover:bg-muted',
                            )}
                          >
                            {enCarrito ? (
                              <Check className="size-3.5" aria-hidden="true" />
                            ) : (
                              <Plus className="size-3.5" aria-hidden="true" />
                            )}
                            <span>{enCarrito ? 'En carrito' : 'Carrito'}</span>
                          </button>

                          <Button
                            type="button"
                            size="sm"
                            onClick={() => setMateriaModal(materia)}
                            className="shrink-0"
                          >
                            Elegir materia
                          </Button>
                        </div>
                      )}
                    </article>
                  );
                })}
              </div>
            )}
          </section>
        ) : (
          <section key="inhabilitadas" aria-label="Materias inhabilitadas" className="sga-panel-enter">
            {bloqueadas.length === 0 ? (
              <div className="rounded-[20px] border border-dashed border-border bg-card px-6 py-12 text-center">
                <p className="text-sm font-medium text-foreground">
                  No tenés materias bloqueadas por correlativas
                </p>
                <p className="mt-1 text-xs text-muted-foreground">
                  Tus correlativas están al día para este período.
                </p>
              </div>
            ) : (
              <div className="grid grid-cols-1 gap-3.5 md:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                {bloqueadas.map((b) => (
                  <article
                    key={b.materia_id}
                    className="flex items-center justify-between gap-3 rounded-[20px] border border-border bg-card p-5 shadow-2xs"
                  >
                    <div className="min-w-0 space-y-1">
                      <span className="block truncate text-xs font-semibold text-secondary">
                        {b.modulo || (b.anio ? `${b.anio}° Año` : 'Plan vigente')}
                      </span>
                      <h3 className="text-sm font-semibold leading-snug text-foreground">
                        {b.nombre}
                      </h3>
                      <p className="truncate text-xs text-muted-foreground">
                        Falta correlativa
                      </p>
                    </div>

                    <button
                      type="button"
                      onClick={() => setBloqueadaModal(b)}
                      aria-label={`Ver motivo de inhabilitación de ${b.nombre}`}
                      className="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-warning-container text-sm font-bold text-on-warning-container transition-colors motion-reduce:transition-none hover:opacity-85 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    >
                      !
                    </button>
                  </article>
                ))}
              </div>
            )}
          </section>
        )}
      </div>

      {/* Columna derecha (~35% -> 4 cols): Carrito + Comprobantes persistidos */}
      <aside aria-label="Resumen de inscripción" className="lg:sticky lg:top-6 lg:col-span-4 lg:pt-5">
        <div className="flex flex-col gap-4 rounded-[20px] border border-border bg-card p-5 shadow-2xs">
          <div
            className="flex items-center gap-5 overflow-x-auto border-b border-border"
            role="tablist"
            aria-label="Panel lateral de inscripción"
          >
            <button
              type="button"
              role="tab"
              aria-selected={rightTab === 'inscripcion'}
              onClick={() => setRightTab('inscripcion')}
              className={cn(
                'inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2 pb-2.5 text-sm font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                rightTab === 'inscripcion'
                  ? 'border-primary text-primary'
                  : 'border-transparent text-muted-foreground hover:text-foreground',
              )}
            >
              <span>Mi carrito</span>
              <span
                key={carritoIds.length}
                className={cn(
                  'sga-badge-pop inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full px-1.5 text-[11px] font-semibold leading-none tabular-nums',
                  rightTab === 'inscripcion'
                    ? 'bg-primary text-primary-foreground'
                    : 'bg-muted text-muted-foreground',
                )}
              >
                {carritoIds.length}
              </span>
            </button>

            <button
              type="button"
              role="tab"
              aria-selected={rightTab === 'comprobantes'}
              onClick={() => setRightTab('comprobantes')}
              className={cn(
                'inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2 pb-2.5 text-sm font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                rightTab === 'comprobantes'
                  ? 'border-primary text-primary'
                  : 'border-transparent text-muted-foreground hover:text-foreground',
              )}
            >
              <span>Comprobantes</span>
              <span
                className={cn(
                  'inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full px-1.5 text-[11px] font-semibold leading-none tabular-nums',
                  rightTab === 'comprobantes'
                    ? 'bg-primary text-primary-foreground'
                    : 'bg-muted text-muted-foreground',
                )}
              >
                {ordenes.length}
              </span>
            </button>
          </div>

          {rightTab === 'inscripcion' ? (
            carritoIds.length === 0 ? (
              <div className="flex flex-col items-center px-4 py-10 text-center">
                <span className="flex size-12 items-center justify-center rounded-full bg-secondary-container/20 text-secondary">
                  <BookOpen className="size-5" aria-hidden="true" />
                </span>
                <p className="mt-3 text-sm font-medium text-foreground">
                  No tenés materias seleccionadas.
                </p>
                <p className="mt-1 text-xs text-muted-foreground">
                  Tocá + para agrupar varias materias o elegí una directamente.
                </p>
              </div>
            ) : (
              <div className="space-y-4">
                <div className="space-y-2">
                  {carritoIds.map((id) => {
                    const mat = materias.find((m) => m.materia_id === id);
                    if (!mat) return null;
                    const clase = resolverClaseParaMateria(mat);
                    return (
                      <div
                        key={id}
                        className="sga-item-enter flex items-center justify-between gap-2 rounded-xl bg-muted px-3.5 py-3"
                      >
                        <div className="min-w-0">
                          <p className="truncate text-sm font-semibold text-foreground">
                            {mat.nombre}
                          </p>
                          <p className="truncate text-xs text-muted-foreground">
                            {clase?.curso_nombre || 'Comisión seleccionada'}
                            {clase?.turno ? ` · ${formatTurno(clase.turno)}` : ''}
                          </p>
                        </div>
                        <button
                          type="button"
                          onClick={() => toggleCarrito(id)}
                          aria-label={`Quitar ${mat.nombre}`}
                          className="inline-flex size-9 shrink-0 items-center justify-center rounded-full text-muted-foreground transition-colors motion-reduce:transition-none hover:bg-card hover:text-destructive focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        >
                          <X className="size-4" aria-hidden="true" />
                        </button>
                      </div>
                    );
                  })}
                </div>

                {periodo && periodo.modo_cobro !== 'gratuito' && Number(periodo.monto) > 0 && (
                  <div className="flex items-center justify-between border-t border-border pt-3 text-sm">
                    <span className="text-muted-foreground">Arancel de referencia</span>
                    <span className="font-semibold tabular-nums text-primary">
                      ${Number(periodo.monto).toLocaleString('es-AR')}
                    </span>
                  </div>
                )}

                <p className="text-xs leading-5 text-muted-foreground">
                  Al acreditar el pago, el comprobante oficial de inscripción quedará guardado en tu cuenta.
                </p>

                <Button
                  type="button"
                  onClick={confirmarCarrito}
                  disabled={submitting}
                  className="w-full"
                >
                  {submitting ? (
                    <Loader2 className="size-4 animate-spin" aria-hidden="true" />
                  ) : null}
                  {requierePagoPeriodo
                    ? `Pagar con Mercado Pago (${carritoIds.length})`
                    : `Confirmar inscripción (${carritoIds.length})`}
                </Button>
              </div>
            )
          ) : ordenes.length === 0 ? (
            <div className="flex flex-col items-center px-4 py-10 text-center">
              <span className="flex size-12 items-center justify-center rounded-full bg-muted text-muted-foreground">
                <FileText className="size-5" aria-hidden="true" />
              </span>
              <p className="mt-3 text-sm font-medium text-foreground">Sin comprobantes aún</p>
              <p className="mt-1 text-xs text-muted-foreground">
                Tus fichas PDF aparecerán acá al confirmar una inscripción.
              </p>
            </div>
          ) : (
            <div className="space-y-2.5">
              {ordenes.map((orden) => {
                const approved = orden.status === 'approved';
                return (
                  <div
                    key={orden.id}
                    className="space-y-2.5 rounded-xl bg-muted p-3.5"
                  >
                    <div className="flex items-start justify-between gap-2">
                      <p className="line-clamp-2 text-xs font-semibold text-foreground">
                        {(orden.items ?? [])
                          .map((i) => i.materia?.nombre)
                          .filter(Boolean)
                          .join(', ') || `Orden #${orden.id}`}
                      </p>
                      <Badge variant={approved ? 'success' : 'warning'} className="shrink-0 text-[10px]">
                        {approved ? (
                          <CheckCircle2 className="size-3" aria-hidden="true" />
                        ) : (
                          <Clock3 className="size-3" aria-hidden="true" />
                        )}
                        {approved ? 'Aprobada' : 'Pendiente'}
                      </Badge>
                    </div>

                    {approved ? (
                      <a
                        href={`/sga/materias/comprobante/${orden.public_token}`}
                        className="inline-flex h-8 w-full items-center justify-center gap-1.5 rounded-full border border-border-strong bg-card px-3 text-xs font-semibold text-primary transition-colors motion-reduce:transition-none hover:bg-background"
                      >
                        <Download className="size-3.5" aria-hidden="true" />
                        Descargar ficha PDF
                      </a>
                    ) : orden.checkout_url ? (
                      <a
                        href={orden.checkout_url}
                        className="inline-flex h-8 w-full items-center justify-center gap-1.5 rounded-full bg-primary px-3 text-xs font-semibold text-primary-foreground transition-colors motion-reduce:transition-none hover:bg-primary-container"
                      >
                        <ExternalLink className="size-3.5" aria-hidden="true" />
                        Pagar en Mercado Pago
                      </a>
                    ) : null}
                  </div>
                );
              })}
            </div>
          )}
        </div>
      </aside>

      {/* Modal confirmar inscripción individual (con selector de comisión por divulgación progresiva) */}
      <AlertDialog open={materiaModal !== null} onOpenChange={(open) => !open && setMateriaModal(null)}>
        <AlertDialogContent className="rounded-[20px]">
          <AlertDialogHeader>
            <AlertDialogTitle className="font-display font-normal">
              Confirmar inscripción
            </AlertDialogTitle>
            <AlertDialogDescription>
              Vas a inscribirte a <strong>{materiaModal?.nombre}</strong> en{' '}
              <strong>modalidad Regular</strong>.
            </AlertDialogDescription>
          </AlertDialogHeader>

          {materiaModal && (materiaModal.clases_disponibles ?? []).length > 0 && (
            <div className="space-y-2 py-1">
              <p className="text-xs font-semibold text-muted-foreground">
                {(materiaModal.clases_disponibles ?? []).length > 1
                  ? 'Elegí tu comisión'
                  : 'Comisión asignada'}
              </p>
              <div
                className="space-y-2"
                role="radiogroup"
                aria-label={`Comisiones para ${materiaModal.nombre}`}
              >
                {(materiaModal.clases_disponibles ?? []).map((c) => {
                  const seleccionada = resolverClaseParaMateria(materiaModal);
                  const isSelected = seleccionada?.clase_id === c.clase_id;
                  return (
                    <label
                      key={c.clase_id}
                      className={cn(
                        'flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition-colors motion-reduce:transition-none',
                        isSelected
                          ? 'border-primary bg-muted'
                          : 'border-border bg-card hover:border-secondary',
                      )}
                    >
                      <input
                        type="radio"
                        name={`modal-comision-${materiaModal.materia_id}`}
                        value={c.clase_id}
                        checked={isSelected}
                        onChange={() =>
                          setSelectedClauses((prev) => ({
                            ...prev,
                            [materiaModal.materia_id]: c.clase_id,
                          }))
                        }
                        className="mt-1 accent-primary"
                      />
                      <div className="min-w-0 flex-1 space-y-1">
                        <p className="truncate text-sm font-semibold text-foreground">
                          {c.curso_nombre || `Comisión #${c.clase_id}`}
                          {c.turno ? ` · Turno ${formatTurno(c.turno)}` : ''}
                        </p>
                        <div className="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground">
                          {c.docente ? (
                            <span className="inline-flex items-center gap-1">
                              <UserRound className="size-3.5 text-secondary" aria-hidden="true" />
                              {c.docente}
                            </span>
                          ) : null}
                          {typeof c.cupo_maximo === 'number' && c.cupo_maximo > 0 ? (
                            <span className="inline-flex items-center gap-1 tabular-nums">
                              <Users className="size-3.5 text-secondary" aria-hidden="true" />
                              {c.inscriptos_count ?? 0}/{c.cupo_maximo} cupos
                            </span>
                          ) : null}
                        </div>
                      </div>
                    </label>
                  );
                })}
              </div>
            </div>
          )}

          <AlertDialogFooter>
            <AlertDialogCancel className="rounded-full" disabled={submitting}>
              Cancelar
            </AlertDialogCancel>
            <Button type="button" onClick={confirmarIndividual} disabled={submitting}>
              {submitting ? <Loader2 className="size-4 animate-spin" aria-hidden="true" /> : null}
              Confirmar inscripción
            </Button>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>

      {/* Modal detalle de materia inhabilitada (patrón Siglo 21) */}
      <AlertDialog
        open={bloqueadaModal !== null}
        onOpenChange={(open) => !open && setBloqueadaModal(null)}
      >
        <AlertDialogContent className="rounded-[20px]">
          <AlertDialogHeader>
            <AlertDialogTitle className="font-display font-normal">
              Materia inhabilitada para inscripción
            </AlertDialogTitle>
            <AlertDialogDescription>
              {bloqueadaModal?.nombre}
            </AlertDialogDescription>
          </AlertDialogHeader>

          <div className="rounded-xl border border-border border-l-4 border-l-warning bg-muted/60 p-4 text-sm text-foreground">
            <p className="text-xs font-semibold text-muted-foreground">Correlativas requeridas</p>
            <ul className="mt-2 space-y-1.5 text-sm">
              {(bloqueadaModal?.correlativas_faltantes ?? []).map((c, idx) => (
                <li key={`${c.nombre}-${idx}`} className="flex items-center justify-between gap-2">
                  <span className="font-medium text-foreground">{c.nombre}</span>
                  <Badge variant="warning" className="shrink-0 text-[11px]">
                    {c.condicion}
                  </Badge>
                </li>
              ))}
            </ul>
          </div>

          <AlertDialogFooter>
            <AlertDialogCancel className="rounded-full">Cerrar</AlertDialogCancel>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>
    </div>
  );
}
