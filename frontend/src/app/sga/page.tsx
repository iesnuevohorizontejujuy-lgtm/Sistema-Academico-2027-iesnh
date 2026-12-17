'use client';

import { useActionState } from 'react';
import Image from 'next/image';
import { AlertCircle, ArrowRight, GraduationCap, Loader2, LockKeyhole, UserRound } from 'lucide-react';
import { loginAction } from './actions';

export default function SgaLogin() {
  const [state, formAction, isPending] = useActionState(loginAction, undefined);

  return (
    <main id="contenido-principal" className="grid min-h-screen bg-background lg:grid-cols-[minmax(0,1.1fr)_minmax(420px,0.9fr)]">
      <section className="relative hidden overflow-hidden bg-slate-950 px-12 py-14 text-white lg:flex lg:flex-col lg:justify-between">
        <div className="absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(37,99,235,0.28),transparent_45%)]" />
        <div className="relative flex items-center gap-3">
          <div className="flex size-11 items-center justify-center overflow-hidden rounded-xl bg-white shadow-sm">
            <Image src="/IsnhLogo.png" width={44} height={44} alt="Logo del IES Nuevo Horizonte" />
          </div>
          <div>
            <p className="text-sm font-semibold">IES Nuevo Horizonte</p>
            <p className="text-xs text-slate-400">Sistema institucional</p>
          </div>
        </div>

        <div className="relative max-w-xl">
          <div className="mb-6 flex size-12 items-center justify-center rounded-xl border border-white/10 bg-white/10">
            <GraduationCap aria-hidden="true" className="size-6" />
          </div>
          <p className="mb-3 text-sm font-semibold uppercase tracking-[0.18em] text-blue-300">SGA</p>
          <h1 className="text-4xl font-semibold leading-tight tracking-tight xl:text-5xl">
            Gestión académica clara, segura y centralizada.
          </h1>
          <p className="mt-5 max-w-lg text-base leading-7 text-slate-300">
            Accedé a cursadas, inscripciones, evaluaciones y documentación desde un único entorno para alumnos y docentes.
          </p>
        </div>

        <p className="relative text-xs text-slate-500">IESNH · Plataforma académica</p>
      </section>

      <section className="flex min-h-screen items-center justify-center px-5 py-10 sm:px-8 lg:px-12">
        <div className="w-full max-w-md">
          <div className="mb-9 flex items-center gap-3 lg:hidden">
            <div className="flex size-10 items-center justify-center overflow-hidden rounded-lg border bg-white">
              <Image src="/IsnhLogo.png" width={40} height={40} alt="Logo del IES Nuevo Horizonte" />
            </div>
            <div>
              <p className="text-sm font-semibold">SGA</p>
              <p className="text-xs text-muted-foreground">IES Nuevo Horizonte</p>
            </div>
          </div>

          <div className="mb-8">
            <p className="text-sm font-semibold text-primary">Sistema de Gestión Académica</p>
            <h2 className="mt-2 text-3xl font-semibold tracking-tight">Iniciar sesión</h2>
            <p className="mt-2 text-sm leading-6 text-muted-foreground">
              Ingresá con las credenciales provistas por la institución.
            </p>
          </div>

          {state?.error && (
            <div role="alert" className="mb-6 flex gap-3 rounded-xl border border-destructive/25 bg-destructive/10 p-4 text-sm text-destructive">
              <AlertCircle aria-hidden="true" className="mt-0.5 size-5 shrink-0" />
              <p>{state.error}</p>
            </div>
          )}

          <form action={formAction} className="space-y-5">
            <div className="space-y-2">
              <label htmlFor="login" className="text-sm font-medium">Usuario o DNI</label>
              <div className="relative">
                <UserRound aria-hidden="true" className="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                <input
                  id="login"
                  type="text"
                  name="login"
                  autoComplete="username"
                  required
                  className="h-11 w-full rounded-xl border border-input bg-card pl-10 pr-3 text-sm outline-none transition-colors placeholder:text-muted-foreground focus-visible:border-primary focus-visible:ring-3 focus-visible:ring-primary/20"
                  placeholder="Ingresá tu usuario"
                />
              </div>
            </div>

            <div className="space-y-2">
              <label htmlFor="password" className="text-sm font-medium">Contraseña</label>
              <div className="relative">
                <LockKeyhole aria-hidden="true" className="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                <input
                  id="password"
                  type="password"
                  name="password"
                  autoComplete="current-password"
                  required
                  className="h-11 w-full rounded-xl border border-input bg-card pl-10 pr-3 text-sm outline-none transition-colors placeholder:text-muted-foreground focus-visible:border-primary focus-visible:ring-3 focus-visible:ring-primary/20"
                  placeholder="Ingresá tu contraseña"
                />
              </div>
              <p className="text-xs leading-5 text-muted-foreground">
                En el primer ingreso, el usuario y la contraseña corresponden a tu DNI.
              </p>
            </div>

            <button
              type="submit"
              disabled={isPending}
              className="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl border border-primary bg-gradient-to-t from-primary to-primary/90 px-4 text-sm font-semibold text-primary-foreground transition-all hover:brightness-105 focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-ring/30 disabled:pointer-events-none disabled:opacity-60"
            >
              {isPending ? <Loader2 aria-hidden="true" className="size-4 animate-spin" /> : <ArrowRight aria-hidden="true" className="size-4" />}
              {isPending ? 'Ingresando…' : 'Ingresar al SGA'}
            </button>
          </form>

          <p className="mt-8 border-t pt-5 text-center text-xs text-muted-foreground">
            Si no podés acceder, comunicate con Secretaría Académica.
          </p>
        </div>
      </section>
    </main>
  );
}
