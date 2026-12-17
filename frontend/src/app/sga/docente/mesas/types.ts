export interface PersonaTribunal {
    nombre: string;
    apellido: string;
}

export interface AlumnoMesa {
    nombre: string;
    apellido: string;
    dni?: string;
}

export interface InscripcionMesaDocente {
    id: number;
    alumno?: AlumnoMesa;
    condicion_inscripcion?: string;
    estado: string;
    nota?: string | number | null;
    folio?: string;
    libro?: string;
}

export interface MesaDocente {
    id: number;
    estado: string;
    fecha?: string;
    hora?: string;
    aula?: string;
    llamado?: string;
    materia?: {
        id?: number;
        nombre?: string;
        carrera?: string;
        modulo?: { plan?: { carrera?: { nombre?: string } } };
    };
    inscriptos_count?: number;
    rol_tribunal?: string;
    presidente?: PersonaTribunal;
    vocal1?: PersonaTribunal;
    vocal2?: PersonaTribunal;
    inscripciones_mesa?: InscripcionMesaDocente[];
    error?: string;
}

export interface NotaMesaLocal {
    nota: string;
    folio: string;
    libro: string;
}
