import Image from 'next/image';
import Link from 'next/link';
import { ArrowRight, UserRound } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import type { PerfilAlumno } from '../types';

function formatEstadoLabel(estado?: string): { label: string; variant: 'success' | 'status' } {
  const norm = (estado ?? 'activo').trim().toLowerCase();
  if (norm === 'egresado') return { label: 'Egresado', variant: 'status' };
  if (norm === 'inactivo') return { label: 'Inactivo', variant: 'status' };
  return { label: 'Regular', variant: 'success' };
}

export function PerfilCard({ data }: { data: PerfilAlumno }) {
  const carrerasNombres = (data.carreras ?? []).map((c) => c.nombre).filter(Boolean);
  const { label: estadoLabel, variant } = formatEstadoLabel(data.estado ?? data.alumno?.estado);

  return (
    <header className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
      <div className="flex min-w-0 items-center gap-3.5">
        <div className="relative size-12 shrink-0 overflow-hidden rounded-full border border-border-strong bg-muted text-muted-foreground">
          {data?.foto_perfil ? (
            <Image src={data.foto_perfil} alt="Foto de perfil" fill className="object-cover" unoptimized />
          ) : (
            <span className="flex size-full items-center justify-center">
              <UserRound aria-hidden="true" className="size-5" />
            </span>
          )}
        </div>

        <div className="min-w-0">
          <div className="flex flex-wrap items-center gap-2.5">
            <h1 className="truncate font-display text-[26px] leading-8 text-foreground md:text-[28px]">
              Hola, {data?.nombre_completo || 'estudiante'}
            </h1>
            <Badge variant={variant}>{estadoLabel}</Badge>
          </div>
          <p className="mt-0.5 truncate text-sm text-muted-foreground">
            {carrerasNombres.length > 0 ? carrerasNombres.join(' · ') : 'Portal de autogestión académica'}
            {data?.dni ? ` · DNI ${data.dni}` : ''}
          </p>
        </div>
      </div>

      <Link
        href="/sga/perfil"
        className="inline-flex h-10 w-fit shrink-0 items-center justify-center gap-2 rounded-full border border-border-strong bg-card px-5 text-sm font-semibold text-primary transition-colors hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
      >
        Actualizar perfil
        <ArrowRight aria-hidden="true" className="size-4 text-secondary" />
      </Link>
    </header>
  );
}
