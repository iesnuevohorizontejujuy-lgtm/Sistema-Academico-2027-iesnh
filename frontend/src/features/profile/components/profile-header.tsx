import Image from 'next/image';
import { Camera, Loader2, Mail, Save, UserRound } from 'lucide-react';
import { Button } from '@/components/ui/button';
import type { ChangeEvent, FormEvent, RefObject } from 'react';

interface ProfileHeaderProps {
  fileInputRef: RefObject<HTMLInputElement | null>;
  fotoPerfilPreview: string;
  fotoPerfilFile: File | null;
  onFotoPerfilChange: (event: ChangeEvent<HTMLInputElement>) => void;
  onSelectFotoPerfil: () => void;
  nombreCompleto: string;
  dni?: string;
  email?: string;
  roleLabel?: string;
  onSubmit: (event: FormEvent<HTMLFormElement>) => void;
  loadingUsername: boolean;
}

export function ProfileHeader({
  fileInputRef,
  fotoPerfilPreview,
  fotoPerfilFile,
  onFotoPerfilChange,
  onSelectFotoPerfil,
  nombreCompleto,
  dni,
  email,
  roleLabel = 'Cuenta institucional',
  onSubmit,
  loadingUsername,
}: ProfileHeaderProps) {
  return (
    <section className="grid grid-cols-1 gap-6 border-b border-border/70 py-7 lg:grid-cols-[240px_minmax(0,1fr)]">
      <div>
        <h2 className="text-base font-semibold text-foreground">Foto y cuenta</h2>
        <p className="mt-1 text-sm text-muted-foreground">
          Tu imagen institucional y datos de acceso.
        </p>
      </div>

      <div className="flex max-w-2xl flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
        <div className="flex min-w-0 flex-col items-start gap-4 sm:flex-row sm:items-center">
          <button
            type="button"
            onClick={onSelectFotoPerfil}
            className="group relative size-20 shrink-0 overflow-hidden rounded-full border border-border-strong bg-muted text-muted-foreground outline-none transition-colors motion-reduce:transition-none hover:border-secondary focus-visible:ring-3 focus-visible:ring-ring/25"
            aria-label="Cambiar foto de perfil"
          >
            {fotoPerfilPreview ? (
              <Image src={fotoPerfilPreview} alt="Foto de perfil" fill className="object-cover" unoptimized />
            ) : (
              <span className="flex size-full items-center justify-center">
                <UserRound aria-hidden="true" className="size-8" />
              </span>
            )}
            <span className="absolute inset-x-0 bottom-0 flex h-7 items-center justify-center bg-primary/80 text-primary-foreground opacity-0 transition-opacity motion-reduce:transition-none group-hover:opacity-100 group-focus-visible:opacity-100">
              <Camera aria-hidden="true" className="size-4" />
            </span>
          </button>

          <div className="min-w-0 max-w-full">
            <p className="text-xs font-medium text-primary">{roleLabel}</p>
            <p className="mt-0.5 truncate text-lg font-semibold text-foreground">{nombreCompleto}</p>
            <div className="mt-2 flex flex-wrap gap-2 text-xs text-muted-foreground">
              <span className="inline-flex max-w-full items-center gap-1.5 rounded-full border border-border bg-muted px-2.5 py-0.5 tabular-nums">
                <UserRound aria-hidden="true" className="size-3.5 shrink-0 text-primary" />
                <span className="truncate">DNI {dni || 'sin informar'}</span>
              </span>
              <span className="inline-flex max-w-full items-center gap-1.5 rounded-full border border-border bg-muted px-2.5 py-0.5">
                <Mail aria-hidden="true" className="size-3.5 shrink-0 text-primary" />
                <span className="truncate">{email || 'Email sin informar'}</span>
              </span>
            </div>
          </div>
        </div>

        <div className="flex flex-wrap items-center gap-2 shrink-0">
          <Button type="button" variant="outline" size="sm" onClick={onSelectFotoPerfil}>
            <Camera aria-hidden="true" />
            Cambiar foto
          </Button>
          {fotoPerfilFile ? (
            <form onSubmit={onSubmit}>
              <Button type="submit" disabled={loadingUsername} className="gap-2">
                {loadingUsername ? (
                  <Loader2 aria-hidden="true" className="size-4 animate-spin" />
                ) : (
                  <Save aria-hidden="true" className="size-4" />
                )}
                {loadingUsername ? 'Guardando…' : 'Guardar foto'}
              </Button>
            </form>
          ) : null}
        </div>
      </div>

      <input
        ref={fileInputRef}
        id="foto-perfil"
        name="foto_perfil"
        type="file"
        accept="image/*"
        className="hidden"
        onChange={onFotoPerfilChange}
      />
    </section>
  );
}
