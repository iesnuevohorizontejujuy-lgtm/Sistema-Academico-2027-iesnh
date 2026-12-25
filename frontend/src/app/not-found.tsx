import Link from 'next/link';
import { Home } from 'lucide-react';

export default function NotFound() {
  return (
    <main id="contenido-principal" tabIndex={-1} className="flex min-h-screen items-center justify-center bg-background px-4">
      <section className="w-full max-w-lg rounded-2xl border bg-card p-10 text-center shadow-sm">
        <p className="text-sm font-semibold uppercase tracking-widest text-primary">Error 404</p>
        <h1 className="mt-3 text-4xl font-extrabold text-foreground">Página no encontrada</h1>
        <p className="mt-4 text-muted-foreground">
          La sección solicitada no existe o ya no está disponible en el sga.
        </p>
        <Link
          href="/sga"
          className="mt-8 inline-flex items-center gap-2 rounded-lg bg-primary px-5 py-3 font-semibold text-primary-foreground transition-opacity hover:opacity-90"
        >
          <Home size={18} />
          Volver al sga
        </Link>
      </section>
    </main>
  );
}
