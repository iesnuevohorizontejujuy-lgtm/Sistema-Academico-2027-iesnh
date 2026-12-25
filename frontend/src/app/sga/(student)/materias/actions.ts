'use server';

import { revalidatePath } from 'next/cache';
import { apiJson, ApiError } from '@/lib/api';
import type { CheckoutMateriasResult } from './types';

export async function checkoutMateriasAction(
    carreraId: number,
    items: Array<{ materia_id: number; clase_id: number }>,
): Promise<CheckoutMateriasResult> {
    try {
        const res = await apiJson<{
            status?: string;
            already_paid?: boolean;
            exenta_pago?: boolean;
            public_token?: string;
            monto?: number;
            checkout_url?: string | null;
            choques_horarios?: unknown[];
        }>('/alumno/inscripciones-materias/checkout', {
            method: 'POST',
            body: JSON.stringify({
                carrera_id: carreraId,
                items,
            }),
            cache: 'no-store',
        });

        revalidatePath('/sga/materias');
        revalidatePath('/sga/materias/inscriptas');
        return {
            success: true,
            alreadyPaid: Boolean(res.already_paid || res.status === 'approved'),
            exentaPago: Boolean(res.exenta_pago),
            publicToken: res.public_token,
            monto: res.monto,
            checkoutUrl: res.checkout_url ?? null,
            choquesHorarios: Array.isArray(res.choques_horarios) ? res.choques_horarios : [],
        };
    } catch (error) {
        if (error instanceof ApiError && error.status === 422) {
            const payload = error.payload as { errors?: Record<string, string[]> } | undefined;
            const first = payload?.errors ? Object.values(payload.errors).flat()[0] : undefined;
            return { success: false, error: first ?? error.message };
        }

        return {
            success: false,
            error: error instanceof Error ? error.message : 'Error al registrar la inscripción.',
        };
    }
}
