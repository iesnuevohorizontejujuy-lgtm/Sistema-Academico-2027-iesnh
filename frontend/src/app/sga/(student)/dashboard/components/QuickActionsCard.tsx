import Link from 'next/link';
import {
  BookOpen,
  ClipboardCheck,
  FileText,
  ReceiptText,
  type LucideIcon,
} from 'lucide-react';
import { cn } from '@/lib/utils';

type QuickActionItem = {
  title: string;
  href: string;
  icon: LucideIcon;
  tone: 'primary' | 'secondary' | 'container' | 'subtle';
  hideForGraduate?: boolean;
};

const actions: QuickActionItem[] = [
  {
    title: 'Inscribirme a materias',
    href: '/sga/materias',
    icon: BookOpen,
    tone: 'primary',
    hideForGraduate: true,
  },
  {
    title: 'Mesas de examen',
    href: '/sga/mesas',
    icon: ClipboardCheck,
    tone: 'secondary',
    hideForGraduate: true,
  },
  {
    title: 'Comprobantes PDF',
    href: '/sga/comprobantes',
    icon: ReceiptText,
    tone: 'container',
  },
  {
    title: 'Analítico',
    href: '/sga/situacion-academica?vista=aprobadas',
    icon: FileText,
    tone: 'subtle',
  },
];

export function QuickActionsCard({ isGraduate = false }: { isGraduate?: boolean }) {
  const visibleActions = actions.filter((item) => !isGraduate || !item.hideForGraduate);

  return (
    <section aria-labelledby="accesos-rapidos" className="space-y-3">
      <h2 id="accesos-rapidos" className="font-display text-lg text-primary">
        Accesos rápidos
      </h2>

      <div className="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-2 xl:grid-cols-4">
        {visibleActions.map((action) => {
          const Icon = action.icon;
          return (
            <Link
              key={action.title}
              href={action.href}
              className={cn(
                'flex min-h-[108px] flex-col justify-between gap-4 rounded-[16px] p-4 transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                action.tone === 'primary' &&
                  'bg-primary text-primary-foreground hover:bg-primary-container',
                action.tone === 'secondary' &&
                  'bg-secondary text-secondary-foreground hover:bg-primary',
                action.tone === 'container' &&
                  'bg-primary-container text-on-primary-container hover:bg-primary',
                action.tone === 'subtle' &&
                  'border border-border bg-card text-primary hover:border-secondary',
              )}
            >
              <Icon
                aria-hidden="true"
                className={cn(
                  'size-5 shrink-0',
                  action.tone === 'primary' || action.tone === 'container'
                    ? 'text-secondary-container'
                    : action.tone === 'secondary'
                      ? 'text-on-primary-container'
                      : 'text-secondary',
                )}
              />
              <span className="text-sm font-semibold leading-snug">{action.title}</span>
            </Link>
          );
        })}
      </div>
    </section>
  );
}
