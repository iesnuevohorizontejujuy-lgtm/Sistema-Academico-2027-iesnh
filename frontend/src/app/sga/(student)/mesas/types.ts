export interface MesaExamen {
  id: number;
  materia_id?: number;
  materia?: { nombre?: string };
  materia_nombre?: string;
  fecha?: string;
  hora?: string;
  llamado?: string | number;
  aula?: string;
  presidente_nombre?: string;
  vocal1_nombre?: string;
  vocal2_nombre?: string;
  condicion_alumno?: string;
}

export interface ConvocatoriaMesaInfo {
  id?: number;
  nombre?: string;
  monto?: number;
  modo_cobro?: 'fijo_ficha' | 'por_mesa' | 'por_ficha' | 'gratuito' | string;
  max_materias_por_ficha?: number;
  inscriptas_en_convocatoria?: number;
  permite_multiples_llamados_misma_materia?: boolean;
}

export interface FichaPermisoItemResumen {
  id?: number;
  mesa_examen_id?: number;
  fecha_examen?: string | null;
  llamado?: string | null;
  condicion?: string | null;
  materia?: { id?: number; nombre?: string } | null;
  mesa_examen?: {
    id?: number;
    fecha?: string | null;
    hora?: string | null;
    llamado?: string | null;
    aula?: string | null;
  } | null;
}

export interface FichaPermisoResumen {
  id: number;
  public_token: string;
  status: string;
  monto: number;
  paid_at?: string | null;
  checkout_url?: string | null;
  carrera?: { id?: number; nombre?: string } | null;
  convocatoria?: { id?: number; nombre?: string } | null;
  items?: FichaPermisoItemResumen[];
}

export interface InscripcionMateriaDetalle {
  nombre: string;
  fecha?: string;
  llamado?: string;
  condicion?: string;
}

export interface InscripcionMesa {
  id: string | number;
  estado?: string;
  nota?: string | number | null;
  condicion_examen?: string;
  convocatoria_nombre?: string;
  materia_nombre?: string;
  materias_detalle?: InscripcionMateriaDetalle[];
  mesa_examen_ids?: number[];
  monto?: number;
  fecha?: string;
  llamado?: string | number;
  mesa_examen?: MesaExamen;
  payment_status?: string;
  payment_status_detail?: string;
  checkout_url?: string;
  permit_token?: string;
  is_paid?: boolean;
  can_download?: boolean;
}

export type InscripcionMesaResult =
  | { success: true; initPoint?: string; alreadyPaid?: boolean }
  | { success: false; error: string };
