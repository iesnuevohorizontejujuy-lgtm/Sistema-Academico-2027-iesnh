import Image from 'next/image';
import { cn } from '@/lib/utils';

interface BrandSplashLoaderProps {
  label?: string;
  overlay?: boolean;
}

export function BrandSplashLoader({
  label = 'Cargando portal académico…',
  overlay = false,
}: BrandSplashLoaderProps) {
  return (
    <div
      role="status"
      aria-live="polite"
      aria-label={label}
      className={cn(
        'flex flex-col items-center justify-center bg-background px-6 text-center',
        overlay
          ? 'sga-panel-enter fixed inset-0 z-50 bg-background/95 backdrop-blur-xs'
          : 'min-h-screen w-full',
      )}
    >
      <div className="flex flex-col items-center gap-5">
        {/* Emblema animado estilo Brevo */}
        <div className="relative flex size-24 items-center justify-center">
          <span
            aria-hidden="true"
            className="sga-splash-ring pointer-events-none absolute inset-0 rounded-full border-2 border-secondary-container/55"
          />
          <span className="sga-splash-breathe relative flex size-20 items-center justify-center overflow-hidden rounded-full bg-card p-2 shadow-md ring-1 ring-border">
            <Image
              src="/IsnhLogo.png"
              width={64}
              height={64}
              alt="IES Nuevo Horizonte"
              className="object-contain"
              priority
            />
          </span>
        </div>

        {/* Marca + barra de progreso sutil */}
        <div className="flex flex-col items-center gap-2.5">
          <p className="font-display text-2xl tracking-tight text-primary" translate="no">
            IES Nuevo Horizonte
          </p>
          <div
            aria-hidden="true"
            className="relative h-1 w-36 overflow-hidden rounded-full bg-muted"
          >
            <span className="sga-splash-bar absolute inset-y-0 left-0 w-2/5 rounded-full bg-gradient-to-r from-secondary to-primary" />
          </div>
          <p className="text-xs font-medium text-muted-foreground">{label}</p>
        </div>
      </div>
    </div>
  );
}
