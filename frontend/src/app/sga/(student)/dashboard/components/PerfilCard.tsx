import Image from 'next/image';
import Link from 'next/link';
import { ArrowRight, UserRound } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import type { PerfilAlumno } from '../types';

function formatEstadoLabel(estado?: string): string {
  const norm = (estado ?? 'activo').trim().toLowerCase();
  if (norm === 'egresado') return 'Egresado';
  if (norm === 'inactivo') return 'Inactivo';
  return 'Alumno activo';
}

export function PerfilCard({ data }: { data: PerfilAlumno }) {
  const carrerasNombres = (data.carreras ?? []).map((c) => c.nombre).filter(Boolean);
  const estadoLabel = formatEstadoLabel(data.estado ?? data.alumno?.estado);

  return (
    <header>
      <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div className="flex min-w-0 items-center gap-3.5">
          <div className="relative size-12 shrink-0 overflow-hidden rounded-2xl border border-border bg-surface-subtle text-muted-foreground">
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
              <h1 className="truncate text-2xl font-semibold leading-8 tracking-tight text-foreground">
                Hola, {data?.nombre_completo || 'estudiante'}
              </h1>
              <Badge variant="soft" className="font-medium">
                {estadoLabel}
              </Badge>
            </div>
            <p className="mt-0.5 text-sm text-muted-foreground">
              {carrerasNombres.length > 0
                ? carrerasNombres.join(' · ')
                : 'Resumen de tu actividad académica e inscripciones.'}
            </p>
          </div>
        </div>

        <Link
          href="/sga/perfil"
          className="inline-flex h-10 w-fit shrink-0 items-center justify-center gap-2 rounded-2xl border border-border bg-gradient-to-t from-muted/35 to-card px-4 text-sm font-medium text-foreground shadow-2xs transition-colors hover:bg-accent/60 focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-ring/25"
        >
          Actualizar perfil
          <ArrowRight aria-hidden="true" className="size-4 text-primary" />
        </Link>
      </div>
    </header>
  );
}
