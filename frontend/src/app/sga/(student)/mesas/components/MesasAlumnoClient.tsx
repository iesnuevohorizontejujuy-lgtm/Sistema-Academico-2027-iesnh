'use client';

import { useDeferredValue, useEffect, useMemo, useState, useTransition } from 'react';
import { usePathname, useRouter, useSearchParams } from 'next/navigation';
import {
  AlertCircle,
  CalendarDays,
  Check,
  CheckCircle2,
  ClipboardCheck,
  Clock3,
  CreditCard,
  Download,
  ExternalLink,
  FileText,
  Info,
  Loader2,
  Plus,
  RefreshCw,
  Search,
  X,
} from 'lucide-react';
import { toast } from 'sonner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { TablePagination } from '@/components/ui/table-pagination';
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
  AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { cn } from '@/lib/utils';
import { inscribirseMesaAction } from '../actions';
import type {
  ConvocatoriaMesaInfo,
  FichaPermisoResumen,
  InscripcionMesa,
  MesaExamen,
} from '../types';

const DATE_FORMATTER = new Intl.DateTimeFormat('es-AR', {
  day: '2-digit',
  month: '2-digit',
  year: 'numeric',
  timeZone: 'UTC',
});

function parseDate(value?: string): Date | null {
  return value ? new Date(`${value.slice(0, 10)}T00:00:00Z`) : null;
}

function formatFecha(value?: string): string {
  const date = parseDate(value);
  return date ? DATE_FORMATTER.format(date) : 'Sin confirmar';
}

function formatHora(value?: string): string {
  return value ? `${value.slice(0, 5)} hs` : 'Horario a confirmar';
}

function llamadoLabel(value?: string | number): string {
  const normalized = String(value ?? '').replaceAll('_', ' ').trim();
  return normalized ? normalized.charAt(0).toUpperCase() + normalized.slice(1) : 'Llamado';
}

function estadoBadge(estado?: string) {
  const normalized = (estado ?? '').toLowerCase();
  const labels: Record<string, string> = {
    inscripto: 'Inscripto',
    presente: 'Presente',
    ausente: 'Ausente',
    aprobado: 'Aprobado',
    aplazado: 'Aplazado',
    desaprobado: 'Desaprobado',
    pago_pendiente: 'Pago pendiente',
  };
  const variant =
    normalized === 'aprobado' || normalized === 'inscripto'
      ? 'success'
      : normalized === 'ausente' || normalized === 'aplazado' || normalized === 'desaprobado'
        ? 'destructive'
        : normalized === 'pago_pendiente'
          ? 'warning'
          : 'info';

  return <Badge variant={variant}>{labels[normalized] ?? estado ?? 'Sin estado'}</Badge>;
}

function pagoBadge(status?: string) {
  const normalized = (status ?? 'approved').toLowerCase();
  const labels: Record<string, string> = {
    approved: 'Pagado',
    pending: 'Pendiente',
    payment_pending: 'Preparando pago',
    in_process: 'En proceso',
    rejected: 'Rechazado',
    cancelled: 'Cancelado',
    payment_error: 'Error de pago',
  };
  const variant =
    normalized === 'approved'
      ? 'success'
      : ['rejected', 'cancelled', 'payment_error'].includes(normalized)
        ? 'destructive'
        : 'warning';

  return <Badge variant={variant}>{labels[normalized] ?? status ?? 'Pendiente'}</Badge>;
}

interface MateriaMesasGroup {
  key: string;
  materiaNombre: string;
  condicion?: string;
  mesas: MesaExamen[];
}

function shortDate(value?: string): string {
  const date = parseDate(value);
  if (!date) return 'Sin fecha';
  const dd = String(date.getUTCDate()).padStart(2, '0');
  const mm = String(date.getUTCMonth() + 1).padStart(2, '0');
  return `${dd}/${mm}`;
}

interface MesaCardProps {
  group: MateriaMesasGroup;
  selectedMesa: MesaExamen;
  onSelectLlamado: (groupKey: string, mesa: MesaExamen) => void;
  enCarrito: boolean;
  onToggleCarrito: (mesa: MesaExamen, groupMesas: MesaExamen[]) => void;
  onInscribirse: (mesaId: number) => void;
  isPending: boolean;
  disabled: boolean;
  montoArancel: number;
  esPorMesa: boolean;
  maxPorFicha: number;
}

