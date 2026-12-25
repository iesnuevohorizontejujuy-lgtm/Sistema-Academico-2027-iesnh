import Link from 'next/link';
import { BookOpen, BookOpenCheck } from 'lucide-react';
import { cn } from '@/lib/utils';

interface MateriasViewNavProps {
  activeView: 'disponibles' | 'inscriptas';
  disponiblesCount: number;
  inscriptasCount: number;
  carreraId?: string | number | null;
}

export function MateriasViewNav({
  activeView,
  disponiblesCount,
  inscriptasCount,
  carreraId = null,
}: MateriasViewNavProps) {
  const query = carreraId ? `?carrera_id=${encodeURIComponent(String(carreraId))}` : '';

  const items = [
    {
      key: 'disponibles' as const,
      label: 'Materias disponibles',
      href: `/sga/materias${query}`,
      count: disponiblesCount,
      icon: BookOpen,
    },
    {
      key: 'inscriptas' as const,
      label: 'Materias inscriptas',
      href: `/sga/materias/inscriptas${query}`,
      count: inscriptasCount,
      icon: BookOpenCheck,
    },
  ];

  return (
    <nav
      aria-label="Vistas de materias"
      className="inline-flex w-full flex-wrap items-center gap-1 rounded-full border border-border bg-muted p-1 sm:w-auto"
    >
      {items.map((item) => {
        const active = activeView === item.key;
        const Icon = item.icon;
        return (
          <Link
            key={item.key}
            href={item.href}
            aria-current={active ? 'page' : undefined}
            className={cn(
              'inline-flex h-9 flex-1 items-center justify-center gap-2 rounded-full px-4 text-xs font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring sm:flex-initial',
              active
                ? 'bg-card text-primary shadow-2xs dark:bg-surface-variant dark:text-foreground'
                : 'text-muted-foreground hover:text-foreground',
            )}
          >
            <Icon className="size-3.5 shrink-0" aria-hidden="true" />
            <span className="whitespace-nowrap">{item.label}</span>
            <span
              className={cn(
                'inline-flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 text-[11px] font-semibold leading-none tabular-nums',
                active
                  ? 'bg-secondary-container/25 text-secondary dark:bg-primary-container dark:text-on-primary-container'
                  : 'bg-card/80 text-muted-foreground',
              )}
            >
              {item.count}
            </span>
          </Link>
        );
      })}
    </nav>
  );
}
