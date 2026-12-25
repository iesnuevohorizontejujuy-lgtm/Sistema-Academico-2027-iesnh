'use client';

import { usePathname, useRouter, useSearchParams } from 'next/navigation';
import type { ChangeEvent } from 'react';
import { cn } from '@/lib/utils';
import type { CarreraAlumno } from '../types';

interface CarreraFilterProps {
  carreras?: CarreraAlumno[];
  selectedCarreraId?: string | number | null;
  className?: string;
}

function shortenCareerLabel(nombre: string, total: number): string {
  const trimmed = nombre.trim();
  if (total <= 1) return trimmed;
  const shortened = trimmed.replace(/^Tecnicatura Superior en\s+/i, '').trim();
  return shortened || trimmed;
}

export function CarreraFilter({
  carreras = [],
  selectedCarreraId = null,
  className = '',
}: CarreraFilterProps) {
  const router = useRouter();
  const pathname = usePathname();
  const searchParams = useSearchParams();
  const selectedValue = selectedCarreraId ? String(selectedCarreraId) : String(carreras[0]?.id ?? '');

  if (carreras.length <= 1) {
    return null;
  }

  const updateCarrera = (value: string) => {
    const params = new URLSearchParams(searchParams.toString());

    if (value) {
      params.set('carrera_id', value);
    } else {
      params.delete('carrera_id');
    }

    const query = params.toString();
    router.replace(query ? `${pathname}?${query}` : pathname, { scroll: false });
  };

  if (carreras.length <= 3) {
    return (
      <div
        role="group"
        aria-label="Filtrar por carrera"
        className={cn(
          'inline-flex flex-wrap items-center gap-1 rounded-full border border-border bg-muted p-1',
          className,
        )}
      >
        {carreras.map((carrera) => {
          const isSelected = String(carrera.id) === selectedValue;
          return (
            <button
              key={carrera.id}
              type="button"
              aria-pressed={isSelected}
              title={carrera.nombre}
              onClick={() => updateCarrera(String(carrera.id))}
              className={cn(
                'rounded-full px-3.5 py-1.5 text-xs font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                isSelected
                  ? 'bg-primary text-primary-foreground'
                  : 'text-muted-foreground hover:text-foreground',
              )}
            >
              {shortenCareerLabel(carrera.nombre, carreras.length)}
            </button>
          );
        })}
      </div>
    );
  }

  const onChangeCarrera = (event: ChangeEvent<HTMLSelectElement>) => {
    updateCarrera(event.target.value);
  };

  return (
    <div className={className}>
      <label htmlFor="carrera_id" className="sr-only">
        Carrera
      </label>
      <select
        id="carrera_id"
        name="carrera_id"
        value={selectedValue}
        onChange={onChangeCarrera}
        autoComplete="off"
        aria-label="Filtrar por carrera"
        className="h-10 w-full rounded-full border border-border-strong bg-card px-4 text-sm font-medium text-foreground shadow-2xs outline-none transition-[border-color,box-shadow] motion-reduce:transition-none focus-visible:border-secondary focus-visible:ring-[3px] focus-visible:ring-secondary/20"
      >
        {carreras.map((carrera) => (
          <option key={carrera.id} value={String(carrera.id)}>
            {carrera.nombre}
          </option>
        ))}
      </select>
    </div>
  );
}
