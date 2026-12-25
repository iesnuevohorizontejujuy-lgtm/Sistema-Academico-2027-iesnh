import { apiJson } from '@/lib/api';
import { CareerBanner } from '@/features/sga-shell/components/career-banner';
import { normalizeStudentProfile } from '@/features/student-data/profile';
import { redirect } from 'next/navigation';
import type { SituacionAcademicaResponse } from '../../situacion-academica/types';
import { InscripcionAlert } from '../components/MateriasInscripto';
import type {
  CarreraAlumno,
  InscripcionMateria,
  MateriasDisponiblesResponse,
  OrdenInscripcionMateria,
} from '../types';

interface MateriasInscriptasPageProps {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}

export default async function MateriasInscriptasPage({
  searchParams,
}: MateriasInscriptasPageProps) {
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

  const materias = Array.isArray(disponiblesRaw?.materias) ? disponiblesRaw.materias : [];
  const bloqueadas = Array.isArray(disponiblesRaw?.materias_bloqueadas_correlativas)
    ? disponiblesRaw.materias_bloqueadas_correlativas
    : [];
  const misInscripciones = Array.isArray(inscripcionesRaw?.cursadas)
    ? inscripcionesRaw.cursadas
    : [];
  const ordenes = Array.isArray(inscripcionesRaw?.ordenes) ? inscripcionesRaw.ordenes : [];

  return (
    <div className="pb-8">
      <InscripcionAlert
        misInscripciones={misInscripciones}
        ordenes={ordenes}
        carreraId={selectedCarrera?.id ?? null}
        careerBanner={
          <CareerBanner
            carreras={carreras}
            activeCarreraId={selectedCarrera?.id ?? null}
            fallbackTitle="Materias inscriptas"
            academicYear={disponiblesRaw?.periodo?.ciclo_lectivo ?? new Date().getFullYear()}
            aprobadas={situacionRaw?.resumen?.aprobadas ?? 0}
            totalMaterias={situacionRaw?.resumen?.total_materias ?? 0}
          />
        }
        disponiblesCount={materias.length}
        bloqueadasCount={bloqueadas.length}
      />
    </div>
  );
}
