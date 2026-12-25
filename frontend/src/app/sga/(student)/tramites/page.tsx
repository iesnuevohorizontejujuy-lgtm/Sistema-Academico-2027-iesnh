import { apiJson, unwrapData } from '@/lib/api';
import { CareerBanner } from '@/features/sga-shell/components/career-banner';
import { normalizeStudentProfile } from '@/features/student-data/profile';
import type { SituacionAcademicaResponse } from '../situacion-academica/types';
import { TramitesClient } from './components/TramitesClient';
import type { TipoTramiteV2, TramiteAcademicoV2 } from './types';

export const dynamic = 'force-dynamic';

export default async function TramitesPage({
  searchParams,
}: {
  searchParams: Promise<{ carrera_id?: string }>;
}) {
  const params = await searchParams;
  const [perfilRaw, tiposRaw, tramitesRaw] = await Promise.all([
    apiJson('/alumno/perfil', { cache: 'no-store' }),
    apiJson('/alumno/tramites/tipos', { cache: 'no-store' }),
    apiJson('/alumno/tramites', { cache: 'no-store' }),
  ]);

  const perfil = normalizeStudentProfile(perfilRaw);
  const carreras = perfil.carreras ?? [];
  const selectedCarrera =
    carreras.find((c) => String(c.id) === String(params.carrera_id ?? '')) ?? carreras[0] ?? null;
  const queryCarrera = selectedCarrera ? `?carrera_id=${selectedCarrera.id}` : '';
  const situacionRaw = await apiJson<SituacionAcademicaResponse>(
    `/alumno/situacion-academica${queryCarrera}`,
    { cache: 'no-store' },
  ).catch(() => null);

  const tiposUnwrapped = unwrapData<unknown>(tiposRaw);
  const tramitesUnwrapped = unwrapData<unknown>(tramitesRaw);
  const tiposList: TipoTramiteV2[] = Array.isArray(tiposUnwrapped)
    ? (tiposUnwrapped as TipoTramiteV2[])
    : [];
  const tramitesList: TramiteAcademicoV2[] = Array.isArray(tramitesUnwrapped)
    ? (tramitesUnwrapped as TramiteAcademicoV2[])
    : [];

  const enRevisionCount = tramitesList.filter((t) =>
    ['pendiente', 'pendiente_pago', 'en_revision', 'observado'].includes(t.estado),
  ).length;
  const emitidosCount = tramitesList.filter((t) =>
    ['aprobado', 'entregado', 'cargado_en_plataforma', 'listo_para_retirar'].includes(t.estado),
  ).length;

  return (
    <div className="space-y-5 pb-8">
      <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <div className="lg:col-span-7">
          <CareerBanner
            carreras={carreras}
            activeCarreraId={selectedCarrera?.id ?? null}
            fallbackTitle="Gestiones y trámites"
            academicYear={new Date().getFullYear()}
            aprobadas={situacionRaw?.resumen?.aprobadas ?? 0}
            totalMaterias={situacionRaw?.resumen?.total_materias ?? 0}
          />
        </div>

        <div className="flex flex-col justify-center gap-1 lg:col-span-5 lg:pt-4">
          <h1 className="font-display text-xl text-primary sm:text-2xl">
            Trámites y Beneficios Académicos
          </h1>
          <p className="text-xs text-muted-foreground">
            {tiposList.length} disponibles · {enRevisionCount} en revisión · {emitidosCount}{' '}
            emitidos
          </p>
        </div>
      </div>

      <TramitesClient
        tipos={tiposList}
        tramites={tramitesList}
        carreras={carreras}
        defaultDomicilio={perfil.alumno?.domicilio ?? ''}
        defaultLocalidad={perfil.localidad?.nombre ?? ''}
      />
    </div>
  );
}
