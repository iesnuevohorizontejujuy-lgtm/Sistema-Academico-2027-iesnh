'use client';

import { ChevronLeft, ChevronRight } from 'lucide-react';
import { cn } from '@/lib/utils';

interface TablePaginationProps {
  totalItems: number;
  page: number; // 0-based
  pageSize: number;
  pageSizeOptions?: number[];
  onPageChange: (nextPage: number) => void;
  onPageSizeChange?: (nextPageSize: number) => void;
  itemLabel?: string;
  className?: string;
}

export function TablePagination({
  totalItems,
  page,
  pageSize,
  pageSizeOptions = [10, 20, 50],
  onPageChange,
  onPageSizeChange,
  itemLabel = 'registros',
  className,
}: TablePaginationProps) {
  const totalPages = Math.max(1, Math.ceil(totalItems / pageSize));
  const safePage = Math.min(Math.max(0, page), totalPages - 1);
  const start = totalItems === 0 ? 0 : safePage * pageSize + 1;
  const end = Math.min((safePage + 1) * pageSize, totalItems);

  return (
    <div
      className={cn(
        'flex flex-wrap items-center justify-end gap-x-5 gap-y-2 border-t border-border bg-card px-5 py-3 text-xs text-muted-foreground',
        className,
      )}
    >
      {onPageSizeChange ? (
        <label className="flex items-center gap-2">
          <select
            aria-label="Filas por página"
            value={pageSize}
            onChange={(e) => onPageSizeChange(Number(e.target.value))}
            className="h-8 rounded-xl border border-border bg-card px-2.5 text-xs font-medium text-foreground tabular-nums outline-none transition-colors focus-visible:border-primary focus-visible:ring-2 focus-visible:ring-primary/20"
          >
            {pageSizeOptions.map((opt) => (
              <option key={opt} value={opt}>
                {opt}
              </option>
            ))}
          </select>
          <span>Filas por página</span>
        </label>
      ) : null}

      <span className="tabular-nums">
        {start}–{end} de {totalItems} {itemLabel}
      </span>

      <div className="flex items-center gap-2">
        <select
          aria-label="Seleccionar página"
          value={safePage}
          onChange={(e) => onPageChange(Number(e.target.value))}
          disabled={totalPages <= 1}
          className="h-8 rounded-xl border border-border bg-card px-2 text-xs font-medium text-foreground tabular-nums outline-none transition-colors focus-visible:border-primary focus-visible:ring-2 focus-visible:ring-primary/20 disabled:opacity-60"
        >
          {Array.from({ length: totalPages }, (_, i) => (
            <option key={i} value={i}>
              {i + 1}
            </option>
          ))}
        </select>
        <span className="tabular-nums">
          de {totalPages} {totalPages === 1 ? 'página' : 'páginas'}
        </span>
      </div>

      <div className="flex items-center gap-1">
        <button
          type="button"
          onClick={() => onPageChange(safePage - 1)}
          disabled={safePage <= 0}
          aria-label="Página anterior"
          className="flex size-8 items-center justify-center rounded-xl text-muted-foreground transition-colors hover:bg-muted hover:text-foreground disabled:pointer-events-none disabled:opacity-40"
        >
          <ChevronLeft className="size-4" aria-hidden="true" />
        </button>
        <button
          type="button"
          onClick={() => onPageChange(safePage + 1)}
          disabled={safePage >= totalPages - 1}
          aria-label="Página siguiente"
          className="flex size-8 items-center justify-center rounded-xl text-muted-foreground transition-colors hover:bg-muted hover:text-foreground disabled:pointer-events-none disabled:opacity-40"
        >
          <ChevronRight className="size-4" aria-hidden="true" />
        </button>
      </div>
    </div>
  );
}
