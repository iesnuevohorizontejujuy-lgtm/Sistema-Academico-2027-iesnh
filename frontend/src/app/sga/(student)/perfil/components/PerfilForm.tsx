'use client';

import { useEffect, useMemo, useRef, useState } from 'react';
import type { ChangeEvent, FormEvent } from 'react';
import { toast } from 'sonner';
import { useRouter } from 'next/navigation';
import { ProfileHeader } from '@/features/profile/components/profile-header';
import { actualizarPerfilAction } from '../actions';
import { DatosPersonalesForm } from './DatosPersonalesForm';
import type { Localidad, PerfilAlumnoData } from '../types';

export function PerfilForm({
  data,
  localidades = [],
}: {
  data: PerfilAlumnoData;
  localidades?: Localidad[];
}) {
  const alumno = data?.alumno || {};
  const fileInputRef = useRef<HTMLInputElement>(null);
  const router = useRouter();

  const [userName, setUserName] = useState(data?.userName || '');
  const [fotoPerfilFile, setFotoPerfilFile] = useState<File | null>(null);
  const [fotoPerfilActual, setFotoPerfilActual] = useState(data?.foto_perfil || '');
  const [loadingUsername, setLoadingUsername] = useState(false);

  const nombreCompleto = `${data?.nombre || ''} ${data?.apellido || ''}`.trim();

  const fotoPerfilPreview = useMemo(() => {
    if (!fotoPerfilFile) {
      return fotoPerfilActual;
    }

    return URL.createObjectURL(fotoPerfilFile);
  }, [fotoPerfilActual, fotoPerfilFile]);

  useEffect(() => {
    if (!fotoPerfilFile) {
      return undefined;
    }

    return () => {
      URL.revokeObjectURL(fotoPerfilPreview);
    };
  }, [fotoPerfilFile, fotoPerfilPreview]);

  const buildUsernameFormData = () => {
    const formData = new FormData();
    formData.set('nombre', data?.nombre || '');
    formData.set('apellido', data?.apellido || '');
    formData.set('userName', userName);
    formData.set('telefono', alumno.telefono || '');
    formData.set('domicilio', alumno.domicilio || '');
    formData.set('localidad_id', String(data?.localidad_id || alumno.localidad_id || ''));

    if (fotoPerfilFile) {
      formData.set('foto_perfil', fotoPerfilFile);
    }

    return formData;
  };

  const handleSubmitUsername = async (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    setLoadingUsername(true);

    const result = await actualizarPerfilAction(buildUsernameFormData());

    if (result.error) {
      toast.error(result.error);
      setLoadingUsername(false);
      return;
    }

    toast.success('Perfil actualizado correctamente');

    if (result.userName) {
      setUserName(result.userName);
    }

    if (result.foto_perfil) {
      setFotoPerfilActual(result.foto_perfil);
      setFotoPerfilFile(null);
      if (fileInputRef.current) {
        fileInputRef.current.value = '';
      }
    }

    router.refresh();
    setLoadingUsername(false);
  };

  const handleFotoPerfilChange = (e: ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];

    if (!file) {
      return;
    }

    if (!file.type.startsWith('image/')) {
      toast.error('Seleccioná una imagen válida');
      e.target.value = '';
      return;
    }

    setFotoPerfilFile(file);
  };

  return (
    <div className="space-y-6 lg:pt-5">
      <header className="rounded-[20px] border border-border bg-card p-5 shadow-2xs sm:p-6">
        <h1 className="font-display text-xl leading-tight text-foreground sm:text-2xl">
          Mi perfil
        </h1>
        <p className="mt-1 max-w-2xl text-sm text-muted-foreground">
          Actualizá tu foto de perfil cuando quieras y revisá tus datos personales (modificables cada 21 días por seguridad).
        </p>
      </header>

      <div className="rounded-[20px] border border-border bg-card px-5 shadow-2xs sm:px-6">
        <ProfileHeader
          fileInputRef={fileInputRef}
          fotoPerfilPreview={fotoPerfilPreview}
          fotoPerfilFile={fotoPerfilFile}
          onFotoPerfilChange={handleFotoPerfilChange}
          onSelectFotoPerfil={() => fileInputRef.current?.click()}
          nombreCompleto={nombreCompleto}
          dni={data?.dni}
          email={data?.email}
          roleLabel="Perfil del alumno"
          onSubmit={handleSubmitUsername}
          loadingUsername={loadingUsername}
        />

        <DatosPersonalesForm
          key={[
            data?.nombre || '',
            data?.apellido || '',
            alumno.telefono || '',
            alumno.domicilio || '',
            String(data?.localidad_id || alumno.localidad_id || ''),
            data?.proxima_edicion_datos_personales || '',
            String(data?.puede_editar_datos_personales ?? true),
          ].join('|')}
          data={data}
          alumno={alumno}
          localidades={localidades}
          userName={userName}
        />
      </div>
    </div>
  );
}
