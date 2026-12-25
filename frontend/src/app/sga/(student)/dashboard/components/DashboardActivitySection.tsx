'use client';

import { useState } from 'react';
import Link from 'next/link';
import { CheckCircle2 } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

export interface DashboardMateriaRow {
  id: number | string;
  codigo?: string | null;
  nombre: string;
  modulo?: string | null;
  anio?: number;
  estado: string;
}

export interface DashboardMesaRow {
  id: number | string;
  fecha?: string | null;
  hora?: string | null;
  materia: string;
  aula?: string | null;
  tribunal?: string | null;
  estado: 'inscripto' | 'disponible';
  llamado?: string | null;
}

interface DashboardActivitySectionProps {
  materiasEnCurso: DashboardMateriaRow[];
  proximasMesas: DashboardMesaRow[];
  isGraduate?: boolean;
}

function formatFullDate(value?: string | null): string | null {
  if (!value) return null;
  const clean = value.slice(0, 10);
  const parts = clean.split('-');
  if (parts.length !== 3) return clean;
  return `${parts[2]}/${parts[1]}/${parts[0]}`;
}

export function DashboardActivitySection({
  materiasEnCurso,
  proximasMesas,
  isGraduate = false,
}: DashboardActivitySectionProps) {
  const defaultTab: 'mesas' | 'cursado' =
    proximasMesas.length > 0 || materiasEnCurso.length === 0 ? 'mesas' : 'cursado';
  const [activeTab, setActiveTab] = useState<'mesas' | 'cursado'>(defaultTab);

  if (isGraduate) {
    return null;
  }

  return (
    <section
      aria-label="Agenda académica"
      className="flex flex-col gap-4 rounded-[20px] border border-border bg-card p-5 shadow-2xs sm:p-6"
    >
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div
          role="tablist"
          aria-label="Vistas de agenda"
          className="inline-flex items-center gap-1 rounded-full bg-muted p-1"
        >
          <button
            id="agenda-tab-mesas"
            type="button"
            role="tab"
            aria-selected={activeTab === 'mesas'}
            aria-controls="agenda-panel-mesas"
            onClick={() => setActiveTab('mesas')}
            className={cn(
              'rounded-full px-4 py-1.5 text-xs font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
              activeTab === 'mesas'
                ? 'bg-card text-primary shadow-2xs dark:bg-surface-variant dark:text-foreground'
                : 'text-muted-foreground hover:text-foreground',
            )}
          >
            Próximas mesas ({proximasMesas.length})
          </button>
          <button
            id="agenda-tab-cursado"
            type="button"
            role="tab"
            aria-selected={activeTab === 'cursado'}
            aria-controls="agenda-panel-cursado"
            onClick={() => setActiveTab('cursado')}
            className={cn(
              'rounded-full px-4 py-1.5 text-xs font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
              activeTab === 'cursado'
                ? 'bg-card text-primary shadow-2xs dark:bg-surface-variant dark:text-foreground'
                : 'text-muted-foreground hover:text-foreground',
            )}
          >
            En curso ({materiasEnCurso.length})
          </button>
        </div>

        <Link
          href={activeTab === 'mesas' ? '/sga/mesas' : '/sga/cursos'}
          className="text-xs font-semibold text-secondary hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
        >
          {activeTab === 'mesas' ? 'Ir a Mesas' : 'Ver cursado'}
        </Link>
      </div>

      {activeTab === 'mesas' ? (
        <div
          key="mesas"
          id="agenda-panel-mesas"
          role="tabpanel"
          aria-labelledby="agenda-tab-mesas"
          className="sga-panel-enter flex flex-col gap-2.5"
        >
          {proximasMesas.length === 0 ? (
            <div className="rounded-xl border border-dashed border-border px-5 py-8 text-center">
              <p className="text-sm text-muted-foreground">
                No hay mesas de examen próximas ni inscripciones registradas.
              </p>
              <Link
                href="/sga/mesas"
                className="mt-3 inline-flex h-8 items-center rounded-full border border-border-strong bg-card px-4 text-xs font-semibold text-primary transition-colors motion-reduce:transition-none hover:bg-muted"
              >
                Explorar mesas de examen
              </Link>
            </div>
          ) : (
            proximasMesas.map((mesa) => {
              const isEnrolled = mesa.estado === 'inscripto';
              const meta = [
                formatFullDate(mesa.fecha),
                mesa.hora ? `${mesa.hora.slice(0, 5)} hs` : null,
                mesa.aula || null,
                mesa.llamado || null,
              ]
                .filter(Boolean)
                .join(' · ');

              return (
                <article
                  key={`${mesa.estado}-${mesa.id}`}
                  className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border/70 p-4 transition-colors motion-reduce:transition-none hover:bg-muted/40"
                >
                  <div className="min-w-0 flex-1 space-y-0.5">
                    <h3 className="truncate text-sm font-semibold text-foreground">
                      {mesa.materia}
                    </h3>
                    <p className="truncate text-xs tabular-nums text-muted-foreground">
                      {meta || 'Examen final'}
                    </p>
                  </div>

                  {isEnrolled ? (
                    <div className="flex shrink-0 items-center gap-2.5">
                      <Badge variant="success">
                        <CheckCircle2 aria-hidden="true" />
                        Inscripto
                      </Badge>
                      <Link
                        href="/sga/mesas?vista=inscripciones"
                        className="text-xs font-semibold text-secondary hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                      >
                        Ver permiso
                      </Link>
                    </div>
                  ) : (
                    <Link
                      href="/sga/mesas"
                      className="inline-flex h-8 shrink-0 items-center rounded-full bg-primary px-3.5 text-xs font-semibold text-primary-foreground transition-colors motion-reduce:transition-none hover:bg-primary-container focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    >
                      Inscribirme
                    </Link>
                  )}
                </article>
              );
            })
          )}
        </div>
      ) : (
        <div
          key="cursado"
          id="agenda-panel-cursado"
          role="tabpanel"
          aria-labelledby="agenda-tab-cursado"
          className="sga-panel-enter flex flex-col gap-2.5"
        >
          {materiasEnCurso.length === 0 ? (
            <div className="rounded-xl border border-dashed border-border px-5 py-8 text-center">
              <p className="text-sm text-muted-foreground">
                No tenés materias en curso registradas en este período.
              </p>
              <Link
                href="/sga/materias"
                className="mt-3 inline-flex h-8 items-center rounded-full border border-border-strong bg-card px-4 text-xs font-semibold text-primary transition-colors motion-reduce:transition-none hover:bg-muted"
              >
                Inscribirme a materias
              </Link>
            </div>
          ) : (
            materiasEnCurso.map((materia) => {
              const meta = [
                materia.codigo || null,
                materia.modulo || (materia.anio ? `${materia.anio}° Año` : null),
              ]
                .filter(Boolean)
                .join(' · ');

              return (
                <article
                  key={materia.id}
                  className="flex items-center justify-between gap-3 rounded-xl border border-border/70 p-4 transition-colors motion-reduce:transition-none hover:bg-muted/40"
                >
                  <div className="min-w-0 flex-1 space-y-0.5">
                    <h3 className="truncate text-sm font-semibold text-foreground">
                      {materia.nombre}
                    </h3>
                    <p className="truncate text-xs tabular-nums text-muted-foreground">
                      {meta || 'Cursada regular'}
                    </p>
                  </div>
                  <Badge variant="info" className="shrink-0">
                    En curso
                  </Badge>
                </article>
              );
            })
          )}
        </div>
      )}
    </section>
  );
}
