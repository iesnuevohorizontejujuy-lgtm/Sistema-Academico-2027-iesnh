import { CheckCircle2, Circle, FileCheck2 } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { DocumentacionIngreso } from '../types';

interface CheckItemProps {
  label: string;
  complete?: boolean;
}

function CheckItem({ label, complete }: CheckItemProps) {
  return (
    <li className="flex items-center gap-3 py-2.5">
      {complete ? (
        <CheckCircle2 aria-hidden="true" className="size-4 shrink-0 text-success" />
      ) : (
        <Circle aria-hidden="true" className="size-4 shrink-0 text-muted-foreground/50" />
      )}
      <span className="text-sm font-medium text-foreground">{label}</span>
      <span
        className={`ml-auto text-xs font-semibold ${complete ? 'text-success' : 'text-muted-foreground'}`}
      >
        {complete ? 'Entregado' : 'Pendiente'}
      </span>
    </li>
  );
}

export function IngresoCard({ docsIngreso = {} }: { docsIngreso?: DocumentacionIngreso }) {
  const items: Array<{ label: string; key: keyof DocumentacionIngreso }> = [
    { label: 'DNI (frente y dorso)', key: 'dni' },
    { label: 'Foto 4x4', key: 'foto' },
    { label: 'Partida de nacimiento', key: 'partida' },
    { label: 'Título secundario', key: 'titulo' },
  ];
  const completed = items.filter(({ key }) => docsIngreso[key]).length;
  const percentage = Math.round((completed / items.length) * 100);

  return (
    <Card className="py-0 shadow-2xs">
      <CardHeader className="border-b border-border px-5 py-4">
        <div className="flex items-center gap-3">
          <span className="flex size-10 items-center justify-center rounded-xl bg-surface-variant text-primary">
            <FileCheck2 aria-hidden="true" className="size-[18px]" />
          </span>
          <div>
            <CardTitle className="font-display text-lg font-normal text-foreground">
              Documentación de ingreso
            </CardTitle>
            <p className="mt-0.5 text-xs text-muted-foreground">
              {completed} de {items.length} documentos entregados
            </p>
          </div>
        </div>
      </CardHeader>

      <CardContent className="px-5 py-4">
        <div className="mb-3 flex items-center gap-3" aria-label={`${percentage}% completado`}>
          <div className="h-2 flex-1 overflow-hidden rounded-full bg-muted">
            <div
              className="h-full rounded-full bg-secondary transition-[width] duration-200 motion-reduce:transition-none"
              style={{ width: `${percentage}%` }}
            />
          </div>
          <span className="font-mono text-xs font-semibold tabular-nums text-primary">
            {percentage}%
          </span>
        </div>

        <ul className="divide-y divide-border">
          {items.map(({ label, key }) => (
            <CheckItem key={key} label={label} complete={docsIngreso[key]} />
          ))}
        </ul>

        <p className="mt-3 rounded-xl bg-muted px-3.5 py-2.5 text-xs leading-5 text-muted-foreground">
          Para corregir documentación institucional, comunicate con Administración.
        </p>
      </CardContent>
    </Card>
  );
}
