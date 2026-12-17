import { redirect } from 'next/navigation';

export default async function AsistenciaRedirectPage({ params }: { params: Promise<{ id: string }> }) {
    const { id } = await params;
    redirect(`/sga/docente/materia/${id}/notas`);
}
