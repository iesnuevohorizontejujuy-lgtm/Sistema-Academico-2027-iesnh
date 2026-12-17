'use client';

import { useState } from 'react';
import { useRouter } from 'next/navigation';
import {
    AlertCircle,
    CheckCircle2,
    Clock3,
    Download,
    ExternalLink,
    FileText,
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
import { crearTramiteAction, subsanarTramiteAction } from '../actions';
import type { CarreraTramite, TipoTramiteV2, TramiteAcademicoV2 } from '../types';

interface TramitesClientProps {
    tipos: TipoTramiteV2[];
    tramites: TramiteAcademicoV2[];
    carreras: CarreraTramite[];
    defaultDomicilio?: string;
    defaultLocalidad?: string;
}

function estadoBadgeColor(estado: string): string {
    if (['aprobado', 'entregado'].includes(estado)) {
        return 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300';
    }
    if (['cargado_en_plataforma', 'listo_para_retirar'].includes(estado)) {
        return 'bg-sky-500/15 text-sky-700 dark:text-sky-300';
    }
    if (['observado', 'rechazado'].includes(estado)) {
        return 'bg-destructive/15 text-destructive';
    }
    return 'bg-amber-500/15 text-amber-700 dark:text-amber-300';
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
    const [carreraId, setCarreraId] = useState<string>(carreras[0] ? String(carreras[0].id) : '');
    const [domicilio, setDomicilio] = useState(defaultDomicilio);
    const [localidad, setLocalidad] = useState(defaultLocalidad);
    const [lineaTransporte, setLineaTransporte] = useState('');
    const [tramo, setTramo] = useState('');
    const [destinatario, setDestinatario] = useState('');
    const [observaciones, setObservaciones] = useState('');
    const [comentarioSubsanar, setComentarioSubsanar] = useState('');
    const [loading, setLoading] = useState(false);

    const esTransporte = (codigo?: string) => codigo === 'begu' || codigo === 'begup';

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

    return (
        <div className="space-y-8">
            <section aria-label="Trámites disponibles" className="space-y-4">
                <h2 className="text-lg font-semibold text-foreground">Iniciar nuevo trámite</h2>
                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    {tipos.map((tipo) => (
                        <article key={tipo.id} className="flex flex-col justify-between rounded-2xl border border-border bg-card p-5">
                            <div>
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <span className="text-xs font-semibold uppercase tracking-wide text-primary">
                                        {tipo.codigo.replaceAll('_', ' ')}
                                    </span>
                                    <Badge variant={tipo.requiere_pago && Number(tipo.monto) > 0 ? 'outline' : 'secondary'}>
                                        {tipo.requiere_pago && Number(tipo.monto) > 0
                                            ? `$${Number(tipo.monto).toLocaleString('es-AR')}`
                                            : 'Gratuito'}
                                    </Badge>
                                </div>
                                <h3 className="mt-2 text-base font-semibold text-foreground">{tipo.nombre}</h3>
                                {tipo.descripcion ? (
                                    <p className="mt-1.5 text-sm text-muted-foreground">{tipo.descripcion}</p>
                                ) : null}
                            </div>

                            <div className="mt-4 pt-2">
                                <Button
                                    type="button"
                                    className="w-full rounded-xl"
                                    disabled={carreras.length === 0}
                                    onClick={() => abrirSolicitud(tipo)}
                                >
                                    Solicitar trámite
                                </Button>
                            </div>
                        </article>
                    ))}
                </div>
            </section>

            <section aria-label="Mis solicitudes" className="space-y-4">
                <h2 className="text-lg font-semibold text-foreground">Mis solicitudes ({tramites.length})</h2>
                {tramites.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-border bg-card px-6 py-10 text-center">
                        <FileText className="mx-auto size-8 text-muted-foreground/50" />
                        <p className="mt-3 text-sm font-medium">Aún no iniciaste trámites académicos</p>
                    </div>
                ) : (
                    <div className="space-y-3">
                        {tramites.map((tramite) => (
                            <article key={tramite.id} className="rounded-2xl border border-border bg-card p-5">
                                <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                    <div>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="font-mono text-xs font-semibold text-muted-foreground">
                                                {tramite.codigo_seguimiento}
                                            </span>
                                            <Badge className={estadoBadgeColor(tramite.estado)}>
                                                {tramite.estado_label}
                                            </Badge>
                                        </div>
                                        <h3 className="mt-1 text-base font-semibold text-foreground">
                                            {tramite.tipo_tramite?.nombre ?? 'Trámite Académico'}
                                        </h3>
                                        <p className="text-xs text-muted-foreground">
                                            {tramite.carrera?.nombre}
                                            {tramite.plan_estudio?.nombre ? ` · ${tramite.plan_estudio.nombre}` : ''}
                                        </p>
                                        {tramite.observaciones_preceptor ? (
                                            <p className="mt-2 flex items-start gap-1.5 text-sm text-destructive">
                                                <AlertCircle className="mt-0.5 size-4 shrink-0" />
                                                <span>{tramite.observaciones_preceptor}</span>
                                            </p>
                                        ) : null}
                                    </div>

                                    <div className="flex flex-wrap items-center gap-2">
                                        {tramite.estado === 'observado' && (
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                className="rounded-xl"
                                                onClick={() => abrirSubsanacion(tramite)}
                                            >
                                                <Send className="mr-1.5 size-3.5" /> Subsanar
                                            </Button>
                                        )}
                                        {tramite.checkout_url && tramite.estado === 'pendiente_pago' && (
                                            <a
                                                href={tramite.checkout_url}
                                                className="inline-flex h-9 items-center gap-1.5 rounded-xl bg-primary px-3.5 text-xs font-semibold text-primary-foreground hover:bg-primary/90"
                                            >
                                                <ExternalLink className="size-3.5" /> Pagar en MP
                                            </a>
                                        )}
                                        {tramite.tiene_pdf && (
                                            <a
                                                href={`/sga/tramites/${tramite.public_token}/pdf`}
                                                className="inline-flex h-9 items-center gap-1.5 rounded-xl border border-border px-3.5 text-xs font-semibold hover:bg-muted"
                                            >
                                                <Download className="size-3.5" /> Descargar PDF
                                            </a>
                                        )}
                                    </div>
                                </div>

                                {(tramite.eventos?.length ?? 0) > 0 && (
                                    <div className="mt-4 border-t border-border pt-3">
                                        <p className="mb-2 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                            Historial de seguimiento
                                        </p>
                                        <ul className="space-y-1.5 text-xs text-muted-foreground">
                                            {tramite.eventos!.map((ev) => (
                                                <li key={ev.id} className="flex items-center gap-2">
                                                    {ev.estado_nuevo === 'aprobado' || ev.estado_nuevo === 'entregado' ? (
                                                        <CheckCircle2 className="size-3.5 text-emerald-600" />
                                                    ) : (
                                                        <Clock3 className="size-3.5 text-primary" />
                                                    )}
                                                    <span className="font-medium text-foreground">{ev.estado_nuevo}</span>
                                                    {ev.comentario ? <span>— {ev.comentario}</span> : null}
                                                </li>
                                            ))}
                                        </ul>
                                    </div>
                                )}
                            </article>
                        ))}
                    </div>
                )}
            </section>

            {/* Modal nueva solicitud */}
            <AlertDialog open={tipoSeleccionado !== null} onOpenChange={(open) => !open && setTipoSeleccionado(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Solicitar {tipoSeleccionado?.nombre}</AlertDialogTitle>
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
                                    className="h-9 w-full rounded-xl border border-border bg-background px-3 text-sm"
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
                                    <Input id="tramite-domicilio" value={domicilio} onChange={(e) => setDomicilio(e.target.value)} />
                                </div>
                                <div className="space-y-1">
                                    <Label htmlFor="tramite-localidad">Localidad</Label>
                                    <Input id="tramite-localidad" value={localidad} onChange={(e) => setLocalidad(e.target.value)} />
                                </div>
                                <div className="space-y-1">
                                    <Label htmlFor="tramite-linea">Línea / Empresa de transporte</Label>
                                    <Input id="tramite-linea" value={lineaTransporte} onChange={(e) => setLineaTransporte(e.target.value)} />
                                </div>
                                <div className="space-y-1">
                                    <Label htmlFor="tramite-tramo">Tramo / Recorrido</Label>
                                    <Input id="tramite-tramo" value={tramo} onChange={(e) => setTramo(e.target.value)} />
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
                            <Input id="tramite-obs" value={observaciones} onChange={(e) => setObservaciones(e.target.value)} />
                        </div>
                    </div>

                    <AlertDialogFooter>
                        <AlertDialogCancel disabled={loading}>Cancelar</AlertDialogCancel>
                        <Button type="button" onClick={enviarSolicitud} disabled={loading}>
                            {loading ? <Loader2 className="mr-2 size-4 animate-spin" /> : null}
                            Confirmar solicitud
                        </Button>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>

            {/* Modal subsanación */}
            <AlertDialog open={tramiteSubsanar !== null} onOpenChange={(open) => !open && setTramiteSubsanar(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Subsanar {tramiteSubsanar?.codigo_seguimiento}</AlertDialogTitle>
                        <AlertDialogDescription>
                            {tramiteSubsanar?.observaciones_preceptor || 'Actualizá los datos indicados por Preceptoría.'}
                        </AlertDialogDescription>
                    </AlertDialogHeader>

                    <div className="space-y-3 py-2">
                        <div className="space-y-1">
                            <Label htmlFor="sub-domicilio">Domicilio</Label>
                            <Input id="sub-domicilio" value={domicilio} onChange={(e) => setDomicilio(e.target.value)} />
                        </div>
                        <div className="space-y-1">
                            <Label htmlFor="sub-linea">Línea / Empresa</Label>
                            <Input id="sub-linea" value={lineaTransporte} onChange={(e) => setLineaTransporte(e.target.value)} />
                        </div>
                        <div className="space-y-1">
                            <Label htmlFor="sub-comentario">Comentario para Preceptoría</Label>
                            <Input id="sub-comentario" value={comentarioSubsanar} onChange={(e) => setComentarioSubsanar(e.target.value)} />
                        </div>
                    </div>

                    <AlertDialogFooter>
                        <AlertDialogCancel disabled={loading}>Cancelar</AlertDialogCancel>
                        <Button type="button" onClick={enviarSubsanacion} disabled={loading}>
                            {loading ? <Loader2 className="mr-2 size-4 animate-spin" /> : null}
                            Enviar subsanación
                        </Button>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </div>
    );
}
