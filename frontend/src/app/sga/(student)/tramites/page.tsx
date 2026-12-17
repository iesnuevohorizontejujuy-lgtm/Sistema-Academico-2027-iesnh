import { apiJson, unwrapData } from '@/lib/api';
import { normalizeStudentProfile } from '@/features/student-data/profile';
import { GraduationCap } from 'lucide-react';
import { TramitesClient } from './components/TramitesClient';
import type { TipoTramiteV2, TramiteAcademicoV2 } from './types';

export const dynamic = 'force-dynamic';

export default async function TramitesPage() {
    const [perfilRaw, tiposRaw, tramitesRaw] = await Promise.all([
        apiJson('/alumno/perfil', { cache: 'no-store' }),
        apiJson('/alumno/tramites/tipos', { cache: 'no-store' }),
        apiJson('/alumno/tramites', { cache: 'no-store' }),
    ]);

    const perfil = normalizeStudentProfile(perfilRaw);
    const tipos = unwrapData<unknown>(tiposRaw);
    const tramites = unwrapData<unknown>(tramitesRaw);

    return (
        <div className="mx-auto max-w-7xl space-y-6 pb-12 pt-2">
            <header className="flex items-start gap-3.5">
                <span className="hidden size-11 shrink-0 items-center justify-center rounded-2xl bg-primary/10 text-primary sm:flex">
                    <GraduationCap className="size-5" aria-hidden="true" />
                </span>
                <div>
                    <h1 className="text-2xl font-semibold leading-8 tracking-tight text-foreground">
                        Trámites y Beneficios Académicos
                    </h1>
                    <p className="mt-1 max-w-2xl text-sm text-muted-foreground">
                        Solicitá BEGU/BEGUP, certificados de alumno regular, analíticos y constancias de título en trámite con seguimiento en línea.
                    </p>
                </div>
            </header>

            <TramitesClient
                tipos={Array.isArray(tipos) ? (tipos as TipoTramiteV2[]) : []}
                tramites={Array.isArray(tramites) ? (tramites as TramiteAcademicoV2[]) : []}
                carreras={perfil.carreras ?? []}
                defaultDomicilio={perfil.alumno?.domicilio ?? ''}
                defaultLocalidad={perfil.localidad?.nombre ?? ''}
            />
        </div>
    );
}
