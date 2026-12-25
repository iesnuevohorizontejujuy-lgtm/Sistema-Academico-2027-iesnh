'use client';

import { useDeferredValue, useMemo, useState } from 'react';
import {
  CheckCircle2,
  Clock3,
  Download,
  ExternalLink,
  ReceiptText,
  Search,
} from 'lucide-react';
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
import { TablePagination } from '@/components/ui/table-pagination';
import { cn } from '@/lib/utils';

export interface ComprobanteItem {
  id: string;
  categoria: 'materias' | 'mesas' | 'tramites';
  titulo: string;
  subtitulo: string;
  monto: number;
  exento: boolean;
  fecha?: string | null;
  acreditado: boolean;
  estadoLabel: string;
  pdfHref?: string | null;
  checkoutUrl?: string | null;
}

type FiltroCategoria = 'todas' | 'materias' | 'mesas' | 'tramites';

function formatDate(value?: string | null): string {
  if (!value) return '—';
  const clean = value.slice(0, 10);
  const parts = clean.split('-');
  if (parts.length !== 3) return clean;
  return `${parts[2]}/${parts[1]}/${parts[0]}`;
}

function categoriaLabel(categoria: ComprobanteItem['categoria']): string {
  if (categoria === 'materias') return 'Inscripción a materias';
  if (categoria === 'mesas') return 'Permiso de examen';
  return 'Trámite académico';
}

function ComprobanteAction({ item, fullWidth = false }: { item: ComprobanteItem; fullWidth?: boolean }) {
  if (item.acreditado && item.pdfHref) {
    return (
      <Button asChild size="sm" variant="outline" className={fullWidth ? 'w-full' : 'ml-auto'}>
        <a href={item.pdfHref}>
          <Download aria-hidden="true" />
          Descargar PDF
        </a>
      </Button>
    );
  }

  if (!item.acreditado && item.checkoutUrl) {
    return (
      <Button asChild size="sm" variant="default" className={fullWidth ? 'w-full' : 'ml-auto'}>
        <a href={item.checkoutUrl}>
          <ExternalLink aria-hidden="true" />
          Pagar en Mercado Pago
        </a>
      </Button>
    );
  }

  return <span className="text-xs text-muted-foreground">—</span>;
}

