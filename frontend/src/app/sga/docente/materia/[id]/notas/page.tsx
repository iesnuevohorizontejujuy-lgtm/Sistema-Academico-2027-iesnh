'use client';

import { use, useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    Loader2,
    Lock,
    Save,
} from 'lucide-react';
import { toast } from 'sonner';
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
import { fetchCursoDocente, guardarNotasFinalesAction } from '../../../actions';

interface NominaItem {
    cursada_id: number;
    alumno_id: number;
    dni: string;
    apellido: string;
    nombre: string;
    tipo_inscripcion: string;
    estado: string;
    nota_final: number | null;
    fecha_nota_final: string | null;
    vencimiento_regularidad: string | null;
    cerrada: boolean;
    practica_profesional_pagada: boolean;
    habilitado_calificar_practica: boolean;
}

interface CursoDetalle {
    clase?: {
        id: number;
        ciclo_lectivo: number;
        carrera: string;
        modulo: string;
        division: string;
        materia_id: number;
        materia: string;
        regimen_aprobacion: string;
        es_practica_profesional: boolean;
    };
    nomina?: NominaItem[];
    error?: string;
}

interface RegistroLocal {
    estado: string;
    nota_final: string;
    fecha_nota_final: string;
}

const ESTADOS_FINAL_VALIDOS = new Set(['promocionado', 'regularizado', 'libre', 'ausente', 'equivalencia']);

