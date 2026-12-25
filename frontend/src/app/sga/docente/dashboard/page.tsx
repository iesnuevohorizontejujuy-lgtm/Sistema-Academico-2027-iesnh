import { BarChart2 } from 'lucide-react';
import { fetchDocentePerfil, fetchDocenteMaterias, fetchMisMesas } from '../actions';
import { KpiCards } from './components/KpiCards';
import { MateriasGrid } from './components/MateriasGrid';
import type {
    CursoDocenteDashboard,
    DashboardKpis,
    DocenteDashboardPerfil,
    MateriasAgrupadas,
} from './types';

export default async function DashboardDocente() {
    const [user, cursosRaw, mesasRaw] = await Promise.all([
        fetchDocentePerfil() as Promise<DocenteDashboardPerfil>,
        fetchDocenteMaterias() as Promise<unknown>,
        fetchMisMesas() as Promise<unknown>,
    ]);

    const cursos: CursoDocenteDashboard[] = Array.isArray(cursosRaw)
        ? (cursosRaw as CursoDocenteDashboard[])
        : [];
    const mesas = Array.isArray(mesasRaw) ? (mesasRaw as Array<{ estado?: string }>) : [];
    const cicloLectivo = cursos[0]?.ciclo_lectivo ?? new Date().getFullYear();

    const kpis: DashboardKpis = {
        totalAlumnos: cursos.reduce((sum, c) => sum + (c.inscriptos_count ?? 0), 0),
        totalMaterias: cursos.length,
        pendientesCierre: cursos.reduce((sum, c) => sum + (c.pendientes_cierre_count ?? 0), 0),
        mesasAbiertas: mesas.filter((m) => m.estado === 'abierta').length,
    };

    const materiasAgrupadas = cursos.reduce<MateriasAgrupadas>((acc, curso) => {
        if (!acc[curso.carrera]) acc[curso.carrera] = {};
        if (!acc[curso.carrera][curso.modulo]) acc[curso.carrera][curso.modulo] = [];
        acc[curso.carrera][curso.modulo].push(curso);
        return acc;
    }, {});

    const greeting = user?.nombre ? `${user.apellido ?? ''}, ${user.nombre}`.replace(/^,\s*/, '') : 'Docente';

    return (
        <div className="space-y-8 pb-10 pt-2">
            <div className="flex flex-col sm:flex-row sm:items-end gap-3 sm:gap-4">
                <div>
                    <h1 className="font-display text-[26px] leading-8 text-foreground md:text-[28px]">
                        Hola, {greeting}
                    </h1>
                    <p className="text-muted-foreground text-sm mt-1">
                        Panel docente para cierre de cursadas y actas de mesas de examen.
                    </p>
                </div>

                {cursos.length > 0 && (
                    <div className="sm:ml-auto flex items-center gap-2 self-start sm:self-auto shrink-0">
                        <div className="flex items-center gap-1.5 bg-muted text-muted-foreground border border-border px-3 py-1.5 rounded-full text-xs font-medium tabular-nums">
                            Ciclo {cicloLectivo}
                        </div>
                        <div className="flex items-center gap-1.5 bg-secondary-container/20 text-secondary px-3 py-1.5 rounded-full text-xs font-semibold">
                            <BarChart2 size={14} />
                            {cursos.length} {cursos.length === 1 ? 'comisión' : 'comisiones'}
                        </div>
                    </div>
                )}
            </div>

            <section>
                <KpiCards stats={kpis} />
            </section>

            <section>
                <div className="flex items-center gap-2 mb-4">
                    <h2 className="font-display text-lg text-foreground">Mis comisiones asignadas</h2>
                </div>
                <MateriasGrid materiasAgrupadas={materiasAgrupadas} />
            </section>
        </div>
    );
}
