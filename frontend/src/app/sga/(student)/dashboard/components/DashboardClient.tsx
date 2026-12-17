'use client';

import { useState } from 'react';
import { toast } from 'sonner';
import { subirDocumentoAction } from '../actions';
import { LegajosCard } from './LegajosCard';
import type { ChangeEvent } from 'react';
import type { DocumentoLegajo } from '../types';

interface DashboardClientProps {
    documentos: DocumentoLegajo[];
    legajoCompleto: boolean;
}

export function DashboardClient({ documentos, legajoCompleto }: DashboardClientProps) {
    const [uploadingTipo, setUploadingTipo] = useState<string | null>(null);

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
        <LegajosCard
            documentos={documentos}
            legajoCompleto={legajoCompleto}
            onUpload={handleFileUpload}
            uploadingTipo={uploadingTipo}
        />
    );
}
