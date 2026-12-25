import type { ReactNode } from 'react';
import { BookOpen, BookOpenCheck } from 'lucide-react';
import { Badge } from '@/components/ui/badge';

interface TituloCardProps {
  cicloLectivo: number;
  disponibles: number;
  inscripciones: number;
  inscripcionAbierta: boolean;
  variant?: 'disponibles' | 'inscriptas';
  carreraNombre?: string | null;
  careerFilter?: ReactNode;
}

export function TituloCard({
  cicloLectivo,
  disponibles,
  inscripciones,
  inscripcionAbierta,
  variant = 'disponibles',
  carreraNombre = null,
  careerFilter = null,
}: TituloCardProps) {
  const isInscriptas = variant === 'inscriptas';

  return (
    <header className="flex flex-col gap-5 rounded-[20px] border border-border bg-card p-5 shadow-2xs sm:p-6">
      <div className="flex flex-wrap items-start justify-between gap-4">
        <div className="min-w-0 flex-1 space-y-1.5">
          <div className="flex flex-wrap items-center gap-2">
            <span className="text-xs font-semibold text-secondary">
              {isInscriptas ? 'Mis cursadas' : 'Inscripción a cursado'} · Ciclo{' '}
              <span className="font-mono tabular-nums">{cicloLectivo}</span>
            </span>
            {isInscriptas ? (
              <Badge
                variant={inscripciones > 0 ? 'success' : 'status'}
                className="font-mono tabular-nums"
              >
                {inscripciones} {inscripciones === 1 ? 'registrada' : 'registradas'}
              </Badge>
            ) : (
              <Badge variant={inscripcionAbierta ? 'success' : 'warning'}>
                <span
                  className={`size-1.5 rounded-full ${inscripcionAbierta ? 'bg-success' : 'bg-warning'}`}
                  aria-hidden="true"
                />
                {inscripcionAbierta ? 'Período habilitado' : 'Período cerrado'}
              </Badge>
            )}
          </div>
          <h1 className="font-display text-2xl leading-tight text-foreground sm:text-[28px] sm:leading-9">
            {isInscriptas ? 'Materias inscriptas' : 'Inscripción a materias'}
          </h1>
          <p className="text-sm text-muted-foreground">
            {isInscriptas
              ? 'Consultá tus cursadas registradas y descargá tu ficha oficial de inscripción.'
              : 'Elegí las materias y comisiones que vas a cursar durante este período académico.'}
          </p>
        </div>

        {careerFilter ? <div className="shrink-0">{careerFilter}</div> : null}
      </div>

      <div className="flex flex-wrap items-center gap-3 border-t border-border pt-4">
        <div className="flex items-center gap-3 rounded-xl bg-muted px-4 py-2.5">
          <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-secondary-container/25 text-secondary">
            <BookOpen aria-hidden="true" className="size-4" />
          </span>
          <div className="flex items-baseline gap-2">
            <span className="font-mono text-lg font-medium tabular-nums text-primary">
              {disponibles}
            </span>
            <span className="text-xs text-muted-foreground">
              {disponibles === 1 ? 'disponible' : 'disponibles'}
            </span>
          </div>
        </div>

        <div className="flex items-center gap-3 rounded-xl bg-muted px-4 py-2.5">
          <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-success-container text-success">
            <BookOpenCheck aria-hidden="true" className="size-4" />
          </span>
          <div className="flex items-baseline gap-2">
            <span className="font-mono text-lg font-medium tabular-nums text-primary">
              {inscripciones}
            </span>
            <span className="text-xs text-muted-foreground">
              {inscripciones === 1 ? 'inscripta' : 'inscriptas'}
            </span>
          </div>
        </div>

        {carreraNombre ? (
          <span className="ml-auto hidden truncate text-xs font-medium text-muted-foreground lg:inline">
            {carreraNombre}
          </span>
        ) : null}
      </div>
    </header>
  );
}
