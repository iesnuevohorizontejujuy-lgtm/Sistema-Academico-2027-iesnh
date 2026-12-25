'use client';

import { useRef } from 'react';
import { CheckCircle2, Clock3, FileText, FolderOpen, Loader2, Upload, XCircle } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { ChangeEvent } from 'react';
import type { DocumentoLegajo } from '../types';

type UploadHandler = (event: ChangeEvent<HTMLInputElement>, tipoDocumento: string) => void;

function DocumentStatus({ status, label }: { status: string; label?: string }) {
  if (status === 'verificado') {
    return (
      <Badge variant="success">
        <CheckCircle2 aria-hidden="true" />
        {label || 'Verificado'}
      </Badge>
    );
  }
  if (status === 'observado') {
    return (
      <Badge variant="destructive">
        <XCircle aria-hidden="true" />
        {label || 'Observado'}
      </Badge>
    );
  }
  if (status === 'presentado_digital' || status === 'presentado_fisico') {
    return (
      <Badge variant="info">
        <Clock3 aria-hidden="true" />
        {label || 'Presentado'}
      </Badge>
    );
  }
  return <Badge variant="status">{label || 'Pendiente'}</Badge>;
}

function DocItem({
  doc,
  onUpload,
  isUploading,
}: {
  doc: DocumentoLegajo;
  onUpload: UploadHandler;
  isUploading: boolean;
}) {
  const inputRef = useRef<HTMLInputElement>(null);
  const isVerified = doc.estado === 'verificado';
  const isPending = doc.estado === 'pendiente';

  return (
    <div className="flex flex-col gap-3 px-5 py-4 transition-colors hover:bg-muted/50 sm:flex-row sm:items-center sm:justify-between md:px-6">
      <div className="min-w-0 flex-1">
        <div className="flex flex-wrap items-center gap-2">
          <span className="text-sm font-semibold text-foreground">{doc.tipo_documento_label}</span>
          <DocumentStatus status={doc.estado} label={doc.estado_label} />
          {doc.presentado_fisico ? (
            <Badge variant="outline" className="text-[11px]">Físico OK</Badge>
          ) : null}
        </div>
        {doc.estado === 'observado' && doc.observaciones ? (
          <p className="mt-1.5 rounded-lg bg-error-container/60 px-3 py-1.5 text-xs leading-5 text-on-error-container">
            <span className="font-semibold">Observación:</span> {doc.observaciones}
          </p>
        ) : null}
      </div>

      <div className="flex shrink-0 items-center gap-2">
        {doc.tiene_archivo ? (
          <Button variant="outline" size="sm" asChild>
            <a href={`/sga/documentos/${doc.id}/archivo`} target="_blank" rel="noopener noreferrer">
              <FileText aria-hidden="true" className="size-3.5" />
              Ver archivo
            </a>
          </Button>
        ) : null}

        {!isVerified && (
          <>
            <input
              ref={inputRef}
              type="file"
              name={`documento-${doc.tipo_documento}`}
              className="hidden"
              accept=".pdf,.jpg,.jpeg,.png,.webp"
              onChange={(event) => onUpload(event, doc.tipo_documento)}
              disabled={isUploading}
              aria-label={`Seleccionar archivo para ${doc.tipo_documento_label}`}
            />
            <Button
              type="button"
              size="sm"
              variant={isPending ? 'default' : 'outline'}
              disabled={isUploading}
              onClick={() => inputRef.current?.click()}
            >
              {isUploading ? (
                <Loader2 aria-hidden="true" className="size-3.5 animate-spin" />
              ) : (
                <Upload aria-hidden="true" className="size-3.5" />
              )}
              {isUploading ? 'Subiendo…' : isPending ? 'Subir' : 'Reemplazar'}
            </Button>
          </>
        )}
      </div>
    </div>
  );
}

export function LegajosCard({
  documentos = [],
  legajoCompleto = false,
  onUpload,
  uploadingTipo,
}: {
  documentos?: DocumentoLegajo[];
  legajoCompleto?: boolean;
  onUpload: UploadHandler;
  uploadingTipo: string | null;
}) {
  return (
    <Card className="py-0 shadow-2xs">
      <CardHeader className="border-b border-border px-5 py-4 md:px-6">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div className="flex items-center gap-3">
            <span className="flex size-10 items-center justify-center rounded-xl bg-surface-variant text-primary">
              <FolderOpen aria-hidden="true" className="size-[18px]" />
            </span>
            <div>
              <CardTitle className="font-display text-lg font-normal text-foreground">
                Legajo documental
              </CardTitle>
              <p className="mt-0.5 text-xs text-muted-foreground">
                Subí tu documentación digital para su verificación en Preceptoría.
              </p>
            </div>
          </div>

          <Badge variant={legajoCompleto ? 'success' : 'warning'}>
            {legajoCompleto ? 'Legajo completo' : 'Pendiente de verificación'}
          </Badge>
        </div>
      </CardHeader>

      <CardContent className="p-0">
        {documentos.length === 0 ? (
          <div className="px-6 py-12 text-center">
            <FolderOpen aria-hidden="true" className="mx-auto size-8 text-muted-foreground/50" />
            <p className="mt-3 text-sm font-medium">Sin documentos configurados</p>
            <p className="mt-1 text-xs text-muted-foreground">
              Cuando se inicialice tu legajo institucional, aparecerá en esta sección.
            </p>
          </div>
        ) : (
          <div className="divide-y divide-border">
            {documentos.map((doc) => (
              <DocItem
                key={doc.id}
                doc={doc}
                onUpload={onUpload}
                isUploading={uploadingTipo === doc.tipo_documento}
              />
            ))}
          </div>
        )}
      </CardContent>
    </Card>
  );
}
