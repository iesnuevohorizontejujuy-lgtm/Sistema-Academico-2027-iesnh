'use client';

import Link from 'next/link';
import { usePathname, useSearchParams } from 'next/navigation';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { cn } from '@/lib/utils';

export interface CareerBannerItem {
  id: string | number;
  nombre: string;
}

export interface CareerBannerProps {
  carreras?: CareerBannerItem[];
  activeCarreraId?: string | number | null;
  fallbackTitle?: string;
  academicYear: number;
  aprobadas?: number;
  totalMaterias?: number;
  className?: string;
}

export function CareerBanner({
  carreras = [],
  activeCarreraId = null,
  fallbackTitle = 'Portal del Alumno',
  academicYear,
  aprobadas,
  totalMaterias,
  className,
}: CareerBannerProps) {
  const pathname = usePathname();
  const searchParams = useSearchParams();
  const list = carreras.filter((c) => c && c.nombre);
  const currentIndex = Math.max(
    0,
    list.findIndex((c) => String(c.id) === String(activeCarreraId ?? '')),
  );
  const active = list[currentIndex] ?? list[0] ?? null;
  const hasMultiple = list.length > 1;

  const buildHref = (targetIndex: number): string => {
    const target = list[targetIndex];
    if (!target) return pathname;
    const params = new URLSearchParams(searchParams.toString());
    params.set('carrera_id', String(target.id));
    return `${pathname}?${params.toString()}`;
  };

  const prevIndex = hasMultiple ? (currentIndex - 1 + list.length) % list.length : 0;
  const nextIndex = hasMultiple ? (currentIndex + 1) % list.length : 0;
  const showProgress = typeof totalMaterias === 'number' && totalMaterias > 0;
  const safeAprobadas = aprobadas ?? 0;
  const pct = showProgress ? Math.min(100, Math.max(0, Math.round((safeAprobadas / totalMaterias) * 100))) : 0;

  return (
    <section
      aria-label="Carrera activa"
      className={cn(
        'relative z-20 overflow-hidden rounded-[16px] bg-gradient-to-r from-secondary to-primary-container p-4 text-on-primary-container shadow-md sm:p-5 lg:-mt-10',
        className,
      )}
    >
      <svg
        className="pointer-events-none absolute inset-0 size-full opacity-15"
        viewBox="0 0 600 180"
        preserveAspectRatio="none"
        aria-hidden="true"
      >
        <path d="M0,110 C150,160 320,40 600,95 L600,180 L0,180 Z" fill="currentColor" />
        <path
          d="M0,145 C200,95 410,165 600,120 L600,180 L0,180 Z"
          fill="currentColor"
          opacity="0.6"
        />
      </svg>

      <div className="relative flex flex-col gap-3.5">
        <div className="flex items-center justify-end">
          <span className="inline-flex items-center rounded-full bg-primary/70 px-3 py-0.5 text-[11px] font-medium tabular-nums text-on-primary-container">
            Ciclo {academicYear}
            {hasMultiple ? ` · Carrera ${currentIndex + 1}/${list.length}` : ''}
          </span>
        </div>

        <div className="flex items-center justify-between gap-3">
          {hasMultiple ? (
            <Link
              href={buildHref(prevIndex)}
              scroll={false}
              aria-label="Carrera anterior"
              className="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-primary/40 text-on-primary-container transition-colors motion-reduce:transition-none hover:bg-primary/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary-container"
            >
              <ChevronLeft className="size-5" aria-hidden="true" />
            </Link>
          ) : (
            <span className="w-2 shrink-0" aria-hidden="true" />
          )}

          <p
            key={String(active?.id ?? 'fallback')}
            className="sga-career-enter min-w-0 flex-1 text-center font-display text-sm uppercase leading-snug tracking-wide text-on-primary-container sm:text-base md:text-lg"
          >
            {active ? active.nombre : fallbackTitle}
          </p>

          {hasMultiple ? (
            <Link
              href={buildHref(nextIndex)}
              scroll={false}
              aria-label="Siguiente carrera"
              className="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-primary/40 text-on-primary-container transition-colors motion-reduce:transition-none hover:bg-primary/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary-container"
            >
              <ChevronRight className="size-5" aria-hidden="true" />
            </Link>
          ) : (
            <span className="w-2 shrink-0" aria-hidden="true" />
          )}
        </div>

        {showProgress ? (
          <div className="space-y-1.5">
            <div className="flex items-center justify-between gap-2 rounded-full bg-primary/40 px-3 py-1.5 sm:px-4">
              <span className="truncate text-[11px] font-medium text-on-primary-container/90 sm:text-xs">
                Materias del Plan de Estudios Aprobadas
              </span>
              <span className="shrink-0 text-[11px] font-semibold tabular-nums text-on-primary-container sm:text-xs">
                {safeAprobadas}/{totalMaterias}
              </span>
            </div>
            <div
              className="h-1.5 w-full overflow-hidden rounded-full bg-primary/35"
              role="progressbar"
              aria-valuenow={pct}
              aria-valuemin={0}
              aria-valuemax={100}
              aria-label="Avance del plan de estudios"
            >
              <div
                className="h-full rounded-full bg-secondary-container transition-[width] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] motion-reduce:transition-none"
                style={{ width: `${pct}%` }}
              />
            </div>
          </div>
        ) : null}
      </div>
    </section>
  );
}
