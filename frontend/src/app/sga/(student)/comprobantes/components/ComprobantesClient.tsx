'use client';

import { useState } from 'react';
import {
  CheckCircle2,
  Clock3,
  Download,
  ExternalLink,
  ReceiptText,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';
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

function formatDate(value?: string | null): string {
  if (!value) return '—';
  const clean = value.slice(0, 10);
  const parts = clean.split('-');
  if (parts.length !== 3) return clean;
  return `${parts[2]}/${parts[1]}/${parts[0]}`;
}

export function ComprobantesClient({ items }: { items: ComprobanteItem[] }) {
  const acreditados = items.filter((i) => i.acreditado);
  const pendientes = items.filter((i) => !i.acreditado);
  const [activeTab, setActiveTab] = useState<'persistidos' | 'pendientes'>(
    acreditados.length > 0 || pendientes.length === 0 ? 'persistidos' : 'pendientes',
  );

  const visible = activeTab === 'persistidos' ? acreditados : pendientes;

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
          onClick={() => setActiveTab('persistidos')}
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
              'inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full px-1.5 font-mono text-[11px] font-semibold leading-none tabular-nums',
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
          onClick={() => setActiveTab('pendientes')}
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
              'inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full px-1.5 font-mono text-[11px] font-semibold leading-none tabular-nums',
              activeTab === 'pendientes'
                ? 'bg-primary text-primary-foreground'
                : 'bg-muted text-muted-foreground',
            )}
          >
            {pendientes.length}
          </span>
        </button>
      </div>

      {visible.length === 0 ? (
        <div className="flex flex-col items-center rounded-[20px] border border-dashed border-border bg-card px-6 py-12 text-center">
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
      ) : (
        <div className="divide-y divide-border overflow-hidden rounded-[20px] border border-border bg-card shadow-2xs">
          {visible.map((item) => (
            <article
              key={item.id}
              className="flex flex-col gap-4 px-5 py-4 transition-colors motion-reduce:transition-none hover:bg-muted/40 sm:flex-row sm:items-center sm:justify-between sm:px-6"
            >
              <div className="min-w-0 flex-1 space-y-1">
                <div className="flex flex-wrap items-center gap-2">
                  <span className="text-xs font-semibold text-secondary">
                    {item.categoria === 'materias'
                      ? 'Inscripción a materias'
                      : item.categoria === 'mesas'
                        ? 'Permiso de examen'
                        : 'Trámite académico'}
                  </span>
                  <Badge variant={item.acreditado ? 'success' : 'warning'} className="text-[11px]">
                    {item.acreditado ? (
                      <CheckCircle2 className="size-3" aria-hidden="true" />
                    ) : (
                      <Clock3 className="size-3" aria-hidden="true" />
                    )}
                    {item.estadoLabel}
                  </Badge>
                </div>

                <h2 className="truncate text-sm font-semibold text-foreground sm:text-base">
                  {item.titulo}
                </h2>
                <p className="truncate text-xs text-muted-foreground">
                  {item.subtitulo}
                  {item.fecha ? ` · ${formatDate(item.fecha)}` : ''}
                </p>
              </div>

              <div className="flex shrink-0 flex-wrap items-center gap-3">
                <span className="font-mono text-sm font-semibold tabular-nums text-primary">
                  {item.exento || item.monto <= 0
                    ? 'Bonificado'
                    : `$${item.monto.toLocaleString('es-AR')}`}
                </span>

                {item.acreditado && item.pdfHref ? (
                  <a
                    href={item.pdfHref}
                    className="inline-flex h-9 items-center gap-1.5 rounded-full border border-border-strong bg-card px-4 text-xs font-semibold text-primary transition-colors motion-reduce:transition-none hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                  >
                    <Download className="size-3.5 text-secondary" aria-hidden="true" />
                    Descargar PDF
                  </a>
                ) : !item.acreditado && item.checkoutUrl ? (
                  <a
                    href={item.checkoutUrl}
                    className="inline-flex h-9 items-center gap-1.5 rounded-full bg-primary px-4 text-xs font-semibold text-primary-foreground transition-colors motion-reduce:transition-none hover:bg-primary-container focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                  >
                    <ExternalLink className="size-3.5" aria-hidden="true" />
                    Pagar en Mercado Pago
                  </a>
                ) : null}
              </div>
            </article>
          ))}
        </div>
      )}
    </div>
  );
}
