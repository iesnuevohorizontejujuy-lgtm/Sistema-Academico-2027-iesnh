'use client';

import { useMemo, useState } from 'react';
import Link from 'next/link';
import { usePathname, useRouter, useSearchParams } from 'next/navigation';
import { ArrowRight } from 'lucide-react';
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
import { cn } from '@/lib/utils';

export interface HistorialMinimalItem {
  id: number | string;
  codigo?: string | null;
  materia: string;
  modulo?: string;
  anio?: number;
  estadoAcademico: string;
  estadoLabel: string;
  condicionLabel: string;
  notaFinal: number | null;
  fechaNota?: string | null;
  libro?: string | null;
  folio?: string | null;
  puedeCursar?: boolean;
  puedeRendir?: boolean;
}

type HistTabKey = 'aprobadas' | 'cursando' | 'regulares' | 'pendientes';

function formatDisplayDate(value?: string | null): string | null {
  if (!value) return null;
  const clean = value.slice(0, 10);
  const parts = clean.split('-');
  if (parts.length !== 3) return clean;
  return `${parts[2]}/${parts[1]}/${parts[0]}`;
}

function formatNota(nota: number | null): string {
  if (nota === null || !Number.isFinite(nota)) return '—';
  return Number.isInteger(nota) ? String(nota) : nota.toFixed(1).replace('.', ',');
}

function normalizeTab(
  vistaParam: string | null,
  counts: Record<HistTabKey, number>,
): HistTabKey {
  if (vistaParam === 'aprobadas' || vistaParam === 'historial') return 'aprobadas';
  if (vistaParam === 'cursando') return 'cursando';
  if (vistaParam === 'regulares') return 'regulares';
  if (vistaParam === 'pendientes') return 'pendientes';
  if (counts.aprobadas > 0) return 'aprobadas';
  if (counts.cursando > 0) return 'cursando';
  if (counts.regulares > 0) return 'regulares';
  return 'pendientes';
}

