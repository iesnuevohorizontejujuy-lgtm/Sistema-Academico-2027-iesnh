import { apiJson } from '@/lib/api';
import { CareerBanner } from '@/features/sga-shell/components/career-banner';
import { normalizeStudentProfile } from '@/features/student-data/profile';
import { Download } from 'lucide-react';
import { EgresadoHistorialView } from './components/EgresadoHistorialView';
import {
  SituacionAcademicaTabs,
  type HistorialMinimalItem,
} from './components/SituacionAcademicaTabs';
import type { HistorialMateria, SituacionAcademicaResponse } from './types';

interface SituacionAcademicaProps {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}

function mapEstadoMateria(
  estadoAcademico: string,
  condicionFinal: string | null,
): { estado: string; condicion: string } {
  const norm = estadoAcademico.trim().toLowerCase();

  if (norm === 'cursando') {
    return { estado: 'Cursando', condicion: 'Cursando' };
  }
  if (norm === 'regular_vigente') {
    return { estado: 'Regularizado', condicion: 'Regularizado' };
  }
  if (norm === 'aprobada') {
    return { estado: 'Aprobado', condicion: condicionFinal || 'Aprobado' };
  }

  return { estado: 'Pendiente', condicion: condicionFinal || 'Pendiente' };
}

export default async function SituacionAcademica({ searchParams }: SituacionAcademicaProps) {
  const params = (await searchParams) ?? {};
  const perfilRaw = await apiJson('/alumno/perfil', { next: { tags: ['alumno-perfil'] } });
  const perfil = normalizeStudentProfile(perfilRaw);
  const carreras = perfil.carreras ?? [];
  const queryCarreraId = Array.isArray(params.carrera_id)
    ? params.carrera_id[0]
    : params.carrera_id;
  const selectedCarrera =
    carreras.find((c) => String(c.id) === String(queryCarreraId ?? '')) ?? carreras[0] ?? null;
  const queryCarrera = selectedCarrera ? `?carrera_id=${selectedCarrera.id}` : '';

  const situacion = await apiJson<SituacionAcademicaResponse>(
    `/alumno/situacion-academica${queryCarrera}`,
    { next: { tags: ['alumno-historial'] } },
  );

  const materiasDetalle: HistorialMinimalItem[] = (situacion?.modulos ?? []).flatMap((modulo) =>
    (modulo.materias ?? []).map((mat) => {
      const mapped = mapEstadoMateria(mat.estado_academico, mat.condicion_final);
      return {
        id: mat.materia_id,
        codigo: mat.codigo ?? null,
        materia: mat.nombre,
        modulo: modulo.nombre,
        anio: mat.anio,
        estadoAcademico: mat.estado_academico,
        estadoLabel: mapped.estado,
        condicionLabel: mapped.condicion,
        notaFinal: typeof mat.nota_final === 'number' ? mat.nota_final : null,
        fechaNota: mat.fecha_nota_final ?? null,
        libro: mat.libro ?? null,
        folio: mat.folio ?? null,
        puedeCursar: Boolean(mat.puede_cursar),
        puedeRendir: Boolean(mat.puede_rendir),
      };
    }),
  );

  const estadoAlumno = (perfil.estado ?? perfil.alumno?.estado ?? '')
    .toString()
    .trim()
    .toLowerCase();
  const analiticoHref = selectedCarrera
    ? `/sga/situacion-academica/analitico?carrera_id=${selectedCarrera.id}`
    : '/sga/situacion-academica/analitico';

  if (estadoAlumno === 'egresado') {
    const historialLegacy: HistorialMateria[] = materiasDetalle.map((m) => ({
      id: m.id,
      materia: m.materia,
      modulo: m.modulo,
      anio_cursada: m.anio,
      estado: m.estadoLabel,
      condicion: m.condicionLabel,
      nota_final: m.notaFinal !== null ? m.notaFinal : '-',
    }));
    return <EgresadoHistorialView historial={historialLegacy} analiticoHref={analiticoHref} />;
  }

  const aprobadas = situacion?.resumen?.aprobadas ?? 0;
  const totalMaterias = situacion?.resumen?.total_materias ?? materiasDetalle.length;
  const promedio =
    typeof situacion?.resumen?.promedio === 'number' && Number.isFinite(situacion.resumen.promedio)
      ? situacion.resumen.promedio.toFixed(2).replace('.', ',')
      : '—';

  return (
    <div className="space-y-6 pb-8">
      <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <div className="lg:col-span-7">
          <CareerBanner
            carreras={carreras}
            activeCarreraId={selectedCarrera?.id ?? null}
            fallbackTitle="Historial académico"
            academicYear={new Date().getFullYear()}
            aprobadas={aprobadas}
            totalMaterias={totalMaterias}
          />
        </div>

        <div className="flex flex-wrap items-center justify-between gap-3 lg:col-span-5 lg:pt-4">
          <div className="inline-flex items-center gap-3 rounded-xl bg-muted px-4 py-2.5">
            <span className="text-xs text-muted-foreground">Promedio general</span>
            <span className="font-mono text-lg font-semibold tabular-nums text-primary">
              {promedio}
            </span>
          </div>

          <a
            href={analiticoHref}
            className="inline-flex h-10 shrink-0 items-center gap-2 rounded-full bg-primary px-5 text-xs font-semibold text-primary-foreground shadow-2xs transition-colors motion-reduce:transition-none hover:bg-primary-container focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
          >
            <Download className="size-3.5" aria-hidden="true" />
            Descargar Analítico PDF
          </a>
        </div>
      </div>

      <SituacionAcademicaTabs materias={materiasDetalle} />
    </div>
  );
}
