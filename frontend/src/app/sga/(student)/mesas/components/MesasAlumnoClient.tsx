'use client';

import { useDeferredValue, useEffect, useMemo, useState, useTransition } from 'react';
import { usePathname, useRouter, useSearchParams } from 'next/navigation';
import {
    AlertCircle,
    BookOpenCheck,
    CalendarDays,
    CheckCircle2,
    ClipboardCheck,
    Clock3,
    Loader2,
    MapPin,
    Download,
    CreditCard,
    RefreshCw,
    Search,
    Users,
} from 'lucide-react';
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
    AlertDialogMedia,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { inscribirseMesaAction } from '../actions';
import type { InscripcionMesa, MesaExamen } from '../types';

const DATE_FORMATTER = new Intl.DateTimeFormat('es-AR', {
    day: '2-digit',
    month: 'long',
    year: 'numeric',
    timeZone: 'UTC',
});

function parseDate(value?: string): Date | null {
    return value ? new Date(`${value.slice(0, 10)}T00:00:00Z`) : null;
}

function formatFecha(value?: string): string {
    const date = parseDate(value);
    return date ? DATE_FORMATTER.format(date) : 'Fecha sin confirmar';
}

function formatHora(value?: string): string {
    return value ? value.slice(0, 5) : 'Horario sin confirmar';
}

function llamadoLabel(value?: string | number): string {
    const normalized = String(value ?? '').replaceAll('_', ' ').trim();
    return normalized ? normalized.charAt(0).toUpperCase() + normalized.slice(1) : 'Llamado sin especificar';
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
        pago_pendiente: 'A confirmar',
    };
    const className = normalized === 'aprobado'
        ? 'border-transparent bg-emerald-500/12 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300'
        : normalized === 'ausente' || normalized === 'aplazado' || normalized === 'desaprobado'
            ? 'border-transparent bg-destructive/12 text-destructive'
            : 'border-transparent bg-primary/10 text-primary';

    return <Badge variant="outline" className={className}>{labels[normalized] ?? estado ?? 'Sin estado'}</Badge>;
}

interface MesaCardProps {
    mesa: MesaExamen;
    onInscribirse: (mesaId: number) => void;
    isPending: boolean;
    disabled: boolean;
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
    const isApproved = normalized === 'approved';
    const isError = ['rejected', 'cancelled', 'payment_error'].includes(normalized);
    const className = isApproved
        ? 'border-transparent bg-emerald-500/12 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300'
        : isError
            ? 'border-transparent bg-destructive/12 text-destructive'
            : 'border-transparent bg-amber-500/15 text-amber-700 dark:text-amber-300';

    return <Badge variant="outline" className={className}>{labels[normalized] ?? status ?? 'Pendiente'}</Badge>;
}

