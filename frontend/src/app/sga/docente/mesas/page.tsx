'use client';

import { useState, useEffect } from 'react';
import Link from 'next/link';
import { Loader2, FileText, Calendar, Clock, MapPin, Users, ChevronRight } from 'lucide-react';
import { toast } from 'sonner';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { fetchMisMesas } from '../actions';
import type { MesaDocente } from './types';

function formatLlamado(llamado?: string) {
    return llamado === 'primer_llamado' ? '1° Llamado' : '2° Llamado';
}

function formatFecha(fecha?: string) {
    if (!fecha) return '—';
    return new Date(fecha).toLocaleDateString('es-AR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    });
}

function formatHora(hora?: string) {
    if (!hora) return null;
    return hora.slice(0, 5); // "HH:mm"
}

export default function MesasDocentePage() {
    const [mesas, setMesas] = useState<MesaDocente[]>([]);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        fetchMisMesas()
            .then((data) => setMesas(Array.isArray(data) ? data : []))
            .catch(() => toast.error('Error al cargar las mesas de examen'))
            .finally(() => setLoading(false));
    }, []);

    if (loading) {
        return (
            <div className="flex items-center justify-center min-h-[60vh]">
                <Loader2 className="animate-spin h-8 w-8 text-muted-foreground" />
            </div>
        );
    }

    const mesasAbiertas = mesas.filter((m) => m.estado === 'abierta');
    const mesasCerradas = mesas.filter((m) => m.estado === 'cerrada');

    return (
        <div className="space-y-6 pb-10 pt-2">
            {/* Encabezado */}
            <div>
                <h1 className="text-2xl font-semibold leading-8 tracking-tight text-foreground">
                    Mesas de Examen
                </h1>
                <p className="text-muted-foreground text-sm mt-1">
                    Mesas donde participás como presidente o vocal del tribunal.
                </p>
            </div>

            {mesas.length === 0 ? (
                <Card>
                    <CardContent className="py-12 text-center">
                        <FileText className="mx-auto h-12 w-12 text-muted-foreground/40 mb-4" />
                        <p className="text-muted-foreground">No tenés mesas de examen asignadas.</p>
                    </CardContent>
                </Card>
            ) : (
                <Tabs defaultValue={mesasAbiertas.length > 0 ? 'abiertas' : 'cerradas'} className="gap-5">
                    <TabsList variant="line">
                        <TabsTrigger value="abiertas">
                            Abiertas ({mesasAbiertas.length})
                        </TabsTrigger>
                        <TabsTrigger value="cerradas">
                            Cerradas ({mesasCerradas.length})
                        </TabsTrigger>
                    </TabsList>

                    <TabsContent value="abiertas" className="m-0">
                        {mesasAbiertas.length === 0 ? (
                            <Card>
                                <CardContent className="py-12 text-center">
                                    <p className="text-sm text-muted-foreground">No hay mesas abiertas en este momento.</p>
                                </CardContent>
                            </Card>
                        ) : (
                            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                {mesasAbiertas.map((mesa) => (
                                    <MesaCard key={mesa.id} mesa={mesa} />
                                ))}
                            </div>
                        )}
                    </TabsContent>

                    <TabsContent value="cerradas" className="m-0">
                        {mesasCerradas.length === 0 ? (
                            <Card>
                                <CardContent className="py-12 text-center">
                                    <p className="text-sm text-muted-foreground">No hay mesas cerradas registradas.</p>
                                </CardContent>
                            </Card>
                        ) : (
                            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                {mesasCerradas.map((mesa) => (
                                    <MesaCard key={mesa.id} mesa={mesa} />
                                ))}
                            </div>
                        )}
                    </TabsContent>
                </Tabs>
            )}
        </div>
    );
}

function MesaCard({ mesa }: { mesa: MesaDocente }) {
    const carrera = mesa.materia?.carrera ?? mesa.materia?.modulo?.plan?.carrera?.nombre ?? '';
    const hora = formatHora(mesa.hora);
    const cerrada = mesa.estado === 'cerrada';
    const inscriptosCount = mesa.inscriptos_count ?? mesa.inscripciones_mesa?.length ?? 0;

    return (
        <Link href={`/sga/docente/mesas/${mesa.id}`}>
            <Card className={`group hover:border-primary/40 transition-colors cursor-pointer ${cerrada ? 'opacity-80' : ''}`}>
                <CardHeader className="pb-2">
                    <div className="flex items-start justify-between gap-2">
                        <div className="min-w-0">
                            <CardTitle className="text-base font-bold truncate">
                                {mesa.materia?.nombre ?? 'Materia'}
                            </CardTitle>
                            {carrera && (
                                <CardDescription className="text-xs truncate">
                                    {carrera}
                                </CardDescription>
                            )}
                        </div>
                        <Badge
                            variant={cerrada ? 'secondary' : 'soft'}
                            className={cerrada ? 'shrink-0' : 'shrink-0 bg-emerald-500/12 text-emerald-700 dark:text-emerald-300'}
                        >
                            {cerrada ? 'Cerrada' : 'Abierta'}
                        </Badge>
                    </div>
                </CardHeader>
                <CardContent className="space-y-2 text-sm text-muted-foreground">
                    <div className="flex items-center gap-4 flex-wrap">
                        <span className="flex items-center gap-1.5">
                            <Calendar className="h-3.5 w-3.5" />
                            {formatFecha(mesa.fecha)}
                        </span>
                        {hora && (
                            <span className="flex items-center gap-1.5">
                                <Clock className="h-3.5 w-3.5" />
                                {hora}
                            </span>
                        )}
                        {mesa.aula && (
                            <span className="flex items-center gap-1.5">
                                <MapPin className="h-3.5 w-3.5" />
                                {mesa.aula}
                            </span>
                        )}
                    </div>

                    <div className="flex items-center justify-between">
                        <Badge variant="outline" className="text-xs">
                            {formatLlamado(mesa.llamado)}
                        </Badge>

                        <span className="flex items-center gap-1 text-xs">
                            <Users className="h-3.5 w-3.5" />
                            {inscriptosCount} inscriptos
                        </span>
                    </div>

                    {/* Tribunal */}
                    <div className="pt-1 border-t border-border text-xs space-y-0.5">
                        {mesa.presidente && (
                            <p>
                                <span className="font-medium">Pres.</span>{' '}
                                {mesa.presidente.apellido}, {mesa.presidente.nombre}
                            </p>
                        )}
                        {mesa.vocal1 && (
                            <p>
                                <span className="font-medium">Vocal 1:</span>{' '}
                                {mesa.vocal1.apellido}, {mesa.vocal1.nombre}
                            </p>
                        )}
                        {mesa.vocal2 && (
                            <p>
                                <span className="font-medium">Vocal 2:</span>{' '}
                                {mesa.vocal2.apellido}, {mesa.vocal2.nombre}
                            </p>
                        )}
                    </div>

                    <div className="flex justify-end pt-1">
                        <span className="text-xs text-primary flex items-center gap-1 group-hover:underline">
                            Ver acta <ChevronRight className="h-3 w-3" />
                        </span>
                    </div>
                </CardContent>
            </Card>
        </Link>
    );
}
