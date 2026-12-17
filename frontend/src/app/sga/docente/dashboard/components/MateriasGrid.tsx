'use client';

import { useState } from 'react';
import Link from 'next/link';
import {
    ChevronDown,
    ChevronRight,
    GraduationCap,
    LayoutGrid,
    Users,
    ClipboardList,
    BookOpen,
    CheckCircle2,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import type { CursoDocenteDashboard, MateriasAgrupadas } from '../types';

function CarreraSection({
    nombreCarrera,
    modulosObj,
}: {
    nombreCarrera: string;
    modulosObj: Record<string, CursoDocenteDashboard[]>;
}) {
    const [open, setOpen] = useState(true);
    const totalMaterias = Object.values(modulosObj).flat().length;

    return (
        <div className="border border-border rounded-2xl overflow-hidden bg-card">
            <button
                type="button"
                onClick={() => setOpen((o) => !o)}
                className="w-full flex items-center justify-between px-5 py-4 bg-surface-subtle hover:bg-muted/50 transition-colors text-left"
            >
                <div className="flex items-center gap-3">
                    <span className="p-2 bg-primary/10 text-primary rounded-xl">
                        <GraduationCap size={16} />
                    </span>
                    <div>
                        <h3 className="text-sm font-bold text-foreground tracking-tight">{nombreCarrera}</h3>
                        <p className="text-xs text-muted-foreground">
                            {totalMaterias} {totalMaterias === 1 ? 'comisión' : 'comisiones'}
                        </p>
                    </div>
                </div>
                <div className="text-muted-foreground">
                    {open ? <ChevronDown size={16} /> : <ChevronRight size={16} />}
                </div>
            </button>

            {open && (
                <div className="p-5 space-y-5 border-t border-border bg-card">
                    {Object.entries(modulosObj).map(([nombreModulo, lista]) => (
                        <div key={nombreModulo}>
                            <h4 className="text-xs font-semibold text-muted-foreground mb-3 flex items-center gap-1.5 pb-2 border-b border-border/70">
                                <LayoutGrid size={12} /> {nombreModulo}
                            </h4>

                            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">
                                {lista.map((curso) => (
                                    <MateriaCard key={curso.clase_id} curso={curso} />
                                ))}
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}

function MateriaCard({ curso }: { curso: CursoDocenteDashboard }) {
    return (
        <div className="bg-card rounded-2xl border border-border hover:border-primary/40 transition-colors overflow-hidden flex flex-col">
            <div className="p-4 flex-1">
                <div className="flex items-center justify-between gap-2 mb-1.5">
                    <span className="text-[11px] font-mono text-muted-foreground">
                        {curso.division} · {curso.turno ?? ''}
                    </span>
                    {curso.planilla_cerrada ? (
                        <Badge className="bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-[10px]">
                            <CheckCircle2 className="mr-1 size-3" /> Cerrada
                        </Badge>
                    ) : null}
                </div>

                <h5 className="text-sm font-bold text-foreground leading-snug line-clamp-2">{curso.materia}</h5>
                {curso.plan && (
                    <p className="text-xs text-muted-foreground mt-1 truncate">{curso.plan}</p>
                )}

                <div className="flex flex-wrap items-center gap-3 mt-3 text-xs text-muted-foreground">
                    <span className="flex items-center gap-1.5">
                        <Users size={13} className="text-primary" /> {curso.inscriptos_count} inscriptos
                    </span>
                    {curso.pendientes_cierre_count > 0 && (
                        <span className="text-amber-600 font-medium">
                            {curso.pendientes_cierre_count} pendiente(s)
                        </span>
                    )}
                </div>
            </div>

            <div className="px-3 pb-3">
                <Link
                    href={`/sga/docente/materia/${curso.clase_id}/notas`}
                    className="flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl bg-gradient-to-t from-primary to-primary/90 border border-primary text-primary-foreground text-xs font-semibold hover:brightness-105 transition-all"
                >
                    <ClipboardList size={14} /> Cargar notas finales
                </Link>
            </div>
        </div>
    );
}

export function MateriasGrid({ materiasAgrupadas }: { materiasAgrupadas: MateriasAgrupadas }) {
    const totalCarreras = Object.keys(materiasAgrupadas).length;

    if (totalCarreras === 0) {
        return (
            <div className="bg-card p-10 rounded-2xl border border-border text-center">
                <BookOpen size={40} className="mx-auto text-muted-foreground/30 mb-4" />
                <h3 className="text-base font-semibold text-foreground">Sin comisiones asignadas</h3>
                <p className="text-sm text-muted-foreground mt-1">
                    Contactá con Administración si creés que falta asignar una cátedra.
                </p>
            </div>
        );
    }

    return (
        <div className="space-y-4">
            {Object.entries(materiasAgrupadas).map(([nombreCarrera, modulosObj]) => (
                <CarreraSection key={nombreCarrera} nombreCarrera={nombreCarrera} modulosObj={modulosObj} />
            ))}
        </div>
    );
}
