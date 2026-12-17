import type { InscripcionMesa, MesaExamen } from './types';

function isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null;
}

function optionalString(value: unknown): string | undefined {
    if (typeof value === 'string') return value;
    if (typeof value === 'number') return String(value);
    return undefined;
}

function fullName(value: unknown): string | undefined {
    if (!isRecord(value)) return undefined;

    const nombre = optionalString(value.nombre)?.trim() ?? '';
    const apellido = optionalString(value.apellido)?.trim() ?? '';
    const result = [apellido, nombre].filter(Boolean).join(', ').trim();

    return result || undefined;
}

function normalizeMateria(value: unknown): MesaExamen['materia'] {
    if (!isRecord(value)) return undefined;
    const nombre = optionalString(value.nombre);
    return nombre ? { nombre } : undefined;
}

export function normalizeMesa(value: unknown): MesaExamen | null {
    if (!isRecord(value)) return null;

    const id = Number(value.mesa_examen_id ?? value.id);
    if (!Number.isInteger(id) || id <= 0) return null;

    const tribunalArr = Array.isArray(value.tribunal)
        ? value.tribunal.filter((t): t is string => typeof t === 'string')
        : [];

    return {
        id,
        materia: normalizeMateria(value.materia),
        materia_nombre: optionalString(value.materia_nombre),
        fecha: optionalString(value.fecha),
        hora: optionalString(value.hora),
        llamado: optionalString(value.llamado_label ?? value.llamado),
        aula: optionalString(value.aula),
        presidente_nombre: optionalString(value.presidente_nombre) ?? fullName(value.presidente) ?? tribunalArr[0],
        vocal1_nombre: optionalString(value.vocal1_nombre) ?? fullName(value.vocal1) ?? tribunalArr[1],
        vocal2_nombre: optionalString(value.vocal2_nombre) ?? fullName(value.vocal2) ?? tribunalArr[2],
        condicion_alumno: optionalString(value.condicion ?? value.condicion_alumno),
    };
}

export function normalizeMesas(value: unknown): MesaExamen[] {
    if (Array.isArray(value)) {
        return value.map(normalizeMesa).filter((mesa): mesa is MesaExamen => mesa !== null);
    }

    if (isRecord(value) && Array.isArray(value.materias)) {
        const result: MesaExamen[] = [];

        for (const mat of value.materias) {
            if (!isRecord(mat) || !Array.isArray(mat.mesas)) continue;
            const materiaNombre = optionalString(mat.nombre);
            const condicion = optionalString(mat.condicion);

            for (const mesaRaw of mat.mesas) {
                if (!isRecord(mesaRaw)) continue;
                const normalized = normalizeMesa({
                    ...mesaRaw,
                    materia_nombre: materiaNombre,
                    condicion_alumno: condicion,
                });
                if (normalized) {
                    result.push(normalized);
                }
            }
        }

        return result;
    }

    return [];
}

function normalizeNota(value: unknown): InscripcionMesa['nota'] {
    return typeof value === 'string' || typeof value === 'number' || value === null
        ? value
        : undefined;
}

function normalizeInscripcion(value: unknown, fichasById?: Map<number, Record<string, unknown>>): InscripcionMesa | null {
    if (!isRecord(value)) return null;

    const id = optionalString(value.id);
    if (!id) return null;

    const rawMesa = value.mesa_examen ?? value.mesaExamen;
    const fichaId = Number(value.ficha_permiso_examen_id ?? 0);
    const ficha = fichaId > 0 ? fichasById?.get(fichaId) : undefined;
    const paymentStatus = optionalString(value.payment_status) ?? optionalString(ficha?.status);
    const permitToken = optionalString(value.permit_token) ?? optionalString(ficha?.public_token);
    const checkoutUrl = optionalString(value.checkout_url) ?? optionalString(ficha?.checkout_url);
    const canDownload =
        value.can_download === true ||
        (Boolean(permitToken) && (paymentStatus === undefined || paymentStatus === 'approved'));

    return {
        id,
        estado: optionalString(value.estado),
        nota: normalizeNota(value.nota),
        condicion_examen: optionalString(value.condicion_inscripcion ?? value.condicion_examen),
        materia_nombre: optionalString(value.materia_nombre),
        fecha: optionalString(value.fecha),
        llamado: optionalString(value.llamado),
        mesa_examen: normalizeMesa(rawMesa) ?? undefined,
        payment_status: paymentStatus,
        payment_status_detail: optionalString(value.payment_status_detail) ?? optionalString(ficha?.payment_status_detail),
        checkout_url: checkoutUrl,
        permit_token: permitToken,
        is_paid: value.is_paid === true || paymentStatus === 'approved',
        can_download: canDownload,
    };
}

export function normalizeInscripcionesMesa(value: unknown): InscripcionMesa[] {
    if (Array.isArray(value)) {
        return value
            .map((item) => normalizeInscripcion(item))
            .filter((inscripcion): inscripcion is InscripcionMesa => inscripcion !== null);
    }

    if (isRecord(value)) {
        const rawInscripciones = Array.isArray(value.inscripciones) ? value.inscripciones : [];
        const rawFichas = Array.isArray(value.fichas) ? value.fichas : [];

        const fichasById = new Map<number, Record<string, unknown>>();
        for (const f of rawFichas) {
            if (isRecord(f) && Number.isInteger(Number(f.id))) {
                fichasById.set(Number(f.id), f);
            }
        }

        const result = rawInscripciones
            .map((item) => normalizeInscripcion(item, fichasById))
            .filter((inscripcion): inscripcion is InscripcionMesa => inscripcion !== null);

        // También mostrar fichas pendientes/rechazadas cuyas inscripciones aún no se materializaron
        for (const f of rawFichas) {
            if (!isRecord(f)) continue;
            const status = optionalString(f.status);
            if (!status || status === 'approved') continue;

            const items = Array.isArray(f.items) ? f.items : [];
            const materiasLabel = items
                .flatMap((it) => (isRecord(it) && isRecord(it.materia) && optionalString(it.materia.nombre)) ? [optionalString(it.materia.nombre)!] : [])
                .join(', ');

            result.push({
                id: `ficha-${String(f.id)}`,
                estado: 'pago_pendiente',
                materia_nombre: materiasLabel || 'Permiso de examen',
                payment_status: status,
                checkout_url: optionalString(f.checkout_url),
                permit_token: optionalString(f.public_token),
                is_paid: false,
                can_download: false,
            });
        }

        return result;
    }

    return [];
}