export default function NotasFinalesPage({ params }: { params: Promise<{ id: string }> }) {
    const { id } = use(params);
    const [data, setData] = useState<CursoDetalle | null>(null);
    const [locales, setLocales] = useState<Record<number, RegistroLocal>>({});
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [confirmCerrar, setConfirmCerrar] = useState(false);

    const cargar = useCallback(async () => {
        setLoading(true);
        try {
            const res = (await fetchCursoDocente(id)) as CursoDetalle;
            setData(res);

            const init: Record<number, RegistroLocal> = {};
            for (const row of res.nomina ?? []) {
                init[row.cursada_id] = {
                    estado: row.estado,
                    nota_final: row.nota_final !== null && row.nota_final !== undefined ? String(row.nota_final) : '',
                    fecha_nota_final: row.fecha_nota_final ?? new Date().toISOString().slice(0, 10),
                };
            }
            setLocales(init);
        } catch {
            toast.error('Error al cargar la nómina de cursada.');
        } finally {
            setLoading(false);
        }
    }, [id]);

    useEffect(() => {
        void cargar();
    }, [cargar]);

    const updateRow = (cursadaId: number, patch: Partial<RegistroLocal>) => {
        setLocales((prev) => ({
            ...prev,
            [cursadaId]: {
                ...prev[cursadaId],
                ...patch,
            },
        }));
    };

    const enviarCalificaciones = async (cerrarPlanilla: boolean) => {
        const nomina = data?.nomina ?? [];
        const registros = nomina
            .filter((row) => !row.cerrada)
            .flatMap((row) => {
                const local = locales[row.cursada_id];
                if (!local || !ESTADOS_FINAL_VALIDOS.has(local.estado)) {
                    return [];
                }

                const notaParsed =
                    local.nota_final.trim() !== '' ? Number(local.nota_final.replace(',', '.')) : null;

                return [
                    {
                        cursada_id: row.cursada_id,
                        estado: local.estado,
                        nota_final: notaParsed !== null && Number.isFinite(notaParsed) ? notaParsed : null,
                        fecha_nota_final: local.fecha_nota_final || null,
                    },
                ];
            });

        if (registros.length === 0) {
            toast.error('Seleccioná la condición final de al menos un alumno antes de guardar.');
            return;
        }

        setSaving(true);
        try {
            await guardarNotasFinalesAction(id, {
                registros,
                cerrar_planilla: cerrarPlanilla,
            });
            toast.success(
                cerrarPlanilla
                    ? 'Planilla cerrada definitivamente y consolidada en Libro Matriz.'
                    : 'Calificaciones finales guardadas.',
            );
            setConfirmCerrar(false);
            await cargar();
        } catch (error) {
            toast.error(error instanceof Error ? error.message : 'No se pudieron guardar las notas.');
        } finally {
            setSaving(false);
        }
    };

    if (loading) {
        return (
            <div className="flex min-h-[60vh] items-center justify-center">
                <Loader2 className="size-8 animate-spin text-muted-foreground" />
            </div>
        );
    }

    if (!data?.clase || data.error) {
        return (
            <div className="mx-auto max-w-4xl space-y-4 py-12 text-center">
                <h1 className="text-xl font-semibold">No se pudo acceder a la comisión</h1>
                <p className="text-sm text-muted-foreground">{data?.error || 'Comisión no encontrada o sin permisos.'}</p>
                <Button asChild variant="outline">
                    <Link href="/sga/docente/dashboard">Volver al panel</Link>
                </Button>
            </div>
        );
    }

    const clase = data.clase;
    const nomina = data.nomina ?? [];
    const esPromocional = clase.regimen_aprobacion === 'promocional';
    const hayAbiertas = nomina.some((r) => !r.cerrada);

    return (
        <div className="mx-auto max-w-7xl space-y-6 pb-12 pt-2">
            <header className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div className="space-y-1">
                    <Link
                        href="/sga/docente/dashboard"
                        className="inline-flex items-center gap-1.5 text-sm font-medium text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" /> Volver a comisiones
                    </Link>
                    <div className="flex flex-wrap items-center gap-2.5">
                        <h1 className="text-2xl font-semibold tracking-tight text-foreground">{clase.materia}</h1>
                        <Badge variant="soft">
                            {esPromocional ? 'Régimen Promocional' : 'Examen Final'}
                        </Badge>
                        {clase.es_practica_profesional ? (
                            <Badge variant="outline">Práctica Profesional</Badge>
                        ) : null}
                        {!hayAbiertas && nomina.length > 0 ? (
                            <Badge variant="success">
                                <CheckCircle2 className="mr-1 size-3" /> Planilla cerrada
                            </Badge>
                        ) : null}
                    </div>
                    <p className="text-sm text-muted-foreground">
                        {clase.carrera} · {clase.modulo} · {clase.division} · Ciclo {clase.ciclo_lectivo}
                    </p>
                </div>

                {hayAbiertas && (
                    <div className="flex flex-wrap items-center gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => void enviarCalificaciones(false)}
                            disabled={saving}
                            className="rounded-xl"
                        >
                            {saving ? <Loader2 className="mr-2 size-4 animate-spin" /> : <Save className="mr-2 size-4" />}
                            Guardar notas
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            onClick={() => setConfirmCerrar(true)}
                            disabled={saving}
                            className="rounded-xl"
                        >
                            <Lock className="mr-2 size-4" />
                            Cerrar planilla
                        </Button>
                    </div>
                )}
            </header>

            <div className="overflow-hidden rounded-[20px] border border-border bg-card">
                <div className="overflow-x-auto">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>DNI</TableHead>
                            <TableHead>Estudiante</TableHead>
                            <TableHead>Condición Final</TableHead>
                            <TableHead className="w-32">Nota Final</TableHead>
                            <TableHead className="w-40">Fecha</TableHead>
                            <TableHead>Estado</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {nomina.length === 0 ? (
                            <TableRow>
                                <TableCell colSpan={6} className="py-10 text-center text-sm text-muted-foreground">
                                    No hay estudiantes inscriptos en esta comisión.
                                </TableCell>
                            </TableRow>
                        ) : (
                            nomina.map((row) => {
                                const local = locales[row.cursada_id] ?? {
                                    estado: row.estado,
                                    nota_final: '',
                                    fecha_nota_final: '',
                                };
                                const bloqueadaPractica = !row.habilitado_calificar_practica;
                                const soloLectura = row.cerrada;

                                return (
                                    <TableRow key={row.cursada_id}>
                                        <TableCell className="font-mono text-xs">{row.dni}</TableCell>
                                        <TableCell className="font-medium">
                                            {row.apellido}, {row.nombre}
                                        </TableCell>
                                        <TableCell>
                                            <select
                                                aria-label={`Condición de ${row.apellido}, ${row.nombre}`}
                                                disabled={soloLectura}
                                                value={local.estado}
                                                onChange={(e) => updateRow(row.cursada_id, { estado: e.target.value })}
                                                className="h-9 rounded-xl border border-border bg-background px-2.5 text-sm disabled:opacity-60"
                                            >
                                                <option value="cursando">Cursando (sin calificar)</option>
                                                {esPromocional && (
                                                    <option value="promocionado" disabled={bloqueadaPractica}>
                                                        Promocionado
                                                    </option>
                                                )}
                                                <option value="regularizado" disabled={bloqueadaPractica}>
                                                    Regularizado
                                                </option>
                                                <option value="libre">Libre</option>
                                                <option value="ausente">Ausente</option>
                                            </select>
                                        </TableCell>
                                        <TableCell>
                                            <Input
                                                type="number"
                                                min={1}
                                                max={10}
                                                step={0.5}
                                                aria-label={`Nota final de ${row.apellido}, ${row.nombre}`}
                                                disabled={soloLectura || bloqueadaPractica || local.estado === 'ausente' || local.estado === 'libre' || local.estado === 'cursando'}
                                                value={local.nota_final}
                                                onChange={(e) => updateRow(row.cursada_id, { nota_final: e.target.value })}
                                                placeholder="1–10"
                                                className="h-9 rounded-xl"
                                            />
                                        </TableCell>
                                        <TableCell>
                                            <Input
                                                type="date"
                                                aria-label={`Fecha de nota final de ${row.apellido}, ${row.nombre}`}
                                                disabled={soloLectura}
                                                value={local.fecha_nota_final}
                                                onChange={(e) => updateRow(row.cursada_id, { fecha_nota_final: e.target.value })}
                                                className="h-9 rounded-xl"
                                            />
                                        </TableCell>
                                        <TableCell>
                                            {row.cerrada ? (
                                                <Badge variant="secondary">Cerrada</Badge>
                                            ) : bloqueadaPractica ? (
                                                <Badge variant="warning">
                                                    <AlertTriangle className="mr-1 size-3" /> Práctica impaga
                                                </Badge>
                                            ) : (
                                                <Badge variant="outline">Abierta</Badge>
                                            )}
                                        </TableCell>
                                    </TableRow>
                                );
                            })
                        )}
                    </TableBody>
                </Table>
                </div>
            </div>

            <AlertDialog open={confirmCerrar} onOpenChange={setConfirmCerrar}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>¿Cerrar planilla definitiva?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Al cerrar la planilla se consolidarán las calificaciones en el historial académico y no podrás modificarlas sin solicitar rectificación a Preceptoría.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel disabled={saving}>Cancelar</AlertDialogCancel>
                        <AlertDialogAction onClick={() => void enviarCalificaciones(true)} disabled={saving}>
                            Confirmar cierre
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </div>
    );
}
