'use client';

import { useState, useEffect, use, useCallback, useMemo, useDeferredValue } from 'react';
import type { ComponentProps } from 'react';
import { useRouter } from 'next/navigation';
import {
    Loader2,
    ArrowLeft,
    Calendar,
    Clock,
    MapPin,
    Users,
    Save,
    Lock,
    CheckCircle2,
    XCircle,
    MinusCircle,
    Search,
} from 'lucide-react';
import { toast } from 'sonner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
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
} from '@/components/ui/alert-dialog';
import { fetchActaMesa, guardarNotaMesaAction, cerrarMesaAction } from '../../actions';
import type { InscripcionMesaDocente, MesaDocente, NotaMesaLocal } from '../types';

// ── Helpers ──

function formatFecha(fecha?: string) {
    if (!fecha) return '—';
    return new Date(fecha).toLocaleDateString('es-AR', {
        weekday: 'long',
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    });
}

function formatLlamado(llamado?: string) {
    return llamado === 'primer_llamado' ? '1° Llamado' : '2° Llamado';
}

function estadoBadge(estado: string) {
    type BadgeVariant = ComponentProps<typeof Badge>['variant'];
    const map: Record<string, { label: string; variant: BadgeVariant; className?: string }> = {
        inscripto: { label: 'Inscripto', variant: 'soft' },
        aprobado: { label: 'Aprobado', variant: 'success' },
        aplazado: { label: 'Aplazado', variant: 'destructive' },
        ausente: { label: 'Ausente', variant: 'secondary' },
    };
    const cfg = map[estado] || { label: estado, variant: 'outline' };
    return <Badge variant={cfg.variant} className={cfg.className}>{cfg.label}</Badge>;
}

function condicionBadge(condicion?: string) {
    if (condicion === 'regular') {
        return <Badge variant="soft">Regular</Badge>;
    }
    return <Badge variant="warning">Libre</Badge>;
}

// ── Página ──

