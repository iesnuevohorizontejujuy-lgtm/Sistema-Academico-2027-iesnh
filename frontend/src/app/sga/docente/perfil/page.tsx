import { apiFetch } from '@/lib/api';
import { PerfilForm } from './components/PerfilForm';
import type { DocentePerfilData } from './types';

export default async function DocentePerfilPage() {
    const resPerfil = await apiFetch('/docente/perfil', { cache: 'no-store' });
    const data = await resPerfil.json() as DocentePerfilData;

    return (
        <div className="mx-auto w-full max-w-5xl pb-12 pt-2">
            <PerfilForm data={data} />
        </div>
    );
}
