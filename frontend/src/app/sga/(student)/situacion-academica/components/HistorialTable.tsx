'use client';

import { useDeferredValue, useMemo, useState } from 'react';
import Link from 'next/link';
import { ArrowRight, Award, CheckCircle2, Clock3, Search, XCircle } from 'lucide-react';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { TablePagination } from '@/components/ui/table-pagination';
import type { HistorialMateria } from '../types';

const CONDICIONES_APROBADAS = new Set(['Promoción', 'Promocionado', 'Examen Final', 'Aprobado', 'Equivalencia']);

type FiltroCondicion = 'todas' | 'aprobadas' | 'regularizadas' | 'libres';

function condicionConfig(condicion: string) {
    if (CONDICIONES_APROBADAS.has(condicion)) {
        return {
            icon: Award,
            className: 'bg-emerald-500/12 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
        };
    }

    if (condicion === 'Regularizado') {
        return { icon: CheckCircle2, className: 'bg-primary/10 text-primary' };
    }

    if (condicion === 'Adeuda' || condicion === 'Libre') {
        return {
            icon: XCircle,
            className: 'bg-destructive/12 text-destructive',
        };
    }

    return { icon: Clock3, className: 'bg-muted text-muted-foreground' };
}

function CondicionBadge({ condicion }: { condicion: string }) {
    const config = condicionConfig(condicion);
    const Icon = config.icon;

    return (
        <span className={`inline-flex w-fit items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium ${config.className}`}>
            <Icon className="size-3" aria-hidden="true" />
            {condicion}
        </span>
    );
}

