export interface DocenteDashboardPerfil {
    nombre?: string;
    apellido?: string;
}

export interface CursoDocenteDashboard {
    clase_id: number;
    ciclo_lectivo: number;
    carrera: string;
    plan?: string;
    modulo: string;
    division: string;
    turno?: string;
    materia_id: number;
    materia: string;
    regimen_aprobacion?: string;
    es_practica_profesional?: boolean;
    inscriptos_count: number;
    pendientes_cierre_count: number;
    planilla_cerrada: boolean;
}

export interface DashboardKpis {
    totalAlumnos: number;
    totalMaterias: number;
    pendientesCierre: number;
    mesasAbiertas: number;
}

export type MateriasAgrupadas = Record<string, Record<string, CursoDocenteDashboard[]>>;
