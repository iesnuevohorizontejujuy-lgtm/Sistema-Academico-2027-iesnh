import Link from 'next/link';
import { Award } from 'lucide-react';
import { cn } from '@/lib/utils';

export interface DashboardNotaRow {
  id: number | string;
  materia: string;
  nota: number;
  instancia: string;
  estadoLabel: string;
  fecha?: string | null;
  aprobada: boolean;
  esFinal: boolean;
}

function formatDisplayDate(value?: string | null): string | null {
  if (!value) return null;
  const clean = value.slice(0, 10);
  const parts = clean.split('-');
  if (parts.length !== 3) return clean;
  return `${parts[2]}/${parts[1]}/${parts[0]}`;
}

export function RecentGradesCard({
  notas,
  historialHref,
}: {
  notas: DashboardNotaRow[];
  historialHref: string;
}) {
  return (
    <section
      aria-label="Últimas notas"
      className="flex flex-col gap-3 rounded-[20px] border border-border bg-card p-5 shadow-2xs sm:p-6"
    >
      <div className="flex items-center justify-between gap-3 border-b border-border pb-3">
        <h2 className="font-display text-lg text-primary">Últimas notas</h2>
        <Link
          href={historialHref}
          className="text-xs font-semibold text-secondary hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
        >
          Ver historial
        </Link>
      </div>

      {notas.length === 0 ? (
        <div className="rounded-xl bg-muted/60 px-4 py-8 text-center">
          <Award aria-hidden="true" className="mx-auto size-6 text-muted-foreground/50" />
          <p className="mt-2 text-sm text-muted-foreground">
            Todavía no tenés calificaciones registradas en esta carrera.
          </p>
        </div>
      ) : (
        <ul className="divide-y divide-border">
          {notas.map((item) => {
            const fechaLabel = formatDisplayDate(item.fecha);
            const formattedNota = Number.isInteger(item.nota)
              ? String(item.nota)
              : item.nota.toFixed(1).replace('.', ',');

            return (
              <li key={item.id} className="flex items-center gap-3.5 py-3.5 first:pt-1 last:pb-1">
                <span
                  aria-label={`Nota ${formattedNota}`}
                  className={cn(
                    'flex size-11 shrink-0 items-center justify-center rounded-xl font-mono text-base font-semibold tabular-nums',
                    item.aprobada && item.esFinal && 'bg-secondary text-secondary-foreground',
                    item.aprobada &&
                      !item.esFinal &&
                      'bg-secondary-container/25 text-primary dark:bg-primary-container dark:text-on-primary-container',
                    !item.aprobada && 'bg-error-container text-on-error-container',
                  )}
                >
                  {formattedNota}
                </span>
                <div className="min-w-0 flex-1">
                  <p className="text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">
                    {item.instancia}
                  </p>
                  <p className="truncate text-sm font-semibold text-secondary">{item.materia}</p>
                  <p className="mt-0.5 text-[11px] font-semibold uppercase text-primary">
                    {item.estadoLabel}
                  </p>
                </div>
                {fechaLabel ? (
                  <span className="shrink-0 font-mono text-xs tabular-nums text-muted-foreground">
                    {fechaLabel}
                  </span>
                ) : null}
              </li>
            );
          })}
        </ul>
      )}
    </section>
  );
}
