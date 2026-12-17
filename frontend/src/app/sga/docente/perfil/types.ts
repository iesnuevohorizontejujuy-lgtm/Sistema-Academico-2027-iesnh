export interface DocenteDetallePerfil {
    telefono?: string;
    domicilio?: string;
    fecha_nacimiento?: string;
    titulo_academico?: string;
}

export interface DocentePerfilData extends DocenteDetallePerfil {
    nombre?: string;
    apellido?: string;
    userName?: string;
    dni?: string;
    email?: string;
    foto_perfil?: string;
    proxima_edicion_datos_personales?: string | null;
    puede_editar_datos_personales?: boolean;
    docente?: DocenteDetallePerfil;
}