function MesaCard({ mesa, onInscribirse, isPending, disabled }: MesaCardProps) {
    const materia = mesa.materia?.nombre || mesa.materia_nombre || 'Materia sin especificar';
    const fecha = formatFecha(mesa.fecha);
    const tribunal = [mesa.presidente_nombre, mesa.vocal1_nombre, mesa.vocal2_nombre].filter(Boolean).join(', ');

    return (
        <article className="flex h-full min-w-0 flex-col rounded-2xl border border-border bg-card p-5 transition-colors hover:border-primary/40">
            <div className="mb-5 flex items-start justify-between gap-3">
                <span className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                    <BookOpenCheck className="size-5" aria-hidden="true" />
                </span>
                <Badge variant="secondary">{llamadoLabel(mesa.llamado)}</Badge>
            </div>

            <div className="min-w-0 flex-1">
                <h3 className="text-base font-semibold leading-6 text-foreground">{materia}</h3>
                <dl className="mt-4 space-y-2 text-sm text-muted-foreground">
                    <div className="flex items-start gap-2">
                        <CalendarDays className="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
                        <dt className="sr-only">Fecha</dt>
                        <dd>{fecha}</dd>
                    </div>
                    <div className="flex items-center gap-2">
                        <Clock3 className="size-4 shrink-0 text-primary" aria-hidden="true" />
                        <dt className="sr-only">Horario</dt>
                        <dd className="tabular-nums">{formatHora(mesa.hora)}</dd>
                    </div>
                    {mesa.aula ? (
                        <div className="flex min-w-0 items-center gap-2">
                            <MapPin className="size-4 shrink-0 text-primary" aria-hidden="true" />
                            <dt className="sr-only">Aula</dt>
                            <dd className="truncate">{mesa.aula}</dd>
                        </div>
                    ) : null}
                    {tribunal ? (
                        <div className="flex min-w-0 items-start gap-2">
                            <Users className="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
                            <dt className="sr-only">Tribunal</dt>
                            <dd className="line-clamp-2">{tribunal}</dd>
                        </div>
                    ) : null}
                </dl>
            </div>

            <AlertDialog>
                <AlertDialogTrigger asChild>
                    <Button type="button" variant="outline" className="mt-6 w-full" disabled={disabled}>
                        {isPending ? <Loader2 className="animate-spin" aria-hidden="true" /> : <BookOpenCheck aria-hidden="true" />}
                        {isPending ? 'Procesando…' : 'Solicitar inscripción'}
                    </Button>
                </AlertDialogTrigger>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogMedia><BookOpenCheck aria-hidden="true" /></AlertDialogMedia>
                        <AlertDialogTitle>Confirmar inscripción a mesa</AlertDialogTitle>
                        <AlertDialogDescription>
                            Vas a inscribirte para rendir <strong className="font-semibold text-foreground">{materia}</strong> el {fecha}.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <div className="rounded-lg border border-border bg-muted/50 p-4 text-sm text-muted-foreground">
                        Verificá la fecha y el llamado. Al confirmar vas a continuar el pago en Mercado Pago;
                        la inscripción quedará efectiva cuando el pago sea aprobado.
                    </div>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Volver</AlertDialogCancel>
                        <AlertDialogAction onClick={() => onInscribirse(mesa.id)}>Continuar al pago</AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </article>
    );
}

interface MesasAlumnoClientProps {
    mesasDisponibles: MesaExamen[];
    misInscripciones: InscripcionMesa[];
    carreraId: number;
}

type Mensaje = { tipo: 'ok' | 'error'; texto: string };