export function HistorialTable({
    finalizadas,
    emptyMessage = 'Todavía no finalizaste ninguna materia.',
}: {
    finalizadas: HistorialMateria[];
    emptyMessage?: string;
}) {
    const [search, setSearch] = useState('');
    const [filtro, setFiltro] = useState<FiltroCondicion>('todas');
    const [page, setPage] = useState(0);
    const [pageSize, setPageSize] = useState(10);
    const deferredSearch = useDeferredValue(search.trim().toLowerCase());

    const filtradas = useMemo(() => {
        return finalizadas.filter((materia) => {
            const condicion = materia.condicion ?? materia.estado;

            if (filtro === 'aprobadas' && !CONDICIONES_APROBADAS.has(condicion)) return false;
            if (filtro === 'regularizadas' && condicion !== 'Regularizado') return false;
            if (filtro === 'libres' && condicion !== 'Libre' && condicion !== 'Adeuda') return false;

            if (!deferredSearch) return true;
            const hay = `${materia.materia} ${materia.modulo ?? ''} ${condicion} ${materia.anio_cursada ?? ''}`.toLowerCase();
            return hay.includes(deferredSearch);
        });
    }, [deferredSearch, filtro, finalizadas]);

    const totalPages = Math.max(1, Math.ceil(filtradas.length / pageSize));
    const safePage = Math.min(page, totalPages - 1);
    const visibles = useMemo(
        () => filtradas.slice(safePage * pageSize, (safePage + 1) * pageSize),
        [filtradas, pageSize, safePage],
    );

    if (finalizadas.length === 0) {
        return (
            <div className="rounded-2xl border border-dashed border-border bg-card px-5 py-12 text-center">
                <h3 className="font-semibold text-foreground">Sin materias finalizadas</h3>
                <p className="mt-1 text-sm text-muted-foreground">{emptyMessage}</p>
            </div>
        );
    }

    const filterPills: Array<{ key: FiltroCondicion; label: string }> = [
        { key: 'todas', label: 'Todas' },
        { key: 'aprobadas', label: 'Aprobadas' },
        { key: 'regularizadas', label: 'Regularizadas' },
        { key: 'libres', label: 'Libres' },
    ];

    return (
        <div className="space-y-4">
            {/* Pills de filtro estilo Brevo Contactos */}
            <div className="flex flex-wrap items-center gap-2">
                {filterPills.map((pill) => {
                    const active = filtro === pill.key;
                    return (
                        <button
                            key={pill.key}
                            type="button"
                            onClick={() => {
                                setFiltro(pill.key);
                                setPage(0);
                            }}
                            className={`h-9 rounded-xl border px-3.5 text-sm font-medium transition-colors ${
                                active
                                    ? 'border-primary bg-primary/10 text-primary'
                                    : 'border-border bg-card text-foreground shadow-2xs hover:bg-muted/50'
                            }`}
                        >
                            {pill.label}
                        </button>
                    );
                })}
            </div>

            {/* Toolbar contador + buscador */}
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p className="text-sm text-muted-foreground tabular-nums">
                    {filtradas.length} {filtradas.length === 1 ? 'materia' : 'materias'}
                </p>
                <div className="relative w-full sm:w-[260px]">
                    <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
                    <input
                        type="search"
                        value={search}
                        onChange={(e) => {
                            setSearch(e.target.value);
                            setPage(0);
                        }}
                        placeholder="Buscar"
                        aria-label="Buscar en historial"
                        className="h-9 w-full rounded-xl border border-border bg-card pl-9 pr-3 text-sm text-foreground outline-none transition-colors placeholder:text-muted-foreground focus-visible:border-primary focus-visible:ring-[3px] focus-visible:ring-primary/20"
                    />
                </div>
            </div>

            {filtradas.length === 0 ? (
                <div className="rounded-2xl border border-dashed border-border bg-card px-5 py-10 text-center">
                    <p className="text-sm font-medium text-foreground">No encontramos materias con esos filtros</p>
                    <p className="mt-1 text-xs text-muted-foreground">Probá cambiando el filtro o el término de búsqueda.</p>
                </div>
            ) : (
                <>
                    <div className="space-y-3 md:hidden">
                        {visibles.map((materia) => {
                            const condicion = materia.condicion ?? materia.estado;
                            const requiereFinal = condicion === 'Regularizado' || condicion === 'Libre';

                            return (
                                <article key={materia.id} className="rounded-2xl border border-border bg-card p-4">
                                    <div className="flex min-w-0 items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            <h3 className="font-semibold text-foreground">{materia.materia}</h3>
                                            <p className="mt-1 text-xs text-muted-foreground">{materia.modulo ?? 'Módulo sin especificar'} · {materia.anio_cursada ?? '—'}</p>
                                        </div>
                                        <span className="text-lg font-semibold tabular-nums text-foreground">{materia.nota_final !== '-' ? materia.nota_final : '—'}</span>
                                    </div>
                                    <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
                                        <CondicionBadge condicion={condicion} />
                                        {requiereFinal ? (
                                            <Link href="/sga/mesas" className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50">
                                                Ver mesas <ArrowRight className="size-3" aria-hidden="true" />
                                            </Link>
                                        ) : null}
                                    </div>
                                </article>
                            );
                        })}
                    </div>

                    <div className="hidden overflow-hidden rounded-2xl border border-border bg-card md:block">
                        <div className="overflow-x-auto">
                            <Table>
                                <TableHeader>
                                    <TableRow className="hover:bg-transparent">
                                        <TableHead className="h-14 border-r border-border/60 font-bold text-foreground">Materia</TableHead>
                                        <TableHead className="h-14">Módulo</TableHead>
                                        <TableHead className="h-14">Año</TableHead>
                                        <TableHead className="h-14">Condición</TableHead>
                                        <TableHead className="h-14 text-right">Nota final</TableHead>
                                        <TableHead className="h-14 text-right">Acción</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {visibles.map((materia) => {
                                        const condicion = materia.condicion ?? materia.estado;
                                        const requiereFinal = condicion === 'Regularizado' || condicion === 'Libre';

                                        return (
                                            <TableRow key={materia.id} className="h-14">
                                                <TableCell className="border-r border-border/60 font-semibold text-foreground">{materia.materia}</TableCell>
                                                <TableCell className="text-muted-foreground">{materia.modulo ?? '—'}</TableCell>
                                                <TableCell className="tabular-nums text-muted-foreground">{materia.anio_cursada ?? '—'}</TableCell>
                                                <TableCell><CondicionBadge condicion={condicion} /></TableCell>
                                                <TableCell className="text-right font-semibold tabular-nums">{materia.nota_final !== '-' ? materia.nota_final : '—'}</TableCell>
                                                <TableCell className="text-right">
                                                    {requiereFinal ? (
                                                        <Link href="/sga/mesas" className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50">
                                                            Ver mesas <ArrowRight className="size-3" aria-hidden="true" />
                                                        </Link>
                                                    ) : <span className="text-muted-foreground">—</span>}
                                                </TableCell>
                                            </TableRow>
                                        );
                                    })}
                                </TableBody>
                            </Table>
                        </div>

                        <TablePagination
                            totalItems={filtradas.length}
                            page={safePage}
                            pageSize={pageSize}
                            onPageChange={setPage}
                            onPageSizeChange={(next) => {
                                setPageSize(next);
                                setPage(0);
                            }}
                            itemLabel="materias"
                        />
                    </div>
                </>
            )}
        </div>
    );
}
