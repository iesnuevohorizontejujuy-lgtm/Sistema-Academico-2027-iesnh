'use client';

import { useDeferredValue, useMemo, useState } from 'react';
import Link from 'next/link';
import {
  Award,
  CheckCircle2,
  Clock3,
  Download,
  Search,
  SlidersHorizontal,
  XCircle,
} from 'lucide-react';
import { TablePagination } from '@/components/ui/table-pagination';
import { cn } from '@/lib/utils';
import type { HistorialMateria } from '../types';

const CONDICIONES_APROBADAS = new Set([
  'Promoción',
  'Promocionado',
  'Examen Final',
  'Aprobado',
  'Equivalencia',
]);

type FiltroCondicion = 'todas' | 'aprobadas' | 'regularizadas' | 'libres';

function condicionMeta(condicion: string) {
  if (CONDICIONES_APROBADAS.has(condicion)) {
    return {
      icon: CheckCircle2,
      textClass: 'text-success',
      label: condicion,
    };
  }

  if (condicion === 'Regularizado') {
    return {
      icon: Clock3,
      textClass: 'text-warning',
      label: 'Regular',
    };
  }

  if (condicion === 'Adeuda' || condicion === 'Libre') {
    return {
      icon: XCircle,
      textClass: 'text-destructive',
      label: condicion,
    };
  }

  return {
    icon: Award,
    textClass: 'text-muted-foreground',
    label: condicion,
  };
}

function parseNumericNota(raw?: string | number): { hasNota: boolean; label: string } {
  if (raw === undefined || raw === null || raw === '' || raw === '-') {
    return { hasNota: false, label: '—' };
  }
  const num = Number(raw);
  if (Number.isFinite(num)) {
    return {
      hasNota: true,
      label: Number.isInteger(num) ? String(num) : num.toFixed(1).replace('.', ','),
    };
  }
  return { hasNota: true, label: String(raw) };
}

