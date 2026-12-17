'use client';

import { GraduationCap, BookOpen, Clock3, FileText } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { DashboardKpis } from '../types';

const statConfigs: Array<{
    key: keyof DashboardKpis;
    label: string;
    icon: LucideIcon;
    colorClass: string;
    bgClass: string;
}> = [
    {
        key: 'totalAlumnos',
        label: 'Inscriptos en Cursadas',
        icon: GraduationCap,
        colorClass: 'text-primary',
        bgClass: 'bg-primary/10',
    },
    {
        key: 'totalMaterias',
        label: 'Comisiones Activas',
        icon: BookOpen,
        colorClass: 'text-chart-2',
        bgClass: 'bg-chart-2/10',
    },
    {
        key: 'pendientesCierre',
        label: 'Cursadas por Cerrar',
        icon: Clock3,
        colorClass: 'text-amber-600',
        bgClass: 'bg-amber-500/10',
    },
    {
        key: 'mesasAbiertas',
        label: 'Mesas Abiertas',
        icon: FileText,
        colorClass: 'text-emerald-600',
        bgClass: 'bg-emerald-500/10',
    },
];

export function KpiCards({ stats }: { stats: DashboardKpis }) {
    return (
        <div className="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
            {statConfigs.map(({ key, label, icon: Icon, colorClass, bgClass }) => (
                <div
                    key={key}
                    className="bg-card border border-border rounded-2xl p-5 flex items-center gap-4 hover:border-primary/30 transition-colors"
                >
                    <div className={`${bgClass} ${colorClass} p-3 rounded-xl shrink-0`}>
                        <Icon size={20} strokeWidth={1.8} />
                    </div>
                    <div className="min-w-0">
                        <p className="text-xs text-muted-foreground font-medium leading-tight truncate">
                            {label}
                        </p>
                        <p className={`text-2xl md:text-3xl font-bold ${colorClass} leading-none mt-1 tabular-nums`}>
                            {stats[key] ?? 0}
                        </p>
                    </div>
                </div>
            ))}
        </div>
    );
}