export function ComprobantesClient({ items }: { items: ComprobanteItem[] }) {
  const acreditados = useMemo(() => items.filter((i) => i.acreditado), [items]);
  const pendientes = useMemo(() => items.filter((i) => !i.acreditado), [items]);

  const [activeTab, setActiveTab] = useState<'persistidos' | 'pendientes'>(
    acreditados.length > 0 || pendientes.length === 0 ? 'persistidos' : 'pendientes',
  );
  const [categoria, setCategoria] = useState<FiltroCategoria>('todas');
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(0);
  const [pageSize, setPageSize] = useState(10);
  const deferredSearch = useDeferredValue(search.trim().toLowerCase());

  const baseItems = activeTab === 'persistidos' ? acreditados : pendientes;

  const filtrados = useMemo(() => {
    return baseItems.filter((item) => {
      if (categoria !== 'todas' && item.categoria !== categoria) return false;
      if (!deferredSearch) return true;
      return `${item.titulo} ${item.subtitulo} ${categoriaLabel(item.categoria)} ${item.estadoLabel}`
        .toLowerCase()
        .includes(deferredSearch);
    });
  }, [baseItems, categoria, deferredSearch]);

  const totalPages = Math.max(1, Math.ceil(filtrados.length / pageSize));
  const safePage = Math.min(page, totalPages - 1);
  const visibles = useMemo(
    () => filtrados.slice(safePage * pageSize, (safePage + 1) * pageSize),
    [filtrados, pageSize, safePage],
  );

  const filterPills: Array<{ key: FiltroCategoria; label: string }> = [
    { key: 'todas', label: 'Todos' },
    { key: 'materias', label: 'Materias' },
    { key: 'mesas', label: 'Mesas' },
    { key: 'tramites', label: 'Trámites' },
  ];

  return (
    <div className="space-y-5">
      <div
        role="tablist"
        aria-label="Comprobantes y pagos"
        className="flex items-center gap-5 overflow-x-auto border-b border-border sm:gap-6"
      >
        <button
          type="button"
          role="tab"
          aria-selected={activeTab === 'persistidos'}
          onClick={() => {
            setActiveTab('persistidos');
            setPage(0);
          }}
          className={cn(
            'inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2 pb-2.5 text-sm font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
            activeTab === 'persistidos'
              ? 'border-primary text-primary'
              : 'border-transparent text-muted-foreground hover:text-foreground',
          )}
        >
          <span>Comprobantes persistidos</span>
          <span
            className={cn(
              'inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full px-1.5 text-[11px] font-semibold leading-none tabular-nums',
              activeTab === 'persistidos'
                ? 'bg-primary text-primary-foreground'
                : 'bg-muted text-muted-foreground',
            )}
          >
            {acreditados.length}
          </span>
        </button>

        <button
          type="button"
          role="tab"
          aria-selected={activeTab === 'pendientes'}
          onClick={() => {
            setActiveTab('pendientes');
            setPage(0);
          }}
          className={cn(
            'inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2 pb-2.5 text-sm font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
            activeTab === 'pendientes'
              ? 'border-primary text-primary'
              : 'border-transparent text-muted-foreground hover:text-foreground',
          )}
        >
          <span>Pendientes de pago</span>
          <span
            className={cn(
              'inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full px-1.5 text-[11px] font-semibold leading-none tabular-nums',
              activeTab === 'pendientes'
                ? 'bg-primary text-primary-foreground'
                : 'bg-muted text-muted-foreground',
            )}
          >
            {pendientes.length}
          </span>
        </button>
      </div>

      {baseItems.length > 0 && (
        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <div className="relative w-full sm:max-w-sm">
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
              placeholder="Buscar por materia, período o tipo"
              aria-label="Buscar comprobantes"
              className="h-9 w-full rounded-full border border-border-strong bg-card pl-10 pr-4 text-sm text-foreground outline-none transition-colors motion-reduce:transition-none placeholder:text-muted-foreground focus-visible:border-secondary focus-visible:ring-[3px] focus-visible:ring-secondary/20"
            />
          </div>

          <div
            role="group"
            aria-label="Filtrar por categoría"
            className="flex flex-wrap items-center gap-1.5"
          >
            {filterPills.map((pill) => {
              const active = categoria === pill.key;
              return (
                <button
                  key={pill.key}
                  type="button"
                  onClick={() => {
                    setCategoria(pill.key);
                    setPage(0);
                  }}
                  className={cn(
                    'inline-flex h-8 items-center rounded-full px-3.5 text-xs font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                    active
                      ? 'bg-primary text-primary-foreground'
                      : 'border border-border bg-card text-muted-foreground hover:bg-muted hover:text-foreground',
                  )}
                >
                  {pill.label}
                </button>
              );
            })}
          </div>
        </div>
      )}

      {baseItems.length === 0 ? (
        <div
          key={activeTab}
          className="sga-panel-enter flex flex-col items-center rounded-[20px] border border-dashed border-border bg-card px-6 py-12 text-center"
        >
          <span className="flex size-12 items-center justify-center rounded-full bg-secondary-container/20 text-secondary">
            <ReceiptText className="size-5" aria-hidden="true" />
          </span>
          <p className="mt-3 text-sm font-medium text-foreground">
            {activeTab === 'persistidos'
              ? 'Todavía no tenés comprobantes guardados en tu cuenta.'
              : 'No tenés pagos pendientes.'}
          </p>
          <p className="mt-1 max-w-md text-xs text-muted-foreground">
            {activeTab === 'persistidos'
              ? 'Cada inscripción a materias, permiso de examen o trámite acreditado se persiste automáticamente acá para que puedas descargarlo en PDF.'
              : 'Todas tus órdenes se encuentran al día.'}
          </p>
        </div>
      ) : filtrados.length === 0 ? (
        <div
          key={`${activeTab}-empty`}
          className="sga-panel-enter rounded-[20px] border border-dashed border-border bg-card px-6 py-10 text-center"
        >
          <p className="text-sm font-medium text-foreground">
            No encontramos comprobantes con esos filtros
          </p>
          <p className="mt-1 text-xs text-muted-foreground">
            Probá limpiando el buscador o cambiando la categoría.
          </p>
        </div>
      ) : (
        <div key={activeTab} className="sga-panel-enter space-y-3">
          {/* Móvil: tarjetas limpias */}
          <div className="space-y-3 md:hidden">
            {visibles.map((item) => (
              <article
                key={item.id}
                className="rounded-[20px] border border-border bg-card p-5 shadow-2xs"
              >
                <div className="flex items-start justify-between gap-3">
                  <div className="min-w-0 space-y-0.5">
                    <span className="block truncate text-xs font-semibold text-secondary">
                      {categoriaLabel(item.categoria)}
                    </span>
                    <h2 className="text-sm font-semibold text-foreground">{item.titulo}</h2>
                    <p className="text-xs text-muted-foreground">{item.subtitulo}</p>
                  </div>
                  <Badge variant={item.acreditado ? 'success' : 'warning'} className="shrink-0">
                    {item.acreditado ? (
                      <CheckCircle2 className="size-3" aria-hidden="true" />
                    ) : (
                      <Clock3 className="size-3" aria-hidden="true" />
                    )}
                    {item.estadoLabel}
                  </Badge>
                </div>

                <dl className="mt-3 grid grid-cols-2 gap-3 border-t border-border/60 pt-3 text-xs">
                  <div>
                    <dt className="text-muted-foreground">Fecha</dt>
                    <dd className="mt-0.5 font-medium tabular-nums text-foreground">
                      {formatDate(item.fecha)}
                    </dd>
                  </div>
                  <div className="text-right">
                    <dt className="text-muted-foreground">Importe</dt>
                    <dd className="mt-0.5 font-semibold tabular-nums text-primary">
                      {item.exento || item.monto <= 0
                        ? 'Bonificado'
                        : `$${item.monto.toLocaleString('es-AR')}`}
                    </dd>
                  </div>
                </dl>

                <div className="mt-4">
                  <ComprobanteAction item={item} fullWidth />
                </div>
              </article>
            ))}

            {filtrados.length > pageSize && (
              <div className="overflow-hidden rounded-[20px] border border-border bg-card shadow-2xs">
                <TablePagination
                  totalItems={filtrados.length}
                  page={safePage}
                  pageSize={pageSize}
                  onPageChange={setPage}
                  onPageSizeChange={(next) => {
                    setPageSize(next);
                    setPage(0);
                  }}
                  itemLabel="comprobantes"
                />
              </div>
            )}
          </div>

          {/* Desktop: Tabla limpia estilo Mercado Pago con columna principal separada y paginación */}
          <div className="hidden overflow-hidden rounded-[20px] border border-border bg-card shadow-2xs md:block">
            <Table>
              <TableHeader>
                <TableRow className="hover:bg-transparent">
                  <TableHead className="h-14 border-r border-border/60 font-bold text-foreground">
                    Concepto
                  </TableHead>
                  <TableHead className="h-14">Tipo</TableHead>
                  <TableHead className="h-14">Fecha</TableHead>
                  <TableHead className="h-14">Estado</TableHead>
                  <TableHead className="h-14 text-right">Importe</TableHead>
                  <TableHead className="h-14 text-right">Acciones</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {visibles.map((item) => (
                  <TableRow key={item.id} className="min-h-14">
                    <TableCell className="max-w-[300px] border-r border-border/60 whitespace-normal">
                      <span className="block truncate font-semibold text-foreground">
                        {item.titulo}
                      </span>
                      <span className="block truncate text-xs text-muted-foreground">
                        {item.subtitulo}
                      </span>
                    </TableCell>
                    <TableCell className="text-xs font-medium text-secondary">
                      {categoriaLabel(item.categoria)}
                    </TableCell>
                    <TableCell className="text-xs tabular-nums text-muted-foreground">
                      {formatDate(item.fecha)}
                    </TableCell>
                    <TableCell>
                      <Badge variant={item.acreditado ? 'success' : 'warning'}>
                        {item.acreditado ? (
                          <CheckCircle2 className="size-3" aria-hidden="true" />
                        ) : (
                          <Clock3 className="size-3" aria-hidden="true" />
                        )}
                        {item.estadoLabel}
                      </Badge>
                    </TableCell>
                    <TableCell className="text-right font-semibold tabular-nums text-primary">
                      {item.exento || item.monto <= 0
                        ? 'Bonificado'
                        : `$${item.monto.toLocaleString('es-AR')}`}
                    </TableCell>
                    <TableCell className="text-right">
                      <ComprobanteAction item={item} />
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>

            <TablePagination
              totalItems={filtrados.length}
              page={safePage}
              pageSize={pageSize}
              onPageChange={setPage}
              onPageSizeChange={(next) => {
                setPageSize(next);
                setPage(0);
              }}
              itemLabel="comprobantes"
            />
          </div>
        </div>
      )}
    </div>
  );
}