export function HistorialTable({
  finalizadas,
  emptyMessage = 'Todavía no finalizaste ninguna materia.',
  analiticoHref,
}: {
  finalizadas: HistorialMateria[];
  emptyMessage?: string;
  analiticoHref?: string;
}) {
  const [search, setSearch] = useState('');
  const [filtro, setFiltro] = useState<FiltroCondicion>('todas');
  const [page, setPage] = useState(0);
  const [pageSize, setPageSize] = useState(10);
  const deferredSearch = useDeferredValue(search.trim().toLowerCase());

  const counts = useMemo(() => {
    let aprobadas = 0;
    let regularizadas = 0;
    let libres = 0;
    for (const m of finalizadas) {
      const c = m.condicion ?? m.estado;
      if (CONDICIONES_APROBADAS.has(c)) aprobadas += 1;
      else if (c === 'Regularizado') regularizadas += 1;
      else if (c === 'Libre' || c === 'Adeuda') libres += 1;
    }
    return { todas: finalizadas.length, aprobadas, regularizadas, libres };
  }, [finalizadas]);

  const filtradas = useMemo(() => {
    return finalizadas.filter((materia) => {
      const condicion = materia.condicion ?? materia.estado;

      if (filtro === 'aprobadas' && !CONDICIONES_APROBADAS.has(condicion)) return false;
      if (filtro === 'regularizadas' && condicion !== 'Regularizado') return false;
      if (filtro === 'libres' && condicion !== 'Libre' && condicion !== 'Adeuda') return false;

      if (!deferredSearch) return true;
      const hay =
        `${materia.materia} ${materia.modulo ?? ''} ${condicion} ${materia.anio_cursada ?? ''}`.toLowerCase();
      return hay.includes(deferredSearch);
    });
  }, [deferredSearch, filtro, finalizadas]);

  const totalPages = Math.max(1, Math.ceil(filtradas.length / pageSize));
  const safePage = Math.min(page, totalPages - 1);
  const visibles = useMemo(
    () => filtradas.slice(safePage * pageSize, (safePage + 1) * pageSize),
    [filtradas, pageSize, safePage],
  );

  const grouped = useMemo(() => {
    const map = new Map<string, HistorialMateria[]>();
    for (const m of visibles) {
      const key = m.modulo || (m.anio_cursada ? `${m.anio_cursada}° Año` : 'Plan vigente');
      const list = map.get(key) ?? [];
      list.push(m);
      map.set(key, list);
    }
    return Array.from(map.entries());
  }, [visibles]);

  if (finalizadas.length === 0) {
    return (
      <div className="rounded-[20px] border border-dashed border-border bg-card px-5 py-12 text-center">
        <h3 className="font-display text-lg text-foreground">Sin materias finalizadas</h3>
        <p className="mt-1 text-sm text-muted-foreground">{emptyMessage}</p>
      </div>
    );
  }

  const filterPills: Array<{ key: FiltroCondicion; label: string }> = [
    { key: 'todas', label: `Todas (${counts.todas})` },
    { key: 'aprobadas', label: `Aprobadas (${counts.aprobadas})` },
    { key: 'regularizadas', label: `Regulares (${counts.regularizadas})` },
    { key: 'libres', label: `Libres (${counts.libres})` },
  ];

  return (
    <div className="space-y-5">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div className="flex min-w-[260px] flex-1 flex-wrap items-center gap-2">
          <div className="relative min-w-[200px] max-w-md flex-1">
            <Search
              className="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
              aria-hidden="true"
            />
            <input
              type="search"
              value={search}
              onChange={(e) => {
                setSearch(e.target.value);
                setPage(0);
              }}
              placeholder="Buscar materia o año"
              aria-label="Buscar en historial"
              className="h-10 w-full rounded-full border border-border-strong bg-card pl-10 pr-4 text-sm text-foreground outline-none transition-colors motion-reduce:transition-none placeholder:text-muted-foreground focus-visible:border-secondary focus-visible:ring-[3px] focus-visible:ring-secondary/20"
            />
          </div>

          <div className="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filtrar por estado">
            {filterPills.map((pill) => {
              const active = filtro === pill.key;
              return (
                <button
                  key={pill.key}
                  type="button"
                  onClick={() => {
                    setFiltro(pill.key);
                    setPage(0);
                  }}
                  className={cn(
                    'inline-flex h-9 items-center gap-1.5 rounded-full px-4 text-xs font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                    active
                      ? 'bg-primary text-primary-foreground'
                      : 'border border-border bg-card text-muted-foreground hover:bg-muted hover:text-foreground',
                  )}
                >
                  {pill.key === 'todas' && (
                    <SlidersHorizontal aria-hidden="true" className="size-3.5" />
                  )}
                  <span>{pill.label}</span>
                </button>
              );
            })}
          </div>
        </div>

        {analiticoHref && (
          <a
            href={analiticoHref}
            className="inline-flex h-9 items-center gap-1.5 rounded-full bg-secondary-container/20 px-4 text-xs font-semibold text-secondary transition-colors motion-reduce:transition-none hover:bg-secondary-container/30 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
          >
            <Download className="size-3.5" aria-hidden="true" />
            <span>Descargar listado</span>
          </a>
        )}
      </div>

      {filtradas.length === 0 ? (
        <div className="rounded-[20px] border border-dashed border-border bg-card px-5 py-10 text-center">
          <p className="text-sm font-medium text-foreground">
            No encontramos materias con esos filtros
          </p>
          <p className="mt-1 text-xs text-muted-foreground">
            Probá cambiando el filtro o el término de búsqueda.
          </p>
        </div>
      ) : (
        <div className="space-y-5">
          {grouped.map(([groupTitle, items]) => (
            <div key={groupTitle} className="space-y-2">
              <h3 className="px-2 text-sm font-semibold text-foreground">{groupTitle}</h3>
              <div className="divide-y divide-border rounded-[20px] border border-border bg-card px-4 py-1 shadow-2xs sm:px-5">
                {items.map((materia) => {
                  const condicion = materia.condicion ?? materia.estado;
                  const meta = condicionMeta(condicion);
                  const StatusIcon = meta.icon;
                  const requiereFinal = condicion === 'Regularizado' || condicion === 'Libre';
                  const isAprobada = CONDICIONES_APROBADAS.has(condicion);
                  const isRegular = condicion === 'Regularizado';
                  const isLibre = condicion === 'Libre' || condicion === 'Adeuda';
                  const notaInfo = parseNumericNota(materia.nota_final);

                  return (
                    <div
                      key={materia.id}
                      className="flex flex-wrap items-center gap-3.5 py-3.5 transition-colors motion-reduce:transition-none"
                    >
                      <span
                        aria-label={notaInfo.hasNota ? `Nota ${notaInfo.label}` : 'Sin calificación'}
                        className={cn(
                          'flex size-10 shrink-0 items-center justify-center rounded-xl font-mono text-sm font-semibold tabular-nums',
                          notaInfo.hasNota && isAprobada && 'bg-primary text-primary-foreground',
                          notaInfo.hasNota && isRegular && 'bg-secondary text-secondary-foreground',
                          notaInfo.hasNota && isLibre && 'bg-error-container text-on-error-container',
                          (!notaInfo.hasNota || (!isAprobada && !isRegular && !isLibre)) &&
                            'bg-muted text-muted-foreground',
                        )}
                      >
                        {notaInfo.label}
                      </span>

                      <div className="min-w-0 flex-1">
                        <p className="truncate text-sm font-semibold text-foreground">
                          {materia.materia}
                        </p>
                        <p className="truncate text-xs text-muted-foreground">
                          {[
                            materia.anio_cursada ? `${materia.anio_cursada}° Año` : null,
                            materia.modulo || 'Plan vigente',
                          ]
                            .filter(Boolean)
                            .join(' · ')}
                        </p>
                      </div>

                      <div className="flex shrink-0 items-center gap-3">
                        <span
                          className={cn(
                            'inline-flex items-center gap-1.5 text-xs font-semibold',
                            meta.textClass,
                          )}
                        >
                          <StatusIcon aria-hidden="true" className="size-3.5 shrink-0" />
                          <span>{meta.label}</span>
                        </span>

                        {requiereFinal ? (
                          <Link
                            href="/sga/mesas"
                            className="text-xs font-semibold text-secondary hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                          >
                            Ver mesas
                          </Link>
                        ) : null}
                      </div>
                    </div>
                  );
                })}
              </div>
            </div>
          ))}

          {filtradas.length > 10 && (
            <div className="overflow-hidden rounded-[20px] border border-border bg-card shadow-2xs">
              <TablePagination
                totalItems={filtradas.length}
                page={safePage}
                pageSize={pageSize}
                onPageChange={setPage}
                onPageSizeChange={(next) => {
                  setPageSize(next);
                  setPage(0);
                }}
                itemLabel="materias"
              />
            </div>
          )}
        </div>
      )}
    </div>
  );
}
