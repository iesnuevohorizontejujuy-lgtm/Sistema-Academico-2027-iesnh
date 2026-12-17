export interface MateriaResumen {
    id?: number;
    nombre: string;
}

export interface HorarioClase {
    id: string | number;
    materia?: MateriaResumen;
    docente?: string | null;
    hora_inicio?: string;
    hora_fin?: string;
    aula?: string | null;
}

export type HorariosSemanales = Partial<Record<string, HorarioClase[]>>;

export interface ExamenAgenda {
    id: string | number;
    nombre: string;
    fecha: string;
    clase?: { materia?: MateriaResumen };
    materia?: MateriaResumen;
}

export interface TrabajoPracticoAgenda {
    id: string | number;
    nombre: string;
    materia: MateriaResumen;
}

export interface CursoAgenda {
    id?: string | number;
    division?: string;
    nombre?: string;
    horarios?: HorariosSemanales;
    examenes?: ExamenAgenda[];
    tps?: TrabajoPracticoAgenda[];
}

export interface AgendaAlumnoResponse {
    cursos?: CursoAgenda[];
}
