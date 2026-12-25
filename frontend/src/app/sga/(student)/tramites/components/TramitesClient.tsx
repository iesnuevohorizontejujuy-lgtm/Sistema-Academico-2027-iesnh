'use client';

import { useMemo, useState } from 'react';
import { useRouter } from 'next/navigation';
import {
  AlertCircle,
  Bus,
  CheckCircle2,
  Clock3,
  Download,
  ExternalLink,
  FileBadge,
  FileCheck2,
  FileText,
  Info,
  Loader2,
  Send,
} from 'lucide-react';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { crearTramiteAction, subsanarTramiteAction } from '../actions';
import type { CarreraTramite, TipoTramiteV2, TramiteAcademicoV2 } from '../types';

interface TramitesClientProps {
  tipos: TipoTramiteV2[];
  tramites: TramiteAcademicoV2[];
  carreras: CarreraTramite[];
  defaultDomicilio?: string;
  defaultLocalidad?: string;
}

type FiltroCatalogo = 'todos' | 'transporte' | 'certificados';

const ESTADO_TRAMITE_LABELS: Record<string, string> = {
  solicitado: 'Solicitado',
  pendiente_pago: 'Pendiente de pago',
  en_revision: 'En revisión',
  observado: 'Observado',
  cargado_en_plataforma: 'Cargado en plataforma',
  aprobado: 'Aprobado',
  listo_para_retirar: 'Listo para retirar',
  entregado: 'Entregado',
  rechazado: 'Rechazado',
};

function formatEstadoTramite(estado?: string): string {
  if (!estado) return 'Sin estado';
  return ESTADO_TRAMITE_LABELS[estado] ?? estado.replaceAll('_', ' ');
}

function estadoBadgeVariant(estado: string): 'success' | 'info' | 'destructive' | 'warning' {
  if (['aprobado', 'entregado'].includes(estado)) {
    return 'success';
  }
  if (['cargado_en_plataforma', 'listo_para_retirar'].includes(estado)) {
    return 'info';
  }
  if (['observado', 'rechazado'].includes(estado)) {
    return 'destructive';
  }
  return 'warning';
}

function esTransporte(codigo?: string) {
  return codigo === 'begu' || codigo === 'begup';
}

function TramiteIcon({ codigo }: { codigo?: string }) {
  if (esTransporte(codigo)) {
    return <Bus className="size-4" aria-hidden="true" />;
  }
  if (codigo?.includes('analitico') || codigo?.includes('titulo')) {
    return <FileBadge className="size-4" aria-hidden="true" />;
  }
  return <FileCheck2 className="size-4" aria-hidden="true" />;
}

