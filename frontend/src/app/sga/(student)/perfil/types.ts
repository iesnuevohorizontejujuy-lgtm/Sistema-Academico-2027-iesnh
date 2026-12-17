export interface Localidad {
    id: string | number;
    nombre: string;
}

export interface AlumnoPerfilDetalle {
    telefono?: string;
    domicilio?: string;
    localidad_id?: string | number;
}

export interface PerfilAlumnoData {
    nombre?: string;
    apellido?: string;
    userName?: string;
    dni?: string;
    email?: string;
    foto_perfil?: string;
    localidad_id?: string | number;
    proxima_edicion_datos_personales?: string | null;
    puede_editar_datos_personales?: boolean;
    alumno?: AlumnoPerfilDetalle;
}

export interface ActualizarPerfilResult {
    success?: boolean;
    error?: string;
    foto_perfil?: string | null;
    userName?: string | null;
    proxima_edicion_datos_personales?: string | null;
}
