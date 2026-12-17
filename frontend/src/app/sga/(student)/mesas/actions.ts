'use server';

import { revalidateTag } from 'next/cache';
import { apiJson, ApiError } from '@/lib/api';
import type { InscripcionMesaResult } from './types';

export async function inscribirseMesaAction(
    carreraId: number,
    mesaExamenIds: number[],
): Promise<InscripcionMesaResult> {
    try {
        const response = await apiJson<{
            status?: string;
            checkout_url?: string | null;
            already_paid?: boolean;
        }>('/alumno/mesas/checkout', {
            method: 'POST',
            body: JSON.stringify({
                carrera_id: carreraId,
                mesa_examen_ids: mesaExamenIds,
            }),
            cache: 'no-store',
        });

        revalidateTag('mesas-disponibles', 'max');
        revalidateTag('inscripciones-mesa', 'max');
        return {
            success: true,
            initPoint: response.checkout_url ?? undefined,
            alreadyPaid: Boolean(response.already_paid || response.status === 'approved'),
        };
    } catch (error) {
        if (error instanceof ApiError && error.status === 422) {
            const payload = error.payload as { errors?: Record<string, string[]> } | undefined;
            const first = payload?.errors ? Object.values(payload.errors).flat()[0] : undefined;
            return { success: false, error: first ?? error.message };
        }

        return {
            success: false,
            error: error instanceof Error ? error.message : 'Error al inscribirse a la mesa.',
        };
    }
}
