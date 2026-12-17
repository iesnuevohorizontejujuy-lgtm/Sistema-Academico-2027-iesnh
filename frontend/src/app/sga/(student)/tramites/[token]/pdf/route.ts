import { apiFetch } from '@/lib/api';

interface RouteContext {
  params: Promise<{ token: string }>;
}

export async function GET(_request: Request, context: RouteContext) {
  const { token } = await context.params;
  const response = await apiFetch(
    `/alumno/tramites/${encodeURIComponent(token)}/pdf`,
    { cache: 'no-store' },
  );

  if (!response.ok) {
    return Response.json(
      { message: 'El comprobante PDF todavía no está disponible.' },
      { status: response.status },
    );
  }

  const headers = new Headers();
  headers.set('Content-Type', response.headers.get('Content-Type') ?? 'application/pdf');
  headers.set(
    'Content-Disposition',
    response.headers.get('Content-Disposition') ?? `attachment; filename="tramite-${token}.pdf"`,
  );

  return new Response(response.body, { status: 200, headers });
}
