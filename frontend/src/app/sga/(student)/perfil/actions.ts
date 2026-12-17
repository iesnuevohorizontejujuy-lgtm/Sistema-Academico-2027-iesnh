'use server';

import { revalidateTag } from 'next/cache';
import { apiJson, ApiError, unwrapData } from '@/lib/api';
import type { ActualizarPerfilResult } from './types';

export async function actualizarPerfilAction(formData: FormData): Promise<ActualizarPerfilResult> {
    const body = new FormData();

    body.set('nombre', String(formData.get('nombre') ?? ''));
    body.set('apellido', String(formData.get('apellido') ?? ''));
    body.set('telefono', String(formData.get('telefono') ?? ''));
    body.set('domicilio', String(formData.get('domicilio') ?? ''));
    body.set('localidad_id', String(formData.get('localidad_id') ?? ''));

    const fotoPerfil = formData.get('foto_perfil');
    if (fotoPerfil instanceof File && fotoPerfil.size > 0) {
        body.set('foto_perfil', fotoPerfil);
    }

    try {
        const raw = await apiJson<unknown>('/alumno/perfil', {
            method: 'POST',
            body,
            timeoutMs: 45_000,
        });
        const data = unwrapData<ActualizarPerfilResult>(raw);

        revalidateTag('dashboard-perfil', 'max');
        revalidateTag('alumno-perfil', 'max');

        return {
            success: true,
            foto_perfil: data?.foto_perfil || null,
            userName: data?.userName || null,
            proxima_edicion_datos_personales: data?.proxima_edicion_datos_personales || null,
        };
    } catch (error) {
        if (error instanceof ApiError && error.status === 422) {
            const payload = error.payload as { errors?: Record<string, string[]> } | undefined;
            const first = payload?.errors ? Object.values(payload.errors).flat()[0] : undefined;
            return { error: first ?? error.message };
        }

        return {
            error: error instanceof Error ? error.message : 'Error al actualizar el perfil',
        };
    }
}
