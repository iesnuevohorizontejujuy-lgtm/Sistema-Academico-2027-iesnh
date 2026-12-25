import { apiJson, unwrapData } from '@/lib/api';
import { CareerBanner } from '@/features/sga-shell/components/career-banner';
import { normalizeStudentProfile } from '@/features/student-data/profile';
import type { OrdenInscripcionMateria } from '../materias/types';
import type { FichaPermisoResumen } from '../mesas/types';
import type { SituacionAcademicaResponse } from '../situacion-academica/types';
import type { TramiteAcademicoV2 } from '../tramites/types';
import { ComprobantesClient, type ComprobanteItem } from './components/ComprobantesClient';

export const dynamic = 'force-dynamic';

export default async function ComprobantesPage({
  searchParams,
}: {
  searchParams: Promise<{ carrera_id?: string }>;
}) {
  const params = await searchParams;
  const perfilRaw = await apiJson('/alumno/perfil', { cache: 'no-store' });
  const perfil = normalizeStudentProfile(perfilRaw);
  const carreras = perfil.carreras ?? [];
  const selectedCarrera =
    carreras.find((c) => String(c.id) === String(params.carrera_id ?? '')) ?? carreras[0] ?? null;
  const queryCarrera = selectedCarrera ? `?carrera_id=${selectedCarrera.id}` : '';

  const [situacionRaw, materiasInscRaw, mesasInscRaw, tramitesRaw] = await Promise.all([
    apiJson<SituacionAcademicaResponse>(`/alumno/situacion-academica${queryCarrera}`, {
      cache: 'no-store',
    }).catch(() => null),
    apiJson<{ ordenes?: OrdenInscripcionMateria[] }>(
      `/alumno/inscripciones-materias${queryCarrera}`,
      { cache: 'no-store' },
    ).catch(() => null),
    apiJson<{ fichas?: FichaPermisoResumen[] }>('/alumno/mesas/inscripciones', {
      cache: 'no-store',
    }).catch(() => null),
    apiJson('/alumno/tramites', { cache: 'no-store' }).catch(() => null),
  ]);

  const ordenes: OrdenInscripcionMateria[] = Array.isArray(materiasInscRaw?.ordenes)
    ? materiasInscRaw.ordenes
    : [];
  const fichas: FichaPermisoResumen[] = Array.isArray(mesasInscRaw?.fichas)
    ? mesasInscRaw.fichas
    : [];
  const tramitesUnwrapped = tramitesRaw ? unwrapData<unknown>(tramitesRaw) : null;
  const tramites: TramiteAcademicoV2[] = Array.isArray(tramitesUnwrapped)
    ? (tramitesUnwrapped as TramiteAcademicoV2[])
    : [];

  const items: ComprobanteItem[] = [
    ...ordenes.map((orden): ComprobanteItem => {
      const approved = orden.status === 'approved';
      const materiasCount = orden.items?.length ?? 0;
      const materiasNombres = (orden.items ?? [])
        .map((i) => i.materia?.nombre)
        .filter(Boolean)
        .join(', ');

      return {
        id: `orden-${orden.id}`,
        categoria: 'materias',
        titulo:
          orden.periodo_inscripcion?.nombre ||
          `Comprobante de Inscripción · Ciclo ${orden.periodo_inscripcion?.ciclo_lectivo ?? new Date().getFullYear()}`,
        subtitulo:
          materiasNombres ||
          `${materiasCount} ${materiasCount === 1 ? 'materia' : 'materias'} · ${orden.exenta_pago ? 'Matrícula bonificada' : 'Mercado Pago'}`,
        monto: Number(orden.monto ?? 0),
        exento: Boolean(orden.exenta_pago),
        fecha: orden.paid_at ?? null,
        acreditado: approved,
        estadoLabel: approved ? 'Acreditado' : 'Pendiente de pago',
        pdfHref: approved ? `/sga/materias/comprobante/${orden.public_token}` : null,
        checkoutUrl: orden.checkout_url ?? null,
      };
    }),
    ...fichas.map((ficha): ComprobanteItem => {
      const approved = ficha.status === 'approved';
      const materiasNombres = (ficha.items ?? [])
        .map((i) => i.materia?.nombre)
        .filter(Boolean)
        .join(', ');

      return {
        id: `ficha-${ficha.id}`,
        categoria: 'mesas',
        titulo: materiasNombres
          ? `Permiso de Examen · ${materiasNombres}`
          : ficha.convocatoria?.nombre || `Permiso de Examen #${ficha.id}`,
        subtitulo: [ficha.convocatoria?.nombre || 'Mesa de examen', 'Mercado Pago']
          .filter(Boolean)
          .join(' · '),
        monto: Number(ficha.monto ?? 0),
        exento: Number(ficha.monto ?? 0) <= 0,
        fecha: ficha.paid_at ?? null,
        acreditado: approved,
        estadoLabel: approved ? 'Acreditado' : 'Pendiente de pago',
        pdfHref: approved ? `/sga/mesas/comprobante/${ficha.public_token}` : null,
        checkoutUrl: ficha.checkout_url ?? null,
      };
    }),
    ...tramites
      .filter((t) => t.tiene_pdf || t.estado === 'pendiente_pago')
      .map((tramite): ComprobanteItem => {
        const acreditado = tramite.estado !== 'pendiente_pago';
        return {
          id: `tramite-${tramite.id}`,
          categoria: 'tramites',
          titulo: tramite.tipo_tramite?.nombre || 'Trámite académico',
          subtitulo: `${tramite.codigo_seguimiento}${tramite.carrera?.nombre ? ` · ${tramite.carrera.nombre}` : ''}`,
          monto: Number(tramite.monto ?? 0),
          exento: Number(tramite.monto ?? 0) <= 0,
          fecha: null,
          acreditado,
          estadoLabel: tramite.estado_label,
          pdfHref: tramite.tiene_pdf ? `/sga/tramites/${tramite.public_token}/pdf` : null,
          checkoutUrl: tramite.checkout_url ?? null,
        };
      }),
  ];

  const acreditadosCount = items.filter((i) => i.acreditado).length;
  const pendientesCount = items.length - acreditadosCount;

  return (
    <div className="space-y-6 pb-8">
      <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <div className="lg:col-span-7">
          <CareerBanner
            carreras={carreras}
            activeCarreraId={selectedCarrera?.id ?? null}
            fallbackTitle="Pagos y comprobantes"
            academicYear={new Date().getFullYear()}
            aprobadas={situacionRaw?.resumen?.aprobadas ?? 0}
            totalMaterias={situacionRaw?.resumen?.total_materias ?? 0}
          />
        </div>

        <div className="flex flex-col justify-center gap-1 lg:col-span-5 lg:pt-4">
          <h1 className="font-display text-xl text-primary sm:text-2xl">Pagos y comprobantes</h1>
          <p className="text-xs text-muted-foreground">
            {pendientesCount === 0
              ? `Al día · ${acreditadosCount} ${acreditadosCount === 1 ? 'comprobante guardado' : 'comprobantes guardados'} en tu cuenta.`
              : `${pendientesCount} ${pendientesCount === 1 ? 'pago pendiente' : 'pagos pendientes'} · ${acreditadosCount} comprobantes guardados.`}
          </p>
        </div>
      </div>

      <ComprobantesClient items={items} />
    </div>
  );
}