export default function ActaMesaPage({ params }: { params: Promise<{ id: string }> }) {
    const { id } = use(params);
    const router = useRouter();

    const [mesa, setMesa] = useState<MesaDocente | null>(null);
    const [loading, setLoading] = useState(true);
    const [showCerrar, setShowCerrar] = useState(false);
    const [cerrando, setCerrando] = useState(false);

    // Estado local por inscripción: { [inscId]: { nota, folio, libro } }
    const [locales, setLocales] = useState<Record<number, NotaMesaLocal>>({});
    const [dirty, setDirty] = useState<Set<number>>(() => new Set());
    const [saving, setSaving] = useState<Set<number>>(() => new Set());
    const [estadoFiltro, setEstadoFiltro] = useState<'todos' | 'inscripto' | 'aprobado' | 'aplazado' | 'ausente'>('todos');
    const [search, setSearch] = useState('');
    const [page, setPage] = useState(0);
    const [pageSize, setPageSize] = useState(10);
    const deferredSearch = useDeferredValue(search.trim().toLowerCase());

    const cargar = useCallback(async () => {
        try {
            const data = await fetchActaMesa(id) as MesaDocente;
            setMesa(data);

            // Init locales
            const init: Record<number, NotaMesaLocal> = {};
            (data.inscripciones_mesa || []).forEach((insc) => {
                init[insc.id] = {
                    nota: insc.nota != null ? String(insc.nota) : '',
                    folio: insc.folio ?? '',
                    libro: insc.libro ?? '',
                };
            });
            setLocales(init);
            setDirty(new Set());
        } catch {
            toast.error('Error al cargar el acta de examen');
        } finally {
            setLoading(false);
        }
    }, [id]);

    useEffect(() => {
        cargar();
    }, [cargar]);

    const handleChange = (inscId: number, field: keyof NotaMesaLocal, value: string) => {
        setLocales((prev) => ({
            ...prev,
            [inscId]: { ...prev[inscId], [field]: value },
        }));
        setDirty((prev) => new Set(prev).add(inscId));
    };

    const handleGuardarNota = async (inscId: number) => {
        const local = locales[inscId];
        if (!local?.nota || local.nota === '') {
            toast.error('Ingresá una nota antes de guardar.');
            return;
        }

        const nota = parseFloat(local.nota);
        if (isNaN(nota) || nota < 1 || nota > 10) {
            toast.error('La nota debe ser un número entre 1 y 10.');
            return;
        }

        setSaving((prev) => new Set(prev).add(inscId));
        try {
            if (!mesa) return;
            const result = await guardarNotaMesaAction(mesa.id, {
                inscripcion_mesa_id: inscId,
                nota,
                folio: local.folio || undefined,
                libro: local.libro || undefined,
            });

            // Actualizar la inscripción en el estado
            const updated = result as { inscripcion?: Partial<InscripcionMesaDocente> };
            setMesa((prev) => prev ? ({
                ...prev,
                inscripciones_mesa: (prev.inscripciones_mesa ?? []).map((insc) =>
                    insc.id === inscId ? { ...insc, ...updated.inscripcion } : insc
                ),
            }) : prev);
            setDirty((prev) => {
                const next = new Set(prev);
                next.delete(inscId);
                return next;
            });
            toast.success(nota >= 4 ? 'Aprobado — Nota guardada' : 'Aplazado — Nota guardada');
        } catch (error) {
            toast.error(error instanceof Error ? error.message : 'Error al guardar la nota');
        } finally {
            setSaving((prev) => {
                const next = new Set(prev);
                next.delete(inscId);
                return next;
            });
        }
    };

    const handleCerrarMesa = async () => {
        setCerrando(true);
        try {
            if (!mesa) return;
            await cerrarMesaAction(mesa.id);
            toast.success('Acta de examen cerrada exitosamente.');
            await cargar();
        } catch (error) {
            toast.error(error instanceof Error ? error.message : 'Error al cerrar el acta');
        } finally {
            setCerrando(false);
            setShowCerrar(false);
        }
    };

    const inscripciones = useMemo(() => mesa?.inscripciones_mesa || [], [mesa?.inscripciones_mesa]);

    const inscripcionesFiltradas = useMemo(() => {
        return inscripciones.filter((insc) => {
            if (estadoFiltro !== 'todos' && insc.estado !== estadoFiltro) return false;
            if (!deferredSearch) return true;
            const nombre = insc.alumno ? `${insc.alumno.apellido} ${insc.alumno.nombre}` : '';
            const dni = insc.alumno?.dni ?? '';
            return `${nombre} ${dni}`.toLowerCase().includes(deferredSearch);
        });
    }, [deferredSearch, estadoFiltro, inscripciones]);

    const totalPages = Math.max(1, Math.ceil(inscripcionesFiltradas.length / pageSize));
    const safePage = Math.min(page, totalPages - 1);
    const inscripcionesVisibles = useMemo(
        () => inscripcionesFiltradas.slice(safePage * pageSize, (safePage + 1) * pageSize),
        [inscripcionesFiltradas, pageSize, safePage],
    );

    // ── Guards ──

    if (loading) {
        return (
            <div className="flex items-center justify-center min-h-[60vh]">
                <Loader2 className="animate-spin h-8 w-8 text-muted-foreground" />
            </div>
        );
    }

    if (!mesa || mesa.error) {
        return (
            <div className="max-w-screen-xl mx-auto p-6 text-center space-y-4">
                <h2 className="text-xl font-bold">Error al cargar el acta</h2>
                <p className="text-muted-foreground">La mesa no existe o no tenés permisos.</p>
                <Button variant="outline" onClick={() => router.back()}>
                    Volver
                </Button>
            </div>
        );
    }

    const cerrada = mesa.estado === 'cerrada';

    const resumen = {
        total: inscripciones.length,
        aprobados: inscripciones.filter((i) => i.estado === 'aprobado').length,
        aplazados: inscripciones.filter((i) => i.estado === 'aplazado').length,
        ausentes: inscripciones.filter((i) => i.estado === 'ausente').length,
        pendientes: inscripciones.filter((i) => i.estado === 'inscripto').length,
    };

    const filterPills: Array<{ key: typeof estadoFiltro; label: string }> = [
        { key: 'todos', label: 'Todos' },
        { key: 'inscripto', label: 'Pendientes' },
        { key: 'aprobado', label: 'Aprobados' },
        { key: 'aplazado', label: 'Aplazados' },
        { key: 'ausente', label: 'Ausentes' },
    ];

    return (
        <div className="flex flex-col gap-5 pb-8 pt-2">
            {/* ── Header abierto estilo Brevo ── */}
            <header className="space-y-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div className="min-w-0 space-y-1">
                        <button
                            type="button"
                            onClick={() => router.push('/sga/docente/mesas')}
                            className="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground transition-colors font-medium rounded-xl px-2 py-1 -ml-2 hover:bg-muted/60"
                        >
                            <ArrowLeft className="h-4 w-4" /> Mesas de examen
                        </button>
                        <div className="flex flex-wrap items-center gap-3">
                            <h1 className="truncate text-2xl font-semibold leading-8 tracking-tight text-foreground">
                                {mesa.materia?.nombre ?? 'Mesa de Examen'}
                            </h1>
                            <Badge
                                variant={cerrada ? 'secondary' : 'success'}
                                className="text-xs"
                            >
                                {cerrada ? 'Acta Cerrada' : 'Acta Abierta'}
                            </Badge>
                        </div>
                        {(mesa.materia?.carrera || mesa.materia?.modulo?.plan?.carrera?.nombre) ? (
                            <p className="text-sm text-muted-foreground truncate">
                                {mesa.materia?.carrera ?? mesa.materia?.modulo?.plan?.carrera?.nombre}
                            </p>
                        ) : null}
                    </div>

                    {!cerrada && inscripciones.length > 0 && (
                        <Button
                            variant="destructive"
                            onClick={() => setShowCerrar(true)}
                            className="gap-2 shrink-0 w-fit"
                        >
                            <Lock className="h-4 w-4" />
                            Cerrar Acta
                        </Button>
                    )}
                </div>

                {/* Info strip */}
                <div className="flex flex-wrap items-center gap-x-5 gap-y-2 rounded-2xl border border-border bg-surface-subtle/60 px-4 py-3 text-sm text-muted-foreground">
                    <span className="flex items-center gap-1.5">
                        <Calendar className="h-4 w-4 text-primary" />
                        {formatFecha(mesa.fecha)}
                    </span>
                    {mesa.hora && (
                        <span className="flex items-center gap-1.5 tabular-nums">
                            <Clock className="h-4 w-4 text-primary" />
                            {mesa.hora?.slice(0, 5)}
                        </span>
                    )}
                    {mesa.aula && (
                        <span className="flex items-center gap-1.5">
                            <MapPin className="h-4 w-4 text-primary" />
                            {mesa.aula}
                        </span>
                    )}
                    <Badge variant="outline">{formatLlamado(mesa.llamado)}</Badge>
                    <span className="flex items-center gap-1.5 tabular-nums">
                        <Users className="h-4 w-4 text-primary" />
                        {resumen.total} inscriptos
                    </span>
                </div>

                {resumen.total > 0 && (
                    <div className="flex flex-wrap gap-4 text-xs">
                        {resumen.aprobados > 0 && (
                            <span className="flex items-center gap-1.5 text-success font-medium">
                                <CheckCircle2 className="h-3.5 w-3.5" /> {resumen.aprobados} aprobados
                            </span>
                        )}
                        {resumen.aplazados > 0 && (
                            <span className="flex items-center gap-1.5 text-destructive font-medium">
                                <XCircle className="h-3.5 w-3.5" /> {resumen.aplazados} aplazados
                            </span>
                        )}
                        {resumen.ausentes > 0 && (
                            <span className="flex items-center gap-1.5 text-muted-foreground font-medium">
                                <MinusCircle className="h-3.5 w-3.5" /> {resumen.ausentes} ausentes
                            </span>
                        )}
                        {resumen.pendientes > 0 && (
                            <span className="flex items-center gap-1.5 text-primary font-medium">
                                <Users className="h-3.5 w-3.5" /> {resumen.pendientes} pendientes
                            </span>
                        )}
                    </div>
                )}
            </header>

            {inscripciones.length > 0 && (
                <>
                    {/* Pills de filtro estilo Brevo Contactos */}
                    <div className="flex flex-wrap items-center gap-2">
                        {filterPills.map((pill) => {
                            const active = estadoFiltro === pill.key;
                            return (
                                <button
                                    key={pill.key}
                                    type="button"
                                    onClick={() => {
                                        setEstadoFiltro(pill.key);
                                        setPage(0);
                                    }}
                                    className={`h-9 rounded-xl border px-3.5 text-sm font-medium transition-colors ${
                                        active
                                            ? 'border-primary bg-primary/10 text-primary'
                                            : 'border-border bg-card text-foreground shadow-2xs hover:bg-muted/50'
                                    }`}
                                >
                                    {pill.label}
                                </button>
                            );
                        })}
                    </div>

                    {/* Toolbar contador + buscador */}
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <p className="text-sm text-muted-foreground tabular-nums">
                            {inscripcionesFiltradas.length} {inscripcionesFiltradas.length === 1 ? 'inscripto' : 'inscriptos'}
                        </p>
                        <div className="relative w-full sm:w-[260px]">
                            <Search className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground w-4 h-4" />
                            <input
                                type="search"
                                aria-label="Buscar alumno o DNI"
                                placeholder="Buscar alumno o DNI"
                                value={search}
                                onChange={(e) => {
                                    setSearch(e.target.value);
                                    setPage(0);
                                }}
                                className="h-9 pl-9 pr-3 w-full rounded-xl border border-border bg-card text-sm transition-colors placeholder:text-muted-foreground focus-visible:outline-none focus-visible:border-primary focus-visible:ring-[3px] focus-visible:ring-primary/20"
                            />
                        </div>
                    </div>
                </>
            )}

            {/* ── Card de Tabla ── */}
            <div className="bg-card rounded-[20px] border border-border flex flex-col overflow-hidden">
                <div className="overflow-x-auto">
                    {inscripciones.length === 0 ? (
                        <div className="flex flex-col items-center justify-center py-20 text-muted-foreground">
                            <Users className="h-12 w-12 mb-4 opacity-40" />
                            <p>No hay alumnos inscriptos en esta mesa.</p>
                        </div>
                    ) : inscripcionesFiltradas.length === 0 ? (
                        <div className="flex flex-col items-center justify-center py-14 text-muted-foreground">
                            <p className="text-sm font-medium text-foreground">Sin alumnos para los filtros seleccionados</p>
                        </div>
                    ) : (
                        <Table>
                            <TableHeader className="sticky top-0 z-10 bg-card">
                                <TableRow className="hover:bg-transparent">
                                    <TableHead className="w-[50px] h-14">#</TableHead>
                                    <TableHead className="font-bold text-foreground border-r border-border/60 h-14">Alumno</TableHead>
                                    <TableHead className="w-[100px] h-14">DNI</TableHead>
                                    <TableHead className="w-[100px] text-center h-14">Condición</TableHead>
                                    <TableHead className="w-[100px] text-center h-14">Nota</TableHead>
                                    <TableHead className="w-[100px] h-14">Folio</TableHead>
                                    <TableHead className="w-[100px] h-14">Libro</TableHead>
                                    <TableHead className="w-[120px] text-center h-14">Estado</TableHead>
                                    {!cerrada && <TableHead className="w-[80px] h-14" />}
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {inscripcionesVisibles.map((insc, idx) => {
                                    const local = locales[insc.id] || { nota: '', folio: '', libro: '' };
                                    const isSaving = saving.has(insc.id);
                                    const yaCalificado = insc.estado !== 'inscripto';
                                    const alumnoNombre = insc.alumno
                                        ? `${insc.alumno.apellido}, ${insc.alumno.nombre}`
                                        : `alumno #${insc.id}`;

                                    return (
                                        <TableRow key={insc.id} className={`h-14 ${yaCalificado ? 'opacity-80' : ''}`}>
                                            <TableCell className="text-muted-foreground text-xs tabular-nums">
                                                {safePage * pageSize + idx + 1}
                                            </TableCell>
                                            <TableCell className="font-semibold text-foreground border-r border-border/60">
                                                {insc.alumno
                                                    ? `${insc.alumno.apellido}, ${insc.alumno.nombre}`
                                                    : '—'}
                                            </TableCell>
                                            <TableCell className="text-sm text-muted-foreground tabular-nums">
                                                {insc.alumno?.dni ?? '—'}
                                            </TableCell>
                                            <TableCell className="text-center">
                                                {condicionBadge(insc.condicion_inscripcion)}
                                            </TableCell>
                                            <TableCell className="text-center">
                                                {cerrada || yaCalificado ? (
                                                    <span className="font-semibold tabular-nums">
                                                        {insc.nota != null ? Number(insc.nota).toFixed(0) : '—'}
                                                    </span>
                                                ) : (
                                                    <Input
                                                        type="number"
                                                        min={1}
                                                        max={10}
                                                        step={1}
                                                        aria-label={`Nota de ${alumnoNombre}`}
                                                        className="w-20 h-9 rounded-xl text-center mx-auto tabular-nums"
                                                        value={local.nota}
                                                        onChange={(e) =>
                                                            handleChange(insc.id, 'nota', e.target.value)
                                                        }
                                                        disabled={isSaving}
                                                    />
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                {cerrada || yaCalificado ? (
                                                    <span className="text-sm tabular-nums">{insc.folio || '—'}</span>
                                                ) : (
                                                    <Input
                                                        aria-label={`Folio de ${alumnoNombre}`}
                                                        className="w-20 h-9 rounded-xl"
                                                        value={local.folio}
                                                        onChange={(e) =>
                                                            handleChange(insc.id, 'folio', e.target.value)
                                                        }
                                                        disabled={isSaving}
                                                        placeholder="Folio"
                                                    />
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                {cerrada || yaCalificado ? (
                                                    <span className="text-sm tabular-nums">{insc.libro || '—'}</span>
                                                ) : (
                                                    <Input
                                                        aria-label={`Libro de ${alumnoNombre}`}
                                                        className="w-20 h-9 rounded-xl"
                                                        value={local.libro}
                                                        onChange={(e) =>
                                                            handleChange(insc.id, 'libro', e.target.value)
                                                        }
                                                        disabled={isSaving}
                                                        placeholder="Libro"
                                                    />
                                                )}
                                            </TableCell>
                                            <TableCell className="text-center">
                                                {estadoBadge(insc.estado)}
                                            </TableCell>
                                            {!cerrada && (
                                                <TableCell>
                                                    {!yaCalificado && (
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            disabled={isSaving || !dirty.has(insc.id)}
                                                            onClick={() => handleGuardarNota(insc.id)}
                                                        >
                                                            {isSaving ? (
                                                                <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                                            ) : (
                                                                <Save className="h-3.5 w-3.5" />
                                                            )}
                                                        </Button>
                                                    )}
                                                </TableCell>
                                            )}
                                        </TableRow>
                                    );
                                })}
                            </TableBody>
                        </Table>
                    )}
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
                        itemLabel="inscriptos"
                    />
                )}

                {/* ── Footer aviso ── */}
                {!cerrada && inscripciones.length > 0 && (
                    <div className="px-5 py-3 border-t border-border bg-surface-subtle/70">
                        <p className="text-xs text-muted-foreground">
                            {resumen.pendientes > 0
                                ? `${resumen.pendientes} alumno(s) sin calificar — serán marcados como ausentes al cerrar.`
                                : 'Todos los alumnos fueron calificados.'}
                        </p>
                    </div>
                )}
            </div>

            {/* ── Dialog: Cerrar Acta ── */}
            <AlertDialog open={showCerrar} onOpenChange={setShowCerrar}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>¿Cerrar el acta de examen?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Los alumnos que no hayan sido calificados serán marcados como <strong>ausentes</strong>.
                            <strong className="block mt-2 text-destructive">
                                Esta acción no se puede deshacer.
                            </strong>
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel disabled={cerrando}>Cancelar</AlertDialogCancel>
                        <AlertDialogAction
                            onClick={handleCerrarMesa}
                            disabled={cerrando}
                            className="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                        >
                            {cerrando ? (
                                <Loader2 className="h-4 w-4 animate-spin mr-2" />
                            ) : (
                                <Lock className="h-4 w-4 mr-2" />
                            )}
                            Cerrar Acta
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </div>
    );
}
