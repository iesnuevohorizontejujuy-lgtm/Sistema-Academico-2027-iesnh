export interface MesaExamen {
    id: number;
    materia?: { nombre?: string };
    materia_nombre?: string;
    fecha?: string;
    hora?: string;
    llamado?: string | number;
    aula?: string;
    presidente_nombre?: string;
    vocal1_nombre?: string;
    vocal2_nombre?: string;
    condicion_alumno?: string;
}

export interface InscripcionMesa {
    id: string | number;
    estado?: string;
    nota?: string | number | null;
    condicion_examen?: string;
    materia_nombre?: string;
    fecha?: string;
    llamado?: string | number;
    mesa_examen?: MesaExamen;
    payment_status?: string;
    payment_status_detail?: string;
    checkout_url?: string;
    permit_token?: string;
    is_paid?: boolean;
    can_download?: boolean;
}

export type InscripcionMesaResult =
    | { success: true; initPoint?: string; alreadyPaid?: boolean }
    | { success: false; error: string };
