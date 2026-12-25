import Link from 'next/link';
import { ArrowRight } from 'lucide-react';
import { apiJson, unwrapData } from '@/lib/api';
import { cn } from '@/lib/utils';
import { CareerBanner } from '@/features/sga-shell/components/career-banner';
import { normalizeStudentProfile } from '@/features/student-data/profile';
import type { SituacionAcademicaResponse } from '../situacion-academica/types';
import { normalizeInscripcionesMesa, normalizeMesas } from '../mesas/normalizers';
import type { TramiteAcademicoV2 } from '../tramites/types';
import { DashboardClient } from './components/DashboardClient';
import {
  DashboardActivitySection,
  type DashboardMateriaRow,
  type DashboardMesaRow,
} from './components/DashboardActivitySection';
import { QuickActionsCard } from './components/QuickActionsCard';
import { RecentGradesCard, type DashboardNotaRow } from './components/RecentGradesCard';
import type { DocumentacionIngreso, DocumentoLegajo, PerfilAlumno } from './types';

function formatLlamado(raw?: string | number | null): string | null {
  if (raw === null || raw === undefined || raw === '') return null;
  const key = String(raw).trim().toLowerCase();
  if (key === 'primer_llamado' || key === '1' || key === '1er_llamado') return '1er Llamado';
  if (key === 'segundo_llamado' || key === '2' || key === '2do_llamado') return '2do Llamado';
  if (key === 'tercer_llamado' || key === '3' || key === '3er_llamado') return '3er Llamado';
  const cleaned = String(raw).replaceAll('_', ' ').trim();
  return cleaned ? cleaned.charAt(0).toUpperCase() + cleaned.slice(1) : null;
}

function formatInstancia(condicionFinal?: string | null): string {
  if (!condicionFinal) return 'Final';
  const norm = condicionFinal.trim().toLowerCase();
  if (norm.includes('promoc')) return 'Promoción';
  if (norm.includes('regular')) return 'Regularidad';
  if (norm.includes('equiv')) return 'Equivalencia';
  if (norm.includes('libre')) return 'Libre';
  const cleaned = condicionFinal.replaceAll('_', ' ').trim();
  return cleaned ? cleaned.charAt(0).toUpperCase() + cleaned.slice(1) : 'Final';
}

function resolveDocumentacionIngreso(documentos: DocumentoLegajo[]): DocumentacionIngreso {
  const byType = new Map(documentos.map((doc) => [doc.tipo_documento, doc]));
  const isEntregado = (tipo: string) => {
    const doc = byType.get(tipo);
    if (!doc) return false;
    return ['verificado', 'presentado_digital', 'presentado_fisico'].includes(doc.estado);
  };

  return {
    dni: isEntregado('dni_frente') && isEntregado('dni_dorso'),
    foto: isEntregado('foto_carnet'),
    partida: isEntregado('partida_nacimiento'),
    titulo: isEntregado('titulo_secundario'),
  };
}

