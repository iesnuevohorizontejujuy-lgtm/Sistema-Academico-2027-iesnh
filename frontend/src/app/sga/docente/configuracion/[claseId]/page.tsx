import { redirect } from 'next/navigation';

export default async function ConfiguracionRedirectPage({ params }: { params: Promise<{ claseId: string }> }) {
    const { claseId } = await params;
    redirect(`/sga/docente/materia/${claseId}/notas`);
}
