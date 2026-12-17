import 'server-only';

import { cookies } from 'next/headers';

// ── URL base de la API de Laravel ──
// En Server Components/Actions se usa la var interna (server-to-server).
// NEXT_PUBLIC_ queda disponible para referencia en el cliente si fuera necesario.
export const API_BASE_URL = (
  process.env.BACKEND_URL ||
  process.env.NEXT_PUBLIC_API_URL ||
  'http://127.0.0.1:8000/api'
).trim().replace(/\/+$/, '');

// ── Nombre de la cookie donde se almacena el token ──
export const SESSION_COOKIE_NAME = 'session_token';
export const ROLE_COOKIE_NAME = 'session_role';
export const USERNAME_COOKIE_NAME = 'session_username';
export const PASSWORD_CHANGE_REQUIRED_COOKIE_NAME = 'password_change_required';

type NextFetchOptions = RequestInit & {
  next?: { revalidate?: number; tags?: string[] };
  timeoutMs?: number;
};

export class ApiError extends Error {
  constructor(
    message: string,
    public readonly status: number,
    public readonly payload?: unknown,
  ) {
    super(message);
    this.name = 'ApiError';
  }
}

/**
 * Lee el token de la cookie HttpOnly del servidor de Next.js.
 * Solo puede usarse en Server Components / Server Actions / Route Handlers.
 */
export async function getApiToken(): Promise<string | null> {
  const cookieStore = await cookies();
  return cookieStore.get(SESSION_COOKIE_NAME)?.value ?? null;
}

/**
 * Wrapper de fetch que inyecta automáticamente el Bearer token
 * desde la cookie HttpOnly del servidor de Next.js.
 *
 * @param endpoint - Ruta relativa de la API (ej: '/alumno/perfil')
 * @param options  - RequestInit estándar de fetch + opciones de Next.js (next.revalidate, next.tags)
 * @returns Response
 *
 * @example
 * // En un Server Component:
 * const res = await apiFetch('/alumno/perfil', { next: { revalidate: 60 } });
 * const data = await res.json();
 *
 * @example
 * // POST en un Server Action:
 * const res = await apiFetch('/inscribirse', {
 *   method: 'POST',
 *   body: JSON.stringify({ materia_id: 5 }),
 * });
 */
export async function apiFetch(
  endpoint: string,
  options: NextFetchOptions = {},
): Promise<Response> {
  const token = await getApiToken();
  const { timeoutMs = 20_000, ...requestOptions } = options;

  const url = `${API_BASE_URL}${endpoint}`;

  const headers: HeadersInit = {
    Accept: 'application/json',
    ...(requestOptions.headers || {}),
  };

  // Solo agregar Content-Type: application/json si NO es FormData
  if (!(requestOptions.body instanceof FormData)) {
    (headers as Record<string, string>)['Content-Type'] = 'application/json';
  }

  if (token) {
    (headers as Record<string, string>)['Authorization'] = `Bearer ${token}`;
  }

  return fetch(url, {
    ...requestOptions,
    headers,
    signal: requestOptions.signal ?? AbortSignal.timeout(timeoutMs),
  });
}

function messageFromPayload(payload: unknown, status: number): string {
  if (status === 401) return 'Tu sesión venció. Volvé a iniciar sesión.';
  if (status >= 500) return 'El sistema académico no está disponible en este momento.';

  if (payload && typeof payload === 'object') {
    const record = payload as Record<string, unknown>;
    const message = record.error ?? record.message;
    if (typeof message === 'string' && message.trim()) return message;
  }

  if (status === 403) return 'No tenés permisos para realizar esta operación.';

  return `La solicitud no pudo completarse (HTTP ${status}).`;
}

async function readPayload(response: Response): Promise<unknown> {
  if (response.status === 204) return undefined;

  const text = await response.text();
  if (!text) return undefined;

  try {
    return JSON.parse(text) as unknown;
  } catch {
    return text;
  }
}

/**
 * Ejecuta una solicitud autenticada, valida el estado HTTP y devuelve el JSON.
 * Las pantallas deben recibir `unknown` y normalizar el contrato del dominio.
 */
export async function apiJson<T = unknown>(
  endpoint: string,
  options: NextFetchOptions = {},
): Promise<T> {
  let response: Response;

  try {
    response = await apiFetch(endpoint, options);
  } catch (error) {
    const timedOut = error instanceof Error && error.name === 'TimeoutError';
    throw new ApiError(
      timedOut
        ? 'El sistema académico demoró demasiado en responder.'
        : 'No pudimos conectar con el sistema académico.',
      0,
      error,
    );
  }

  const payload = await readPayload(response);

  if (!response.ok) {
    throw new ApiError(messageFromPayload(payload, response.status), response.status, payload);
  }

  return payload as T;
}

export function unwrapData<T = unknown>(payload: unknown): T {
  if (payload && typeof payload === 'object' && 'data' in payload) {
    return (payload as { data: T }).data;
  }

  return payload as T;
}
