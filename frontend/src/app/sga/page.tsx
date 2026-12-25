'use client';

import { useActionState, useState } from 'react';
import Image from 'next/image';
import { AlertCircle, Eye, EyeOff, Loader2 } from 'lucide-react';
import { BrandSplashLoader } from '@/components/brand-splash-loader';
import { loginAction } from './actions';

export default function SgaLogin() {
  const [state, formAction, isPending] = useActionState(loginAction, undefined);
  const [showPassword, setShowPassword] = useState(false);

  return (
    <main
      id="contenido-principal"
      className="flex min-h-screen flex-col items-center justify-center bg-background p-4 sm:p-8"
    >
      {isPending ? <BrandSplashLoader overlay label="Ingresando al portal académico…" /> : null}
      <article className="sga-route-enter flex w-full max-w-md flex-col gap-6 rounded-[20px] border border-border-strong/70 bg-card p-6 shadow-sm sm:p-8">
        {/* Identidad institucional */}
        <header className="flex flex-col items-center gap-3 text-center">
          <span className="flex size-16 items-center justify-center overflow-hidden rounded-full bg-card p-1 shadow-2xs ring-1 ring-border">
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
              Iniciar sesión
            </h1>
            <p className="text-sm text-muted-foreground">
              Ingresá con tu DNI o usuario del IESNH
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

        {/* Formulario de acceso */}
        <form action={formAction} className="flex flex-col gap-4">
          <div className="flex flex-col gap-1.5">
            <label htmlFor="login" className="text-xs font-semibold text-foreground">
              Usuario o DNI
            </label>
            <input
              id="login"
              type="text"
              name="login"
              autoComplete="username"
              required
              placeholder="Ej. 40123456"
              className="h-11 w-full rounded-[10px] border border-input bg-card px-4 text-sm text-foreground outline-none transition-colors placeholder:text-muted-foreground focus-visible:border-secondary focus-visible:ring-[3px] focus-visible:ring-secondary/20"
            />
          </div>

          <div className="flex flex-col gap-1.5">
            <label htmlFor="password" className="text-xs font-semibold text-foreground">
              Contraseña
            </label>
            <div className="relative">
              <input
                id="password"
                type={showPassword ? 'text' : 'password'}
                name="password"
                autoComplete="current-password"
                required
                placeholder="Ingresá tu contraseña"
                className="h-11 w-full rounded-[10px] border border-input bg-card pl-4 pr-12 text-sm text-foreground outline-none transition-colors placeholder:text-muted-foreground focus-visible:border-secondary focus-visible:ring-[3px] focus-visible:ring-secondary/20"
              />
              <button
                type="button"
                onClick={() => setShowPassword((prev) => !prev)}
                aria-label={showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'}
                className="absolute right-2 top-1/2 inline-flex size-8 -translate-y-1/2 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
              >
                {showPassword ? (
                  <EyeOff aria-hidden="true" className="size-[18px]" />
                ) : (
                  <Eye aria-hidden="true" className="size-[18px]" />
                )}
              </button>
            </div>
            <p className="text-xs leading-5 text-muted-foreground">
              En el primer ingreso, el usuario y la contraseña corresponden a tu DNI.
            </p>
          </div>

          <button
            type="submit"
            disabled={isPending}
            className="mt-1 inline-flex h-11 w-full items-center justify-center gap-2 rounded-full bg-primary px-6 text-sm font-semibold text-primary-foreground transition-colors hover:bg-primary-container focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-ring/40 disabled:pointer-events-none disabled:opacity-60 dark:hover:bg-primary/90"
          >
            {isPending ? <Loader2 aria-hidden="true" className="size-4 animate-spin" /> : null}
            {isPending ? 'Ingresando…' : 'Ingresar al SGA'}
          </button>
        </form>

        {/* Ayuda institucional */}
        <footer className="flex flex-col items-center gap-1 border-t border-border pt-4 text-center">
          <p className="text-xs text-muted-foreground">
            ¿Primera vez en el sistema o no podés acceder? Comunicate con Alumnado.
          </p>
          <span className="text-xs font-medium text-secondary">
            alumnado@iesnh.edu.ar
          </span>
        </footer>
      </article>
    </main>
  );
}
