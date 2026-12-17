import { apiJson } from '@/lib/api';
import { normalizeStudentProfile } from '@/features/student-data/profile';
import { PerfilCard } from './components/PerfilCard';
import { IngresoCard } from './components/IngresoCard';
import { DashboardClient } from './components/DashboardClient';
import { QuickActionsCard } from './components/QuickActionsCard';
import type { DocumentacionIngreso, DocumentoLegajo, PerfilAlumno } from './types';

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

export default async function DashboardAlumno() {
  const [perfilRaw, documentosRaw] = await Promise.all([
    apiJson('/alumno/perfil', { next: { tags: ['dashboard-perfil'] } }),
    apiJson('/alumno/documentos', { next: { tags: ['dashboard-legajos'] } }),
  ]);

  const data: PerfilAlumno = normalizeStudentProfile(perfilRaw);
  const docsPayload =
    documentosRaw && typeof documentosRaw === 'object'
      ? (documentosRaw as { legajo_completo?: boolean; data?: unknown })
      : {};
  const documentos: DocumentoLegajo[] = Array.isArray(docsPayload.data)
    ? (docsPayload.data as DocumentoLegajo[])
    : [];
  const legajoCompleto = docsPayload.legajo_completo === true || data.legajo_completo === true;
  const docsIngreso = resolveDocumentacionIngreso(documentos);
  const estadoAlumno = (data.estado ?? data.alumno?.estado ?? 'activo').toString().trim().toLowerCase();

  return (
    <div className="mx-auto w-full max-w-7xl space-y-7 pb-12 pt-2">
      <PerfilCard data={data} />

      <QuickActionsCard isGraduate={estadoAlumno === 'egresado'} />

      <div className="grid items-start gap-6 xl:grid-cols-[minmax(0,1.55fr)_minmax(340px,0.95fr)]">
        <DashboardClient documentos={documentos} legajoCompleto={legajoCompleto} />

        <aside className="space-y-6">
          <IngresoCard docsIngreso={docsIngreso} />
        </aside>
      </div>
    </div>
  );
}
