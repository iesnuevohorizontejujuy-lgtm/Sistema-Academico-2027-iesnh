'use server';

import { revalidateTag } from 'next/cache';
import { apiJson } from '@/lib/api';

/**
 * Server Action: Subir un documento digital al legajo del alumno.
 */
export async function subirDocumentoAction(formData: FormData) {
  try {
    await apiJson('/alumno/documentos', {
      method: 'POST',
      body: formData,
      cache: 'no-store',
      timeoutMs: 45_000,
    });

    revalidateTag('dashboard-legajos', 'max');
    revalidateTag('dashboard-perfil', 'max');
    return { success: true };
  } catch (error) {
    return {
      success: false,
      error: error instanceof Error ? error.message : 'Error al subir el documento.',
    };
  }
}
