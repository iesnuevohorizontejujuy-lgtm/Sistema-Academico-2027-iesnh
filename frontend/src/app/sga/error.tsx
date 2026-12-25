'use client';

import { useEffect } from 'react';
import { LogIn, RefreshCw, TriangleAlert } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { logoutAction } from './actions';

interface SgaErrorProps {
    error: Error & { digest?: string };
    retry: () => void;
}

export default function SgaError({ error, retry }: SgaErrorProps) {
    useEffect(() => {
        console.error('Error no controlado en el SGA', error);
    }, [error]);

    return (
        <main id="contenido-principal" tabIndex={-1} className="flex min-h-[calc(100vh-4rem)] items-center justify-center px-4 py-12">
            <section className="w-full max-w-xl rounded-2xl border border-border bg-card p-6 text-center shadow-sm sm:p-10">
                <span className="mx-auto flex size-14 items-center justify-center rounded-full bg-destructive/10 text-destructive">
                    <TriangleAlert className="size-6" aria-hidden="true" />
                </span>
                <h1 className="mt-5 text-2xl font-bold text-foreground">No pudimos cargar esta sección</h1>
                <p className="mx-auto mt-3 max-w-md text-sm leading-6 text-muted-foreground">
                    Puede tratarse de un problema temporal de conexión o de una sesión vencida. Intentá nuevamente o volvé a iniciar sesión.
                </p>
                {error.digest ? (
                    <p className="mt-3 text-xs text-muted-foreground">Referencia: {error.digest}</p>
                ) : null}
                <div className="mt-7 flex flex-col justify-center gap-3 sm:flex-row">
                    <Button type="button" onClick={retry}>
                        <RefreshCw aria-hidden="true" />
                        Reintentar
                    </Button>
                    <form action={logoutAction}>
                        <Button type="submit" variant="outline" className="w-full">
                            <LogIn aria-hidden="true" />
                            Volver al acceso
                        </Button>
                    </form>
                </div>
            </section>
        </main>
    );
}