function MesaCard({
  group,
  selectedMesa,
  onSelectLlamado,
  enCarrito,
  onToggleCarrito,
  onInscribirse,
  isPending,
  disabled,
  montoArancel,
  esPorMesa,
  maxPorFicha,
}: MesaCardProps) {
  const materia = group.materiaNombre;
  const fecha = formatFecha(selectedMesa.fecha);
  const hora = formatHora(selectedMesa.hora);
  const tribunal = [
    selectedMesa.presidente_nombre,
    selectedMesa.vocal1_nombre,
    selectedMesa.vocal2_nombre,
  ]
    .filter(Boolean)
    .join(' · ');
  const tieneMultiplesLlamados = group.mesas.length > 1;

  return (
    <article
      className={cn(
        'flex flex-col justify-between gap-3.5 rounded-[20px] border bg-card p-5 shadow-2xs transition-colors motion-reduce:transition-none',
        enCarrito ? 'border-secondary' : 'border-border hover:border-border-strong',
      )}
    >
      <div className="space-y-3">
        <div className="flex items-start justify-between gap-3">
          <div className="min-w-0 space-y-1">
            <span className="block truncate text-xs font-semibold text-secondary">
              {llamadoLabel(selectedMesa.llamado)}
              {group.condicion ? ` · ${group.condicion.charAt(0).toUpperCase() + group.condicion.slice(1)}` : ''}
            </span>
            <h3 className="text-sm font-semibold leading-snug text-foreground">{materia}</h3>
            <p className="truncate font-mono text-xs tabular-nums text-muted-foreground">
              {[hora, selectedMesa.aula || null].filter(Boolean).join(' · ')}
            </p>
          </div>

          <span className="shrink-0 rounded-full bg-secondary-container/25 px-2.5 py-1 font-mono text-xs font-semibold leading-none tabular-nums text-primary">
            {fecha}
          </span>
        </div>

        {tieneMultiplesLlamados && (
          <div
            role="group"
            aria-label={`Elegir llamado para ${materia}`}
            className="flex flex-wrap items-center gap-1.5"
          >
            {group.mesas.map((opcion) => {
              const active = opcion.id === selectedMesa.id;
              return (
                <button
                  key={opcion.id}
                  type="button"
                  aria-pressed={active}
                  onClick={() => onSelectLlamado(group.key, opcion)}
                  className={cn(
                    'inline-flex h-7 items-center gap-1.5 rounded-full border px-2.5 text-[11px] font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                    active
                      ? 'border-secondary bg-secondary text-secondary-foreground'
                      : 'border-border bg-muted text-muted-foreground hover:border-secondary hover:text-foreground',
                  )}
                >
                  <span>{llamadoLabel(opcion.llamado)}</span>
                  <span className="font-mono tabular-nums opacity-85">{shortDate(opcion.fecha)}</span>
                </button>
              );
            })}
          </div>
        )}

        <p className="truncate text-xs text-muted-foreground">
          {tribunal || 'Tribunal a confirmar'}
        </p>
      </div>

      <footer className="flex flex-wrap items-center justify-between gap-2 border-t border-border/60 pt-3">
        <AlertDialog>
          <AlertDialogTrigger asChild>
            <Button type="button" size="sm" variant="outline" disabled={disabled} className="shrink-0">
              <Info className="size-3.5 text-secondary" aria-hidden="true" />
              Ver detalle
            </Button>
          </AlertDialogTrigger>
          <AlertDialogContent className="rounded-[20px]">
            <AlertDialogHeader>
              <AlertDialogTitle className="font-display font-normal">
                Detalle de mesa de examen
              </AlertDialogTitle>
              <AlertDialogDescription>
                <strong className="font-semibold text-foreground">{materia}</strong> · {fecha} (
                {llamadoLabel(selectedMesa.llamado)}).
              </AlertDialogDescription>
            </AlertDialogHeader>

            <dl className="grid grid-cols-1 gap-3 rounded-xl bg-muted p-4 text-xs sm:grid-cols-2">
              <div>
                <dt className="text-muted-foreground">Fecha y hora</dt>
                <dd className="mt-0.5 font-mono font-semibold tabular-nums text-foreground">
                  {fecha} · {hora}
                </dd>
              </div>
              <div>
                <dt className="text-muted-foreground">Aula / Llamado</dt>
                <dd className="mt-0.5 font-semibold text-foreground">
                  {[selectedMesa.aula || 'A confirmar', llamadoLabel(selectedMesa.llamado)].join(
                    ' · ',
                  )}
                </dd>
              </div>
              <div className="sm:col-span-2">
                <dt className="text-muted-foreground">Tribunal evaluador</dt>
                <dd className="mt-0.5 font-medium text-foreground">
                  {tribunal || 'Tribunal a confirmar'}
                </dd>
              </div>
            </dl>

            <div className="rounded-xl border border-border border-l-4 border-l-secondary bg-muted/50 p-3.5 text-xs leading-5 text-muted-foreground">
              Presentate 15 min antes con DNI. El pago se realiza mediante Mercado Pago
              {montoArancel > 0
                ? esPorMesa
                  ? ` ($${montoArancel.toLocaleString('es-AR')} por materia)`
                  : ` ($${montoArancel.toLocaleString('es-AR')} por convocatoria, hasta ${maxPorFicha} materias)`
                : ''}
              ; la inscripción queda efectiva cuando el pago se acredita.
            </div>

            <AlertDialogFooter>
              <AlertDialogCancel className="rounded-full">Volver</AlertDialogCancel>
              {!enCarrito ? (
                <AlertDialogAction
                  className="rounded-full"
                  onClick={() => onToggleCarrito(selectedMesa, group.mesas)}
                >
                  Sumar a mi inscripción
                </AlertDialogAction>
              ) : (
                <AlertDialogAction
                  className="rounded-full"
                  onClick={() => onInscribirse(selectedMesa.id)}
                >
                  Pagar solo esta materia
                </AlertDialogAction>
              )}
            </AlertDialogFooter>
          </AlertDialogContent>
        </AlertDialog>

        <Button
          type="button"
          size="sm"
          variant={enCarrito ? 'secondary' : 'default'}
          onClick={() => onToggleCarrito(selectedMesa, group.mesas)}
          disabled={disabled}
          aria-pressed={enCarrito}
          className="shrink-0"
        >
          {isPending ? (
            <Loader2 className="size-3.5 animate-spin" aria-hidden="true" />
          ) : enCarrito ? (
            <Check className="size-3.5" aria-hidden="true" />
          ) : (
            <Plus className="size-3.5" aria-hidden="true" />
          )}
          {enCarrito ? 'Seleccionada' : 'Inscribirme'}
        </Button>
      </footer>
    </article>
  );
}

interface MesasAlumnoClientProps {
  mesasDisponibles: MesaExamen[];
  misInscripciones: InscripcionMesa[];
  fichas?: FichaPermisoResumen[];
  convocatoria?: ConvocatoriaMesaInfo | null;
  carreraId: number;
}

type Mensaje = { tipo: 'ok' | 'error'; texto: string };

