export interface StudentCareer {
    id: string | number;
    nombre: string;
    plan_estudio_id?: number | null;
    plan_nombre?: string | null;
    cohorte?: number | null;
    estado?: string;
}

export interface StudentProfile {
    id?: number;
    nombre?: string;
    apellido?: string;
    nombre_completo?: string;
    userName?: string;
    dni?: string;
    cuil?: string;
    email?: string;
    foto_perfil?: string;
    localidad_id?: string | number;
    localidad?: {
        id: number;
        nombre: string;
        departamento?: string | null;
        provincia?: string | null;
    } | null;
    estado?: string;
    legajo_completo: boolean;
    alumno?: {
        estado?: string;
        telefono?: string;
        domicilio?: string;
        localidad_id?: string | number;
    };
    documentacion?: {
        dni?: boolean;
        foto?: boolean;
        partida?: boolean;
        titulo?: boolean;
    };
    carreras: StudentCareer[];
    inscripcion_abierta: boolean;
    pago_matricula_al_dia: boolean;
    nombre_periodo?: string;
    monto_inscripcion: number;
    puede_editar_datos_personales?: boolean;
    proxima_edicion_datos_personales?: string | null;
}

function isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null;
}

function optionalString(value: unknown): string | undefined {
    return typeof value === 'string' ? value : undefined;
}

function optionalId(value: unknown): string | number | undefined {
    return typeof value === 'string' || typeof value === 'number' ? value : undefined;
}

function normalizeCareers(value: unknown): StudentCareer[] {
    if (!Array.isArray(value)) return [];

    const mapped = value.flatMap((career): StudentCareer[] => {
        if (!isRecord(career)) return [];
        const id = optionalId(career.carrera_id ?? career.id);
        const nombre = optionalString(career.carrera_nombre ?? career.nombre)?.trim();
        if (id === undefined || !nombre) return [];

        return [
            {
                id,
                nombre,
                plan_estudio_id: Number.isInteger(Number(career.plan_estudio_id))
                    ? Number(career.plan_estudio_id)
                    : null,
                plan_nombre: optionalString(career.plan_nombre) ?? null,
                cohorte: Number.isInteger(Number(career.cohorte))
                    ? Number(career.cohorte)
                    : null,
                estado: optionalString(career.estado),
            },
        ];
    });

    const activas = mapped.filter((c) => !c.estado || c.estado === 'activo');
    return activas.length > 0 ? activas : mapped;
}

export function normalizeStudentProfile(rawValue: unknown): StudentProfile {
    if (!isRecord(rawValue)) {
        throw new Error('El perfil del alumno tiene un formato inválido.');
    }

    const value = isRecord(rawValue.data) ? rawValue.data : rawValue;
    const alumno = isRecord(value.alumno) ? value.alumno : {};
    const documentacion = isRecord(value.documentacion) ? value.documentacion : {};
    const localidadObj = isRecord(value.localidad) ? value.localidad : null;
    const monto = Number(value.monto_inscripcion ?? 0);

    const nombre = optionalString(value.nombre);
    const apellido = optionalString(value.apellido);
    const nombreCompleto =
        optionalString(value.nombre_completo) ??
        (apellido || nombre ? [apellido, nombre].filter(Boolean).join(', ') : undefined);

    const localidadId = optionalId(value.localidad_id ?? alumno.localidad_id);

    return {
        id: Number.isInteger(Number(value.id)) ? Number(value.id) : undefined,
        nombre,
        apellido,
        nombre_completo: nombreCompleto,
        userName: optionalString(value.userName) ?? optionalString(value.dni),
        dni: optionalString(value.dni),
        cuil: optionalString(value.cuil),
        email: optionalString(value.email),
        foto_perfil: optionalString(value.foto_perfil),
        localidad_id: localidadId,
        localidad: localidadObj
            ? {
                  id: Number(localidadObj.id),
                  nombre: String(localidadObj.nombre ?? ''),
                  departamento: optionalString(localidadObj.departamento) ?? null,
                  provincia: optionalString(localidadObj.provincia) ?? null,
              }
            : null,
        estado: optionalString(value.estado) ?? optionalString(alumno.estado),
        legajo_completo: value.legajo_completo === true,
        alumno: {
            estado: optionalString(value.estado) ?? optionalString(alumno.estado),
            telefono: optionalString(value.telefono) ?? optionalString(alumno.telefono),
            domicilio: optionalString(value.domicilio) ?? optionalString(alumno.domicilio),
            localidad_id: localidadId,
        },
        documentacion: {
            dni: documentacion.dni === true,
            foto: documentacion.foto === true,
            partida: documentacion.partida === true,
            titulo: documentacion.titulo === true,
        },
        carreras: normalizeCareers(value.carreras),
        inscripcion_abierta: value.inscripcion_abierta === true,
        pago_matricula_al_dia: value.pago_matricula_al_dia === true,
        nombre_periodo: optionalString(value.nombre_periodo),
        monto_inscripcion: Number.isFinite(monto) ? monto : 0,
        puede_editar_datos_personales: value.puede_editar_datos_personales !== false,
        proxima_edicion_datos_personales:
            value.proxima_edicion_datos_personales === null
                ? null
                : optionalString(value.proxima_edicion_datos_personales),
    };
}
