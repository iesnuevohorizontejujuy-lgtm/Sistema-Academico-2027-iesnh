'use client';

import Image from 'next/image';
import { useActionState } from 'react';
import { AlertCircle, KeyRound, Loader2, ShieldCheck } from 'lucide-react';
import { changePasswordAction } from '../actions';

export default function ChangePasswordPage() {
  const [state, formAction, isPending] = useActionState(
    changePasswordAction,
    undefined,
  );

  return (
    <main className="flex min-h-screen items-center justify-center bg-surface-subtle px-4 py-10">
      <section className="w-full max-w-lg rounded-2xl border border-border bg-card p-6 sm:p-8">
        <div className="mb-7 flex items-center justify-between gap-4">
          <div className="flex items-center gap-3">
            <div className="flex size-11 items-center justify-center overflow-hidden rounded-xl border bg-white">
              <Image src="/IsnhLogo.png" width={44} height={44} alt="Logo del IES Nuevo Horizonte" />
            </div>
            <div>
              <p className="text-sm font-semibold">IES Nuevo Horizonte</p>
              <p className="text-xs text-muted-foreground">Sistema de Gestión Académica</p>
            </div>
          </div>
          <div className="flex size-10 items-center justify-center rounded-full bg-primary/10 text-primary">
            <ShieldCheck aria-hidden="true" className="size-5" />
          </div>
        </div>

        <h1 className="text-2xl font-semibold tracking-tight">Creá una contraseña segura</h1>
        <p className="mt-2 text-sm leading-6 text-muted-foreground">
          Como ingresaste con una clave provisoria, debés reemplazarla antes de usar el SGA.
          No utilices tu DNI como nueva contraseña.
        </p>

        {state?.error && (
          <div role="alert" className="mt-6 flex gap-3 rounded-xl border border-destructive/25 bg-destructive/10 p-4 text-sm text-destructive">
            <AlertCircle aria-hidden="true" className="mt-0.5 size-5 shrink-0" />
            <p>{state.error}</p>
          </div>
        )}

        <form action={formAction} className="mt-7 space-y-5">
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

          <p className="rounded-xl bg-surface-subtle border border-border px-4 py-3 text-xs leading-5 text-muted-foreground">
            Usá al menos 8 caracteres, distintos a tu clave actual y a tu DNI/usuario.
          </p>

          <button
            type="submit"
            disabled={isPending}
            className="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl border border-primary bg-gradient-to-t from-primary to-primary/90 px-4 text-sm font-semibold text-primary-foreground transition-all hover:brightness-105 focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-ring/30 disabled:pointer-events-none disabled:opacity-60"
          >
            {isPending ? <Loader2 aria-hidden="true" className="size-4 animate-spin" /> : <ShieldCheck aria-hidden="true" className="size-4" />}
            {isPending ? 'Guardando…' : 'Guardar y continuar'}
          </button>
        </form>
      </section>
    </main>
  );
}

interface PasswordFieldProps {
  id: string;
  label: string;
  autoComplete: 'current-password' | 'new-password';
}

function PasswordField({ id, label, autoComplete }: PasswordFieldProps) {
  return (
    <div className="space-y-2">
      <label htmlFor={id} className="text-sm font-medium">{label}</label>
      <div className="relative">
        <KeyRound aria-hidden="true" className="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
        <input
          id={id}
          name={id}
          type="password"
          autoComplete={autoComplete}
          required
          minLength={id === 'current_password' ? undefined : 8}
          className="h-11 w-full rounded-xl border border-input bg-card pl-10 pr-3 text-sm outline-none transition-colors focus-visible:border-primary focus-visible:ring-3 focus-visible:ring-primary/20"
        />
      </div>
    </div>
  );
}
