import { apiJson } from '@/lib/api';
import { CareerBanner } from '@/features/sga-shell/components/career-banner';
import { normalizeStudentProfile } from '@/features/student-data/profile';
import { redirect } from 'next/navigation';
import type { SituacionAcademicaResponse } from '../situacion-academica/types';
import { MateriasClient } from './components/MateriasClient';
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
  const estadoAlumno = (perfil.estado ?? perfil.alumno?.estado ?? '')
    .toString()
    .trim()
    .toLowerCase();

  if (estadoAlumno === 'egresado') {
    redirect('/sga/dashboard');
  }

  const carreras: CarreraAlumno[] = perfil.carreras ?? [];
  const queryCarreraId = Array.isArray(params.carrera_id)
    ? params.carrera_id[0]
    : params.carrera_id;
  const queryTab = Array.isArray(params.tab) ? params.tab[0] : params.tab;
  const selectedCarrera =
    carreras.find((carrera) => String(carrera.id) === String(queryCarreraId ?? '')) ??
    carreras[0] ??
    null;
  const queryCarrera = selectedCarrera ? `?carrera_id=${selectedCarrera.id}` : '';

  const [disponiblesRaw, inscripcionesRaw, situacionRaw] = await Promise.all([
    apiJson<MateriasDisponiblesResponse>(`/alumno/materias-disponibles${queryCarrera}`, {
      cache: 'no-store',
    }),
    apiJson<{ cursadas?: InscripcionMateria[]; ordenes?: OrdenInscripcionMateria[] }>(
      `/alumno/inscripciones-materias${queryCarrera}`,
      { cache: 'no-store' },
    ),
    apiJson<SituacionAcademicaResponse>(`/alumno/situacion-academica${queryCarrera}`, {
      cache: 'no-store',
    }).catch(() => null),
  ]);

  const habilitado = Boolean(disponiblesRaw?.habilitado);
  const motivoBloqueo = disponiblesRaw?.motivo_bloqueo ?? null;
  const materias = Array.isArray(disponiblesRaw?.materias) ? disponiblesRaw.materias : [];
  const bloqueadas = Array.isArray(disponiblesRaw?.materias_bloqueadas_correlativas)
    ? disponiblesRaw.materias_bloqueadas_correlativas
    : [];
  const practicaPagada = Boolean(disponiblesRaw?.practica_profesional_pagada);
  const misInscripciones = Array.isArray(inscripcionesRaw?.cursadas)
    ? inscripcionesRaw.cursadas
    : [];
  const ordenes = Array.isArray(inscripcionesRaw?.ordenes) ? inscripcionesRaw.ordenes : [];
  const cicloLectivo = disponiblesRaw?.periodo?.ciclo_lectivo ?? new Date().getFullYear();
  const carreraActivaId = Number(disponiblesRaw?.carrera?.id ?? selectedCarrera?.id ?? 0);

  return (
    <div className="pb-8">
      <MateriasClient
        materias={materias}
        bloqueadas={bloqueadas}
        inscriptasCount={misInscripciones.length}
        ordenes={ordenes}
        carreraId={carreraActivaId}
        careerBanner={
          <CareerBanner
            carreras={carreras}
            activeCarreraId={selectedCarrera?.id ?? null}
            fallbackTitle="Inscripción a materias"
            academicYear={cicloLectivo}
            aprobadas={situacionRaw?.resumen?.aprobadas ?? 0}
            totalMaterias={situacionRaw?.resumen?.total_materias ?? 0}
          />
        }
        habilitado={habilitado}
        motivoBloqueo={motivoBloqueo}
        cicloLectivo={cicloLectivo}
        practicaPagada={practicaPagada}
        periodo={disponiblesRaw?.periodo ?? null}
        initialTab={queryTab === 'inhabilitadas' ? 'inhabilitadas' : 'habilitadas'}
      />
    </div>
  );
}
