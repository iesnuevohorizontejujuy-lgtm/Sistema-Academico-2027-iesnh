import { NextResponse } from 'next/server';
import type { NextRequest } from 'next/server';

const SESSION_COOKIE_NAME = 'session_token';
const PASSWORD_CHANGE_REQUIRED_COOKIE_NAME = 'password_change_required';
const API_BASE_URL = (
  process.env.BACKEND_URL ||
  process.env.NEXT_PUBLIC_API_URL ||
  'http://127.0.0.1:8000/api'
).trim().replace(/\/+$/, '');

async function getAlumnoEstado(token: string): Promise<string | null> {
  try {
    const res = await fetch(`${API_BASE_URL}/alumno/perfil`, {
      method: 'GET',
      headers: {
        Accept: 'application/json',
        Authorization: `Bearer ${token}`,
      },
      cache: 'no-store',
    });

    if (!res.ok) return null;

    const json = await res.json();
    const perfil = json?.data && typeof json.data === 'object' ? json.data : json;
    const estado = perfil?.estado ?? perfil?.alumno?.estado;

    if (typeof estado !== 'string') return null;
    return estado.trim().toLowerCase();
  } catch {
    return null;
  }
}


export default async function proxy(request: NextRequest) {
  // ── Ignorar Server Actions ──
  // Si interceptamos un Server Action, rompe la respuesta del framework.
  if (request.headers.get('next-action')) {
    return NextResponse.next();
  }

  const { pathname } = request.nextUrl;

  // Leer cookies (patrón oficial Next.js 16)
  const token = request.cookies.get(SESSION_COOKIE_NAME)?.value;
  const role = request.cookies.get('session_role')?.value;
  const mustChangePassword =
    request.cookies.get(PASSWORD_CHANGE_REQUIRED_COOKIE_NAME)?.value === '1';

  // ── Página de Login (/sga) ──
  // Si ya está autenticado, redirigir al dashboard correspondiente
  if (pathname === '/sga') {
    if (token) {
      if (mustChangePassword) {
        return NextResponse.redirect(new URL('/sga/cambiar-clave', request.url));
      }

      const dashboardUrl =
        role === 'docente'
          ? '/sga/docente/dashboard'
          : '/sga/dashboard';
      return NextResponse.redirect(new URL(dashboardUrl, request.url));
    }
    return NextResponse.next();
  }

  // ── Rutas protegidas (/sga/*) ──
  // Si NO tiene token, redirigir al login
  if (!token) {
    return NextResponse.redirect(new URL('/sga', request.url));
  }

  if (mustChangePassword && pathname !== '/sga/cambiar-clave') {
    return NextResponse.redirect(new URL('/sga/cambiar-clave', request.url));
  }

  if (!mustChangePassword && pathname === '/sga/cambiar-clave') {
    const dashboardUrl =
      role === 'docente' ? '/sga/docente/dashboard' : '/sga/dashboard';
    return NextResponse.redirect(new URL(dashboardUrl, request.url));
  }

  if (pathname === '/sga/cambiar-clave') {
    return NextResponse.next();
  }

  // ── Guard de rol: restringir acceso cruzado ──
  // Docente no puede acceder a rutas de alumno y viceversa
  if (pathname.startsWith('/sga/docente') && role !== 'docente') {
    return NextResponse.redirect(new URL('/sga/dashboard', request.url));
  }
  if (!pathname.startsWith('/sga/docente') && role === 'docente') {
    return NextResponse.redirect(new URL('/sga/docente/dashboard', request.url));
  }

  // ── Guard de estado: egresado no puede entrar a secciones restringidas ──
  if (role === 'alumno') {
    const rutasBloqueadasParaEgresado = ['/sga/materias', '/sga/mesas', '/sga/cursos'];
    const rutaBloqueada = rutasBloqueadasParaEgresado.some(
      (ruta) => pathname === ruta || pathname.startsWith(`${ruta}/`),
    );

    if (rutaBloqueada) {
      const estadoAlumno = token ? await getAlumnoEstado(token) : null;

      if (estadoAlumno === 'egresado') {
        return NextResponse.redirect(
          new URL('/sga/dashboard', request.url),
        );
      }
    }
  }

  return NextResponse.next();
}

/**
 * Solo aplicar el proxy a las rutas del sga.
 */
export const config = {
  matcher: ['/sga', '/sga/:path*'],
};
