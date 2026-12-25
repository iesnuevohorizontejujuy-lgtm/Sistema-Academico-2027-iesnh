import type { StudentCareer } from '@/features/student-data/profile';

export type CarreraAlumno = StudentCareer;

export interface HorarioClase {
    dia_semana: string;
    hora_inicio: string;
    hora_fin: string;
    aula?: string | null;
}

export interface ClaseDisponible {
    clase_id: number;
    curso_id: number;
    curso_nombre?: string | null;
    turno?: string | null;
    docente?: string | null;
    cupo_maximo?: number | null;
    inscriptos_count?: number;
    horarios?: HorarioClase[];
}

export interface MateriaDisponible {
    materia_id: number;
    codigo?: string | null;
    nombre: string;
    anio: number;
    modulo_id?: number;
    modulo?: string;
    regimen?: string;
    regimen_aprobacion?: string;
    es_practica_profesional?: boolean;
    es_recursada?: boolean;
    tipo_inscripcion?: 'cursada' | 'recursada' | 'pendiente_anio_anterior' | string;
    en_orden_pendiente?: boolean;
    clases_disponibles?: ClaseDisponible[];
}

export interface MateriaBloqueada {
    materia_id: number;
    nombre: string;
    anio?: number;
    modulo?: string;
    correlativas_faltantes?: Array<{ id: number; nombre: string; condicion: string }>;
}

export interface PeriodoInscripcion {
    id: number;
    nombre: string;
    ciclo_lectivo: number;
    modo_cobro: string;
    monto: number;
    exime_si_matricula_externa?: boolean;
}

export interface MateriasDisponiblesResponse {
    habilitado: boolean;
    motivo_bloqueo?: string | null;
    periodo?: PeriodoInscripcion | null;
    carrera?: {
        id: number;
        nombre: string;
        plan_estudio_id: number;
        plan_nombre: string;
        cohorte?: number;
    } | null;
    practica_profesional_pagada?: boolean;
    materias: MateriaDisponible[];
    materias_bloqueadas_correlativas?: MateriaBloqueada[];
}

export interface InscripcionMateria {
    id: string | number;
    estado: string;
    es_recursada?: boolean;
    ciclo_lectivo?: number;
    clase?: {
        materia?: {
            id?: number;
            codigo?: string | null;
            nombre?: string;
            anio?: number;
            regimen?: string | null;
            regimen_aprobacion?: string | null;
        };
        curso?: {
            nombre?: string;
            turno?: string | null;
            modulo?: { nombre?: string | null } | null;
        };
    };
}

export interface OrdenInscripcionMateria {
    id: number;
    public_token: string;
    status: string;
    exenta_pago?: boolean;
    monto: number;
    checkout_url?: string | null;
    paid_at?: string | null;
    carrera?: { id: number; nombre: string } | null;
    periodo_inscripcion?: { id: number; nombre: string; ciclo_lectivo: number } | null;
    items?: Array<{ id: number; materia?: { id: number; nombre: string; anio?: number } | null }>;
}

export interface CheckoutMateriasResult {
    success: boolean;
    alreadyPaid?: boolean;
    exentaPago?: boolean;
    publicToken?: string;
    monto?: number;
    checkoutUrl?: string | null;
    choquesHorarios?: unknown[];
    error?: string;
}
