import { apiFetch } from '@/lib/api';

interface RouteContext {
  params: Promise<{ id: string }>;
}

export async function GET(_request: Request, context: RouteContext) {
  const { id } = await context.params;
  const response = await apiFetch(
    `/alumno/documentos/${encodeURIComponent(id)}/archivo`,
    { cache: 'no-store' },
  );

  if (!response.ok) {
    return Response.json(
      { message: 'El archivo no está disponible.' },
      { status: response.status },
    );
  }

  const headers = new Headers();
  headers.set('Content-Type', response.headers.get('Content-Type') ?? 'application/octet-stream');
  const disposition = response.headers.get('Content-Disposition');
  if (disposition) {
    headers.set('Content-Disposition', disposition);
  }

  return new Response(response.body, { status: 200, headers });
}