export function SituacionAcademicaTabs({
  materias = [],
}: {
  materias?: HistorialMinimalItem[];
}) {
  const router = useRouter();
  const pathname = usePathname();
  const searchParams = useSearchParams();
  const [selectedMateria, setSelectedMateria] = useState<HistorialMinimalItem | null>(null);

  const buckets = useMemo(() => {
    const aprobadas: HistorialMinimalItem[] = [];
    const cursando: HistorialMinimalItem[] = [];
    const regulares: HistorialMinimalItem[] = [];
    const pendientes: HistorialMinimalItem[] = [];

    for (const m of materias) {
      const key = m.estadoAcademico.trim().toLowerCase();
      if (key === 'aprobada') aprobadas.push(m);
      else if (key === 'cursando') cursando.push(m);
      else if (key === 'regular_vigente') regulares.push(m);
      else pendientes.push(m);
    }

    return { aprobadas, cursando, regulares, pendientes };
  }, [materias]);

  const counts: Record<HistTabKey, number> = {
    aprobadas: buckets.aprobadas.length,
    cursando: buckets.cursando.length,
    regulares: buckets.regulares.length,
    pendientes: buckets.pendientes.length,
  };

  const activeTab = normalizeTab(searchParams.get('vista'), counts);

  const setActiveTab = (next: HistTabKey) => {
    const params = new URLSearchParams(searchParams.toString());
    params.set('vista', next);
    router.replace(`${pathname}?${params.toString()}`, { scroll: false });
  };

  const tabs: Array<{ key: HistTabKey; label: string; count: number }> = [
    { key: 'aprobadas', label: 'Aprobadas', count: counts.aprobadas },
    { key: 'cursando', label: 'Cursando', count: counts.cursando },
    { key: 'regulares', label: 'Regulares', count: counts.regulares },
    { key: 'pendientes', label: 'Pendientes', count: counts.pendientes },
  ];

  const activeItems = buckets[activeTab];

  return (
    <div className="space-y-5">
      {/* Única barra de pestañas con subrayado inferior y contador circular */}
      <div
        role="tablist"
        aria-label="Filtrar historial por condición"
        className="flex items-center gap-5 overflow-x-auto border-b border-border sm:gap-6"
      >
        {tabs.map((tab) => {
          const isActive = activeTab === tab.key;
          return (
            <button
              key={tab.key}
              type="button"
              role="tab"
              aria-selected={isActive}
              onClick={() => setActiveTab(tab.key)}
              className={cn(
                'inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2 pb-2.5 text-sm font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                isActive
                  ? 'border-primary text-primary'
                  : 'border-transparent text-muted-foreground hover:text-foreground',
              )}
            >
              <span>{tab.label}</span>
              <span
                className={cn(
                  'inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full px-1.5 font-mono text-[11px] font-semibold leading-none tabular-nums',
                  isActive
                    ? 'bg-primary text-primary-foreground'
                    : 'bg-muted text-muted-foreground',
                )}
              >
                {tab.count}
              </span>
            </button>
          );
        })}
      </div>

      {/* Aviso limpio solo en la pestaña Regulares */}
      {activeTab === 'regulares' && buckets.regulares.length > 0 && (
        <div className="flex flex-wrap items-center justify-between gap-3 rounded-[20px] border border-border border-l-4 border-l-secondary bg-card px-5 py-4 shadow-2xs">
          <p className="text-sm text-muted-foreground">
            Tenés{' '}
            <strong className="font-semibold text-foreground">
              {buckets.regulares.length}{' '}
              {buckets.regulares.length === 1 ? 'materia regular' : 'materias regulares'}
            </strong>{' '}
            listas para rendir examen final.
          </p>
          <Link
            href="/sga/mesas"
            className="inline-flex items-center gap-1.5 text-xs font-semibold text-secondary hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
          >
            <span>Ir a Mesas</span>
            <ArrowRight className="size-3.5" aria-hidden="true" />
          </Link>
        </div>
      )}

      {/* Grilla de 2 columnas de tarjetas minimalistas de 4 datos */}
      {activeItems.length === 0 ? (
        <div className="rounded-[20px] border border-dashed border-border bg-card px-6 py-12 text-center">
          <p className="text-sm font-medium text-foreground">
            No hay materias en esta categoría
          </p>
          <p className="mt-1 text-xs text-muted-foreground">
            Cambiá de pestaña para ver el resto de tu trayectoria académica.
          </p>
        </div>
      ) : (
        <div className="grid grid-cols-1 gap-3.5 md:grid-cols-2">
          {activeItems.map((item) => {
            const fechaLabel = formatDisplayDate(item.fechaNota);
            const eyebrow = item.modulo || (item.anio ? `${item.anio}° Año` : 'Plan vigente');
            const subtitle =
              activeTab === 'aprobadas'
                ? [item.condicionLabel, fechaLabel].filter(Boolean).join(' · ')
                : activeTab === 'regulares'
                  ? ['Regular vigente', fechaLabel].filter(Boolean).join(' · ')
                  : activeTab === 'cursando'
                    ? [item.codigo, 'En curso'].filter(Boolean).join(' · ')
                    : [item.codigo, item.puedeCursar ? 'Habilitada para cursar' : 'Pendiente']
                        .filter(Boolean)
                        .join(' · ');

            return (
              <button
                key={item.id}
                type="button"
                onClick={() => setSelectedMateria(item)}
                className="flex items-center justify-between gap-4 rounded-[20px] border border-border bg-card p-5 text-left shadow-2xs transition-colors motion-reduce:transition-none hover:border-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
              >
                <div className="min-w-0 space-y-1">
                  <span className="block truncate text-xs font-semibold text-secondary">
                    {eyebrow}
                  </span>
                  <span className="block truncate text-sm font-semibold text-foreground">
                    {item.materia}
                  </span>
                  <span className="block truncate text-xs text-muted-foreground">{subtitle}</span>
                </div>

                {activeTab === 'aprobadas' || (activeTab === 'regulares' && item.notaFinal !== null) ? (
                  <span
                    aria-label={`Nota ${formatNota(item.notaFinal)}`}
                    className={cn(
                      'flex size-11 shrink-0 items-center justify-center rounded-xl font-mono text-base font-semibold tabular-nums',
                      activeTab === 'aprobadas'
                        ? 'bg-primary text-primary-foreground'
                        : 'bg-secondary text-secondary-foreground',
                    )}
                  >
                    {formatNota(item.notaFinal)}
                  </span>
                ) : activeTab === 'cursando' ? (
                  <Badge variant="info" className="shrink-0">
                    Cursando
                  </Badge>
                ) : activeTab === 'regulares' ? (
                  <Badge variant="warning" className="shrink-0">
                    Regular
                  </Badge>
                ) : (
                  <Badge variant="status" className="shrink-0">
                    Pendiente
                  </Badge>
                )}
              </button>
            );
          })}
        </div>
      )}

      {/* Modal minimalista de detalle / acta al hacer clic en una materia */}
      <AlertDialog
        open={selectedMateria !== null}
        onOpenChange={(open) => !open && setSelectedMateria(null)}
      >
        <AlertDialogContent className="rounded-[20px]">
          <AlertDialogHeader>
            <AlertDialogTitle className="font-display font-normal">
              {selectedMateria?.materia}
            </AlertDialogTitle>
            <AlertDialogDescription>
              {[
                selectedMateria?.modulo ||
                  (selectedMateria?.anio ? `${selectedMateria.anio}° Año` : null),
                selectedMateria?.codigo || null,
              ]
                .filter(Boolean)
                .join(' · ')}
            </AlertDialogDescription>
          </AlertDialogHeader>

          {selectedMateria && (
            <div className="space-y-4">
              <div className="flex items-center justify-between gap-4 rounded-xl bg-muted p-4">
                <div className="space-y-0.5">
                  <span className="text-xs text-muted-foreground">Condición</span>
                  <p className="text-sm font-semibold text-foreground">
                    {selectedMateria.condicionLabel}
                  </p>
                </div>
                {selectedMateria.notaFinal !== null ? (
                  <span className="flex size-12 shrink-0 items-center justify-center rounded-xl bg-primary font-mono text-lg font-semibold tabular-nums text-primary-foreground">
                    {formatNota(selectedMateria.notaFinal)}
                  </span>
                ) : (
                  <Badge variant="status">{selectedMateria.estadoLabel}</Badge>
                )}
              </div>

              <dl className="grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                <div className="rounded-xl border border-border p-3">
                  <dt className="text-muted-foreground">Fecha de calificación</dt>
                  <dd className="mt-0.5 font-mono font-semibold tabular-nums text-foreground">
                    {formatDisplayDate(selectedMateria.fechaNota) || 'Sin registro'}
                  </dd>
                </div>
                <div className="rounded-xl border border-border p-3">
                  <dt className="text-muted-foreground">Libro y folio</dt>
                  <dd className="mt-0.5 font-mono font-semibold tabular-nums text-foreground">
                    {selectedMateria.libro || selectedMateria.folio
                      ? `Libro ${selectedMateria.libro ?? '—'} · Folio ${selectedMateria.folio ?? '—'}`
                      : 'Sin acta final'}
                  </dd>
                </div>
              </dl>
            </div>
          )}

          <AlertDialogFooter>
            {selectedMateria?.estadoAcademico === 'regular_vigente' ||
            selectedMateria?.puedeRendir ? (
              <Link
                href="/sga/mesas"
                className="inline-flex h-9 items-center justify-center gap-1.5 rounded-full bg-primary px-4 text-xs font-semibold text-primary-foreground transition-colors motion-reduce:transition-none hover:bg-primary-container"
              >
                Ir a Mesas de examen
                <ArrowRight className="size-3.5" aria-hidden="true" />
              </Link>
            ) : selectedMateria?.puedeCursar &&
              selectedMateria.estadoAcademico === 'pendiente' ? (
              <Link
                href="/sga/materias"
                className="inline-flex h-9 items-center justify-center gap-1.5 rounded-full bg-primary px-4 text-xs font-semibold text-primary-foreground transition-colors motion-reduce:transition-none hover:bg-primary-container"
              >
                Inscribirme a materias
                <ArrowRight className="size-3.5" aria-hidden="true" />
              </Link>
            ) : null}
            <AlertDialogCancel className="rounded-full">Cerrar</AlertDialogCancel>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>
    </div>
  );
}
