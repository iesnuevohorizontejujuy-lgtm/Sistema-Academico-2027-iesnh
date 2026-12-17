'use server';

import { apiFetch } from '@/lib/api';

export interface SgaNotification {
    id: string | number;
    read_at: string | null;
    created_at: string;
    data: {
        tipo?: 'success' | 'warning' | 'info' | string;
        titulo?: string;
        mensaje?: string;
    };
}

function resolveNotificationMeta(rawData: Record<string, unknown>): SgaNotification['data'] {
    const estado = typeof rawData.estado === 'string' ? rawData.estado : '';
    const categoria = typeof rawData.categoria === 'string' ? rawData.categoria : '';

    let tipo = typeof rawData.tipo === 'string' ? rawData.tipo : 'info';
    if (!rawData.tipo) {
        if (['verificado', 'aprobado', 'entregado', 'listo_para_retirar'].includes(estado)) {
            tipo = 'success';
        } else if (['observado', 'rechazado'].includes(estado)) {
            tipo = 'warning';
        }
    }

    let titulo = typeof rawData.titulo === 'string' ? rawData.titulo : '';
    if (!titulo) {
        if (categoria === 'documento_alumno') {
            titulo = 'Legajo documental';
        } else if (categoria === 'tramite_academico') {
            titulo = typeof rawData.tipo_tramite_nombre === 'string'
                ? rawData.tipo_tramite_nombre
                : 'Trámite académico';
        } else {
            titulo = 'Novedad académica';
        }
    }

    const mensaje = typeof rawData.mensaje === 'string' ? rawData.mensaje : '';

    return { tipo, titulo, mensaje };
}

export async function getNotificacionesAction(): Promise<SgaNotification[]> {
    try {
        const res = await apiFetch('/notificaciones', { cache: 'no-store' });
        if (!res.ok) return [];

        const payload = (await res.json()) as unknown;
        const list = Array.isArray(payload)
            ? payload
            : payload && typeof payload === 'object' && Array.isArray((payload as { data?: unknown }).data)
              ? (payload as { data: unknown[] }).data
              : [];

        return list.flatMap((item): SgaNotification[] => {
            if (!item || typeof item !== 'object') return [];
            const record = item as Record<string, unknown>;
            const rawData = record.data && typeof record.data === 'object'
                ? (record.data as Record<string, unknown>)
                : {};

            return [
                {
                    id: (record.id as string | number) ?? '',
                    read_at: typeof record.read_at === 'string' ? record.read_at : null,
                    created_at: typeof record.created_at === 'string' ? record.created_at : new Date().toISOString(),
                    data: resolveNotificationMeta(rawData),
                },
            ];
        });
    } catch (error) {
        console.error('Error al obtener notificaciones:', error);
        return [];
    }
}

export async function marcarTodasComoLeidasAction() {
    try {
        await apiFetch('/notificaciones/leer-todas', { method: 'POST', cache: 'no-store' });
        return { success: true };
    } catch {
        return { success: false };
    }
}

export async function eliminarNotificacionAction(id: string | number) {
    try {
        await apiFetch(`/notificaciones/${encodeURIComponent(String(id))}`, {
            method: 'DELETE',
            cache: 'no-store',
        });
        return { success: true };
    } catch {
        return { success: false };
    }
}
