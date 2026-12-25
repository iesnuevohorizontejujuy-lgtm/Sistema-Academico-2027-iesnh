import { apiJson, unwrapData } from '@/lib/api';
import { normalizeStudentProfile } from '@/features/student-data/profile';
import { PerfilForm } from './components/PerfilForm';
import type { Localidad, PerfilAlumnoData } from './types';

export default async function PerfilPage() {
  const [perfilRaw, localidadesRaw] = await Promise.all([
    apiJson('/alumno/perfil', { next: { tags: ['dashboard-perfil'] } }),
    apiJson('/localidades', { cache: 'no-store' }),
  ]);

  const data: PerfilAlumnoData = normalizeStudentProfile(perfilRaw);
  const localidadesList = unwrapData<unknown>(localidadesRaw);
  const localidades: Localidad[] = Array.isArray(localidadesList)
    ? (localidadesList as Localidad[])
    : [];

  return (
    <div className="pb-8 pt-2">
      <PerfilForm data={data} localidades={localidades} />
    </div>
  );
}
