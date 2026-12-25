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
        colorClass: 'text-warning',
        bgClass: 'bg-warning-container/70',
    },
    {
        key: 'mesasAbiertas',
        label: 'Mesas Abiertas',
        icon: FileText,
        colorClass: 'text-success',
        bgClass: 'bg-success-container/70',
    },
];

export function KpiCards({ stats }: { stats: DashboardKpis }) {
    return (
        <div className="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
            {statConfigs.map(({ key, label, icon: Icon, colorClass, bgClass }) => (
                <div
                    key={key}
                    className="bg-card border border-border rounded-[20px] p-5 flex items-center justify-between gap-4 shadow-2xs hover:border-border-strong transition-colors"
                >
                    <div className="min-w-0">
                        <p className="text-xs text-muted-foreground font-medium leading-tight truncate">
                            {label}
                        </p>
                        <p className={`text-2xl font-semibold ${colorClass} leading-7 mt-1 tabular-nums`}>
                            {stats[key] ?? 0}
                        </p>
                    </div>
                    <div className={`${bgClass} ${colorClass} size-10 rounded-full flex items-center justify-center shrink-0`}>
                        <Icon size={20} strokeWidth={1.8} />
                    </div>
                </div>
            ))}
        </div>
    );
}
