import Link from 'next/link';
import { Award, CheckCircle2, Download, FileBadge, FileCheck2 } from 'lucide-react';
import { apiJson, unwrapData } from '@/lib/api';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table';
import { CareerBanner } from '@/features/sga-shell/components/career-banner';
import { normalizeStudentProfile } from '@/features/student-data/profile';
import type { SituacionAcademicaResponse } from '../situacion-academica/types';
import type { TramiteAcademicoV2 } from '../tramites/types';

export const dynamic = 'force-dynamic';

export default async function CertificadosPage({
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

  const [situacionRaw, tramitesRaw] = await Promise.all([
    apiJson<SituacionAcademicaResponse>(`/alumno/situacion-academica${queryCarrera}`, {
      cache: 'no-store',
    }).catch(() => null),
    apiJson('/alumno/tramites', { cache: 'no-store' }).catch(() => null),
  ]);

  const analiticoHref = selectedCarrera
    ? `/sga/situacion-academica/analitico?carrera_id=${selectedCarrera.id}`
    : '/sga/situacion-academica/analitico';

  const tramitesUnwrapped = tramitesRaw ? unwrapData<unknown>(tramitesRaw) : null;
  const certificadosEmitidos: TramiteAcademicoV2[] = Array.isArray(tramitesUnwrapped)
    ? (tramitesUnwrapped as TramiteAcademicoV2[]).filter((t) => t.tiene_pdf)
    : [];

  return (
    <div className="space-y-8 pb-8">
      <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <div className="lg:col-span-7">
          <CareerBanner
            carreras={carreras}
            activeCarreraId={selectedCarrera?.id ?? null}
            fallbackTitle="Certificados"
            academicYear={new Date().getFullYear()}
            aprobadas={situacionRaw?.resumen?.aprobadas ?? 0}
            totalMaterias={situacionRaw?.resumen?.total_materias ?? 0}
          />
        </div>

        <div className="flex flex-col justify-center gap-1 lg:col-span-5 lg:pt-4">
          <h1 className="font-display text-xl text-primary sm:text-2xl">Certificados</h1>
          <p className="text-xs text-muted-foreground">
            Descargá tu analítico oficial o solicitá constancias académicas en un clic.
          </p>
        </div>
      </div>

      {/* Minimalismo extremo estilo Siglo 21: fila limpia de 3 píldoras de acción directa */}
      <section aria-label="Acciones de certificados" className="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
        <a
          href={analiticoHref}
          className="inline-flex h-11 w-full items-center justify-center gap-2 rounded-full bg-primary px-6 text-sm font-semibold text-primary-foreground shadow-2xs transition-colors motion-reduce:transition-none hover:bg-primary-container focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring sm:w-auto"
        >
          <Download className="size-4" aria-hidden="true" />
          Descargar Analítico PDF
        </a>

        <Link
          href="/sga/tramites"
          className="inline-flex h-11 w-full items-center justify-center gap-2 rounded-full bg-secondary px-6 text-sm font-semibold text-secondary-foreground shadow-2xs transition-colors motion-reduce:transition-none hover:bg-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring sm:w-auto"
        >
          <FileCheck2 className="size-4" aria-hidden="true" />
          Constancia de Alumno Regular
        </Link>

        <Link
          href="/sga/tramites"
          className="inline-flex h-11 w-full items-center justify-center gap-2 rounded-full border border-border-strong bg-card px-6 text-sm font-semibold text-primary transition-colors motion-reduce:transition-none hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring sm:w-auto"
        >
          <FileBadge className="size-4 text-secondary" aria-hidden="true" />
          Constancia de Título en Trámite
        </Link>
      </section>

      {certificadosEmitidos.length > 0 && (
        <section aria-label="Certificados emitidos" className="space-y-3">
          <h2 className="font-display text-base text-primary">Certificados listos para descargar</h2>

          <div className="space-y-3 md:hidden">
            {certificadosEmitidos.map((cert) => (
              <article
                key={cert.id}
                className="flex flex-col gap-3 rounded-[20px] border border-border bg-card p-5 shadow-2xs"
              >
                <div className="flex items-start justify-between gap-2">
                  <div className="flex min-w-0 items-center gap-3">
                    <span className="flex size-9 shrink-0 items-center justify-center rounded-xl bg-secondary-container/20 text-secondary">
                      <Award className="size-4" aria-hidden="true" />
                    </span>
                    <div className="min-w-0">
                      <p className="truncate text-sm font-semibold text-foreground">
                        {cert.tipo_tramite?.nombre || 'Certificado'}
                      </p>
                      <p className="font-mono text-xs text-muted-foreground">
                        {cert.codigo_seguimiento}
                      </p>
                    </div>
                  </div>
                  <Badge variant="success" className="shrink-0">
                    <CheckCircle2 className="size-3" aria-hidden="true" />
                    {cert.estado_label}
                  </Badge>
                </div>
                <Button asChild size="sm" variant="outline" className="w-full">
                  <a href={`/sga/tramites/${cert.public_token}/pdf`}>
                    <Download aria-hidden="true" />
                    Descargar PDF
                  </a>
                </Button>
              </article>
            ))}
          </div>

          <div className="hidden overflow-hidden rounded-[20px] border border-border bg-card shadow-2xs md:block">
            <Table>
              <TableHeader>
                <TableRow className="hover:bg-transparent">
                  <TableHead className="h-14 border-r border-border/60 font-bold text-foreground">
                    Certificado
                  </TableHead>
                  <TableHead className="h-14">Código</TableHead>
                  <TableHead className="h-14">Estado</TableHead>
                  <TableHead className="h-14 text-right">Acciones</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {certificadosEmitidos.map((cert) => (
                  <TableRow key={cert.id} className="h-14">
                    <TableCell className="border-r border-border/60 font-semibold text-foreground">
                      <span className="inline-flex items-center gap-2.5">
                        <Award className="size-4 shrink-0 text-secondary" aria-hidden="true" />
                        <span>{cert.tipo_tramite?.nombre || 'Certificado'}</span>
                      </span>
                    </TableCell>
                    <TableCell className="font-mono text-xs text-muted-foreground">
                      {cert.codigo_seguimiento}
                    </TableCell>
                    <TableCell>
                      <Badge variant="success">
                        <CheckCircle2 className="size-3" aria-hidden="true" />
                        {cert.estado_label}
                      </Badge>
                    </TableCell>
                    <TableCell className="text-right">
                      <Button asChild size="sm" variant="outline" className="ml-auto">
                        <a href={`/sga/tramites/${cert.public_token}/pdf`}>
                          <Download aria-hidden="true" />
                          Descargar PDF
                        </a>
                      </Button>
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </div>
        </section>
      )}
    </div>
  );
}