export function TramitesClient({
  tipos,
  tramites,
  carreras,
  defaultDomicilio = '',
  defaultLocalidad = '',
}: TramitesClientProps) {
  const router = useRouter();
  const [tipoSeleccionado, setTipoSeleccionado] = useState<TipoTramiteV2 | null>(null);
  const [tramiteSubsanar, setTramiteSubsanar] = useState<TramiteAcademicoV2 | null>(null);
  const [tramiteDetalle, setTramiteDetalle] = useState<TramiteAcademicoV2 | null>(null);
  const [carreraId, setCarreraId] = useState<string>(carreras[0] ? String(carreras[0].id) : '');
  const [domicilio, setDomicilio] = useState(defaultDomicilio);
  const [localidad, setLocalidad] = useState(defaultLocalidad);
  const [lineaTransporte, setLineaTransporte] = useState('');
  const [tramo, setTramo] = useState('');
  const [destinatario, setDestinatario] = useState('');
  const [observaciones, setObservaciones] = useState('');
  const [comentarioSubsanar, setComentarioSubsanar] = useState('');
  const [loading, setLoading] = useState(false);
  const [loadingBeguCodigo, setLoadingBeguCodigo] = useState<string | null>(null);
  const [beguChecked, setBeguChecked] = useState<Record<string, boolean>>({});
  const [filtroCatalogo, setFiltroCatalogo] = useState<FiltroCatalogo>('todos');

  const inscripcionesActivasPorCodigo = useMemo(() => {
    const map = new Map<string, TramiteAcademicoV2>();
    for (const t of tramites) {
      const codigo = t.tipo_tramite?.codigo;
      if (!codigo) continue;
      if (['entregado', 'rechazado'].includes(t.estado)) continue;
      if (!map.has(codigo)) {
        map.set(codigo, t);
      }
    }
    return map;
  }, [tramites]);

  const confirmarInscripcionBegu = async (tipo: TipoTramiteV2) => {
    if (!carreraId) {
      toast.error('Seleccioná una carrera activa.');
      return;
    }

    setLoadingBeguCodigo(tipo.codigo);
    const result = await crearTramiteAction({
      codigo: tipo.codigo,
      carrera_id: Number(carreraId),
      datos_solicitud: {},
    });
    setLoadingBeguCodigo(null);

    if (!result.success) {
      toast.error(result.error || 'No se pudo registrar tu inscripción al beneficio.');
      return;
    }

    setBeguChecked((prev) => ({ ...prev, [tipo.codigo]: false }));
    toast.success(`Inscripción a ${tipo.codigo.toUpperCase()} registrada en la nómina.`);
    router.refresh();
  };

  const counts = useMemo(() => {
    const transporte = tipos.filter((t) => esTransporte(t.codigo)).length;
    const certificados = tipos.length - transporte;
    return { todos: tipos.length, transporte, certificados };
  }, [tipos]);

  const tiposFiltrados = useMemo(() => {
    return tipos.filter((tipo) => {
      if (filtroCatalogo === 'transporte') return esTransporte(tipo.codigo);
      if (filtroCatalogo === 'certificados') return !esTransporte(tipo.codigo);
      return true;
    });
  }, [filtroCatalogo, tipos]);

  const abrirSolicitud = (tipo: TipoTramiteV2) => {
    setTipoSeleccionado(tipo);
    setDomicilio(defaultDomicilio);
    setLocalidad(defaultLocalidad);
    setLineaTransporte('');
    setTramo('');
    setDestinatario('');
    setObservaciones('');
  };

  const abrirSubsanacion = (tramite: TramiteAcademicoV2) => {
    const datos = (tramite.datos_solicitud ?? {}) as Record<string, unknown>;
    setTramiteSubsanar(tramite);
    setDomicilio(String(datos.domicilio ?? defaultDomicilio));
    setLocalidad(String(datos.localidad ?? defaultLocalidad));
    setLineaTransporte(String(datos.linea_transporte ?? ''));
    setTramo(String(datos.tramo ?? ''));
    setDestinatario(String(datos.destinatario ?? ''));
    setObservaciones(String(datos.observaciones ?? ''));
    setComentarioSubsanar('');
  };

  const enviarSolicitud = async () => {
    if (!tipoSeleccionado || !carreraId) {
      toast.error('Seleccioná una carrera activa.');
      return;
    }

    const datos: Record<string, string> = {};
    if (domicilio.trim()) datos.domicilio = domicilio.trim();
    if (localidad.trim()) datos.localidad = localidad.trim();
    if (lineaTransporte.trim()) datos.linea_transporte = lineaTransporte.trim();
    if (tramo.trim()) datos.tramo = tramo.trim();
    if (destinatario.trim()) datos.destinatario = destinatario.trim();
    if (observaciones.trim()) datos.observaciones = observaciones.trim();

    setLoading(true);
    const result = await crearTramiteAction({
      codigo: tipoSeleccionado.codigo,
      carrera_id: Number(carreraId),
      datos_solicitud: datos,
    });
    setLoading(false);

    if (!result.success) {
      toast.error(result.error || 'No se pudo iniciar el trámite.');
      return;
    }

    setTipoSeleccionado(null);

    if (result.tramite?.checkout_url) {
      toast.info('Redirigiendo a Mercado Pago para abonar el arancel…');
      window.location.assign(result.tramite.checkout_url);
      return;
    }

    toast.success(`Solicitud ${result.tramite?.codigo_seguimiento ?? ''} registrada correctamente.`);
    router.refresh();
  };

  const enviarSubsanacion = async () => {
    if (!tramiteSubsanar) return;

    const datos: Record<string, string> = {};
    if (domicilio.trim()) datos.domicilio = domicilio.trim();
    if (localidad.trim()) datos.localidad = localidad.trim();
    if (lineaTransporte.trim()) datos.linea_transporte = lineaTransporte.trim();
    if (tramo.trim()) datos.tramo = tramo.trim();
    if (destinatario.trim()) datos.destinatario = destinatario.trim();
    if (observaciones.trim()) datos.observaciones = observaciones.trim();

    setLoading(true);
    const result = await subsanarTramiteAction(
      tramiteSubsanar.public_token,
      datos,
      comentarioSubsanar.trim() || undefined,
    );
    setLoading(false);

    if (!result.success) {
      toast.error(result.error || 'No se pudo enviar la subsanación.');
      return;
    }

    setTramiteSubsanar(null);
    toast.success('Subsanación enviada a Preceptoría.');
    router.refresh();
  };

  const catalogTabs: Array<{ key: FiltroCatalogo; label: string; count: number }> = [
    { key: 'todos', label: 'Todos', count: counts.todos },
    ...(counts.transporte > 0
      ? [{ key: 'transporte' as const, label: 'Transporte y BEGU', count: counts.transporte }]
      : []),
    ...(counts.certificados > 0
      ? [{ key: 'certificados' as const, label: 'Certificados', count: counts.certificados }]
      : []),
  ];

  return (
    <div className="space-y-6">
      {/* Split minimalista 65% izquierda (catálogo 2 cols) / 35% derecha (Mis solicitudes unificado) */}
      <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <div className="space-y-5 lg:col-span-8">
          {/* Única fila de pestañas con subrayado inferior y contador */}
          <div
            role="tablist"
            aria-label="Filtrar trámites"
            className="flex items-center gap-5 overflow-x-auto border-b border-border sm:gap-6"
          >
            {catalogTabs.map((tab) => {
              const active = filtroCatalogo === tab.key;
              return (
                <button
                  key={tab.key}
                  type="button"
                  role="tab"
                  aria-selected={active}
                  onClick={() => setFiltroCatalogo(tab.key)}
                  className={cn(
                    'inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2 pb-2.5 text-sm font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                    active
                      ? 'border-primary text-primary'
                      : 'border-transparent text-muted-foreground hover:text-foreground',
                  )}
                >
                  <span>{tab.label}</span>
                  <span
                    className={cn(
                      'inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full px-1.5 text-[11px] font-semibold leading-none tabular-nums',
                      active
                        ? 'bg-primary text-primary-foreground'
                        : 'bg-muted text-muted-foreground',
                    )}
                  >
                    {tab.count}
                  </span>
                </button>
              );
            })}
          </div>

          <section key={filtroCatalogo} aria-label="Trámites disponibles" className="sga-panel-enter">
            {tiposFiltrados.length === 0 ? (
              <div className="rounded-[20px] border border-dashed border-border bg-card px-6 py-10 text-center">
                <p className="text-sm text-muted-foreground">
                  No hay trámites disponibles en esta categoría.
                </p>
              </div>
            ) : (
              <div className="grid grid-cols-1 gap-3.5 md:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                {tiposFiltrados.map((tipo) => {
                  const esPago = tipo.requiere_pago && Number(tipo.monto) > 0;
                  const esBegu = esTransporte(tipo.codigo);
                  const inscripcionBeguActiva = esBegu
                    ? inscripcionesActivasPorCodigo.get(tipo.codigo) ?? null
                    : null;
                  const estaTildado = Boolean(beguChecked[tipo.codigo]);
                  const enviandoBegu = loadingBeguCodigo === tipo.codigo;

                  return (
                    <article
                      key={tipo.id}
                      className={cn(
                        'sga-card-interactive flex flex-col justify-between gap-4 rounded-[20px] border bg-card p-5 shadow-2xs',
                        inscripcionBeguActiva
                          ? 'border-success/50'
                          : estaTildado
                            ? 'border-secondary'
                            : 'border-border hover:border-border-strong',
                      )}
                    >
                      <div className="space-y-2.5">
                        <div className="flex items-start justify-between gap-2">
                          <span className="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-secondary">
                            <TramiteIcon codigo={tipo.codigo} />
                            {tipo.codigo.replaceAll('_', ' ')}
                          </span>
                          {inscripcionBeguActiva ? (
                            <Badge variant="success" className="shrink-0 text-[11px]">
                              <CheckCircle2 className="size-3" aria-hidden="true" />
                              Inscripto
                            </Badge>
                          ) : (
                            <Badge
                              variant={esPago ? 'warning' : 'success'}
                              className="shrink-0 text-[11px] tabular-nums"
                            >
                              {esPago
                                ? `$${Number(tipo.monto).toLocaleString('es-AR')}`
                                : 'Gratuito'}
                            </Badge>
                          )}
                        </div>

                        <h2 className="text-sm font-semibold leading-snug text-foreground">
                          {tipo.nombre}
                        </h2>

                        {tipo.descripcion ? (
                          <p className="line-clamp-2 text-xs leading-5 text-muted-foreground">
                            {tipo.descripcion}
                          </p>
                        ) : null}

                        {esBegu && (
                          <div className="pt-1">
                            {inscripcionBeguActiva ? (
                              <label className="flex items-center gap-2.5 rounded-xl bg-success-container/40 px-3.5 py-2.5 text-xs font-medium text-on-success-container">
                                <input
                                  type="checkbox"
                                  checked
                                  disabled
                                  className="size-4 shrink-0 accent-primary"
                                />
                                <span className="min-w-0 flex-1">
                                  Inscripto en nómina ({inscripcionBeguActiva.estado_label})
                                </span>
                              </label>
                            ) : (
                              <div className="space-y-2.5">
                                <label
                                  htmlFor={`optin-${tipo.codigo}`}
                                  className="flex cursor-pointer items-center gap-2.5 rounded-xl border border-border bg-muted/60 px-3.5 py-2.5 text-xs font-medium text-foreground transition-colors motion-reduce:transition-none hover:border-secondary"
                                >
                                  <input
                                    id={`optin-${tipo.codigo}`}
                                    type="checkbox"
                                    checked={estaTildado}
                                    disabled={carreras.length === 0 || enviandoBegu}
                                    onChange={(e) =>
                                      setBeguChecked((prev) => ({
                                        ...prev,
                                        [tipo.codigo]: e.target.checked,
                                      }))
                                    }
                                    className="size-4 shrink-0 accent-primary"
                                  />
                                  <span>
                                    Inscribirme al beneficio {tipo.codigo.toUpperCase()}
                                  </span>
                                </label>

                                {estaTildado && carreras.length > 1 && (
                                  <select
                                    aria-label={`Carrera para ${tipo.codigo.toUpperCase()}`}
                                    value={carreraId}
                                    onChange={(e) => setCarreraId(e.target.value)}
                                    className="h-9 w-full rounded-xl border border-input bg-card px-3 text-xs text-foreground"
                                  >
                                    {carreras.map((c) => (
                                      <option key={c.id} value={String(c.id)}>
                                        {c.nombre}
                                      </option>
                                    ))}
                                  </select>
                                )}
                              </div>
                            )}
                          </div>
                        )}
                      </div>

                      <footer className="flex items-center justify-between gap-2 border-t border-border/60 pt-3">
                        {esBegu ? (
                          inscripcionBeguActiva ? (
                            <>
                              <span className="truncate font-mono text-[11px] text-muted-foreground">
                                {inscripcionBeguActiva.codigo_seguimiento}
                              </span>
                              <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                onClick={() => setTramiteDetalle(inscripcionBeguActiva)}
                              >
                                Ver estado
                              </Button>
                            </>
                          ) : (
                            <>
                              <span className="text-[11px] text-muted-foreground">
                                Se registran tus datos del legajo
                              </span>
                              <Button
                                type="button"
                                size="sm"
                                disabled={!estaTildado || carreras.length === 0 || enviandoBegu}
                                onClick={() => void confirmarInscripcionBegu(tipo)}
                              >
                                {enviandoBegu ? (
                                  <Loader2 className="size-3.5 animate-spin" aria-hidden="true" />
                                ) : null}
                                Confirmar inscripción
                              </Button>
                            </>
                          )
                        ) : (
                          <div className="flex w-full justify-end">
                            <Button
                              type="button"
                              size="sm"
                              disabled={carreras.length === 0}
                              onClick={() => abrirSolicitud(tipo)}
                            >
                              Solicitar trámite
                            </Button>
                          </div>
                        )}
                      </footer>
                    </article>
                  );
                })}
              </div>
            )}
          </section>
        </div>

        {/* Derecha (~35% -> 4 cols): Mis solicitudes unificado (sin duplicar panel + listado) */}
        <section
          aria-label="Mis solicitudes"
          className="lg:sticky lg:top-6 lg:col-span-4"
        >
          <div className="flex flex-col gap-4 rounded-[20px] border border-border bg-card p-5 shadow-2xs">
            <header className="flex items-center justify-between border-b border-border pb-3">
              <h2 className="font-display text-base text-foreground">Mis solicitudes</h2>
              <span className="inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-primary px-1.5 text-[11px] font-semibold leading-none tabular-nums text-primary-foreground">
                {tramites.length}
              </span>
            </header>

            {tramites.length === 0 ? (
              <div className="flex flex-col items-center px-4 py-8 text-center">
                <span className="flex size-11 items-center justify-center rounded-full bg-secondary-container/20 text-secondary">
                  <FileText className="size-5" aria-hidden="true" />
                </span>
                <p className="mt-3 text-sm font-medium text-foreground">
                  Aún no iniciaste solicitudes.
                </p>
                <p className="mt-1 text-xs text-muted-foreground">
                  Elegí un trámite del listado para comenzar.
                </p>
              </div>
            ) : (
              <div className="space-y-3">
                {tramites.map((tramite) => (
                  <article
                    key={tramite.id}
                    className="space-y-2.5 rounded-xl bg-muted/75 p-4"
                  >
                    <div className="flex items-start justify-between gap-2">
                      <div className="min-w-0">
                        <p className="truncate text-sm font-semibold text-foreground">
                          {tramite.tipo_tramite?.nombre ?? 'Trámite Académico'}
                        </p>
                        <p className="truncate font-mono text-[11px] text-muted-foreground">
                          {tramite.codigo_seguimiento}
                        </p>
                      </div>

                      <div className="flex shrink-0 items-center gap-1.5">
                        <Badge
                          variant={estadoBadgeVariant(tramite.estado)}
                          className="text-[10px]"
                        >
                          {tramite.estado_label}
                        </Badge>
                        <button
                          type="button"
                          onClick={() => setTramiteDetalle(tramite)}
                          aria-label={`Ver seguimiento de ${tramite.tipo_tramite?.nombre ?? tramite.codigo_seguimiento}`}
                          className="inline-flex size-8 items-center justify-center rounded-full text-secondary transition-colors motion-reduce:transition-none hover:bg-card focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        >
                          <Info className="size-4" aria-hidden="true" />
                        </button>
                      </div>
                    </div>

                    {tramite.observaciones_preceptor ? (
                      <p className="flex items-start gap-2 rounded-lg border border-border border-l-4 border-l-destructive bg-error-container/40 px-3 py-2 text-xs text-on-error-container">
                        <AlertCircle className="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
                        <span>{tramite.observaciones_preceptor}</span>
                      </p>
                    ) : null}

                    <div className="flex flex-wrap items-center gap-2">
                      {tramite.estado === 'observado' && (
                        <Button
                          type="button"
                          size="sm"
                          variant="outline"
                          onClick={() => abrirSubsanacion(tramite)}
                          className="h-8 text-xs"
                        >
                          <Send className="size-3.5" aria-hidden="true" /> Subsanar
                        </Button>
                      )}
                      {tramite.checkout_url && tramite.estado === 'pendiente_pago' && (
                        <a
                          href={tramite.checkout_url}
                          className="inline-flex h-8 items-center gap-1.5 rounded-full bg-primary px-3.5 text-xs font-semibold text-primary-foreground transition-colors motion-reduce:transition-none hover:bg-primary-container"
                        >
                          <ExternalLink className="size-3.5" aria-hidden="true" /> Pagar en MP
                        </a>
                      )}
                      {tramite.tiene_pdf && (
                        <a
                          href={`/sga/tramites/${tramite.public_token}/pdf`}
                          className="inline-flex h-8 items-center gap-1.5 rounded-full border border-border-strong bg-card px-3.5 text-xs font-semibold text-primary transition-colors motion-reduce:transition-none hover:bg-background"
                        >
                          <Download className="size-3.5" aria-hidden="true" /> Descargar PDF
                        </a>
                      )}
                    </div>
                  </article>
                ))}
              </div>
            )}
          </div>
        </section>
      </div>

      {/* Modal detalle y seguimiento del trámite (divulgación progresiva) */}
      <AlertDialog
        open={tramiteDetalle !== null}
        onOpenChange={(open) => !open && setTramiteDetalle(null)}
      >
        <AlertDialogContent className="rounded-[20px]">
          <AlertDialogHeader>
            <AlertDialogTitle className="font-display font-normal">
              {tramiteDetalle?.tipo_tramite?.nombre ?? 'Detalle del trámite'}
            </AlertDialogTitle>
            <AlertDialogDescription>
              {[
                tramiteDetalle?.codigo_seguimiento,
                tramiteDetalle?.carrera?.nombre,
                tramiteDetalle?.plan_estudio?.nombre,
              ]
                .filter(Boolean)
                .join(' · ')}
            </AlertDialogDescription>
          </AlertDialogHeader>

          {tramiteDetalle && (
            <div className="space-y-4">
              <div className="flex items-center justify-between rounded-xl bg-muted p-4">
                <span className="text-xs text-muted-foreground">Estado actual</span>
                <Badge variant={estadoBadgeVariant(tramiteDetalle.estado)}>
                  {tramiteDetalle.estado_label}
                </Badge>
              </div>

              {tramiteDetalle.observaciones_preceptor ? (
                <div className="rounded-xl border border-border border-l-4 border-l-destructive bg-error-container/40 p-3.5 text-xs text-on-error-container">
                  <p className="font-semibold">Observación de Preceptoría</p>
                  <p className="mt-1">{tramiteDetalle.observaciones_preceptor}</p>
                </div>
              ) : null}

              {(tramiteDetalle.eventos?.length ?? 0) > 0 && (
                <div className="space-y-2">
                  <p className="text-xs font-semibold text-muted-foreground">
                    Historial de seguimiento
                  </p>
                  <ul className="space-y-2 rounded-xl border border-border p-3.5 text-xs text-muted-foreground">
                    {tramiteDetalle.eventos!.map((ev) => (
                      <li key={ev.id} className="flex items-start gap-2">
                        {ev.estado_nuevo === 'aprobado' || ev.estado_nuevo === 'entregado' ? (
                          <CheckCircle2
                            className="mt-0.5 size-3.5 shrink-0 text-success"
                            aria-hidden="true"
                          />
                        ) : (
                          <Clock3
                            className="mt-0.5 size-3.5 shrink-0 text-secondary"
                            aria-hidden="true"
                          />
                        )}
                        <span>
                          <strong className="font-semibold text-foreground">
                            {formatEstadoTramite(ev.estado_nuevo)}
                          </strong>
                          {ev.comentario ? ` — ${ev.comentario}` : ''}
                        </span>
                      </li>
                    ))}
                  </ul>
                </div>
              )}
            </div>
          )}

          <AlertDialogFooter>
            {tramiteDetalle?.tiene_pdf ? (
              <a
                href={`/sga/tramites/${tramiteDetalle.public_token}/pdf`}
                className="inline-flex h-9 items-center justify-center gap-1.5 rounded-full bg-primary px-4 text-xs font-semibold text-primary-foreground transition-colors motion-reduce:transition-none hover:bg-primary-container"
              >
                <Download className="size-3.5" aria-hidden="true" />
                Descargar PDF
              </a>
            ) : null}
            <AlertDialogCancel className="rounded-full">Cerrar</AlertDialogCancel>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>

      {/* Modal nueva solicitud */}
      <AlertDialog
        open={tipoSeleccionado !== null}
        onOpenChange={(open) => !open && setTipoSeleccionado(null)}
      >
        <AlertDialogContent className="rounded-[20px]">
          <AlertDialogHeader>
            <AlertDialogTitle className="font-display font-normal">
              Solicitar {tipoSeleccionado?.nombre}
            </AlertDialogTitle>
            <AlertDialogDescription>
              Completá los datos requeridos para iniciar tu gestión.
            </AlertDialogDescription>
          </AlertDialogHeader>

          <div className="space-y-3 py-2">
            {carreras.length > 1 && (
              <div className="space-y-1">
                <Label htmlFor="tramite-carrera">Carrera</Label>
                <select
                  id="tramite-carrera"
                  value={carreraId}
                  onChange={(e) => setCarreraId(e.target.value)}
                  className="h-10 w-full rounded-[10px] border border-input bg-card px-3 text-sm"
                >
                  {carreras.map((c) => (
                    <option key={c.id} value={String(c.id)}>
                      {c.nombre}
                    </option>
                  ))}
                </select>
              </div>
            )}

            {esTransporte(tipoSeleccionado?.codigo) && (
              <>
                <div className="space-y-1">
                  <Label htmlFor="tramite-domicilio">Domicilio actual</Label>
                  <Input
                    id="tramite-domicilio"
                    value={domicilio}
                    onChange={(e) => setDomicilio(e.target.value)}
                  />
                </div>
                <div className="space-y-1">
                  <Label htmlFor="tramite-localidad">Localidad</Label>
                  <Input
                    id="tramite-localidad"
                    value={localidad}
                    onChange={(e) => setLocalidad(e.target.value)}
                  />
                </div>
                <div className="space-y-1">
                  <Label htmlFor="tramite-linea">Línea / Empresa de transporte</Label>
                  <Input
                    id="tramite-linea"
                    value={lineaTransporte}
                    onChange={(e) => setLineaTransporte(e.target.value)}
                  />
                </div>
                <div className="space-y-1">
                  <Label htmlFor="tramite-tramo">Tramo / Recorrido</Label>
                  <Input
                    id="tramite-tramo"
                    value={tramo}
                    onChange={(e) => setTramo(e.target.value)}
                  />
                </div>
              </>
            )}

            {tipoSeleccionado?.codigo === 'certificado_regular' && (
              <div className="space-y-1">
                <Label htmlFor="tramite-destinatario">Para ser presentado ante (opcional)</Label>
                <Input
                  id="tramite-destinatario"
                  placeholder="Ej. ANSES / Empleador / Obra Social"
                  value={destinatario}
                  onChange={(e) => setDestinatario(e.target.value)}
                />
              </div>
            )}

            <div className="space-y-1">
              <Label htmlFor="tramite-obs">Observaciones adicionales (opcional)</Label>
              <Input
                id="tramite-obs"
                value={observaciones}
                onChange={(e) => setObservaciones(e.target.value)}
              />
            </div>
          </div>

          <AlertDialogFooter>
            <AlertDialogCancel className="rounded-full" disabled={loading}>
              Cancelar
            </AlertDialogCancel>
            <Button type="button" onClick={enviarSolicitud} disabled={loading}>
              {loading ? <Loader2 className="size-4 animate-spin" aria-hidden="true" /> : null}
              Confirmar solicitud
            </Button>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>

      {/* Modal subsanación */}
      <AlertDialog
        open={tramiteSubsanar !== null}
        onOpenChange={(open) => !open && setTramiteSubsanar(null)}
      >
        <AlertDialogContent className="rounded-[20px]">
          <AlertDialogHeader>
            <AlertDialogTitle className="font-display font-normal">
              Subsanar {tramiteSubsanar?.codigo_seguimiento}
            </AlertDialogTitle>
            <AlertDialogDescription>
              {tramiteSubsanar?.observaciones_preceptor ||
                'Actualizá los datos indicados por Preceptoría.'}
            </AlertDialogDescription>
          </AlertDialogHeader>

          <div className="space-y-3 py-2">
            <div className="space-y-1">
              <Label htmlFor="sub-domicilio">Domicilio</Label>
              <Input
                id="sub-domicilio"
                value={domicilio}
                onChange={(e) => setDomicilio(e.target.value)}
              />
            </div>
            <div className="space-y-1">
              <Label htmlFor="sub-linea">Línea / Empresa</Label>
              <Input
                id="sub-linea"
                value={lineaTransporte}
                onChange={(e) => setLineaTransporte(e.target.value)}
              />
            </div>
            <div className="space-y-1">
              <Label htmlFor="sub-comentario">Comentario para Preceptoría</Label>
              <Input
                id="sub-comentario"
                value={comentarioSubsanar}
                onChange={(e) => setComentarioSubsanar(e.target.value)}
              />
            </div>
          </div>

          <AlertDialogFooter>
            <AlertDialogCancel className="rounded-full" disabled={loading}>
              Cancelar
            </AlertDialogCancel>
            <Button type="button" onClick={enviarSubsanacion} disabled={loading}>
              {loading ? <Loader2 className="size-4 animate-spin" aria-hidden="true" /> : null}
              Enviar subsanación
            </Button>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>
    </div>
  );
}
