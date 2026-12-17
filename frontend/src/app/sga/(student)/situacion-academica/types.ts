export interface NotaDetalle {
    nombre: string;
    valor: string | number;
}

export interface HistorialMateria {
    id: string | number;
    materia: string;
    modulo?: string;
    anio_cursada?: string | number;
    estado: string;
    condicion?: string;
    nota_final?: string | number;
    asistencia_porcentaje?: number;
    notas_detalle?: NotaDetalle[];
}

export interface SituacionAcademicaMateria {
    materia_id: number;
    codigo?: string | null;
    nombre: string;
    anio: number;
    estado_academico: 'aprobada' | 'regular_vigente' | 'cursando' | 'pendiente' | string;
    condicion_final: string | null;
    nota_final: number | null;
    fecha_nota_final?: string | null;
    libro?: string | null;
    folio?: string | null;
    puede_cursar?: boolean;
    puede_rendir?: boolean;
}

export interface SituacionAcademicaResponse {
    carrera?: {
        id: number;
        nombre: string;
        plan_nombre?: string;
        cohorte?: number;
    } | null;
    resumen?: {
        total_materias: number;
        aprobadas: number;
        regulares_vigentes: number;
        cursando: number;
        pendientes: number;
        promedio: number | null;
        porcentaje_avance: number;
    };
    modulos?: Array<{
        modulo_id: number;
        nombre: string;
        orden: number;
        materias: SituacionAcademicaMateria[];
    }>;
}
