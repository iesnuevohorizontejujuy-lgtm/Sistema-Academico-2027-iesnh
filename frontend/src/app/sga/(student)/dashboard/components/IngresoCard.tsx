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
        <CheckCircle2 aria-hidden="true" className="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
      ) : (
        <Circle aria-hidden="true" className="size-4 shrink-0 text-muted-foreground/50" />
      )}
      <span className="text-[15px] font-medium text-foreground">{label}</span>
      <span className="ml-auto text-[13px] text-muted-foreground">{complete ? 'Entregado' : 'Pendiente'}</span>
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
    <Card className="rounded-2xl py-0 shadow-none">
      <CardHeader className="border-b px-5 py-4">
        <div className="flex items-center gap-3">
          <span className="flex size-9 items-center justify-center rounded-xl bg-primary/10 text-primary">
            <FileCheck2 aria-hidden="true" className="size-4" />
          </span>
          <div>
            <CardTitle className="text-base">Documentación de ingreso</CardTitle>
            <p className="mt-0.5 text-[13px] text-muted-foreground">{completed} de {items.length} documentos entregados</p>
          </div>
        </div>
      </CardHeader>

      <CardContent className="px-5 py-4">
        <div className="mb-3 flex items-center gap-3" aria-label={`${percentage}% completado`}>
          <div className="h-1.5 flex-1 overflow-hidden rounded-full bg-muted">
            <div className="h-full rounded-full bg-primary transition-all" style={{ width: `${percentage}%` }} />
          </div>
          <span className="text-[13px] font-semibold tabular-nums">{percentage}%</span>
        </div>

        <ul className="divide-y">
          {items.map(({ label, key }) => <CheckItem key={key} label={label} complete={docsIngreso[key]} />)}
        </ul>

        <p className="mt-3 rounded-xl bg-surface-subtle px-3.5 py-2.5 text-[13px] leading-5 text-muted-foreground">
          Para corregir documentación institucional, comunicate con Administración.
        </p>
      </CardContent>
    </Card>
  );
}
