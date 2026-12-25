'use client';

import Image from 'next/image';
import { useActionState, useState } from 'react';
import { AlertCircle, Eye, EyeOff, Loader2, ShieldCheck } from 'lucide-react';
import { changePasswordAction } from '../actions';

export default function ChangePasswordPage() {
  const [state, formAction, isPending] = useActionState(
    changePasswordAction,
    undefined,
  );

  return (
    <main id="contenido-principal" tabIndex={-1} className="flex min-h-screen flex-col items-center justify-center bg-background p-4 sm:p-8">
      <article className="flex w-full max-w-md flex-col gap-6 rounded-[20px] border border-border-strong/70 bg-card p-6 shadow-sm sm:p-8">
        <header className="flex flex-col items-center gap-3 text-center">
          <span className="flex size-16 items-center justify-center overflow-hidden rounded-full bg-white p-1 shadow-2xs ring-1 ring-border">
            <Image
              src="/IsnhLogo.png"
              width={64}
              height={64}
              alt="Emblema institucional IESNH"
              className="object-contain"
              priority
            />
          </span>
          <div className="space-y-1">
            <h1 className="font-display text-[28px] leading-9 text-primary">
              Creá una contraseña segura
            </h1>
            <p className="text-sm leading-5 text-muted-foreground">
              Como ingresaste con una clave provisoria, debés reemplazarla antes de usar el SGA.
            </p>
          </div>
        </header>

        {state?.error && (
          <div
            role="alert"
            className="flex items-start gap-2.5 rounded-xl bg-error-container px-4 py-3 text-sm text-on-error-container"
          >
            <AlertCircle aria-hidden="true" className="mt-0.5 size-4 shrink-0" />
            <p>{state.error}</p>
          </div>
        )}

        <form action={formAction} className="flex flex-col gap-4">
          <PasswordField
            id="current_password"
            label="Contraseña provisoria actual"
            autoComplete="current-password"
          />
          <PasswordField
            id="password"
            label="Nueva contraseña"
            autoComplete="new-password"
          />
          <PasswordField
            id="password_confirmation"
            label="Confirmar nueva contraseña"
            autoComplete="new-password"
          />

          <p className="rounded-xl bg-muted px-4 py-3 text-xs leading-5 text-muted-foreground">
            Usá al menos 8 caracteres, distintos a tu clave actual y a tu DNI/usuario.
          </p>

          <button
            type="submit"
            disabled={isPending}
            className="mt-1 inline-flex h-11 w-full items-center justify-center gap-2 rounded-full bg-primary px-6 text-sm font-semibold text-primary-foreground transition-colors hover:bg-primary-container focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-ring/40 disabled:pointer-events-none disabled:opacity-60 dark:hover:bg-primary/90"
          >
            {isPending ? (
              <Loader2 aria-hidden="true" className="size-4 animate-spin" />
            ) : (
              <ShieldCheck aria-hidden="true" className="size-4" />
            )}
            {isPending ? 'Guardando…' : 'Guardar y continuar'}
          </button>
        </form>
      </article>
    </main>
  );
}

interface PasswordFieldProps {
  id: string;
  label: string;
  autoComplete: 'current-password' | 'new-password';
}

function PasswordField({ id, label, autoComplete }: PasswordFieldProps) {
  const [visible, setVisible] = useState(false);

  return (
    <div className="flex flex-col gap-1.5">
      <label htmlFor={id} className="text-xs font-semibold text-foreground">
        {label}
      </label>
      <div className="relative">
        <input
          id={id}
          name={id}
          type={visible ? 'text' : 'password'}
          autoComplete={autoComplete}
          required
          minLength={id === 'current_password' ? undefined : 8}
          className="h-11 w-full rounded-[10px] border border-input bg-card pl-4 pr-12 text-sm text-foreground outline-none transition-colors focus-visible:border-secondary focus-visible:ring-[3px] focus-visible:ring-secondary/20"
        />
        <button
          type="button"
          onClick={() => setVisible((prev) => !prev)}
          aria-label={visible ? 'Ocultar contraseña' : 'Mostrar contraseña'}
          className="absolute right-2 top-1/2 inline-flex size-8 -translate-y-1/2 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
        >
          {visible ? <EyeOff aria-hidden="true" className="size-[18px]" /> : <Eye aria-hidden="true" className="size-[18px]" />}
        </button>
      </div>
    </div>
  );
}
