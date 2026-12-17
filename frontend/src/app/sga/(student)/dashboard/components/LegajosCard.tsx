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
      <Badge className="gap-1 border-transparent bg-emerald-500/15 text-emerald-700 hover:bg-emerald-500/15 dark:text-emerald-300">
        <CheckCircle2 aria-hidden="true" className="size-3" />
        {label || 'Verificado'}
      </Badge>
    );
  }
  if (status === 'observado') {
    return (
      <Badge className="gap-1 border-transparent bg-destructive/15 text-destructive hover:bg-destructive/15">
        <XCircle aria-hidden="true" className="size-3" />
        {label || 'Observado'}
      </Badge>
    );
  }
  if (status === 'presentado_digital' || status === 'presentado_fisico') {
    return (
      <Badge variant="soft" className="gap-1">
        <Clock3 aria-hidden="true" className="size-3" />
        {label || 'Presentado'}
      </Badge>
    );
  }
  return <Badge variant="secondary" className="text-muted-foreground">{label || 'Pendiente'}</Badge>;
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
    <div className="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between md:px-5">
      <div className="min-w-0 flex-1">
        <div className="flex flex-wrap items-center gap-2">
          <span className="text-[15px] font-semibold">{doc.tipo_documento_label}</span>
          <DocumentStatus status={doc.estado} label={doc.estado_label} />
          {doc.presentado_fisico ? (
            <Badge variant="outline" className="text-[11px]">Físico OK</Badge>
          ) : null}
        </div>
        {doc.estado === 'observado' && doc.observaciones ? (
          <p className="mt-1.5 text-[13px] leading-5 text-destructive">
            <span className="font-semibold">Observación:</span> {doc.observaciones}
          </p>
        ) : null}
      </div>

      <div className="flex shrink-0 items-center gap-2">
        {doc.tiene_archivo ? (
          <Button variant="outline" size="sm" className="rounded-xl" asChild>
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
              variant="outline"
              className="rounded-xl"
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
    <Card className="rounded-2xl py-0 shadow-none">
      <CardHeader className="border-b px-5 py-4 md:px-6">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div className="flex items-center gap-3">
            <span className="flex size-9 items-center justify-center rounded-xl bg-primary/10 text-primary">
              <FolderOpen aria-hidden="true" className="size-4" />
            </span>
            <div>
              <CardTitle className="text-base">Legajo documental</CardTitle>
              <p className="mt-0.5 text-[13px] text-muted-foreground">
                Subí tu documentación digital para su verificación en Preceptoría.
              </p>
            </div>
          </div>

          <Badge
            className={
              legajoCompleto
                ? 'border-transparent bg-emerald-500/15 text-emerald-700 hover:bg-emerald-500/15 dark:text-emerald-300'
                : 'border-transparent bg-amber-500/15 text-amber-700 hover:bg-amber-500/15 dark:text-amber-300'
            }
          >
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
          <div className="divide-y">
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
