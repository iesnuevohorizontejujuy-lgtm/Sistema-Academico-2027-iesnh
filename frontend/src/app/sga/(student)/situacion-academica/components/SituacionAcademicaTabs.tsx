'use client';

import Link from 'next/link';
import { usePathname, useRouter, useSearchParams } from 'next/navigation';
import { ArrowRight, BookOpen, Clock3, FileText } from 'lucide-react';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { CursoActualmenteCard } from './CursoActualmenteCard';
import { HistorialTable } from './HistorialTable';
import type { HistorialMateria } from '../types';

interface SituacionAcademicaTabsProps {
    enCurso?: HistorialMateria[];
    finalizadas?: HistorialMateria[];
}

export function SituacionAcademicaTabs({ enCurso = [], finalizadas = [] }: SituacionAcademicaTabsProps) {
    const router = useRouter();
    const pathname = usePathname();
    const searchParams = useSearchParams();
    const activeTab = searchParams.get('vista') === 'historial' ? 'historial' : 'cursando';
    const pendientesFinal = finalizadas.filter((materia) => {
        const condicion = materia.condicion ?? materia.estado;
        return condicion === 'Regularizado' || condicion === 'Libre';
    });

    const setActiveTab = (value: string) => {
        const params = new URLSearchParams(searchParams.toString());
        params.set('vista', value);
        router.replace(`${pathname}?${params.toString()}`, { scroll: false });
    };

    return (
        <div className="space-y-6">
            {pendientesFinal.length > 0 ? (
                <aside className="flex flex-col gap-4 rounded-2xl border border-primary/20 bg-surface-subtle px-5 py-4 sm:flex-row sm:items-center">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                        <FileText className="size-4" aria-hidden="true" />
                    </span>
                    <div className="min-w-0 flex-1">
                        <p className="text-sm font-semibold text-foreground">
                            {pendientesFinal.length} {pendientesFinal.length === 1 ? 'materia requiere' : 'materias requieren'} examen final
                        </p>
                        <p className="mt-0.5 text-xs text-muted-foreground">Consultá los llamados habilitados para completar tu acreditación.</p>
                    </div>
                    <Link
                        href="/sga/mesas"
                        className="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-2xl border border-primary bg-gradient-to-t from-primary to-primary/90 px-4.5 text-sm font-semibold text-primary-foreground transition-all hover:brightness-105 focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        Ver mesas <ArrowRight aria-hidden="true" className="size-4" />
                    </Link>
                </aside>
            ) : null}

            <Tabs value={activeTab} onValueChange={setActiveTab} className="gap-5">
                <TabsList variant="line">
                    <TabsTrigger value="cursando"><Clock3 aria-hidden="true" />Cursando ({enCurso.length})</TabsTrigger>
                    <TabsTrigger value="historial"><BookOpen aria-hidden="true" />Historial ({finalizadas.length})</TabsTrigger>
                </TabsList>

                <TabsContent value="cursando" className="m-0">
                    {enCurso.length > 0 ? (
                        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                            {enCurso.map((materia) => <CursoActualmenteCard key={materia.id} materia={materia} />)}
                        </div>
                    ) : (
                        <div className="rounded-2xl border border-dashed border-border bg-card px-5 py-12 text-center">
                            <h3 className="font-semibold text-foreground">No hay materias en curso</h3>
                            <p className="mt-1 text-sm text-muted-foreground">Tu próxima cursada aparecerá cuando se confirme la inscripción.</p>
                        </div>
                    )}
                </TabsContent>

                <TabsContent value="historial" className="m-0">
                    <HistorialTable finalizadas={finalizadas} />
                </TabsContent>
            </Tabs>
        </div>
    );
}
