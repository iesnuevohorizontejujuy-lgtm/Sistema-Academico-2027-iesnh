import { apiJson } from '@/lib/api';
import CursosAgendaClient from './components/CursosAgendaClient';
import type { AgendaAlumnoResponse } from './types';

export default async function CursosAgenda() {
    const raw = await apiJson('/alumno/agenda', {
        next: { tags: ['alumno-agenda'], revalidate: 0 },
    });
    const data = raw && typeof raw === 'object' ? raw as AgendaAlumnoResponse : {};
    const cursos = Array.isArray(data?.cursos) ? data.cursos : [];

    return <CursosAgendaClient cursos={cursos} />;
}
