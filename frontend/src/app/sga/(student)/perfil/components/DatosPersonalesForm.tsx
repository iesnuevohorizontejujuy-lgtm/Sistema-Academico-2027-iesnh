'use client';

import { useState } from 'react';
import type { FormEvent } from 'react';
import { Save, Loader2, AlertTriangle } from 'lucide-react';
import { useRouter } from 'next/navigation';
import { toast } from 'sonner';
import { actualizarPerfilAction } from '../actions';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    AlertDialog,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import type { AlumnoPerfilDetalle, Localidad, PerfilAlumnoData } from '../types';

interface DatosPersonalesFormProps {
    data: PerfilAlumnoData;
    alumno?: AlumnoPerfilDetalle;
    localidades?: Localidad[];
    userName: string;
}

export function DatosPersonalesForm({ data, alumno = {}, localidades = [], userName }: DatosPersonalesFormProps) {
    const router = useRouter();
    const [nombre, setNombre] = useState(data?.nombre || '');
    const [apellido, setApellido] = useState(data?.apellido || '');
    const [telefono, setTelefono] = useState(alumno.telefono || '');
    const [domicilio, setDomicilio] = useState(alumno.domicilio || '');
    const [localidadId, setLocalidadId] = useState(
        String(data?.localidad_id || alumno.localidad_id || '')
    );
    const [loadingDatosPersonales, setLoadingDatosPersonales] = useState(false);
    const [mostrarAlertaDatosPersonales, setMostrarAlertaDatosPersonales] = useState(false);
    const [proximaEdicionDatosPersonales, setProximaEdicionDatosPersonales] = useState<string | null>(
        data?.proxima_edicion_datos_personales || null
    );
    const [puedeEditarDatosPersonales, setPuedeEditarDatosPersonales] = useState(
        data?.puede_editar_datos_personales ?? true
    );

    const seCambianCamposRestringidos =
        nombre !== (data?.nombre || '')
        || apellido !== (data?.apellido || '')
        || telefono !== (alumno.telefono || '')
        || localidadId !== String(data?.localidad_id || alumno.localidad_id || '')
        || domicilio !== (alumno.domicilio || '');

    const tieneCambiosDatosPersonales =
        nombre !== (data?.nombre || '')
        || apellido !== (data?.apellido || '')
        || telefono !== (alumno.telefono || '')
        || domicilio !== (alumno.domicilio || '')
        || localidadId !== String(data?.localidad_id || alumno.localidad_id || '');

    const buildPerfilFormData = () => {
        const formData = new FormData();
        formData.set('nombre', nombre);
        formData.set('apellido', apellido);
        formData.set('userName', userName || '');
        formData.set('telefono', telefono);
        formData.set('domicilio', domicilio);
        formData.set('localidad_id', localidadId);

        return formData;
    };

    const handlePrepararGuardadoDatosPersonales = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();

        if (!puedeEditarDatosPersonales) {
            toast.error(
                proximaEdicionDatosPersonales
                    ? `Vas a poder volver a cambiar tus datos personales desde el ${new Date(`${proximaEdicionDatosPersonales}T00:00:00`).toLocaleDateString('es-AR')}.`
                    : 'No podés modificar tus datos personales por el período de seguridad de 21 días.'
            );
            return;
        }

        if (!tieneCambiosDatosPersonales) {
            toast.info('No hay cambios pendientes para guardar en Datos Personales');
            return;
        }

        setMostrarAlertaDatosPersonales(true);
    };

    const handleConfirmarGuardadoDatosPersonales = async () => {
        setLoadingDatosPersonales(true);

        const result = await actualizarPerfilAction(buildPerfilFormData());

        if (result.error) {
            toast.error(result.error);
            setLoadingDatosPersonales(false);
            return;
        }

        toast.success('Datos personales actualizados correctamente');

        if (result.proxima_edicion_datos_personales) {
            setProximaEdicionDatosPersonales(result.proxima_edicion_datos_personales);
            if (seCambianCamposRestringidos) {
                setPuedeEditarDatosPersonales(false);
            }
        }

        setMostrarAlertaDatosPersonales(false);
        router.refresh();
        setLoadingDatosPersonales(false);
    };

    return (
        <>
            <section className="grid grid-cols-1 gap-6 py-7 lg:grid-cols-[240px_minmax(0,1fr)]">
                <div>
                    <h2 className="text-base font-semibold text-foreground">Información personal</h2>
                    <p className="mt-1 text-sm leading-6 text-muted-foreground">
                        Verificá que tus datos estén actualizados. Por seguridad, sólo pueden modificarse cada 21 días.
                    </p>
                    {proximaEdicionDatosPersonales && !puedeEditarDatosPersonales ? (
                        <div className="mt-4 rounded-xl border border-border border-l-4 border-l-warning bg-muted/40 p-3.5 text-xs leading-5 text-muted-foreground">
                            Vas a poder volver a modificar tus datos personales desde el{' '}
                            <strong className="font-semibold tabular-nums text-foreground">
                                {new Date(`${proximaEdicionDatosPersonales}T00:00:00`).toLocaleDateString('es-AR')}
                            </strong>.
                        </div>
                    ) : null}
                </div>

                <form onSubmit={handlePrepararGuardadoDatosPersonales} className="max-w-2xl space-y-5">
                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div className="space-y-2">
                            <Label htmlFor="nombre">
                                Nombre <span className="text-destructive">*</span>
                            </Label>
                            <Input
                                id="nombre"
                                name="nombre"
                                value={nombre}
                                onChange={(e) => setNombre(e.target.value)}
                                required
                                maxLength={100}
                                autoComplete="given-name"
                                disabled={!puedeEditarDatosPersonales}
                                className="h-11 rounded-[10px] px-4"
                            />
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="apellido">
                                Apellido <span className="text-destructive">*</span>
                            </Label>
                            <Input
                                id="apellido"
                                name="apellido"
                                value={apellido}
                                onChange={(e) => setApellido(e.target.value)}
                                required
                                maxLength={100}
                                autoComplete="family-name"
                                disabled={!puedeEditarDatosPersonales}
                                className="h-11 rounded-[10px] px-4"
                            />
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div className="space-y-2">
                            <Label htmlFor="telefono">Teléfono</Label>
                            <Input
                                id="telefono"
                                name="telefono"
                                type="tel"
                                value={telefono}
                                onChange={(e) => setTelefono(e.target.value)}
                                maxLength={30}
                                autoComplete="tel"
                                placeholder="Ej.: 388 400-1234"
                                disabled={!puedeEditarDatosPersonales}
                                className="h-11 rounded-[10px] px-4"
                            />
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="localidad_id">Localidad</Label>
                            <select
                                id="localidad_id"
                                value={localidadId}
                                onChange={(e) => setLocalidadId(e.target.value)}
                                disabled={!puedeEditarDatosPersonales}
                                name="localidad_id"
                                autoComplete="address-level2"
                                className="h-11 w-full rounded-[10px] border border-input bg-card px-4 text-sm text-foreground outline-none transition-colors focus-visible:border-secondary focus-visible:ring-3 focus-visible:ring-secondary/20 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <option value="">Seleccioná una localidad</option>
                                {localidades.map((localidad) => (
                                    <option key={localidad.id} value={String(localidad.id)}>
                                        {localidad.nombre}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>

                    <div className="space-y-2">
                        <Label htmlFor="domicilio">Dirección</Label>
                        <Input
                            id="domicilio"
                            name="domicilio"
                            value={domicilio}
                            onChange={(e) => setDomicilio(e.target.value)}
                            maxLength={255}
                            autoComplete="street-address"
                            placeholder="Ej.: Av. Libertador 1234"
                            disabled={!puedeEditarDatosPersonales}
                            className="h-11 rounded-[10px] px-4"
                        />
                    </div>

                    <div className="flex justify-end pt-2">
                        <Button
                            type="submit"
                            disabled={loadingDatosPersonales || !tieneCambiosDatosPersonales}
                            className="w-full gap-2 sm:w-auto"
                        >
                            {loadingDatosPersonales ? (
                                <Loader2 size={16} className="animate-spin" />
                            ) : (
                                <Save size={16} />
                            )}
                            {loadingDatosPersonales ? 'Guardando...' : 'Guardar datos personales'}
                        </Button>
                    </div>
                </form>
            </section>

            <AlertDialog open={mostrarAlertaDatosPersonales} onOpenChange={setMostrarAlertaDatosPersonales}>
                <AlertDialogContent className="rounded-[20px]">
                    <AlertDialogHeader>
                        <div className="mb-2 inline-flex h-10 w-10 items-center justify-center rounded-xl bg-warning-container text-on-warning-container">
                            <AlertTriangle size={18} />
                        </div>
                        <AlertDialogTitle className="font-display font-normal">Confirmar guardado de datos personales</AlertDialogTitle>
                        <AlertDialogDescription>
                            Si continuás, Nombre, Apellido, Teléfono, Localidad y Dirección no se podrán modificar por 21 días.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setMostrarAlertaDatosPersonales(false)}
                            disabled={loadingDatosPersonales}
                        >
                            Cancelar
                        </Button>
                        <Button
                            type="button"
                            onClick={handleConfirmarGuardadoDatosPersonales}
                            disabled={loadingDatosPersonales}
                            className="gap-2"
                        >
                            {loadingDatosPersonales ? (
                                <Loader2 size={16} className="animate-spin" />
                            ) : (
                                <Save size={16} />
                            )}
                            {loadingDatosPersonales ? 'Guardando...' : 'Confirmar y guardar'}
                        </Button>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </>
    );
}
