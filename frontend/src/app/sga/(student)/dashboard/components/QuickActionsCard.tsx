import Link from 'next/link';
import {
  BookOpen,
  CalendarDays,
  ChartNoAxesColumnIncreasing,
  FileText,
  GraduationCap,
  type LucideIcon,
} from 'lucide-react';
import { cn } from '@/lib/utils';

type QuickActionItem = {
  title: string;
  description: string;
  cta: string;
  href: string;
  icon: LucideIcon;
  badge?: string;
  emphasis?: 'primary' | 'soft';
  hideForGraduate?: boolean;
};

const actions: QuickActionItem[] = [
  {
    title: 'Inscribite a tus materias',
    description: 'Elegí comisiones disponibles para el ciclo lectivo activo y confirmá tu cursado.',
    cta: 'Ir a inscripción',
    href: '/sga/materias',
    icon: BookOpen,
    badge: 'Ciclo activo',
    emphasis: 'primary',
    hideForGraduate: true,
  },
  {
    title: 'Consultá tu cursado actual',
    description: 'Seguí tus horarios semanales, aulas asignadas y próximos exámenes finales.',
    cta: 'Ver mis cursos',
    href: '/sga/cursos',
    icon: CalendarDays,
    emphasis: 'soft',
    hideForGraduate: true,
  },
  {
    title: 'Anotate a mesas de examen',
    description: 'Revisá los llamados habilitados, seleccioná tus mesas y descargá tu permiso.',
    cta: 'Ver mesas',
    href: '/sga/mesas',
    icon: FileText,
    badge: 'Finales',
    emphasis: 'primary',
    hideForGraduate: true,
  },
  {
    title: 'Revisá tu trayectoria académica',
    description: 'Consultá tu promedio, materias aprobadas, regularidades y descargá tu analítico.',
    cta: 'Ver trayectoria',
    href: '/sga/situacion-academica',
    icon: ChartNoAxesColumnIncreasing,
    emphasis: 'soft',
  },
  {
    title: 'Gestioná tus trámites académicos',
    description: 'Solicitá BEGU/BEGUP, certificados regulares, analíticos o título en trámite.',
    cta: 'Ir a trámites',
    href: '/sga/tramites',
    icon: GraduationCap,
    emphasis: 'soft',
  },
];

export function QuickActionsCard({ isGraduate = false }: { isGraduate?: boolean }) {
  const visibleActions = actions.filter((item) => !isGraduate || !item.hideForGraduate);

  return (
    <section aria-labelledby="accesos-rapidos" className="space-y-3">
      <div className="flex items-center justify-between gap-2">
        <h2 id="accesos-rapidos" className="text-lg font-semibold leading-6 tracking-tight text-foreground">
          Accesos rápidos
        </h2>
      </div>

      <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
        {visibleActions.map((action) => {
          const Icon = action.icon;
          const isPrimary = action.emphasis === 'primary';

          return (
            <div
              key={action.href}
              className="flex items-start gap-4 rounded-2xl border border-border bg-card p-6 transition-colors hover:border-border-strong"
            >
              <div
                aria-hidden="true"
                className="flex size-16 shrink-0 items-center justify-center rounded-2xl border border-primary/15 bg-surface-subtle text-primary"
              >
                <Icon className="size-7 stroke-[1.75]" />
              </div>

              <div className="flex min-w-0 flex-1 flex-col items-start">
                {action.badge ? (
                  <span className="mb-2 inline-flex items-center rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-medium text-primary">
                    {action.badge}
                  </span>
                ) : null}

                <h3 className="text-[17px] font-semibold leading-6 tracking-tight text-foreground">
                  {action.title}
                </h3>

                <p className="mt-1.5 line-clamp-2 text-sm leading-5 text-muted-foreground">
                  {action.description}
                </p>

                <Link
                  href={action.href}
                  className={cn(
                    'mt-4 inline-flex h-10 items-center justify-center rounded-2xl px-5 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                    isPrimary
                      ? 'bg-primary text-primary-foreground hover:bg-primary/90'
                      : 'bg-primary/10 text-primary hover:bg-primary/15',
                  )}
                >
                  {action.cta}
                </Link>
              </div>
            </div>
          );
        })}
      </div>
    </section>
  );
}
