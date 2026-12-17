import { apiFetch } from '@/lib/api';

export async function GET(request: Request) {
  const { searchParams } = new URL(request.url);
  const carreraId = searchParams.get('carrera_id');
  const query = carreraId ? `?carrera_id=${encodeURIComponent(carreraId)}` : '';

  const response = await apiFetch(`/alumno/analitico/descargar${query}`, {
    cache: 'no-store',
  });

  if (!response.ok) {
    return Response.json(
      { message: 'No fue posible generar el certificado analítico.' },
      { status: response.status },
    );
  }

  const headers = new Headers();
  headers.set('Content-Type', response.headers.get('Content-Type') ?? 'application/pdf');
  headers.set(
    'Content-Disposition',
    response.headers.get('Content-Disposition') ?? 'attachment; filename="analitico.pdf"',
  );

  return new Response(response.body, { status: 200, headers });
}
