'use client';

import { useMemo, useState } from 'react';
import type { ReactNode } from 'react';
import Link from 'next/link';
import { usePathname, useRouter, useSearchParams } from 'next/navigation';
import { ArrowRight, GraduationCap } from 'lucide-react';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table';
import { cn } from '@/lib/utils';
import { ProximoExamenCard } from './ProximoExamenCard';
import { TrabajoPracticoCard } from './TrabajoPractico';
import type { CursoAgenda, HorarioClase } from '../types';

const EMPTY_COURSES: CursoAgenda[] = [];

const DAY_ORDER = ['lunes', 'martes', 'miercoles', 'miércoles', 'jueves', 'viernes', 'sabado', 'sábado'];

const DAY_LABELS: Record<string, { full: string; short: string }> = {
  lunes: { full: 'Lunes', short: 'Lun' },
  martes: { full: 'Martes', short: 'Mar' },
  miercoles: { full: 'Miércoles', short: 'Mié' },
  'miércoles': { full: 'Miércoles', short: 'Mié' },
  jueves: { full: 'Jueves', short: 'Jue' },
  viernes: { full: 'Viernes', short: 'Vie' },
  sabado: { full: 'Sábado', short: 'Sáb' },
  'sábado': { full: 'Sábado', short: 'Sáb' },
};

interface EncuentroRow {
  diaKey: string;
  diaFull: string;
  diaShort: string;
  horaInicio: string;
  horaFin: string;
  aula: string;
}

interface MateriaEnCursoItem {
  key: string;
  nombre: string;
  docente: string;
  aulaPrincipal: string;
  proximoSlot: string;
  encuentros: EncuentroRow[];
}

function nombreCurso(curso: CursoAgenda): string {
  return curso.division || curso.nombre || 'Curso asignado';
}

function formatDay(rawKey: string): { full: string; short: string } {
  const norm = rawKey.trim().toLowerCase();
  if (DAY_LABELS[norm]) return DAY_LABELS[norm];
  const clean = rawKey.trim();
  const cap = clean ? clean.charAt(0).toUpperCase() + clean.slice(1) : 'Día';
  return { full: cap, short: cap.slice(0, 3) };
}

function formatHour(raw?: string): string {
  if (!raw) return '—';
  return raw.slice(0, 5);
}

function buildMateriasFromCurso(curso: CursoAgenda): MateriaEnCursoItem[] {
  const map = new Map<string, MateriaEnCursoItem>();
  const entries = Object.entries(curso.horarios ?? {}).sort(([a], [b]) => {
    const idxA = DAY_ORDER.indexOf(a.toLowerCase());
    const idxB = DAY_ORDER.indexOf(b.toLowerCase());
    return (idxA === -1 ? 99 : idxA) - (idxB === -1 ? 99 : idxB);
  });

  for (const [dayKey, clases] of entries) {
    if (!Array.isArray(clases)) continue;
    const day = formatDay(dayKey);

    for (const clase of clases as HorarioClase[]) {
      const nombre = clase.materia?.nombre?.trim() || 'Materia sin nombre';
      const key = clase.materia?.id !== undefined ? String(clase.materia.id) : nombre.toLowerCase();
      const horaInicio = formatHour(clase.hora_inicio);
      const horaFin = formatHour(clase.hora_fin);
      const aula = clase.aula?.trim() || 'A confirmar';
      const encuentro: EncuentroRow = {
        diaKey: dayKey,
        diaFull: day.full,
        diaShort: day.short,
        horaInicio,
        horaFin,
        aula,
      };

      const existing = map.get(key);
      if (existing) {
        existing.encuentros.push(encuentro);
        if (existing.docente === 'A confirmar' && clase.docente) {
          existing.docente = clase.docente;
        }
        if (existing.aulaPrincipal === 'A confirmar' && clase.aula) {
          existing.aulaPrincipal = clase.aula;
        }
      } else {
        map.set(key, {
          key,
          nombre,
          docente: clase.docente?.trim() || 'A confirmar',
          aulaPrincipal: aula,
          proximoSlot: horaInicio !== '—' ? `${day.short} ${horaInicio}` : day.short,
          encuentros: [encuentro],
        });
      }
    }
  }

  return Array.from(map.values());
}

