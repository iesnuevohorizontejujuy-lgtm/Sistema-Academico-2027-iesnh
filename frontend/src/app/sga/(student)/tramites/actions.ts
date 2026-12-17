'use server';

import { revalidatePath } from 'next/cache';
import { apiJson, ApiError, unwrapData } from '@/lib/api';
import type { TramiteAcademicoV2 } from './types';

export async function crearTramiteAction(payload: {
    codigo: string;
    carrera_id: number;
    datos_solicitud: Record<string, string>;
}): Promise<{ success: boolean; tramite?: TramiteAcademicoV2; error?: string }> {
    try {
        const raw = await apiJson<unknown>('/alumno/tramites', {
            method: 'POST',
            body: JSON.stringify(payload),
            cache: 'no-store',
        });
        const tramite = unwrapData<TramiteAcademicoV2>(raw);
        revalidatePath('/sga/tramites');
        return { success: true, tramite };
    } catch (error) {
        if (error instanceof ApiError && error.status === 422) {
            const payloadErr = error.payload as { errors?: Record<string, string[]> } | undefined;
            const first = payloadErr?.errors ? Object.values(payloadErr.errors).flat()[0] : undefined;
            return { success: false, error: first ?? error.message };
        }

        return {
            success: false,
            error: error instanceof Error ? error.message : 'No pudimos registrar el trámite.',
        };
    }
}

export async function subsanarTramiteAction(
    publicToken: string,
    datosSolicitud: Record<string, string>,
    comentario?: string,
): Promise<{ success: boolean; tramite?: TramiteAcademicoV2; error?: string }> {
    try {
        const raw = await apiJson<unknown>(`/alumno/tramites/${encodeURIComponent(publicToken)}/subsanar`, {
            method: 'PATCH',
            body: JSON.stringify({
                datos_solicitud: datosSolicitud,
                comentario: comentario || undefined,
            }),
            cache: 'no-store',
        });
        const tramite = unwrapData<TramiteAcademicoV2>(raw);
        revalidatePath('/sga/tramites');
        return { success: true, tramite };
    } catch (error) {
        if (error instanceof ApiError && error.status === 422) {
            const payloadErr = error.payload as { errors?: Record<string, string[]> } | undefined;
            const first = payloadErr?.errors ? Object.values(payloadErr.errors).flat()[0] : undefined;
            return { success: false, error: first ?? error.message };
        }

        return {
            success: false,
            error: error instanceof Error ? error.message : 'No pudimos enviar la subsanación.',
        };
    }
}
