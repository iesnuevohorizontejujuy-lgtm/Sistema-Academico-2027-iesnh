export interface DocumentacionIngreso {
    dni?: boolean;
    foto?: boolean;
    partida?: boolean;
    titulo?: boolean;
}

export interface PerfilAlumno {
    id?: number;
    dni?: string;
    email?: string;
    nombre_completo?: string;
    foto_perfil?: string;
    estado?: string;
    legajo_completo?: boolean;
    carreras?: Array<{ id: string | number; nombre: string }>;
    documentacion?: DocumentacionIngreso;
    alumno?: {
        estado?: string;
        telefono?: string;
        domicilio?: string;
    };
}

export interface DocumentoLegajo {
    id: number;
    tipo_documento: string;
    tipo_documento_label: string;
    estado:
        | 'pendiente'
        | 'presentado_digital'
        | 'presentado_fisico'
        | 'verificado'
        | 'observado'
        | string;
    estado_label?: string;
    presentado_fisico?: boolean;
    observaciones?: string | null;
    tiene_archivo?: boolean;
    archivo_nombre?: string | null;
    verificado_por?: string | null;
    verificado_at?: string | null;
}