export default function CursosAgendaClient({
  cursos = EMPTY_COURSES,
  careerBanner,
  academicYear = new Date().getFullYear(),
}: {
  cursos?: CursoAgenda[];
  careerBanner: ReactNode;
  academicYear?: number;
}) {
  const router = useRouter();
  const pathname = usePathname();
  const searchParams = useSearchParams();
  const cursosSeguros = Array.isArray(cursos) ? cursos : EMPTY_COURSES;
  const cursoParam = searchParams.get('curso');
  const cursoActual =
    cursosSeguros.find((curso) => String(curso.id) === cursoParam) ?? cursosSeguros[0] ?? null;

  const materiasEnCurso = useMemo(
    () => (cursoActual ? buildMateriasFromCurso(cursoActual) : []),
    [cursoActual],
  );

  const [selectedKey, setSelectedKey] = useState<string | null>(null);
  const selectedMateria =
    materiasEnCurso.find((m) => m.key === selectedKey) ?? materiasEnCurso[0] ?? null;

  const seleccionarCurso = (curso: CursoAgenda) => {
    setSelectedKey(null);
    const params = new URLSearchParams(searchParams.toString());

    if (curso.id !== undefined) {
      params.set('curso', String(curso.id));
    } else {
      params.delete('curso');
    }

    const query = params.toString();
    router.replace(query ? `${pathname}?${query}` : pathname, { scroll: false });
  };

  if (!cursoActual) {
    return (
      <div className="space-y-6 pb-8">
        <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
          <div className="lg:col-span-7">{careerBanner}</div>
          <div className="flex flex-col justify-center gap-1 lg:col-span-5 lg:pt-4">
            <h1 className="font-display text-xl text-primary sm:text-2xl">Materias en curso</h1>
            <p className="text-xs text-muted-foreground">Ciclo Lectivo {academicYear}</p>
          </div>
        </div>

        <section className="flex flex-col items-center rounded-[20px] border border-dashed border-border bg-card px-6 py-14 text-center">
          <span className="mb-4 flex size-12 items-center justify-center rounded-full bg-muted text-muted-foreground">
            <GraduationCap className="size-5" aria-hidden="true" />
          </span>
          <h2 className="font-display text-lg text-foreground">
            Todavía no tenés cursos asignados
          </h2>
          <p className="mt-1 max-w-md text-sm leading-6 text-muted-foreground">
            Cuando Administración confirme tu inscripción, tus materias en curso y horarios aparecerán acá.
          </p>
        </section>
      </div>
    );
  }

  const cursoLabel = nombreCurso(cursoActual);
  const tieneExamenes = (cursoActual.examenes?.length ?? 0) > 0;
  const tieneActividades = (cursoActual.tps?.length ?? 0) > 0;

  return (
    <div className="space-y-6 pb-8">
      {/* Banner flotante de carrera + selector de curso */}
      <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <div className="lg:col-span-7">{careerBanner}</div>

        <div className="flex flex-wrap items-center justify-between gap-3 lg:col-span-5 lg:pt-4">
          <div>
            <h1 className="font-display text-xl text-primary sm:text-2xl">Materias en curso</h1>
            <p className="text-xs text-muted-foreground">
              Ciclo Lectivo {academicYear} · {materiasEnCurso.length}{' '}
              {materiasEnCurso.length === 1 ? 'materia' : 'materias'}
            </p>
          </div>

          {cursosSeguros.length > 1 ? (
            <nav
              aria-label="Seleccionar curso"
              className="inline-flex flex-wrap items-center gap-1 rounded-full border border-border bg-muted p-1"
            >
              {cursosSeguros.map((curso, index) => {
                const isActive = String(curso.id ?? index) === String(cursoActual.id ?? 0);
                return (
                  <button
                    key={curso.id ?? index}
                    type="button"
                    onClick={() => seleccionarCurso(curso)}
                    aria-current={isActive ? 'page' : undefined}
                    className={cn(
                      'rounded-full px-3 py-1 text-xs font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                      isActive
                        ? 'bg-primary text-primary-foreground'
                        : 'text-muted-foreground hover:text-foreground',
                    )}
                  >
                    {nombreCurso(curso)}
                  </button>
                );
              })}
            </nav>
          ) : (
            <span className="rounded-full bg-muted px-3 py-1 text-xs font-medium text-muted-foreground">
              {cursoLabel}
            </span>
          )}
        </div>
      </div>

      {/* Layout minimalista ~58% izquierda (grilla 2 cols) / ~42% derecha (detalle limpio) */}
      {materiasEnCurso.length === 0 ? (
        <section className="rounded-[20px] border border-dashed border-border bg-card px-6 py-12 text-center">
          <p className="text-sm font-medium text-foreground">
            Todavía no hay horarios cargados para {cursoLabel}
          </p>
          <p className="mt-1 text-xs text-muted-foreground">
            Cuando Preceptoría publique los encuentros semanales, los vas a ver acá.
          </p>
        </section>
      ) : (
        <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
          {/* Izquierda (7 cols): grilla de 2 columnas de tarjetas ultra-compactas de 4 datos */}
          <div className="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:col-span-7 lg:grid-cols-1 xl:grid-cols-2">
            {materiasEnCurso.map((mat) => {
              const isSelected = selectedMateria?.key === mat.key;
              return (
                <button
                  key={mat.key}
                  type="button"
                  onClick={() => setSelectedKey(mat.key)}
                  aria-pressed={isSelected}
                  className={cn(
                    'sga-card-interactive flex items-center justify-between gap-3 rounded-[20px] bg-card p-5 text-left shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                    isSelected
                      ? 'border-2 border-secondary'
                      : 'border border-border hover:border-secondary',
                  )}
                >
                  <div className="min-w-0 space-y-1">
                    <span className="block truncate text-xs font-semibold text-secondary">
                      {cursoLabel}
                    </span>
                    <span className="block text-sm font-semibold leading-snug text-foreground">
                      {mat.nombre}
                    </span>
                    <span className="block truncate text-xs text-muted-foreground">
                      {mat.docente !== 'A confirmar'
                        ? mat.docente
                        : `${mat.encuentros.length} ${mat.encuentros.length === 1 ? 'encuentro' : 'encuentros'}/sem`}
                    </span>
                  </div>

                  <span className="shrink-0 rounded-full bg-secondary-container/25 px-2.5 py-1 text-xs font-semibold tabular-nums text-primary">
                    {mat.proximoSlot}
                  </span>
                </button>
              );
            })}
          </div>

          {/* Derecha (5 cols): Panel limpio de detalle de la materia seleccionada */}
          {selectedMateria && (
            <section
              key={selectedMateria.key}
              aria-label="Detalle de cursado"
              className="sga-panel-enter flex flex-col gap-5 rounded-[20px] border border-border bg-card p-5 shadow-2xs sm:p-6 lg:sticky lg:top-6 lg:col-span-5"
            >
              <div className="flex items-start justify-between gap-3">
                <div className="min-w-0 space-y-1">
                  <span className="block text-xs font-semibold text-secondary">{cursoLabel}</span>
                  <h2 className="font-display text-lg leading-snug text-foreground">
                    {selectedMateria.nombre}
                  </h2>
                </div>
                <span className="shrink-0 rounded-full bg-secondary-container/25 px-3 py-1 text-xs font-semibold tabular-nums text-primary">
                  {selectedMateria.encuentros.length}{' '}
                  {selectedMateria.encuentros.length === 1 ? 'clase/sem' : 'clases/sem'}
                </span>
              </div>

              <div className="grid grid-cols-1 gap-3 rounded-xl bg-muted p-4 sm:grid-cols-2">
                <div className="min-w-0 space-y-0.5">
                  <span className="text-xs text-muted-foreground">Docente</span>
                  <p className="truncate text-sm font-semibold text-foreground">
                    {selectedMateria.docente}
                  </p>
                </div>
                <div className="min-w-0 space-y-0.5">
                  <span className="text-xs text-muted-foreground">Espacio asignado</span>
                  <p className="truncate text-sm font-semibold text-foreground">
                    {selectedMateria.aulaPrincipal}
                  </p>
                </div>
              </div>

              <div className="space-y-2">
                <p className="text-xs font-semibold text-foreground">Encuentros semanales</p>
                <div className="overflow-hidden rounded-xl border border-border bg-card">
                  <Table>
                    <TableHeader>
                      <TableRow className="hover:bg-transparent">
                        <TableHead className="h-11 border-r border-border/60 px-4 font-bold text-foreground">
                          Día
                        </TableHead>
                        <TableHead className="h-11 px-4">Horario</TableHead>
                        <TableHead className="h-11 px-4">Aula</TableHead>
                      </TableRow>
                    </TableHeader>
                    <TableBody>
                      {selectedMateria.encuentros.map((enc, idx) => (
                        <TableRow key={`${enc.diaKey}-${enc.horaInicio}-${idx}`} className="h-12">
                          <TableCell className="border-r border-border/60 px-4 py-2.5 font-semibold text-foreground">
                            {enc.diaFull}
                          </TableCell>
                          <TableCell className="px-4 py-2.5 text-xs tabular-nums text-muted-foreground">
                            {enc.horaInicio}
                            {enc.horaFin !== '—' ? ` – ${enc.horaFin}` : ''}
                          </TableCell>
                          <TableCell className="px-4 py-2.5 text-xs font-medium text-secondary">
                            {enc.aula}
                          </TableCell>
                        </TableRow>
                      ))}
                    </TableBody>
                  </Table>
                </div>
              </div>

              <div className="flex items-center justify-end border-t border-border pt-3.5">
                <Link
                  href="/sga/situacion-academica"
                  className="inline-flex items-center gap-1.5 text-xs font-semibold text-secondary hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                >
                  <span>Ver historial y mesas</span>
                  <ArrowRight className="size-3.5" aria-hidden="true" />
                </Link>
              </div>
            </section>
          )}
        </div>
      )}

      {(tieneExamenes || tieneActividades) && (
        <div className={tieneExamenes && tieneActividades ? 'grid gap-6 lg:grid-cols-2' : 'grid gap-6'}>
          {tieneExamenes ? <ProximoExamenCard examenes={cursoActual.examenes} /> : null}
          {tieneActividades ? <TrabajoPracticoCard tps={cursoActual.tps} /> : null}
        </div>
      )}
    </div>
  );
}
