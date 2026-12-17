import { Skeleton } from '@/components/ui/skeleton';

export default function StudentAreaLoading() {
    return (
        <div className="mx-auto w-full max-w-7xl space-y-6 pb-12" aria-label="Cargando contenido académico">
            <section className="rounded-2xl border border-border bg-card p-6 shadow-sm">
                <Skeleton className="h-3 w-32" />
                <Skeleton className="mt-4 h-9 w-full max-w-md" />
                <Skeleton className="mt-3 h-4 w-full max-w-2xl" />
                <div className="mt-7 grid gap-4 sm:grid-cols-3">
                    {Array.from({ length: 3 }, (_, index) => (
                        <Skeleton key={index} className="h-20 rounded-xl" />
                    ))}
                </div>
            </section>
            <section className="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                {Array.from({ length: 6 }, (_, index) => (
                    <Skeleton key={index} className="h-48 rounded-2xl" />
                ))}
            </section>
        </div>
    );
}
