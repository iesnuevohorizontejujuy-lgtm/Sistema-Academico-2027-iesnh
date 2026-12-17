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

      <div className="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between max-w-2xl">
        <div className="flex min-w-0 items-center gap-4">
          <button
            type="button"
            onClick={onSelectFotoPerfil}
            className="group relative size-20 shrink-0 overflow-hidden rounded-2xl border border-border bg-surface-subtle text-muted-foreground outline-none transition-colors hover:border-primary/50 focus-visible:ring-3 focus-visible:ring-ring/25"
            aria-label="Cambiar foto de perfil"
          >
            {fotoPerfilPreview ? (
              <Image src={fotoPerfilPreview} alt="Foto de perfil" fill className="object-cover" unoptimized />
            ) : (
              <span className="flex size-full items-center justify-center">
                <UserRound aria-hidden="true" className="size-8" />
              </span>
            )}
            <span className="absolute inset-x-0 bottom-0 flex h-7 items-center justify-center bg-slate-950/70 text-white opacity-0 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100">
              <Camera aria-hidden="true" className="size-4" />
            </span>
          </button>

          <div className="min-w-0">
            <p className="text-xs font-medium text-primary">{roleLabel}</p>
            <p className="mt-0.5 truncate text-lg font-semibold text-foreground">{nombreCompleto}</p>
            <div className="mt-2 flex flex-wrap gap-2 text-xs text-muted-foreground">
              <span className="inline-flex items-center gap-1.5 rounded-full bg-surface-subtle border border-border px-2.5 py-0.5 tabular-nums">
                <UserRound aria-hidden="true" className="size-3.5 text-primary" />
                DNI {dni || 'sin informar'}
              </span>
              <span className="inline-flex items-center gap-1.5 rounded-full bg-surface-subtle border border-border px-2.5 py-0.5">
                <Mail aria-hidden="true" className="size-3.5 text-primary" />
                {email || 'Email sin informar'}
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