export function MesasAlumnoClient({
  mesasDisponibles,
  misInscripciones,
  fichas = [],
  convocatoria = null,
  carreraId,
}: MesasAlumnoClientProps) {
  const router = useRouter();
  const pathname = usePathname();
  const searchParams = useSearchParams();
  const activeTab = searchParams.get('vista') === 'inscripciones' ? 'inscripciones' : 'disponibles';
  const [rightTab, setRightTab] = useState<'carrito' | 'permisos'>('carrito');
  const [carritoIds, setCarritoIds] = useState<number[]>([]);
  const [llamadoPorMateria, setLlamadoPorMateria] = useState<Record<string, number>>({});
  const [isPending, startTransition] = useTransition();
  const [pendingMesaId, setPendingMesaId] = useState<number | null>(null);
  const [mensaje, setMensaje] = useState<Mensaje | null>(null);
  const [searchDisp, setSearchDisp] = useState('');
  const [searchInsc, setSearchInsc] = useState('');
  const [page, setPage] = useState(0);
  const [pageSize, setPageSize] = useState(10);
  const deferredSearchDisp = useDeferredValue(searchDisp.trim().toLowerCase());
  const deferredSearchInsc = useDeferredValue(searchInsc.trim().toLowerCase());

  const disponiblesFiltradas = useMemo(() => {
    if (!deferredSearchDisp) return mesasDisponibles;
    return mesasDisponibles.filter((mesa) => {
      const materia = mesa.materia?.nombre || mesa.materia_nombre || '';
      const tribunal = [mesa.presidente_nombre, mesa.vocal1_nombre, mesa.vocal2_nombre]
        .filter(Boolean)
        .join(' ');
      const llamado = llamadoLabel(mesa.llamado);
      return `${materia} ${tribunal} ${llamado} ${mesa.aula ?? ''}`
        .toLowerCase()
        .includes(deferredSearchDisp);
    });
  }, [deferredSearchDisp, mesasDisponibles]);

  const inscripcionesFiltradas = useMemo(() => {
    if (!deferredSearchInsc) return misInscripciones;
    return misInscripciones.filter((inscripcion) => {
      const nombre = inscripcion.mesa_examen?.materia?.nombre || inscripcion.materia_nombre || '';
      const convocatoriaTxt = inscripcion.convocatoria_nombre || '';
      const llamado = llamadoLabel(inscripcion.mesa_examen?.llamado || inscripcion.llamado);
      return `${convocatoriaTxt} ${nombre} ${llamado} ${inscripcion.estado ?? ''}`
        .toLowerCase()
        .includes(deferredSearchInsc);
    });
  }, [deferredSearchInsc, misInscripciones]);

  const fichasPendientes = useMemo(
    () => fichas.filter((f) => f.status !== 'approved'),
    [fichas],
  );

  const totalPages = Math.max(1, Math.ceil(inscripcionesFiltradas.length / pageSize));
  const safePage = Math.min(page, totalPages - 1);
  const inscripcionesVisibles = useMemo(
    () => inscripcionesFiltradas.slice(safePage * pageSize, (safePage + 1) * pageSize),
    [inscripcionesFiltradas, pageSize, safePage],
  );
  const tienePagosPendientes = misInscripciones.some((inscripcion) =>
    ['payment_pending', 'pending', 'in_process'].includes(inscripcion.payment_status ?? ''),
  );

  useEffect(() => {
    if (!tienePagosPendientes) return;

    const intervalId = window.setInterval(() => router.refresh(), 10_000);
    return () => window.clearInterval(intervalId);
  }, [router, tienePagosPendientes]);

  useEffect(() => {
    const payment = searchParams.get('payment') ?? searchParams.get('pago');
    if (payment === 'success') {
      setMensaje({
        tipo: 'ok',
        texto: 'Mercado Pago recibió la operación. Estamos confirmando tu inscripción.',
      });
    } else if (payment === 'pending') {
      setMensaje({
        tipo: 'ok',
        texto: 'El pago está pendiente. El estado se actualizará automáticamente.',
      });
    } else if (payment === 'failure') {
      setMensaje({
        tipo: 'error',
        texto: 'El pago no se completó. Podés intentarlo nuevamente desde tu inscripción.',
      });
    }
  }, [searchParams]);

  const setActiveTab = (value: string) => {
    const params = new URLSearchParams(searchParams.toString());
    params.set('vista', value);
    router.replace(`${pathname}?${params.toString()}`, { scroll: false });
  };

  const maxPorFicha = convocatoria?.max_materias_por_ficha ?? 8;
  const yaInscriptas = convocatoria?.inscriptas_en_convocatoria ?? 0;
  const cupoRestante = Math.max(0, maxPorFicha - yaInscriptas);
  const montoUnitario = Number(convocatoria?.monto ?? 0);
  const esPorMesa = convocatoria?.modo_cobro === 'por_mesa';
  const permiteMultiples = convocatoria?.permite_multiples_llamados_misma_materia === true;
  const totalCarrito =
    montoUnitario > 0
      ? esPorMesa
        ? montoUnitario * carritoIds.length
        : carritoIds.length > 0
          ? montoUnitario
          : 0
      : 0;

  const totalDisponiblesCount = useMemo(() => {
    if (permiteMultiples) return mesasDisponibles.length;
    const keys = new Set<string>();
    for (const mesa of mesasDisponibles) {
      const nombre = mesa.materia?.nombre || mesa.materia_nombre || '';
      keys.add(mesa.materia_id ? `mat-${mesa.materia_id}` : `nom-${nombre.trim().toLowerCase()}`);
    }
    return keys.size;
  }, [mesasDisponibles, permiteMultiples]);

  const gruposMaterias = useMemo<MateriaMesasGroup[]>(() => {
    if (permiteMultiples) {
      return disponiblesFiltradas.map((mesa) => ({
        key: `mesa-${mesa.id}`,
        materiaNombre: mesa.materia?.nombre || mesa.materia_nombre || 'Materia sin especificar',
        condicion: mesa.condicion_alumno,
        mesas: [mesa],
      }));
    }

    const map = new Map<string, MateriaMesasGroup>();
    for (const mesa of disponiblesFiltradas) {
      const nombre = mesa.materia?.nombre || mesa.materia_nombre || 'Materia sin especificar';
      const key = mesa.materia_id ? `mat-${mesa.materia_id}` : `nom-${nombre.trim().toLowerCase()}`;
      const existing = map.get(key);
      if (existing) {
        existing.mesas.push(mesa);
      } else {
        map.set(key, {
          key,
          materiaNombre: nombre,
          condicion: mesa.condicion_alumno,
          mesas: [mesa],
        });
      }
    }
    return Array.from(map.values());
  }, [disponiblesFiltradas, permiteMultiples]);

  const handleSelectLlamado = (groupKey: string, mesaElegida: MesaExamen, groupMesas: MesaExamen[]) => {
    setLlamadoPorMateria((prev) => ({ ...prev, [groupKey]: mesaElegida.id }));
    const idsGrupo = new Set(groupMesas.map((m) => m.id));
    setCarritoIds((prev) =>
      prev.some((id) => idsGrupo.has(id))
        ? prev.map((id) => (idsGrupo.has(id) ? mesaElegida.id : id))
        : prev,
    );
  };

  const toggleCarrito = (mesa: MesaExamen, groupMesas: MesaExamen[] = [mesa]) => {
    const idsGrupo = new Set(groupMesas.map((m) => m.id));
    if (carritoIds.some((id) => idsGrupo.has(id))) {
      setCarritoIds((prev) => prev.filter((id) => !idsGrupo.has(id)));
      return;
    }

    if (maxPorFicha > 0 && carritoIds.length >= cupoRestante) {
      toast.error(
        yaInscriptas > 0
          ? `Ya tenés ${yaInscriptas} de ${maxPorFicha} materias en esta convocatoria. Podés sumar hasta ${cupoRestante} más.`
          : `El máximo permitido en esta convocatoria es ${maxPorFicha} materias.`,
      );
      return;
    }

    setCarritoIds((prev) => [...prev, mesa.id]);
    setRightTab('carrito');
  };

  const ejecutarCheckoutMesas = (mesaIds: number[], singleId: number | null) => {
    if (!carreraId || mesaIds.length === 0) {
      setMensaje({ tipo: 'error', texto: 'Seleccioná al menos una mesa para inscribirte.' });
      return;
    }
    setPendingMesaId(singleId);
    startTransition(async () => {
      setMensaje(null);

      try {
        const result = await inscribirseMesaAction(carreraId, mesaIds);
        if (result.success) {
          setCarritoIds([]);
          if (result.initPoint) {
            window.location.assign(result.initPoint);
            return;
          }

          setMensaje({
            tipo: 'ok',
            texto: result.alreadyPaid
              ? 'La inscripción ya está acreditada y tu permiso quedó guardado en tu cuenta.'
              : 'La solicitud se registró correctamente.',
          });
          router.refresh();
        } else {
          setMensaje({ tipo: 'error', texto: result.error });
        }
      } catch {
        setMensaje({
          tipo: 'error',
          texto: 'No pudimos conectar con el sistema. Intentá nuevamente.',
        });
      } finally {
        setPendingMesaId(null);
      }
    });
  };

  return (
    <section aria-label="Gestión de mesas" className="space-y-5">
      {mensaje ? (
        <div
          role={mensaje.tipo === 'error' ? 'alert' : 'status'}
          aria-live="polite"
          className={cn(
            'flex items-start gap-3 rounded-[20px] border border-border border-l-4 bg-card p-4 text-sm text-foreground shadow-2xs',
            mensaje.tipo === 'ok' ? 'border-l-success' : 'border-l-destructive',
          )}
        >
          {mensaje.tipo === 'ok' ? (
            <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-success" aria-hidden="true" />
          ) : (
            <AlertCircle className="mt-0.5 size-4 shrink-0 text-destructive" aria-hidden="true" />
          )}
          {mensaje.texto}
        </div>
      ) : null}

      {fichasPendientes.length > 0 && (
        <div
          role="region"
          aria-label="Inscripciones pendientes de pago"
          className="space-y-2.5"
        >
          {fichasPendientes.map((ficha) => {
            const materiasNombres = (ficha.items ?? [])
              .map((it) => it.materia?.nombre)
              .filter((n): n is string => Boolean(n));
            const mesaIdsFicha = (ficha.items ?? [])
              .map((it) => Number(it.mesa_examen_id ?? 0))
              .filter((id) => Number.isInteger(id) && id > 0);
            const convNombre = ficha.convocatoria?.nombre || convocatoria?.nombre || 'Convocatoria de examen';

            return (
              <div
                key={ficha.id}
                className="flex flex-col gap-3 rounded-[20px] border border-border border-l-4 border-l-warning bg-card p-4 shadow-2xs sm:flex-row sm:items-center sm:justify-between"
              >
                <div className="min-w-0 space-y-1">
                  <div className="flex flex-wrap items-center gap-2">
                    <Clock3 className="size-4 shrink-0 text-warning" aria-hidden="true" />
                    <p className="text-sm font-semibold text-foreground">
                      Inscripción pendiente de pago · {convNombre}
                    </p>
                    {Number(ficha.monto) > 0 && (
                      <span className="rounded-full bg-muted px-2.5 py-0.5 font-mono text-xs font-semibold tabular-nums text-primary">
                        ${Number(ficha.monto).toLocaleString('es-AR')}
                      </span>
                    )}
                  </div>
                  <p className="text-xs leading-5 text-muted-foreground">
                    <strong className="font-semibold text-foreground">
                      Materias ({materiasNombres.length || 1}):
                    </strong>{' '}
                    {materiasNombres.join(', ') || 'Permiso de examen'} — Si saliste de Mercado Pago
                    sin finalizar, podés retomar el mismo pago sin duplicar tu inscripción.
                  </p>
                </div>

                <div className="flex shrink-0 flex-wrap items-center gap-2">
                  {ficha.checkout_url ? (
                    <a
                      href={ficha.checkout_url}
                      className="inline-flex h-9 items-center justify-center gap-1.5 rounded-full bg-primary px-4 text-xs font-semibold text-primary-foreground transition-colors motion-reduce:transition-none hover:bg-primary-container focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    >
                      <ExternalLink className="size-3.5" aria-hidden="true" />
                      Reintentar pago
                    </a>
                  ) : mesaIdsFicha.length > 0 ? (
                    <Button
                      type="button"
                      size="sm"
                      disabled={isPending}
                      onClick={() => ejecutarCheckoutMesas(mesaIdsFicha, null)}
                    >
                      <CreditCard className="size-3.5" aria-hidden="true" />
                      Reintentar pago
                    </Button>
                  ) : null}

                  {activeTab !== 'inscripciones' && (
                    <button
                      type="button"
                      onClick={() => setActiveTab('inscripciones')}
                      className="inline-flex h-9 items-center justify-center rounded-full border border-border-strong bg-card px-3.5 text-xs font-semibold text-primary transition-colors motion-reduce:transition-none hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    >
                      Ver en Mis inscripciones
                    </button>
                  )}
                </div>
              </div>
            );
          })}
        </div>
      )}

      <Tabs value={activeTab} onValueChange={setActiveTab} className="gap-5">
        <TabsList
          variant="line"
          className="flex h-auto w-full items-center justify-start gap-5 overflow-x-auto rounded-none border-b border-border bg-transparent p-0 sm:gap-6"
        >
          <TabsTrigger
            value="disponibles"
            className="inline-flex h-auto shrink-0 flex-none items-center gap-2 whitespace-nowrap px-0 pb-2.5 pt-0 text-sm font-semibold text-muted-foreground hover:text-foreground data-[state=active]:text-primary after:bg-primary"
          >
            <span>Disponibles</span>
            <span
              className={cn(
                'inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full px-1.5 font-mono text-[11px] font-semibold leading-none tabular-nums',
                activeTab === 'disponibles'
                  ? 'bg-primary text-primary-foreground'
                  : 'bg-muted text-muted-foreground',
              )}
            >
              {totalDisponiblesCount}
            </span>
          </TabsTrigger>
          <TabsTrigger
            value="inscripciones"
            className="inline-flex h-auto shrink-0 flex-none items-center gap-2 whitespace-nowrap px-0 pb-2.5 pt-0 text-sm font-semibold text-muted-foreground hover:text-foreground data-[state=active]:text-primary after:bg-primary"
          >
            <span>Mis inscripciones</span>
            <span
              className={cn(
                'inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full px-1.5 font-mono text-[11px] font-semibold leading-none tabular-nums',
                activeTab === 'inscripciones'
                  ? 'bg-primary text-primary-foreground'
                  : 'bg-muted text-muted-foreground',
              )}
            >
              {misInscripciones.length}
            </span>
          </TabsTrigger>
        </TabsList>

        <TabsContent value="disponibles" className="m-0 space-y-5">
          {mesasDisponibles.length > 6 && (
            <div className="relative max-w-sm">
              <Search
                className="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                aria-hidden="true"
              />
              <input
                type="search"
                value={searchDisp}
                onChange={(e) => setSearchDisp(e.target.value)}
                placeholder="Buscar materia o tribunal"
                aria-label="Buscar materia o tribunal"
                className="h-9 w-full rounded-full border border-border-strong bg-card pl-10 pr-4 text-sm text-foreground outline-none transition-colors motion-reduce:transition-none placeholder:text-muted-foreground focus-visible:border-secondary focus-visible:ring-[3px] focus-visible:ring-secondary/20"
              />
            </div>
          )}

          {/* Split minimalista 65% / 35% con Carrito Multi-Materia por Cantidad */}
          <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            <div className="lg:col-span-8">
              {gruposMaterias.length === 0 ? (
                <div className="flex flex-col items-center rounded-[20px] border border-dashed border-border bg-card px-5 py-12 text-center">
                  <CalendarDays className="mb-3 size-7 text-muted-foreground/50" aria-hidden="true" />
                  <h2 className="font-display text-lg text-foreground">
                    {searchDisp ? 'Sin coincidencias' : 'No hay mesas disponibles'}
                  </h2>
                  <p className="mt-1 max-w-md text-xs leading-5 text-muted-foreground">
                    {searchDisp
                      ? `No encontramos mesas para “${searchDisp}”.`
                      : 'Los próximos llamados aparecerán cuando sean habilitados por Administración.'}
                  </p>
                </div>
              ) : (
                <div className="grid grid-cols-1 gap-3.5 md:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                  {gruposMaterias.map((group) => {
                    const pickedId = llamadoPorMateria[group.key];
                    const selectedMesa =
                      group.mesas.find((m) => m.id === pickedId) ?? group.mesas[0];
                    const enCarrito = group.mesas.some((m) => carritoIds.includes(m.id));

                    return (
                      <MesaCard
                        key={group.key}
                        group={group}
                        selectedMesa={selectedMesa}
                        onSelectLlamado={(key, opcion) =>
                          handleSelectLlamado(key, opcion, group.mesas)
                        }
                        enCarrito={enCarrito}
                        onToggleCarrito={toggleCarrito}
                        onInscribirse={(mesaId) => ejecutarCheckoutMesas([mesaId], mesaId)}
                        isPending={isPending && pendingMesaId === selectedMesa.id}
                        disabled={isPending}
                        montoArancel={montoUnitario}
                        esPorMesa={esPorMesa}
                        maxPorFicha={maxPorFicha}
                      />
                    );
                  })}
                </div>
              )}
            </div>

            {/* Columna derecha sticky: Resumen de Mi inscripción + Permisos persistidos */}
            <aside aria-label="Mi inscripción a mesas" className="lg:sticky lg:top-6 lg:col-span-4">
              <div className="flex flex-col gap-4 rounded-[20px] border border-border bg-card p-5 shadow-2xs">
                <div
                  className="flex items-center gap-5 overflow-x-auto border-b border-border"
                  role="tablist"
                  aria-label="Panel lateral de mesas"
                >
                  <button
                    type="button"
                    role="tab"
                    aria-selected={rightTab === 'carrito'}
                    onClick={() => setRightTab('carrito')}
                    className={cn(
                      'inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2 pb-2.5 text-sm font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                      rightTab === 'carrito'
                        ? 'border-primary text-primary'
                        : 'border-transparent text-muted-foreground hover:text-foreground',
                    )}
                  >
                    <span>Mi inscripción</span>
                    <span
                      className={cn(
                        'inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full px-1.5 font-mono text-[11px] font-semibold leading-none tabular-nums',
                        rightTab === 'carrito'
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
                    aria-selected={rightTab === 'permisos'}
                    onClick={() => setRightTab('permisos')}
                    className={cn(
                      'inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2 pb-2.5 text-sm font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                      rightTab === 'permisos'
                        ? 'border-primary text-primary'
                        : 'border-transparent text-muted-foreground hover:text-foreground',
                    )}
                  >
                    <span>Permisos</span>
                    <span
                      className={cn(
                        'inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full px-1.5 font-mono text-[11px] font-semibold leading-none tabular-nums',
                        rightTab === 'permisos'
                          ? 'bg-primary text-primary-foreground'
                          : 'bg-muted text-muted-foreground',
                      )}
                    >
                      {fichas.length}
                    </span>
                  </button>
                </div>

                {rightTab === 'carrito' ? (
                  carritoIds.length === 0 ? (
                    <div className="flex flex-col items-center px-4 py-8 text-center">
                      <span className="flex size-11 items-center justify-center rounded-full bg-secondary-container/20 text-secondary">
                        <CalendarDays className="size-5" aria-hidden="true" />
                      </span>
                      <p className="mt-3 text-sm font-medium text-foreground">
                        No tenés mesas seleccionadas.
                      </p>
                      <p className="mt-1 text-xs text-muted-foreground">
                        Elegí 1er o 2do llamado y tocá Inscribirme en hasta {maxPorFicha} materias
                        para abonarlas juntas en un solo pago.
                      </p>
                      {montoUnitario > 0 && (
                        <span className="mt-3 rounded-full bg-muted px-3 py-1 font-mono text-xs text-muted-foreground tabular-nums">
                          {esPorMesa
                            ? `Arancel: $${montoUnitario.toLocaleString('es-AR')} por materia`
                            : `Arancel único: $${montoUnitario.toLocaleString('es-AR')} · Hasta ${maxPorFicha} materias`}
                        </span>
                      )}
                    </div>
                  ) : (
                    <div className="space-y-4">
                      <div className="space-y-2">
                        {carritoIds.map((id) => {
                          const mesa = mesasDisponibles.find((m) => m.id === id);
                          if (!mesa) return null;
                          const nombre =
                            mesa.materia?.nombre || mesa.materia_nombre || 'Materia';
                          return (
                            <div
                              key={id}
                              className="flex items-center justify-between gap-2 rounded-xl bg-muted px-3.5 py-3"
                            >
                              <div className="min-w-0">
                                <p className="truncate text-sm font-semibold text-foreground">
                                  {nombre}
                                </p>
                                <p className="truncate font-mono text-xs tabular-nums text-muted-foreground">
                                  {formatFecha(mesa.fecha)} · {llamadoLabel(mesa.llamado)}
                                </p>
                              </div>
                              <button
                                type="button"
                                onClick={() => toggleCarrito(mesa)}
                                aria-label={`Quitar ${nombre}`}
                                className="inline-flex size-9 shrink-0 items-center justify-center rounded-full text-muted-foreground transition-colors motion-reduce:transition-none hover:bg-card hover:text-destructive focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                              >
                                <X className="size-4" aria-hidden="true" />
                              </button>
                            </div>
                          );
                        })}
                      </div>

                      <div className="space-y-1.5 border-t border-border pt-3 text-xs">
                        <div className="flex items-center justify-between text-muted-foreground">
                          <span>Materias seleccionadas</span>
                          <span className="font-mono font-semibold tabular-nums text-foreground">
                            {yaInscriptas + carritoIds.length} / {maxPorFicha}
                          </span>
                        </div>
                        {yaInscriptas > 0 && (
                          <div className="flex items-center justify-between text-muted-foreground">
                            <span>Ya inscriptas en convocatoria</span>
                            <span className="font-mono tabular-nums text-foreground">
                              {yaInscriptas}
                            </span>
                          </div>
                        )}
                        {montoUnitario > 0 && (
                          <div className="flex items-center justify-between text-muted-foreground">
                            <span>
                              {esPorMesa
                                ? 'Arancel por materia'
                                : `Arancel convocatoria (hasta ${maxPorFicha})`}
                            </span>
                            <span className="font-mono tabular-nums text-foreground">
                              ${montoUnitario.toLocaleString('es-AR')}
                            </span>
                          </div>
                        )}
                        <div className="flex items-center justify-between pt-1 text-sm font-semibold">
                          <span className="text-foreground">Total a pagar</span>
                          <span className="font-mono tabular-nums text-primary">
                            {totalCarrito > 0
                              ? `$${totalCarrito.toLocaleString('es-AR')}`
                              : 'Sin arancel'}
                          </span>
                        </div>
                      </div>

                      <p className="text-xs leading-5 text-muted-foreground">
                        Al acreditar el pago, tu permiso de examen PDF quedará persistido en tu cuenta.
                      </p>

                      <Button
                        type="button"
                        onClick={() => ejecutarCheckoutMesas(carritoIds, null)}
                        disabled={isPending}
                        className="w-full"
                      >
                        {isPending && pendingMesaId === null ? (
                          <Loader2 className="size-4 animate-spin" aria-hidden="true" />
                        ) : (
                          <CreditCard className="size-4" aria-hidden="true" />
                        )}
                        {totalCarrito > 0
                          ? `Pagar ${carritoIds.length} ${carritoIds.length === 1 ? 'mesa' : 'mesas'} con Mercado Pago`
                          : `Confirmar ${carritoIds.length} ${carritoIds.length === 1 ? 'mesa' : 'mesas'}`}
                      </Button>
                    </div>
                  )
                ) : fichas.length === 0 ? (
                  <div className="flex flex-col items-center px-4 py-8 text-center">
                    <span className="flex size-11 items-center justify-center rounded-full bg-muted text-muted-foreground">
                      <FileText className="size-5" aria-hidden="true" />
                    </span>
                    <p className="mt-3 text-sm font-medium text-foreground">Sin permisos aún</p>
                    <p className="mt-1 text-xs text-muted-foreground">
                      Tus permisos de examen PDF quedarán guardados acá.
                    </p>
                  </div>
                ) : (
                  <div className="space-y-2.5">
                    {fichas.slice(0, 5).map((ficha) => {
                      const approved = ficha.status === 'approved';
                      const materiasTxt = (ficha.items ?? [])
                        .map((i) => i.materia?.nombre)
                        .filter(Boolean)
                        .join(', ');
                      return (
                        <div key={ficha.id} className="space-y-2 rounded-xl bg-muted p-3.5">
                          <div className="flex items-start justify-between gap-2">
                            <p className="line-clamp-2 text-xs font-semibold text-foreground">
                              {materiasTxt || ficha.convocatoria?.nombre || `Permiso #${ficha.id}`}
                            </p>
                            <Badge
                              variant={approved ? 'success' : 'warning'}
                              className="shrink-0 text-[10px]"
                            >
                              {approved ? (
                                <CheckCircle2 className="size-3" aria-hidden="true" />
                              ) : (
                                <Clock3 className="size-3" aria-hidden="true" />
                              )}
                              {approved ? 'Acreditado' : 'Pendiente'}
                            </Badge>
                          </div>
                          {approved ? (
                            <a
                              href={`/sga/mesas/comprobante/${ficha.public_token}`}
                              className="inline-flex h-8 w-full items-center justify-center gap-1.5 rounded-full border border-border-strong bg-card px-3 text-xs font-semibold text-primary transition-colors motion-reduce:transition-none hover:bg-background"
                            >
                              <Download className="size-3.5" aria-hidden="true" />
                              Descargar permiso PDF
                            </a>
                          ) : ficha.checkout_url ? (
                            <a
                              href={ficha.checkout_url}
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
          </div>
        </TabsContent>

        <TabsContent value="inscripciones" className="m-0 space-y-4">
          {misInscripciones.length === 0 ? (
            <div className="flex flex-col items-center rounded-[20px] border border-dashed border-border bg-card px-5 py-12 text-center">
              <ClipboardCheck className="mb-3 size-7 text-muted-foreground/50" aria-hidden="true" />
              <h2 className="font-display text-lg text-foreground">
                Todavía no tenés inscripciones
              </h2>
              <p className="mt-1 text-xs text-muted-foreground">
                Cuando confirmes una mesa, aparecerá en este listado junto con tu permiso PDF.
              </p>
            </div>
          ) : (
            <>
              {misInscripciones.length > 6 && (
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                  <p className="font-mono text-xs tabular-nums text-muted-foreground">
                    {inscripcionesFiltradas.length}{' '}
                    {inscripcionesFiltradas.length === 1 ? 'inscripción' : 'inscripciones'}
                  </p>
                  <div className="relative w-full sm:w-72">
                    <Search
                      className="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                      aria-hidden="true"
                    />
                    <input
                      type="search"
                      value={searchInsc}
                      onChange={(e) => {
                        setSearchInsc(e.target.value);
                        setPage(0);
                      }}
                      placeholder="Buscar inscripción"
                      aria-label="Buscar inscripción"
                      className="h-9 w-full rounded-full border border-border-strong bg-card pl-10 pr-4 text-sm text-foreground outline-none transition-colors motion-reduce:transition-none placeholder:text-muted-foreground focus-visible:border-secondary focus-visible:ring-[3px] focus-visible:ring-secondary/20"
                    />
                  </div>
                </div>
              )}

              {inscripcionesFiltradas.length === 0 ? (
                <div className="rounded-[20px] border border-dashed border-border bg-card px-5 py-10 text-center">
                  <p className="text-sm font-medium text-foreground">
                    Sin resultados para “{searchInsc}”
                  </p>
                </div>
              ) : (
                <>
                  <div className="space-y-3 md:hidden">
                    {inscripcionesVisibles.map((inscripcion) => {
                      const mesa = inscripcion.mesa_examen;
                      const detalles = inscripcion.materias_detalle ?? [];
                      return (
                        <article
                          key={inscripcion.id}
                          className="rounded-[20px] border border-border bg-card p-5 shadow-2xs"
                        >
                          <div className="flex items-start justify-between gap-3">
                            <div className="min-w-0 space-y-0.5">
                              <span className="block truncate text-xs font-semibold text-secondary">
                                {inscripcion.convocatoria_nombre ||
                                  convocatoria?.nombre ||
                                  'Convocatoria'}
                              </span>
                              <h3 className="text-sm font-semibold text-foreground">
                                {mesa?.materia?.nombre ||
                                  inscripcion.materia_nombre ||
                                  'Materia sin especificar'}
                              </h3>
                            </div>
                            {estadoBadge(inscripcion.estado)}
                          </div>
                          {detalles.length > 1 && (
                            <ul className="mt-2.5 space-y-1 rounded-xl bg-muted/60 px-3 py-2 text-xs text-foreground">
                              {detalles.map((d, i) => (
                                <li
                                  key={`${d.nombre}-${i}`}
                                  className="flex items-center justify-between gap-2"
                                >
                                  <span className="truncate font-medium">{d.nombre}</span>
                                  <span className="shrink-0 font-mono text-[11px] tabular-nums text-muted-foreground">
                                    {[
                                      d.llamado ? llamadoLabel(d.llamado) : null,
                                      d.fecha ? shortDate(d.fecha) : null,
                                    ]
                                      .filter(Boolean)
                                      .join(' · ')}
                                  </span>
                                </li>
                              ))}
                            </ul>
                          )}
                          <dl className="mt-3 grid grid-cols-2 gap-3 text-xs text-muted-foreground">
                            <div>
                              <dt>Fecha</dt>
                              <dd className="mt-0.5 font-mono font-medium text-foreground">
                                {detalles.length > 1
                                  ? Array.from(
                                      new Set(detalles.map((d) => shortDate(d.fecha))),
                                    ).join(' · ')
                                  : formatFecha(mesa?.fecha || inscripcion.fecha)}
                              </dd>
                            </div>
                            <div>
                              <dt>Llamado</dt>
                              <dd className="mt-0.5 font-medium text-foreground">
                                {llamadoLabel(mesa?.llamado || inscripcion.llamado)}
                              </dd>
                            </div>
                            <div>
                              <dt>Nota</dt>
                              <dd className="mt-0.5 font-mono font-medium tabular-nums text-foreground">
                                {inscripcion.nota ?? '—'}
                              </dd>
                            </div>
                            <div>
                              <dt>Pago</dt>
                              <dd className="mt-1">{pagoBadge(inscripcion.payment_status)}</dd>
                            </div>
                          </dl>
                          <InscripcionActions
                            inscripcion={inscripcion}
                            onRetry={(ids) => ejecutarCheckoutMesas(ids, null)}
                            retrying={isPending}
                          />
                        </article>
                      );
                    })}
                  </div>

                  <div className="hidden overflow-hidden rounded-[20px] border border-border bg-card shadow-2xs md:block">
                    <div className="overflow-x-auto">
                      <Table>
                        <TableHeader>
                          <TableRow className="border-b border-border hover:bg-transparent">
                            <TableHead className="h-11 px-5 text-xs font-semibold text-muted-foreground">
                              Convocatoria
                            </TableHead>
                            <TableHead className="h-11 px-3 text-xs font-semibold text-muted-foreground">
                              Materias
                            </TableHead>
                            <TableHead className="h-11 px-3 text-xs font-semibold text-muted-foreground">
                              Fecha
                            </TableHead>
                            <TableHead className="h-11 px-3 text-xs font-semibold text-muted-foreground">
                              Llamado
                            </TableHead>
                            <TableHead className="h-11 px-3 text-xs font-semibold text-muted-foreground">
                              Pago
                            </TableHead>
                            <TableHead className="h-11 px-3 text-xs font-semibold text-muted-foreground">
                              Estado
                            </TableHead>
                            <TableHead className="h-11 px-3 text-right text-xs font-semibold text-muted-foreground">
                              Nota
                            </TableHead>
                            <TableHead className="h-11 px-5 text-right text-xs font-semibold text-muted-foreground">
                              Acciones
                            </TableHead>
                          </TableRow>
                        </TableHeader>
                        <TableBody>
                          {inscripcionesVisibles.map((inscripcion) => {
                            const mesa = inscripcion.mesa_examen;
                            const detalles = inscripcion.materias_detalle ?? [];
                            const esMultiMateria = detalles.length > 1;
                            const condicion = inscripcion.condicion_examen
                              ? inscripcion.condicion_examen.charAt(0).toUpperCase() +
                                inscripcion.condicion_examen.slice(1)
                              : null;
                            const convocatoriaLabel =
                              inscripcion.convocatoria_nombre ||
                              convocatoria?.nombre ||
                              'Convocatoria';
                            const fechaTexto = esMultiMateria
                              ? Array.from(
                                  new Set(detalles.map((d) => shortDate(d.fecha))),
                                ).join(' · ')
                              : formatFecha(mesa?.fecha || inscripcion.fecha);

                            return (
                              <TableRow key={inscripcion.id} className="min-h-14 hover:bg-muted/40">
                                <TableCell className="whitespace-nowrap px-5 py-3.5 text-xs font-medium text-muted-foreground">
                                  <span className="block font-semibold text-secondary">
                                    {convocatoriaLabel}
                                  </span>
                                  {inscripcion.estado === 'pago_pendiente' &&
                                  Number(inscripcion.monto ?? 0) > 0 ? (
                                    <span className="block font-mono text-[11px] tabular-nums text-muted-foreground">
                                      ${Number(inscripcion.monto).toLocaleString('es-AR')}
                                    </span>
                                  ) : null}
                                </TableCell>
                                <TableCell className="max-w-[280px] px-3 py-3.5 font-semibold text-foreground">
                                  {esMultiMateria ? (
                                    <div className="space-y-1">
                                      <span className="block text-[11px] font-medium text-muted-foreground">
                                        {detalles.length} materias seleccionadas
                                      </span>
                                      <ul className="space-y-0.5 text-xs font-semibold text-foreground">
                                        {detalles.map((d, idx) => (
                                          <li key={`${d.nombre}-${idx}`} className="truncate">
                                            {d.nombre}
                                          </li>
                                        ))}
                                      </ul>
                                    </div>
                                  ) : (
                                    mesa?.materia?.nombre || inscripcion.materia_nombre || '—'
                                  )}
                                </TableCell>
                                <TableCell className="whitespace-nowrap px-3 py-3.5 font-mono text-xs tabular-nums text-muted-foreground">
                                  {fechaTexto}
                                </TableCell>
                                <TableCell className="whitespace-nowrap px-3 py-3.5 text-xs text-muted-foreground">
                                  <span className="block">
                                    {llamadoLabel(mesa?.llamado || inscripcion.llamado)}
                                  </span>
                                  {condicion ? (
                                    <span className="block text-[11px] opacity-80">
                                      {condicion}
                                    </span>
                                  ) : null}
                                </TableCell>
                                <TableCell className="whitespace-nowrap px-3 py-3.5">
                                  {pagoBadge(inscripcion.payment_status)}
                                </TableCell>
                                <TableCell className="whitespace-nowrap px-3 py-3.5">
                                  {estadoBadge(inscripcion.estado)}
                                </TableCell>
                                <TableCell className="whitespace-nowrap px-3 py-3.5 text-right font-mono font-semibold tabular-nums">
                                  {inscripcion.nota ?? '—'}
                                </TableCell>
                                <TableCell className="whitespace-nowrap px-5 py-3.5 text-right">
                                  <InscripcionActions
                                    inscripcion={inscripcion}
                                    onRetry={(ids) => ejecutarCheckoutMesas(ids, null)}
                                    retrying={isPending}
                                    compact
                                  />
                                </TableCell>
                              </TableRow>
                            );
                          })}
                        </TableBody>
                      </Table>
                    </div>

                    {inscripcionesFiltradas.length > 10 && (
                      <TablePagination
                        totalItems={inscripcionesFiltradas.length}
                        page={safePage}
                        pageSize={pageSize}
                        onPageChange={setPage}
                        onPageSizeChange={(next) => {
                          setPageSize(next);
                          setPage(0);
                        }}
                        itemLabel="inscripciones"
                      />
                    )}
                  </div>
                </>
              )}
            </>
          )}
        </TabsContent>
      </Tabs>
    </section>
  );
}

function InscripcionActions({
  inscripcion,
  onRetry,
  retrying = false,
  compact = false,
}: {
  inscripcion: InscripcionMesa;
  onRetry?: (mesaIds: number[]) => void;
  retrying?: boolean;
  compact?: boolean;
}) {
  if (inscripcion.can_download && inscripcion.permit_token) {
    return (
      <Button asChild size="sm" variant="outline" className={compact ? 'ml-auto' : 'mt-4 w-full'}>
        <a href={`/sga/mesas/comprobante/${inscripcion.permit_token}`}>
          <Download aria-hidden="true" /> Descargar comprobante
        </a>
      </Button>
    );
  }

  if (inscripcion.checkout_url) {
    return (
      <Button asChild size="sm" variant="default" className={compact ? 'ml-auto' : 'mt-4 w-full'}>
        <a href={inscripcion.checkout_url}>
          <CreditCard aria-hidden="true" /> Reintentar pago
        </a>
      </Button>
    );
  }

  if (
    onRetry &&
    Array.isArray(inscripcion.mesa_examen_ids) &&
    inscripcion.mesa_examen_ids.length > 0 &&
    !inscripcion.is_paid
  ) {
    return (
      <Button
        type="button"
        size="sm"
        variant="default"
        disabled={retrying}
        onClick={() => onRetry(inscripcion.mesa_examen_ids!)}
        className={compact ? 'ml-auto' : 'mt-4 w-full'}
      >
        {retrying ? (
          <Loader2 className="size-3.5 animate-spin" aria-hidden="true" />
        ) : (
          <CreditCard aria-hidden="true" />
        )}
        Reintentar pago
      </Button>
    );
  }

  if (['payment_pending', 'pending', 'in_process'].includes(inscripcion.payment_status ?? '')) {
    return (
      <span
        className={`inline-flex items-center gap-1.5 text-xs text-muted-foreground ${compact ? 'justify-end' : 'mt-4'}`}
      >
        <RefreshCw className="size-3.5 animate-spin" aria-hidden="true" /> Actualizando
      </span>
    );
  }

  return null;
}
