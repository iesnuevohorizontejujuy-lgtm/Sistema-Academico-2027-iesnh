'use server';

import { apiFetch, unwrapData } from '@/lib/api';

// ── Perfil Docente ──

export async function fetchDocentePerfil() {
  const res = await apiFetch('/docente/perfil', { cache: 'no-store' });
  if (!res.ok) return {};
  return res.json();
}

interface ActualizarPerfilDocenteResult {
  success?: boolean;
  error?: string;
  userName?: string | null;
  foto_perfil?: string | null;
  proxima_edicion_datos_personales?: string | null;
}

export async function actualizarPerfilDocenteAction(
  formData: FormData,
): Promise<ActualizarPerfilDocenteResult> {
  const body = new FormData();

  body.set('nombre', (formData.get('nombre') as string) || '');
  body.set('apellido', (formData.get('apellido') as string) || '');
  body.set('telefono', (formData.get('telefono') as string) || '');
  body.set('domicilio', (formData.get('domicilio') as string) || '');
  body.set('fecha_nacimiento', (formData.get('fecha_nacimiento') as string) || '');
  body.set('titulo_academico', (formData.get('titulo_academico') as string) || '');

  const fotoPerfil = formData.get('foto_perfil');
  if (fotoPerfil instanceof File && fotoPerfil.size > 0) {
    body.set('foto_perfil', fotoPerfil);
  }

  const res = await apiFetch('/docente/perfil', {
    method: 'POST',
    body,
    cache: 'no-store',
  });

  if (!res.ok) {
    const data = (await res.json().catch(() => ({}))) as {
      message?: string;
      errors?: Record<string, string[]>;
    };
    const first = data.errors ? Object.values(data.errors).flat()[0] : undefined;
    return { error: first || data.message || 'Error al actualizar el perfil' };
  }

  const data = (await res.json().catch(() => ({}))) as ActualizarPerfilDocenteResult;
  return {
    success: true,
    userName: data.userName || null,
    foto_perfil: data.foto_perfil || null,
    proxima_edicion_datos_personales: data.proxima_edicion_datos_personales || null,
  };
}

// ── Cursos / Cierre de Cursada (Opción A) ──

export async function fetchDocenteMaterias() {
  const res = await apiFetch('/docente/mis-cursos', { cache: 'no-store' });
  if (!res.ok) return [];
  const json = (await res.json()) as { cursos?: unknown[] } | unknown[];
  return Array.isArray(json) ? json : (json.cursos ?? []);
}

export async function fetchCursoDocente(claseId: string) {
  const res = await apiFetch(`/docente/curso/${encodeURIComponent(claseId)}`, {
    cache: 'no-store',
  });
  if (!res.ok) {
    const body = (await res.json().catch(() => ({}))) as { message?: string };
    return { error: body.message || 'No pudimos cargar el curso.' };
  }
  return res.json();
}

export async function guardarNotasFinalesAction(
  claseId: string,
  payload: {
    registros: Array<{
      cursada_id: number;
      estado: string;
      nota_final?: number | null;
      fecha_nota_final?: string | null;
    }>;
    cerrar_planilla: boolean;
  },
) {
  const res = await apiFetch(`/docente/curso/${encodeURIComponent(claseId)}/notas-finales`, {
    method: 'POST',
    body: JSON.stringify(payload),
    cache: 'no-store',
  });

  if (!res.ok) {
    const body = (await res.json().catch(() => ({}))) as {
      message?: string;
      errors?: Record<string, string[]>;
    };
    const first = body.errors ? Object.values(body.errors).flat()[0] : undefined;
    throw new Error(first || body.message || 'Error al guardar las calificaciones finales.');
  }

  return res.json();
}

// ── Mesas de Examen (Tribunal) ──

export async function fetchMisMesas() {
  const res = await apiFetch('/docente/mis-mesas', { cache: 'no-store' });
  if (!res.ok) return [];
  const json = await res.json();
  return unwrapData(json);
}

export async function fetchActaMesa(mesaId: string) {
  const res = await apiFetch(`/docente/mesas/${encodeURIComponent(mesaId)}`, {
    cache: 'no-store',
  });
  if (!res.ok) {
    const body = (await res.json().catch(() => ({}))) as { message?: string };
    return { error: body.message || 'No tenés permisos o la mesa no existe.' };
  }
  const json = await res.json();
  return unwrapData(json);
}

export async function guardarNotaMesaAction(
  mesaId: number | string,
  data: {
    inscripcion_mesa_id: number;
    nota?: number;
    estado?: string;
    folio?: string;
    libro?: string;
    observaciones?: string;
  },
) {
  const res = await apiFetch(`/docente/mesas/${encodeURIComponent(String(mesaId))}/notas`, {
    method: 'POST',
    body: JSON.stringify(data),
    cache: 'no-store',
  });
  if (!res.ok) {
    const body = (await res.json().catch(() => ({}))) as {
      message?: string;
      error?: string;
      errors?: Record<string, string[]>;
    };
    const first = body.errors ? Object.values(body.errors).flat()[0] : undefined;
    throw new Error(first || body.error || body.message || 'Error al guardar nota de mesa');
  }
  return res.json();
}

export async function cerrarMesaAction(mesaId: number | string) {
  const res = await apiFetch(`/docente/mesas/${encodeURIComponent(String(mesaId))}/cerrar`, {
    method: 'POST',
    body: JSON.stringify({}),
    cache: 'no-store',
  });
  if (!res.ok) {
    const body = (await res.json().catch(() => ({}))) as { message?: string; error?: string };
    throw new Error(body.error || body.message || 'Error al cerrar mesa');
  }
  return res.json();
}
