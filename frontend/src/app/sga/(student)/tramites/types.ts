import type { StudentCareer } from '@/features/student-data/profile';

export interface TipoTramiteV2 {
    id: number;
    codigo: string;
    nombre: string;
    descripcion?: string | null;
    requiere_pago: boolean;
    monto: number | string;
    requiere_legajo_completo: boolean;
    requiere_plan_completo: boolean;
}

export interface TramiteEventoV2 {
    id: number;
    estado_anterior?: string | null;
    estado_nuevo: string;
    comentario?: string | null;
    actor?: string | null;
    created_at?: string | null;
}

export interface TramiteAcademicoV2 {
    id: number;
    codigo_seguimiento: string;
    public_token: string;
    tipo_tramite?: { id: number; codigo: string; nombre: string } | null;
    carrera?: { id: number; nombre: string } | null;
    plan_estudio?: { id: number; nombre: string } | null;
    estado: string;
    estado_label: string;
    datos_solicitud?: Record<string, unknown> | null;
    observaciones_preceptor?: string | null;
    pago_status?: string | null;
    checkout_url?: string | null;
    monto?: number;
    tiene_pdf?: boolean;
    resuelto_at?: string | null;
    created_at?: string | null;
    eventos?: TramiteEventoV2[];
}

export type CarreraTramite = StudentCareer;
