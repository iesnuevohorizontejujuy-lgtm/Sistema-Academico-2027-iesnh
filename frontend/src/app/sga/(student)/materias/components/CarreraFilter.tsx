'use client';

import { usePathname, useRouter, useSearchParams } from 'next/navigation';
import type { ChangeEvent } from 'react';
import type { CarreraAlumno } from '../types';

interface CarreraFilterProps {
    carreras?: CarreraAlumno[];
    selectedCarreraId?: string | number | null;
    className?: string;
}

export function CarreraFilter({ carreras = [], selectedCarreraId = null, className = '' }: CarreraFilterProps) {
    const router = useRouter();
    const pathname = usePathname();
    const searchParams = useSearchParams();
    const selectedValue = selectedCarreraId ? String(selectedCarreraId) : '';

    if (carreras.length <= 1) {
        return null;
    }

    const onChangeCarrera = (event: ChangeEvent<HTMLSelectElement>) => {
        const value = event.target.value;
        const params = new URLSearchParams(searchParams.toString());

        if (value) {
            params.set('carrera_id', value);
        } else {
            params.delete('carrera_id');
        }

        const query = params.toString();
        router.replace(query ? `${pathname}?${query}` : pathname);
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
                className="h-9 w-full rounded-xl border border-border bg-card px-3.5 text-sm font-medium text-foreground shadow-2xs outline-none transition-[border-color,box-shadow] focus-visible:border-primary focus-visible:ring-[3px] focus-visible:ring-primary/20"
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
