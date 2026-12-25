'use client';

import { useState } from 'react';
import type { ReactNode } from 'react';
import Link from 'next/link';
import {
  BookOpen,
  CheckCircle2,
  Clock3,
  Download,
  ExternalLink,
  FileText,
  Info,
} from 'lucide-react';
import {
  AlertDialog,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { InscripcionMateria, OrdenInscripcionMateria } from '../types';

const STATUS_BADGES: Record<
  string,
  { label: string; variant: 'info' | 'success' | 'warning' | 'status' }
> = {
  cursando: { label: 'Inscripta', variant: 'success' },
  regularizado: { label: 'Regular', variant: 'success' },
  promocionado: { label: 'Promocionado', variant: 'success' },
  libre: { label: 'Libre', variant: 'warning' },
  equivalencia: { label: 'Equivalencia', variant: 'info' },
};

function formatTurno(turno?: string | null): string | null {
  if (!turno) return null;
  const key = turno.trim().toLowerCase();
  const map: Record<string, string> = {
    manana: 'Mañana',
    mañana: 'Mañana',
    tarde: 'Tarde',
    noche: 'Noche',
    vespertino: 'Vespertino',
  };
  return map[key] ?? turno.charAt(0).toUpperCase() + turno.slice(1);
}

export function InscripcionAlert({
  misInscripciones = [],
  ordenes = [],
  carreraId = null,
  careerBanner,
  disponiblesCount = 0,
  bloqueadasCount = 0,
}: {
  misInscripciones?: InscripcionMateria[];
  ordenes?: OrdenInscripcionMateria[];
  carreraId?: string | number | null;
  careerBanner: ReactNode;
  disponiblesCount?: number;
  bloqueadasCount?: number;
}) {
  const [detalleInsc, setDetalleInsc] = useState<InscripcionMateria | null>(null);

  const query = carreraId ? `?carrera_id=${encodeURIComponent(String(carreraId))}` : '';
  const disponiblesHref = `/sga/materias${query}`;
  const inhabilitadasHref = `/sga/materias${query ? `${query}&tab=inhabilitadas` : '?tab=inhabilitadas'}`;

  const findOrdenForInsc = (insc: InscripcionMateria): OrdenInscripcionMateria | null => {
    const matNombre = insc.clase?.materia?.nombre;
    if (!matNombre) return ordenes[0] ?? null;
    return (
      ordenes.find((o) => (o.items ?? []).some((item) => item.materia?.nombre === matNombre)) ??
      ordenes[0] ??
      null
    );
  };

  const detalleOrden = detalleInsc ? findOrdenForInsc(detalleInsc) : null;

  return (
    <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
      {/* Izquierda (~65% -> 8 cols) */}
      <div className="space-y-5 lg:col-span-8">
        {careerBanner}

        {/* 3 pestañas con subrayado inferior */}
        <nav
          aria-label="Estado de materias"
          className="flex items-center gap-5 overflow-x-auto border-b border-border sm:gap-6"
        >
          <Link
            href={disponiblesHref}
            className="inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2 border-transparent pb-2.5 text-sm font-semibold text-muted-foreground transition-colors motion-reduce:transition-none hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
          >
            <span>Habilitadas</span>
            <span className="inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-muted px-1.5 font-mono text-[11px] font-semibold leading-none tabular-nums text-muted-foreground">
              {disponiblesCount}
            </span>
          </Link>

          <Link
            href={inhabilitadasHref}
            className="inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2 border-transparent pb-2.5 text-sm font-semibold text-muted-foreground transition-colors motion-reduce:transition-none hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
          >
            <span>Inhabilitadas</span>
            <span className="inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-muted px-1.5 font-mono text-[11px] font-semibold leading-none tabular-nums text-muted-foreground">
              {bloqueadasCount}
            </span>
          </Link>

          <span
            aria-current="page"
            className="inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2 border-primary pb-2.5 text-sm font-semibold text-primary"
          >
            <span>Materias inscriptas</span>
            <span className="inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-primary px-1.5 font-mono text-[11px] font-semibold leading-none tabular-nums text-primary-foreground">
              {misInscripciones.length}
            </span>
          </span>
        </nav>

        <section aria-label="Cursadas registradas">
          {misInscripciones.length === 0 ? (
            <div className="rounded-[20px] border border-dashed border-border bg-card px-6 py-12 text-center">
              <span className="mx-auto mb-3 flex size-12 items-center justify-center rounded-full bg-muted text-muted-foreground">
                <BookOpen className="size-5" aria-hidden="true" />
              </span>
              <h2 className="font-display text-lg text-foreground">
                Todavía no tenés materias inscriptas
              </h2>
              <p className="mx-auto mt-1 max-w-md text-xs leading-5 text-muted-foreground">
                Cuando confirmes tu inscripción, tus materias y fichas PDF aparecerán acá.
              </p>
              <div className="mt-5">
                <Button asChild size="sm">
                  <Link href={disponiblesHref}>Ver materias disponibles</Link>
                </Button>
              </div>
            </div>
          ) : (
            <div className="grid grid-cols-1 gap-3.5 md:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
              {misInscripciones.map((insc) => {
                const materia = insc.clase?.materia;
                const curso = insc.clase?.curso;
                const turno = formatTurno(curso?.turno);
                const eyebrow = [
                  curso?.modulo?.nombre || (materia?.anio ? `${materia.anio}° Año` : 'Cursada'),
                  materia?.regimen || null,
                ]
                  .filter(Boolean)
                  .join(' · ');
                const subtitle = [
                  curso?.nombre || null,
                  turno ? `Turno ${turno}` : null,
                ]
                  .filter(Boolean)
                  .join(' · ');

                return (
                  <article
                    key={insc.id}
                    className="flex items-center justify-between gap-3 rounded-[20px] border border-border bg-card p-5 shadow-2xs transition-colors motion-reduce:transition-none hover:border-border-strong"
                  >
                    <div className="min-w-0 space-y-1">
                      <span className="block truncate text-xs font-semibold text-secondary">
                        {eyebrow}
                      </span>
                      <h3 className="text-sm font-semibold leading-snug text-foreground">
                        {materia?.nombre || 'Materia sin nombre'}
                      </h3>
                      <p className="truncate text-xs text-muted-foreground">
                        {subtitle || 'Comisión asignada'}
                      </p>
                    </div>

                    <button
                      type="button"
                      onClick={() => setDetalleInsc(insc)}
                      aria-label={`Ver detalle de ${materia?.nombre || 'materia inscripta'}`}
                      className="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-secondary-container/20 text-secondary transition-colors motion-reduce:transition-none hover:bg-secondary-container/35 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    >
                      <Info className="size-4" aria-hidden="true" />
                    </button>
                  </article>
                );
              })}
            </div>
          )}
        </section>
      </div>

      {/* Derecha (~35% -> 4 cols): Comprobantes y fichas PDF */}
      <aside aria-label="Órdenes de inscripción" className="lg:sticky lg:top-6 lg:col-span-4 lg:pt-5">
        <div className="flex flex-col gap-4 rounded-[20px] border border-border bg-card p-5 shadow-2xs">
          <div className="flex items-center justify-between border-b border-border pb-3">
            <h2 className="font-display text-base text-foreground">Comprobantes</h2>
            <span className="inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-primary px-1.5 font-mono text-[11px] font-semibold leading-none tabular-nums text-primary-foreground">
              {ordenes.length}
            </span>
          </div>

          {ordenes.length === 0 ? (
            <div className="flex flex-col items-center px-4 py-8 text-center">
              <span className="flex size-11 items-center justify-center rounded-full bg-muted text-muted-foreground">
                <FileText className="size-5" aria-hidden="true" />
              </span>
              <p className="mt-3 text-sm font-medium text-foreground">Sin fichas generadas</p>
              <p className="mt-1 text-xs text-muted-foreground">
                Acá vas a poder descargar tus comprobantes oficiales en PDF.
              </p>
            </div>
          ) : (
            <div className="space-y-3">
              {ordenes.map((orden) => {
                const approved = orden.status === 'approved';
                return (
                  <div key={orden.id} className="space-y-2.5 rounded-xl bg-muted p-4">
                    <div className="flex items-start justify-between gap-2">
                      <p className="line-clamp-2 text-xs font-semibold text-foreground">
                        {(orden.items ?? [])
                          .map((i) => i.materia?.nombre)
                          .filter(Boolean)
                          .join(', ') || `Orden #${orden.id}`}
                      </p>
                      <Badge variant={approved ? 'success' : 'warning'} className="shrink-0 text-[10px]">
                        {approved ? (
                          <CheckCircle2 className="size-3" aria-hidden="true" />
                        ) : (
                          <Clock3 className="size-3" aria-hidden="true" />
                        )}
                        {approved ? 'Aprobada' : 'Pendiente'}
                      </Badge>
                    </div>
                    <p className="font-mono text-[11px] text-muted-foreground">
                      {orden.exenta_pago
                        ? 'Matrícula bonificada / exenta'
                        : `$${Number(orden.monto).toLocaleString('es-AR')}`}
                      {orden.periodo_inscripcion?.ciclo_lectivo
                        ? ` · Ciclo ${orden.periodo_inscripcion.ciclo_lectivo}`
                        : ''}
                    </p>
                    {approved ? (
                      <a
                        href={`/sga/materias/comprobante/${orden.public_token}`}
                        className="inline-flex h-8 w-full items-center justify-center gap-1.5 rounded-full border border-border-strong bg-card px-3 text-xs font-semibold text-primary transition-colors motion-reduce:transition-none hover:bg-background"
                      >
                        <Download className="size-3.5" aria-hidden="true" />
                        Descargar ficha PDF
                      </a>
                    ) : orden.checkout_url ? (
                      <a
                        href={orden.checkout_url}
                        className="inline-flex h-8 w-full items-center justify-center gap-1.5 rounded-full bg-primary px-3 text-xs font-semibold text-primary-foreground transition-colors motion-reduce:transition-none hover:bg-primary-container"
                      >
                        <ExternalLink className="size-3.5" aria-hidden="true" />
                        Pagar en Mercado Pago
                      </a>
                    ) : null}
                  </div>
                );
              })}
            </div>
          )}
        </div>
      </aside>

      {/* Modal detalle de materia inscripta (patrón Siglo 21) */}
      <AlertDialog
        open={detalleInsc !== null}
        onOpenChange={(open) => !open && setDetalleInsc(null)}
      >
        <AlertDialogContent className="rounded-[20px]">
          <AlertDialogHeader>
            <AlertDialogTitle className="font-display font-normal">
              Materia inscripta
            </AlertDialogTitle>
            <AlertDialogDescription>
              {detalleInsc?.clase?.materia?.nombre || 'Detalle de cursada'}
            </AlertDialogDescription>
          </AlertDialogHeader>

          {detalleInsc && (
            <div className="space-y-3">
              <div className="flex flex-wrap items-center gap-2">
                <Badge variant={(STATUS_BADGES[detalleInsc.estado]?.variant) ?? 'status'}>
                  {STATUS_BADGES[detalleInsc.estado]?.label ?? detalleInsc.estado}
                </Badge>
                {detalleInsc.es_recursada ? (
                  <Badge variant="warning">Recursada</Badge>
                ) : null}
                {detalleInsc.ciclo_lectivo ? (
                  <span className="rounded-full bg-muted px-2.5 py-0.5 font-mono text-xs text-muted-foreground">
                    Ciclo {detalleInsc.ciclo_lectivo}
                  </span>
                ) : null}
              </div>

              <dl className="grid grid-cols-2 gap-3 rounded-xl bg-muted p-4 text-xs">
                <div>
                  <dt className="text-muted-foreground">Comisión</dt>
                  <dd className="mt-0.5 font-semibold text-foreground">
                    {detalleInsc.clase?.curso?.nombre || 'Asignada'}
                  </dd>
                </div>
                <div>
                  <dt className="text-muted-foreground">Turno</dt>
                  <dd className="mt-0.5 font-semibold text-foreground">
                    {formatTurno(detalleInsc.clase?.curso?.turno) || '—'}
                  </dd>
                </div>
                <div>
                  <dt className="text-muted-foreground">Año / Módulo</dt>
                  <dd className="mt-0.5 font-semibold text-foreground">
                    {detalleInsc.clase?.curso?.modulo?.nombre ||
                      (detalleInsc.clase?.materia?.anio
                        ? `${detalleInsc.clase.materia.anio}° Año`
                        : '—')}
                  </dd>
                </div>
                <div>
                  <dt className="text-muted-foreground">Régimen</dt>
                  <dd className="mt-0.5 font-semibold text-foreground">
                    {detalleInsc.clase?.materia?.regimen || 'Regular'}
                  </dd>
                </div>
              </dl>
            </div>
          )}

          <AlertDialogFooter>
            {detalleOrden?.status === 'approved' ? (
              <a
                href={`/sga/materias/comprobante/${detalleOrden.public_token}`}
                className="inline-flex h-9 items-center justify-center gap-1.5 rounded-full bg-primary px-4 text-xs font-semibold text-primary-foreground transition-colors motion-reduce:transition-none hover:bg-primary-container"
              >
                <Download className="size-3.5" aria-hidden="true" />
                Descargar ficha PDF
              </a>
            ) : null}
            <AlertDialogCancel className="rounded-full">Cerrar</AlertDialogCancel>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>
    </div>
  );
}