export default async function DashboardAlumno({
  searchParams,
}: {
  searchParams: Promise<{ carrera_id?: string }>;
}) {
  const resolvedSearchParams = await searchParams;
  const requestedCarreraId = resolvedSearchParams.carrera_id?.trim() || null;

  const [perfilRaw, documentosRaw] = await Promise.all([
    apiJson('/alumno/perfil', { next: { tags: ['dashboard-perfil'] } }),
    apiJson('/alumno/documentos', { next: { tags: ['dashboard-legajos'] } }),
  ]);

  const data: PerfilAlumno = normalizeStudentProfile(perfilRaw);
  const carreras = (data.carreras ?? []).filter((c) => c && c.id !== undefined && c.id !== null);
  const activeCarrera =
    (requestedCarreraId
      ? carreras.find((c) => String(c.id) === requestedCarreraId)
      : undefined) ??
    carreras[0] ??
    null;
  const queryCarrera = activeCarrera
    ? `?carrera_id=${encodeURIComponent(String(activeCarrera.id))}`
    : '';

  const [situacionRaw, mesasDispRaw, mesasInscRaw, tramitesRaw] = await Promise.all([
    apiJson<SituacionAcademicaResponse>(`/alumno/situacion-academica${queryCarrera}`, {
      cache: 'no-store',
    }).catch(() => null),
    apiJson(`/alumno/mesas-disponibles${queryCarrera}`, { cache: 'no-store' }).catch(() => null),
    apiJson('/alumno/mesas/inscripciones', { cache: 'no-store' }).catch(() => null),
    apiJson('/alumno/tramites', { cache: 'no-store' }).catch(() => null),
  ]);

  const docsPayload =
    documentosRaw && typeof documentosRaw === 'object'
      ? (documentosRaw as { legajo_completo?: boolean; data?: unknown })
      : {};
  const documentos: DocumentoLegajo[] = Array.isArray(docsPayload.data)
    ? (docsPayload.data as DocumentoLegajo[])
    : [];
  const legajoCompleto = docsPayload.legajo_completo === true || data.legajo_completo === true;
  const docsIngreso = resolveDocumentacionIngreso(documentos);
  const estadoAlumno = (data.estado ?? data.alumno?.estado ?? 'activo')
    .toString()
    .trim()
    .toLowerCase();
  const isGraduate = estadoAlumno === 'egresado';

  const resumen = situacionRaw?.resumen;
  const aprobadas = resumen?.aprobadas ?? 0;
  const totalMaterias = resumen?.total_materias ?? 0;

  const allMaterias = (situacionRaw?.modulos ?? []).flatMap((modulo) =>
    (modulo.materias ?? []).map((mat) => ({ ...mat, moduloNombre: modulo.nombre })),
  );

  const materiasEnCurso: DashboardMateriaRow[] = allMaterias
    .filter((mat) => mat.estado_academico?.toLowerCase() === 'cursando')
    .map((mat) => ({
      id: mat.materia_id,
      codigo: mat.codigo,
      nombre: mat.nombre,
      modulo: mat.moduloNombre,
      anio: mat.anio,
      estado: mat.estado_academico,
    }));

  const ultimasCalificaciones: DashboardNotaRow[] = allMaterias
    .filter((mat) => typeof mat.nota_final === 'number' && Number.isFinite(mat.nota_final))
    .sort((a, b) => {
      const dateA = a.fecha_nota_final ? a.fecha_nota_final.slice(0, 10) : '';
      const dateB = b.fecha_nota_final ? b.fecha_nota_final.slice(0, 10) : '';
      if (dateA !== dateB) return dateB.localeCompare(dateA);
      if ((b.anio ?? 0) !== (a.anio ?? 0)) return (b.anio ?? 0) - (a.anio ?? 0);
      return Number(b.materia_id) - Number(a.materia_id);
    })
    .slice(0, 5)
    .map((mat) => {
      const nota = mat.nota_final as number;
      const instancia = formatInstancia(mat.condicion_final);
      const aprobada = mat.estado_academico?.toLowerCase() === 'aprobada' || nota >= 4;
      const esFinal = !instancia.toLowerCase().includes('regular');

      return {
        id: mat.materia_id,
        materia: mat.nombre,
        nota,
        instancia,
        estadoLabel: aprobada ? 'Aprobado' : 'Desaprobado',
        fecha: mat.fecha_nota_final ?? null,
        aprobada,
        esFinal,
      };
    });

  const mesasInscritas = mesasInscRaw ? normalizeInscripcionesMesa(mesasInscRaw) : [];
  const mesasDisponibles = mesasDispRaw ? normalizeMesas(mesasDispRaw) : [];

  const proximasMesas: DashboardMesaRow[] = [
    ...mesasInscritas.slice(0, 4).map((insc) => ({
      id: insc.id,
      fecha: insc.mesa_examen?.fecha ?? insc.fecha ?? null,
      hora: insc.mesa_examen?.hora ?? null,
      materia: insc.mesa_examen?.materia?.nombre || insc.materia_nombre || 'Materia',
      aula: insc.mesa_examen?.aula ?? null,
      tribunal: null,
      estado: 'inscripto' as const,
      llamado: formatLlamado(insc.mesa_examen?.llamado ?? insc.llamado),
    })),
    ...mesasDisponibles.slice(0, 4).map((mesa) => ({
      id: mesa.id,
      fecha: mesa.fecha ?? null,
      hora: mesa.hora ?? null,
      materia: mesa.materia?.nombre || mesa.materia_nombre || 'Materia',
      aula: mesa.aula ?? null,
      tribunal: [mesa.presidente_nombre, mesa.vocal1_nombre].filter(Boolean).join(' · ') || null,
      estado: 'disponible' as const,
      llamado: formatLlamado(mesa.llamado),
    })),
  ];

  const tramitesUnwrapped = tramitesRaw ? unwrapData<unknown>(tramitesRaw) : null;
  const tramitesList: TramiteAcademicoV2[] = Array.isArray(tramitesUnwrapped)
    ? (tramitesUnwrapped as TramiteAcademicoV2[])
    : [];
  const tramiteActivo =
    tramitesList.find((t) => ['aprobado', 'entregado', 'listo_para_retirar'].includes(t.estado)) ??
    tramitesList[0] ??
    null;
  const isTramitePositive = tramiteActivo
    ? ['aprobado', 'entregado', 'listo_para_retirar'].includes(tramiteActivo.estado)
    : false;

  const historialHref = activeCarrera
    ? `/sga/situacion-academica?carrera_id=${encodeURIComponent(String(activeCarrera.id))}`
    : '/sga/situacion-academica';

  return (
    <div className="grid grid-cols-1 items-start gap-6 pb-8 lg:grid-cols-12">
      {/* Columna izquierda/centro (7 cols): Banner flotante de carrera + Eventos + Accesos + Legajo */}
      <div className="space-y-6 lg:col-span-7">
        <CareerBanner
          carreras={carreras}
          activeCarreraId={activeCarrera?.id ?? null}
          fallbackTitle={`Hola, ${data.nombre_completo || 'estudiante'}`}
          academicYear={new Date().getFullYear()}
          aprobadas={aprobadas}
          totalMaterias={totalMaterias}
        />

        <DashboardActivitySection
          materiasEnCurso={materiasEnCurso}
          proximasMesas={proximasMesas}
          isGraduate={isGraduate}
        />

        <QuickActionsCard isGraduate={isGraduate} />

        <section
          id="legajo"
          aria-label="Documentación y estado de trámites"
          className="scroll-mt-8 space-y-4"
        >
          <DashboardClient
            documentos={documentos}
            legajoCompleto={legajoCompleto}
            docsIngreso={docsIngreso}
          />

          <div
            className={cn(
              'flex flex-wrap items-center justify-between gap-4 rounded-[20px] border border-border border-l-4 bg-card p-5 shadow-2xs',
              isTramitePositive ? 'border-l-success' : 'border-l-secondary',
            )}
          >
            <div className="min-w-0 flex-1 space-y-1">
              <h2 className="text-sm font-semibold text-foreground">
                {tramiteActivo
                  ? `${tramiteActivo.tipo_tramite?.nombre || 'Trámite académico'} — ${tramiteActivo.estado_label}`
                  : 'Trámites y beneficio BEGU'}
              </h2>
              <p className="text-sm text-muted-foreground">
                {tramiteActivo
                  ? isTramitePositive
                    ? 'Tu solicitud se encuentra habilitada. Podés revisar los detalles o descargar tu comprobante.'
                    : 'Seguí el estado de tu solicitud y las novedades desde Gestiones.'
                  : 'Gestioná el boleto estudiantil gratuito (BEGU/BEGUP), certificados y constancias en línea.'}
              </p>
            </div>

            <Link
              href="/sga/tramites"
              className={cn(
                'inline-flex shrink-0 items-center gap-1 text-xs font-semibold hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                isTramitePositive ? 'text-success' : 'text-secondary',
              )}
            >
              <span>{tramiteActivo ? 'Ver gestión' : 'Ir a gestiones'}</span>
              <ArrowRight aria-hidden="true" className="size-3.5" />
            </Link>
          </div>
        </section>
      </div>

      {/* Columna derecha (5 cols): Últimas notas */}
      <div className="space-y-6 lg:col-span-5 lg:pt-5">
        <RecentGradesCard notas={ultimasCalificaciones} historialHref={historialHref} />
      </div>
    </div>
  );
}
