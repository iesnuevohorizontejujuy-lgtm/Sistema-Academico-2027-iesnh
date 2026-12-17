import { apiJson } from '@/lib/api';
import { normalizeStudentProfile } from '@/features/student-data/profile';
import { CalendarX2 } from 'lucide-react';
import { redirect } from 'next/navigation';
import { CarreraFilter } from './components/CarreraFilter';
import { InscripcionAlert } from './components/MateriasInscripto';
import { MateriasClient } from './components/MateriasClient';
import { TituloCard } from './components/TituloCard';
import type {
    CarreraAlumno,
    InscripcionMateria,
    MateriasDisponiblesResponse,
    OrdenInscripcionMateria,
} from './types';

interface InscripcionesProps {
    searchParams: Promise<Record<string, string | string[] | undefined>>;
}

export default async function Inscripciones({ searchParams }: InscripcionesProps) {
    const params = (await searchParams) ?? {};
    const perfilRaw = await apiJson('/alumno/perfil', { cache: 'no-store' });
    const perfil = normalizeStudentProfile(perfilRaw);
    const estadoAlumno = (perfil.estado ?? perfil.alumno?.estado ?? '').toString().trim().toLowerCase();

    if (estadoAlumno === 'egresado') {
        redirect('/sga/dashboard');
    }

    const carreras: CarreraAlumno[] = perfil.carreras ?? [];
    const queryCarreraId = Array.isArray(params.carrera_id) ? params.carrera_id[0] : params.carrera_id;
    const selectedCarrera =
        carreras.find((carrera) => String(carrera.id) === String(queryCarreraId ?? ''))
        ?? carreras[0]
        ?? null;
    const queryCarrera = selectedCarrera ? `?carrera_id=${selectedCarrera.id}` : '';

    const [disponiblesRaw, inscripcionesRaw] = await Promise.all([
        apiJson<MateriasDisponiblesResponse>(`/alumno/materias-disponibles${queryCarrera}`, { cache: 'no-store' }),
        apiJson<{ cursadas?: InscripcionMateria[]; ordenes?: OrdenInscripcionMateria[] }>(
            `/alumno/inscripciones-materias${queryCarrera}`,
            { cache: 'no-store' },
        ),
    ]);

    const habilitado = Boolean(disponiblesRaw?.habilitado);
    const motivoBloqueo = disponiblesRaw?.motivo_bloqueo ?? null;
    const materias = Array.isArray(disponiblesRaw?.materias) ? disponiblesRaw.materias : [];
    const bloqueadas = Array.isArray(disponiblesRaw?.materias_bloqueadas_correlativas)
        ? disponiblesRaw.materias_bloqueadas_correlativas
        : [];
    const practicaPagada = Boolean(disponiblesRaw?.practica_profesional_pagada);
    const misInscripciones = Array.isArray(inscripcionesRaw?.cursadas) ? inscripcionesRaw.cursadas : [];
    const ordenes = Array.isArray(inscripcionesRaw?.ordenes) ? inscripcionesRaw.ordenes : [];
    const cicloLectivo = disponiblesRaw?.periodo?.ciclo_lectivo ?? new Date().getFullYear();
    const carreraActivaId = Number(disponiblesRaw?.carrera?.id ?? selectedCarrera?.id ?? 0);

    return (
        <div className="mx-auto max-w-7xl space-y-6 pb-12 pt-2">
            <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div className="flex-1">
                    <TituloCard
                        cicloLectivo={cicloLectivo}
                        disponibles={materias.length}
                        inscripciones={misInscripciones.length}
                        inscripcionAbierta={habilitado}
                    />
                </div>
                <CarreraFilter carreras={carreras} selectedCarreraId={selectedCarrera?.id ?? null} className="sm:w-80" />
            </div>

            <InscripcionAlert misInscripciones={misInscripciones} ordenes={ordenes} />

            {!habilitado ? (
                <section className="rounded-2xl border border-border bg-card px-6 py-12 text-center sm:px-10">
                    <span className="mx-auto mb-5 flex size-14 items-center justify-center rounded-2xl bg-muted text-muted-foreground">
                        <CalendarX2 className="size-6" aria-hidden="true" />
                    </span>
                    <h2 className="text-xl font-semibold text-foreground">Inscripción no habilitada</h2>
                    <p className="mx-auto mt-2 max-w-xl text-sm leading-6 text-muted-foreground">
                        {motivoBloqueo || 'Las materias estarán disponibles cuando Administración habilite el próximo período y matrícula.'}
                    </p>
                </section>
            ) : (
                <MateriasClient
                    materias={materias}
                    bloqueadas={bloqueadas}
                    carreraId={carreraActivaId}
                    practicaPagada={practicaPagada}
                    periodo={disponiblesRaw?.periodo ?? null}
                />
            )}
        </div>
    );
}
