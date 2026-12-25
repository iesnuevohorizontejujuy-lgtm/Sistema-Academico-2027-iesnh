import { apiJson } from '@/lib/api';
import { CareerBanner } from '@/features/sga-shell/components/career-banner';
import { normalizeStudentProfile } from '@/features/student-data/profile';
import type { SituacionAcademicaResponse } from '../situacion-academica/types';
import CursosAgendaClient from './components/CursosAgendaClient';
import type { AgendaAlumnoResponse } from './types';

export default async function CursosAgenda({
  searchParams,
}: {
  searchParams: Promise<{ carrera_id?: string }>;
}) {
  const params = await searchParams;
  const [raw, perfilRaw] = await Promise.all([
    apiJson('/alumno/agenda', {
      next: { tags: ['alumno-agenda'], revalidate: 0 },
    }),
    apiJson('/alumno/perfil', { cache: 'no-store' }).catch(() => null),
  ]);

  const data = raw && typeof raw === 'object' ? (raw as AgendaAlumnoResponse) : {};
  const cursos = Array.isArray(data?.cursos) ? data.cursos : [];
  const perfil = perfilRaw ? normalizeStudentProfile(perfilRaw) : null;
  const carreras = perfil?.carreras ?? [];
  const selectedCarrera =
    carreras.find((c) => String(c.id) === String(params.carrera_id ?? '')) ?? carreras[0] ?? null;
  const queryCarrera = selectedCarrera ? `?carrera_id=${selectedCarrera.id}` : '';
  const situacionRaw = await apiJson<SituacionAcademicaResponse>(
    `/alumno/situacion-academica${queryCarrera}`,
    { cache: 'no-store' },
  ).catch(() => null);

  return (
    <CursosAgendaClient
      cursos={cursos}
      careerBanner={
        <CareerBanner
          carreras={carreras}
          activeCarreraId={selectedCarrera?.id ?? null}
          fallbackTitle="Materias en curso"
          academicYear={new Date().getFullYear()}
          aprobadas={situacionRaw?.resumen?.aprobadas ?? 0}
          totalMaterias={situacionRaw?.resumen?.total_materias ?? 0}
        />
      }
      academicYear={new Date().getFullYear()}
    />
  );
}
