import Link from 'next/link';
import { ArrowRight, GraduationCap } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import type { PerfilAlumno } from '../types';

export interface CareerHeroCardProps {
  data: PerfilAlumno;
  activeCarreraId?: string | number | null;
  academicYear: number;
  aprobadas: number;
  totalMaterias: number;
  porcentajeAvance: number;
  promedioText: string;
  regularesCount?: number;
  cursandoCount?: number;
}

function formatEstadoLabel(estado?: string): { label: string; variant: 'success' | 'status' } {
  const norm = (estado ?? 'activo').trim().toLowerCase();
  if (norm === 'egresado') return { label: 'Egresado', variant: 'status' };
  if (norm === 'inactivo') return { label: 'Inactivo', variant: 'status' };
  return { label: 'Regular', variant: 'success' };
}

function shortenCareerPillLabel(nombre: string, totalCarreras: number): string {
  const trimmed = nombre.trim();
  if (totalCarreras <= 1) return trimmed;
  const shortened = trimmed.replace(/^Tecnicatura Superior en\s+/i, '').trim();
  return shortened || trimmed;
}

export function CareerHeroCard({
  data,
  activeCarreraId,
  academicYear,
  aprobadas,
  totalMaterias,
  porcentajeAvance,
  promedioText,
  regularesCount = 0,
  cursandoCount = 0,
}: CareerHeroCardProps) {
  const carreras = (data.carreras ?? []).filter((c) => c && c.nombre);
  const activeCarrera =
    carreras.find((c) => String(c.id) === String(activeCarreraId ?? '')) ?? carreras[0] ?? null;
  const { label: estadoLabel, variant: estadoVariant } = formatEstadoLabel(
    data.estado ?? data.alumno?.estado,
  );
  const clampedPct = Math.min(100, Math.max(0, porcentajeAvance));
  const detailParts = [
    cursandoCount > 0 ? `${cursandoCount} en curso` : null,
    regularesCount > 0
      ? `${regularesCount} ${regularesCount === 1 ? 'regular vigente' : 'regulares vigentes'}`
      : null,
  ].filter(Boolean);

  return (
    <section
      aria-label="Resumen de carrera y progreso"
      className="flex flex-col gap-5 rounded-[20px] border border-border bg-card p-5 shadow-2xs sm:p-6"
    >
      <div className="flex flex-wrap items-start justify-between gap-4">
        <div className="min-w-0 flex-1 space-y-1.5">
          <div className="flex flex-wrap items-center gap-2">
            <span className="text-xs font-semibold text-secondary">
              {carreras.length > 1 ? 'Carreras activas en contraturno' : 'Carrera activa'} · Ciclo{' '}
              {academicYear}
            </span>
            <Badge variant={estadoVariant}>{estadoLabel}</Badge>
          </div>
          <h1 className="font-display text-2xl leading-tight text-foreground sm:text-[28px] sm:leading-9">
            {activeCarrera ? activeCarrera.nombre : `Hola, ${data.nombre_completo || 'estudiante'}`}
          </h1>
          <p className="text-sm text-muted-foreground">
            Hola, {data.nombre_completo || 'estudiante'}
            {data.dni ? ` · DNI ${data.dni}` : ''}
          </p>
        </div>

        {carreras.length > 1 ? (
          <div
            role="group"
            aria-label="Cambiar carrera activa"
            className="inline-flex flex-wrap items-center gap-1 rounded-full border border-border bg-muted p-1"
          >
            {carreras.map((carrera) => {
              const isActive = activeCarrera ? String(carrera.id) === String(activeCarrera.id) : false;
              return (
                <Link
                  key={carrera.id}
                  href={`/sga/dashboard?carrera_id=${encodeURIComponent(String(carrera.id))}`}
                  scroll={false}
                  title={carrera.nombre}
                  aria-current={isActive ? 'true' : undefined}
                  className={
                    isActive
                      ? 'rounded-full bg-primary px-3.5 py-1.5 text-xs font-semibold text-primary-foreground transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring'
                      : 'rounded-full px-3.5 py-1.5 text-xs font-semibold text-muted-foreground transition-colors motion-reduce:transition-none hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring'
                  }
                >
                  {shortenCareerPillLabel(carrera.nombre, carreras.length)}
                </Link>
              );
            })}
          </div>
        ) : (
          <Link
            href="/sga/perfil"
            className="inline-flex h-9 shrink-0 items-center justify-center gap-1.5 rounded-full border border-border-strong bg-card px-4 text-xs font-semibold text-primary transition-colors motion-reduce:transition-none hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
          >
            Actualizar perfil
            <ArrowRight aria-hidden="true" className="size-3.5 text-secondary" />
          </Link>
        )}
      </div>

      <div className="grid grid-cols-1 gap-4 border-t border-border pt-5 md:grid-cols-12 md:items-center">
        <div className="space-y-2 md:col-span-8">
          <div className="flex items-center justify-between gap-3">
            <span className="text-sm font-semibold text-foreground">
              {totalMaterias > 0
                ? `${aprobadas} / ${totalMaterias} materias aprobadas`
                : `${aprobadas} materias aprobadas`}
            </span>
            <span className="font-mono text-sm font-semibold tabular-nums text-secondary">
              {clampedPct}%
            </span>
          </div>
          <div
            className="h-3 w-full overflow-hidden rounded-full bg-muted"
            role="progressbar"
            aria-valuenow={clampedPct}
            aria-valuemin={0}
            aria-valuemax={100}
            aria-label="Avance de la carrera"
          >
            <div
              className="h-full rounded-full bg-secondary transition-[width] duration-200 motion-reduce:transition-none"
              style={{ width: `${clampedPct}%` }}
            />
          </div>
          {detailParts.length > 0 && (
            <p className="text-xs text-muted-foreground">{detailParts.join(' · ')}</p>
          )}
        </div>

        <div className="flex md:col-span-4 md:justify-end">
          <div className="flex w-full items-center justify-between gap-4 rounded-xl bg-muted px-5 py-3 md:w-auto">
            <div className="flex flex-col">
              <span className="text-xs text-muted-foreground">Promedio general</span>
              <span className="font-mono text-[26px] font-medium leading-8 tabular-nums text-primary">
                {promedioText}
              </span>
            </div>
            <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-secondary-container/25 text-secondary">
              <GraduationCap aria-hidden="true" className="size-5" />
            </span>
          </div>
        </div>
      </div>
    </section>
  );
}
