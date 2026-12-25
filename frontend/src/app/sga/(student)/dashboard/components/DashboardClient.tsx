'use client';

import { useState } from 'react';
import { toast } from 'sonner';
import { cn } from '@/lib/utils';
import { subirDocumentoAction } from '../actions';
import { IngresoCard } from './IngresoCard';
import { LegajosCard } from './LegajosCard';
import type { ChangeEvent } from 'react';
import type { DocumentacionIngreso, DocumentoLegajo } from '../types';

interface DashboardClientProps {
  documentos: DocumentoLegajo[];
  legajoCompleto: boolean;
  docsIngreso: DocumentacionIngreso;
}

export function DashboardClient({
  documentos,
  legajoCompleto,
  docsIngreso,
}: DashboardClientProps) {
  const [uploadingTipo, setUploadingTipo] = useState<string | null>(null);
  const hasObservedDoc = documentos.some((doc) => doc.estado === 'observado');
  const [showLegajoPanel, setShowLegajoPanel] = useState(hasObservedDoc);

  const verifiedDocsCount = documentos.filter((doc) => doc.estado === 'verificado').length;
  const totalDocsCount = documentos.length > 0 ? documentos.length : 4;
  const firstPendingDoc =
    documentos.find((doc) => doc.estado === 'observado') ??
    documentos.find((doc) => doc.estado === 'pendiente') ??
    null;

  const handleFileUpload = async (e: ChangeEvent<HTMLInputElement>, tipoDocumento: string) => {
    const file = e.target.files?.[0];
    if (!file) return;

    if (file.size > 5 * 1024 * 1024) {
      toast.error('El archivo supera el límite de 5 MB.');
      return;
    }

    setUploadingTipo(tipoDocumento);

    const formData = new FormData();
    formData.append('tipo_documento', tipoDocumento);
    formData.append('archivo', file);

    try {
      const result = await subirDocumentoAction(formData);
      if (result.success) {
        toast.success('Documento subido correctamente.', {
          description: 'Será revisado por Preceptoría.',
        });
      } else {
        toast.error(result.error || 'Error al subir el documento.');
      }
    } catch {
      toast.error('Error al subir el documento.', {
        description: 'Verificá tu conexión e intentá nuevamente.',
      });
    } finally {
      setUploadingTipo(null);
      e.target.value = '';
    }
  };

  return (
    <div className="space-y-4">
      <div
        className={cn(
          'flex flex-wrap items-center justify-between gap-4 rounded-[20px] border border-border border-l-4 bg-card p-5 shadow-2xs',
          legajoCompleto
            ? 'border-l-success'
            : hasObservedDoc
              ? 'border-l-destructive'
              : 'border-l-warning',
        )}
      >
        <div className="min-w-0 flex-1 space-y-1">
          <div className="flex flex-wrap items-center gap-2">
            <h2 className="text-sm font-semibold text-foreground">Legajo digital</h2>
            <span
              className={cn(
                'rounded-full px-2.5 py-0.5 font-mono text-xs font-medium tabular-nums',
                legajoCompleto
                  ? 'bg-success-container text-on-success-container'
                  : hasObservedDoc
                    ? 'bg-error-container text-on-error-container'
                    : 'bg-warning-container text-on-warning-container',
              )}
            >
              {legajoCompleto
                ? 'Legajo completo'
                : `${verifiedDocsCount} / ${totalDocsCount} verificados`}
            </span>
          </div>
          <p className="text-sm text-muted-foreground">
            {legajoCompleto ? (
              'Tu legajo documental está completo y verificado en Preceptoría.'
            ) : firstPendingDoc ? (
              <>
                Recordá {firstPendingDoc.estado === 'observado' ? 'revisar' : 'cargar'} tu{' '}
                <strong className="font-semibold text-foreground">
                  {firstPendingDoc.tipo_documento_label}
                </strong>{' '}
                para finalizar la verificación del legajo.
              </>
            ) : (
              'Revisá el estado de tu documentación digital presentada en Preceptoría.'
            )}
          </p>
        </div>

        <button
          type="button"
          aria-expanded={showLegajoPanel}
          aria-controls="panel-legajo-documental"
          onClick={() => setShowLegajoPanel((prev) => !prev)}
          className="inline-flex h-9 shrink-0 items-center justify-center rounded-full border border-border-strong bg-card px-4 text-xs font-semibold text-primary transition-colors motion-reduce:transition-none hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
        >
          {showLegajoPanel
            ? 'Ocultar legajo'
            : legajoCompleto
              ? 'Ver documentos'
              : 'Subir documento'}
        </button>
      </div>

      {showLegajoPanel && (
        <div id="panel-legajo-documental" className="space-y-4">
          <LegajosCard
            documentos={documentos}
            legajoCompleto={legajoCompleto}
            onUpload={handleFileUpload}
            uploadingTipo={uploadingTipo}
          />
          <IngresoCard docsIngreso={docsIngreso} />
        </div>
      )}
    </div>
  );
}
