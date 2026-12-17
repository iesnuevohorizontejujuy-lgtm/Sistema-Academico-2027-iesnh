'use server';

import { cookies } from 'next/headers';
import { redirect } from 'next/navigation';
import {
  API_BASE_URL,
  SESSION_COOKIE_NAME,
  ROLE_COOKIE_NAME,
  USERNAME_COOKIE_NAME,
  PASSWORD_CHANGE_REQUIRED_COOKIE_NAME,
  apiFetch,
  apiJson,
  ApiError,
} from '@/lib/api';

// ── Opciones comunes para las cookies de sesión ──
const COOKIE_OPTIONS = {
  httpOnly: true,
  secure: process.env.NODE_ENV === 'production',
  sameSite: 'lax' as const,
  path: '/',
  maxAge: 60 * 60 * 24 * 7, // 7 días
};

/**
 * Server Action: Autenticación de usuario.
 *
 * Siguiendo la documentación oficial de Next.js 16:
 * 1. Recibe credenciales via FormData
 * 2. Llama a la API de Laravel
 * 3. Setea cookies HttpOnly
 * 4. Llama redirect() directamente (no devuelve URL al cliente)
 *
 * Si hay error, retorna { error: string } para que useActionState lo muestre.
 * Si es exitoso, redirect() lanza una excepción de control de flujo
 * que Next.js maneja automáticamente.
 */
export async function loginAction(
  _prevState: { error?: string } | undefined,
  formData: FormData,
): Promise<{ error?: string }> {
  const login = formData.get('login') as string;
  const password = formData.get('password') as string;

  if (!login || !password) {
    return { error: 'Usuario y contraseña son requeridos.' };
  }

  let redirectTo = '/sga/dashboard';

  try {
    const res = await fetch(`${API_BASE_URL}/login`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      body: JSON.stringify({
        identifier: login,
        password,
        device_name: 'sga-portal',
      }),
      cache: 'no-store',
    });

    const data = await res.json();

    if (!res.ok) {
      if (res.status === 401) {
        return { error: 'Usuario o contraseña incorrectos.' };
      }
      if (res.status === 403) {
        return {
          error: 'Tu usuario no tiene un perfil académico (Alumno/Docente) asignado.',
        };
      }
      return {
        error: data.message || 'Error al iniciar sesión.',
      };
    }

    const token = typeof data.token === 'string' ? data.token : data.access_token;
    const roles: string[] = Array.isArray(data.roles)
      ? data.roles.filter((r: unknown): r is string => typeof r === 'string')
      : [];
    const resolvedRole = roles.includes('docente')
      ? 'docente'
      : roles.includes('alumno')
        ? 'alumno'
        : typeof data.role === 'string'
          ? data.role
          : '';

    if (!token || (resolvedRole !== 'alumno' && resolvedRole !== 'docente')) {
      return {
        error: 'Tu usuario no tiene un perfil académico (Alumno/Docente) asignado.',
      };
    }

    // ── Setear cookies HttpOnly (patrón oficial Next.js 16) ──
    const cookieStore = await cookies();

    cookieStore.set(SESSION_COOKIE_NAME, token, COOKIE_OPTIONS);
    cookieStore.set(ROLE_COOKIE_NAME, resolvedRole, COOKIE_OPTIONS);
    cookieStore.set(
      USERNAME_COOKIE_NAME,
      data.user?.name || '',
      COOKIE_OPTIONS,
    );
    cookieStore.set(
      PASSWORD_CHANGE_REQUIRED_COOKIE_NAME,
      data.must_change_password ? '1' : '0',
      COOKIE_OPTIONS,
    );

    if (data.must_change_password) {
      redirectTo = '/sga/cambiar-clave';
    } else {
      const backendRedirect =
        typeof data.redirect === 'string'
          ? data.redirect.replace(/^\/campus(?=\/|$)/, '/sga')
          : null;

      redirectTo =
        backendRedirect ||
        (resolvedRole === 'docente'
          ? '/sga/docente/dashboard'
          : '/sga/dashboard');
    }
  } catch {
    return {
      error: 'Hubo un error de conexión. Intenta nuevamente.',
    };
  }

  // ── Redirección directa (patrón oficial Next.js 16) ──
  // redirect() lanza una excepción que Next.js maneja internamente.
  // DEBE estar fuera del try/catch para no ser atrapada.
  redirect(redirectTo);
}

/**
 * Server Action: Cierre de sesión.
 * Elimina las cookies y llama al endpoint de logout de Laravel.
 */
export async function logoutAction(): Promise<void> {
  try {
    await apiFetch('/logout', {
      method: 'POST',
      cache: 'no-store',
    });
  } catch {
    // Si falla el logout remoto, igualmente invalidamos la sesión local.
  }

  const cookieStore = await cookies();
  cookieStore.delete(SESSION_COOKIE_NAME);
  cookieStore.delete(ROLE_COOKIE_NAME);
  cookieStore.delete(USERNAME_COOKIE_NAME);
  cookieStore.delete(PASSWORD_CHANGE_REQUIRED_COOKIE_NAME);

  redirect('/sga');
}

export interface ChangePasswordState {
  error?: string;
}

export async function changePasswordAction(
  _prevState: ChangePasswordState | undefined,
  formData: FormData,
): Promise<ChangePasswordState> {
  const currentPassword = String(formData.get('current_password') ?? '');
  const password = String(formData.get('password') ?? '');
  const passwordConfirmation = String(formData.get('password_confirmation') ?? '');

  if (!currentPassword || !password || !passwordConfirmation) {
    return { error: 'Completá todos los campos.' };
  }

  if (password !== passwordConfirmation) {
    return { error: 'La confirmación de la contraseña no coincide.' };
  }

  if (password.length < 8) {
    return { error: 'La nueva contraseña debe tener al menos 8 caracteres.' };
  }

  try {
    await apiJson('/auth/password', {
      method: 'PUT',
      body: JSON.stringify({
        current_password: currentPassword,
        password,
        password_confirmation: passwordConfirmation,
      }),
      cache: 'no-store',
    });
  } catch (error) {
    if (error instanceof ApiError && error.status === 422) {
      const payload = error.payload as { errors?: Record<string, string[]> } | undefined;
      const firstValidationError = payload?.errors
        ? Object.values(payload.errors).flat()[0]
        : undefined;

      return { error: firstValidationError ?? error.message };
    }

    return {
      error: error instanceof Error ? error.message : 'No pudimos actualizar tu contraseña.',
    };
  }

  const cookieStore = await cookies();
  cookieStore.set(PASSWORD_CHANGE_REQUIRED_COOKIE_NAME, '0', COOKIE_OPTIONS);
  const role = cookieStore.get(ROLE_COOKIE_NAME)?.value;

  redirect(role === 'docente' ? '/sga/docente/dashboard' : '/sga/dashboard');
}