export function MesasAlumnoClient({ mesasDisponibles, misInscripciones, carreraId }: MesasAlumnoClientProps) {
    const router = useRouter();
    const pathname = usePathname();
    const searchParams = useSearchParams();
    const activeTab = searchParams.get('vista') === 'inscripciones' ? 'inscripciones' : 'disponibles';
    const [isPending, startTransition] = useTransition();
    const [pendingMesaId, setPendingMesaId] = useState<number | null>(null);
    const [mensaje, setMensaje] = useState<Mensaje | null>(null);
    const [searchInsc, setSearchInsc] = useState('');
    const [page, setPage] = useState(0);
    const [pageSize, setPageSize] = useState(10);
    const deferredSearch = useDeferredValue(searchInsc.trim().toLowerCase());

    const inscripcionesFiltradas = useMemo(() => {
        if (!deferredSearch) return misInscripciones;
        return misInscripciones.filter((inscripcion) => {
            const nombre = inscripcion.mesa_examen?.materia?.nombre || inscripcion.materia_nombre || '';
            const llamado = llamadoLabel(inscripcion.mesa_examen?.llamado || inscripcion.llamado);
            return `${nombre} ${llamado} ${inscripcion.estado ?? ''}`.toLowerCase().includes(deferredSearch);
        });
    }, [deferredSearch, misInscripciones]);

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
            setMensaje({ tipo: 'ok', texto: 'Mercado Pago recibió la operación. Estamos confirmando tu inscripción.' });
        } else if (payment === 'pending') {
            setMensaje({ tipo: 'ok', texto: 'El pago está pendiente. El estado se actualizará automáticamente.' });
        } else if (payment === 'failure') {
            setMensaje({ tipo: 'error', texto: 'El pago no se completó. Podés intentarlo nuevamente desde tu inscripción.' });
        }
    }, [searchParams]);

    const setActiveTab = (value: string) => {
        const params = new URLSearchParams(searchParams.toString());
        params.set('vista', value);
        router.replace(`${pathname}?${params.toString()}`, { scroll: false });
    };

    const handleInscribirse = (mesaExamenId: number) => {
        if (!carreraId) {
            setMensaje({ tipo: 'error', texto: 'No se encontró una carrera activa asociada.' });
            return;
        }
        setPendingMesaId(mesaExamenId);
        startTransition(async () => {
            setMensaje(null);

            try {
                const result = await inscribirseMesaAction(carreraId, [mesaExamenId]);
                if (result.success) {
                    if (result.initPoint) {
                        window.location.assign(result.initPoint);
                        return;
                    }

                    setMensaje({ tipo: 'ok', texto: result.alreadyPaid ? 'La inscripción ya está pagada.' : 'La solicitud se registró correctamente.' });
                    router.refresh();
                } else {
                    setMensaje({ tipo: 'error', texto: result.error });
                }
            } catch {
                setMensaje({ tipo: 'error', texto: 'No pudimos conectar con el sistema. Intentá nuevamente.' });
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
                    className={`flex items-start gap-3 rounded-2xl border px-4 py-3 text-sm ${
                        mensaje.tipo === 'ok'
                            ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300'
                            : 'border-red-200 bg-red-50 text-red-800 dark:border-red-900 dark:bg-red-950/60 dark:text-red-300'
                    }`}
                >
                    {mensaje.tipo === 'ok' ? <CheckCircle2 className="size-4 shrink-0" aria-hidden="true" /> : <AlertCircle className="size-4 shrink-0" aria-hidden="true" />}
                    {mensaje.texto}
                </div>
            ) : null}

            <Tabs value={activeTab} onValueChange={setActiveTab} className="gap-5">
                <TabsList variant="line">
                    <TabsTrigger value="disponibles">Disponibles ({mesasDisponibles.length})</TabsTrigger>
                    <TabsTrigger value="inscripciones">Mis inscripciones ({misInscripciones.length})</TabsTrigger>
                </TabsList>

                <TabsContent value="disponibles" className="m-0">
                    {mesasDisponibles.length === 0 ? (
                        <div className="flex flex-col items-center rounded-2xl border border-dashed border-border bg-card px-5 py-12 text-center">
                            <CalendarDays className="mb-4 size-6 text-muted-foreground" aria-hidden="true" />
                            <h3 className="font-semibold text-foreground">No hay mesas disponibles</h3>
                            <p className="mt-1 max-w-md text-sm leading-6 text-muted-foreground">Los próximos llamados aparecerán cuando sean habilitados por Administración.</p>
                        </div>
                    ) : (
                        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            {mesasDisponibles.map((mesa) => (
                                <MesaCard
                                    key={mesa.id}
                                    mesa={mesa}
                                    onInscribirse={handleInscribirse}
                                    isPending={isPending && pendingMesaId === mesa.id}
                                    disabled={isPending}
                                />
                            ))}
                        </div>
                    )}
                </TabsContent>

                <TabsContent value="inscripciones" className="m-0 space-y-4">
                    {misInscripciones.length === 0 ? (
                        <div className="flex flex-col items-center rounded-2xl border border-dashed border-border bg-card px-5 py-12 text-center">
                            <ClipboardCheck className="mb-4 size-6 text-muted-foreground" aria-hidden="true" />
                            <h3 className="font-semibold text-foreground">Todavía no tenés inscripciones</h3>
                            <p className="mt-1 text-sm text-muted-foreground">Cuando confirmes una mesa, aparecerá en este listado.</p>
                        </div>
                    ) : (
                        <>
                            {/* Toolbar estilo Brevo Contactos */}
                            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <p className="text-sm text-muted-foreground tabular-nums">
                                    {inscripcionesFiltradas.length} {inscripcionesFiltradas.length === 1 ? 'inscripción' : 'inscripciones'}
                                </p>
                                <div className="relative w-full sm:w-[260px]">
                                    <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
                                    <input
                                        type="search"
                                        value={searchInsc}
                                        onChange={(e) => {
                                            setSearchInsc(e.target.value);
                                            setPage(0);
                                        }}
                                        placeholder="Buscar"
                                        aria-label="Buscar inscripción"
                                        className="h-9 w-full rounded-xl border border-border bg-card pl-9 pr-3 text-sm text-foreground outline-none transition-colors placeholder:text-muted-foreground focus-visible:border-primary focus-visible:ring-[3px] focus-visible:ring-primary/20"
                                    />
                                </div>
                            </div>

                            {inscripcionesFiltradas.length === 0 ? (
                                <div className="rounded-2xl border border-dashed border-border bg-card px-5 py-10 text-center">
                                    <p className="text-sm font-medium text-foreground">Sin resultados para “{searchInsc}”</p>
                                </div>
                            ) : (
                                <>
                                    <div className="space-y-3 md:hidden">
                                        {inscripcionesVisibles.map((inscripcion) => {
                                            const mesa = inscripcion.mesa_examen;
                                            return (
                                                <article key={inscripcion.id} className="rounded-2xl border border-border bg-card p-4">
                                                    <div className="flex items-start justify-between gap-3">
                                                        <h3 className="font-semibold text-foreground">{mesa?.materia?.nombre || inscripcion.materia_nombre || 'Materia sin especificar'}</h3>
                                                        {estadoBadge(inscripcion.estado)}
                                                    </div>
                                                    <dl className="mt-3 grid grid-cols-2 gap-3 text-xs text-muted-foreground">
                                                        <div><dt>Fecha</dt><dd className="mt-0.5 font-medium text-foreground">{formatFecha(mesa?.fecha || inscripcion.fecha)}</dd></div>
                                                        <div><dt>Llamado</dt><dd className="mt-0.5 font-medium text-foreground">{llamadoLabel(mesa?.llamado || inscripcion.llamado)}</dd></div>
                                                        <div><dt>Nota</dt><dd className="mt-0.5 font-medium tabular-nums text-foreground">{inscripcion.nota ?? '—'}</dd></div>
                                                        <div><dt>Condición</dt><dd className="mt-0.5 font-medium text-foreground">{inscripcion.condicion_examen || '—'}</dd></div>
                                                        <div><dt>Pago</dt><dd className="mt-1">{pagoBadge(inscripcion.payment_status)}</dd></div>
                                                    </dl>
                                                    <InscripcionActions inscripcion={inscripcion} />
                                                </article>
                                            );
                                        })}
                                    </div>

                                    <div className="hidden overflow-hidden rounded-2xl border border-border bg-card md:block">
                                        <div className="overflow-x-auto">
                                            <Table>
                                                <TableHeader>
                                                    <TableRow className="hover:bg-transparent">
                                                        <TableHead className="h-14 border-r border-border/60 font-bold text-foreground">Materia</TableHead>
                                                        <TableHead className="h-14">Fecha</TableHead>
                                                        <TableHead className="h-14">Llamado</TableHead>
                                                        <TableHead className="h-14">Pago</TableHead>
                                                        <TableHead className="h-14">Estado</TableHead>
                                                        <TableHead className="h-14 text-right">Nota</TableHead>
                                                        <TableHead className="h-14">Condición</TableHead>
                                                        <TableHead className="h-14 text-right">Acciones</TableHead>
                                                    </TableRow>
                                                </TableHeader>
                                                <TableBody>
                                                    {inscripcionesVisibles.map((inscripcion) => {
                                                        const mesa = inscripcion.mesa_examen;
                                                        return (
                                                            <TableRow key={inscripcion.id} className="h-14">
                                                                <TableCell className="border-r border-border/60 font-semibold text-foreground">{mesa?.materia?.nombre || inscripcion.materia_nombre || '—'}</TableCell>
                                                                <TableCell className="text-muted-foreground">{formatFecha(mesa?.fecha || inscripcion.fecha)}</TableCell>
                                                                <TableCell className="text-muted-foreground">{llamadoLabel(mesa?.llamado || inscripcion.llamado)}</TableCell>
                                                                <TableCell>{pagoBadge(inscripcion.payment_status)}</TableCell>
                                                                <TableCell>{estadoBadge(inscripcion.estado)}</TableCell>
                                                                <TableCell className="text-right font-semibold tabular-nums">{inscripcion.nota ?? '—'}</TableCell>
                                                                <TableCell className="text-muted-foreground">{inscripcion.condicion_examen || '—'}</TableCell>
                                                                <TableCell><InscripcionActions inscripcion={inscripcion} compact /></TableCell>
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

function InscripcionActions({ inscripcion, compact = false }: { inscripcion: InscripcionMesa; compact?: boolean }) {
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
            <Button asChild size="sm" variant="outline" className={compact ? 'ml-auto' : 'mt-4 w-full'}>
                <a href={inscripcion.checkout_url}>
                    <CreditCard aria-hidden="true" /> Continuar pago
                </a>
            </Button>
        );
    }

    if (['payment_pending', 'pending', 'in_process'].includes(inscripcion.payment_status ?? '')) {
        return (
            <span className={`inline-flex items-center gap-1.5 text-xs text-muted-foreground ${compact ? 'justify-end' : 'mt-4'}`}>
                <RefreshCw className="size-3.5 animate-spin" aria-hidden="true" /> Actualizando
            </span>
        );
    }

    return null;
}
