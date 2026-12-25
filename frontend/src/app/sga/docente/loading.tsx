import { Skeleton } from '@/components/ui/skeleton';

export default function TeacherAreaLoading() {
    return (
        <div className="space-y-6 pb-10 pt-2" aria-label="Cargando panel docente">
            <div className="space-y-2">
                <Skeleton className="h-8 w-64" />
                <Skeleton className="h-4 w-full max-w-md" />
            </div>

            <section className="grid grid-cols-2 gap-3 md:gap-4 lg:grid-cols-4">
                {Array.from({ length: 4 }, (_, index) => (
                    <div
                        key={index}
                        className="flex items-center justify-between gap-4 rounded-[20px] border border-border bg-card p-5 shadow-2xs"
                    >
                        <div className="min-w-0 flex-1 space-y-2">
                            <Skeleton className="h-3 w-24" />
                            <Skeleton className="h-7 w-12" />
                        </div>
                        <Skeleton className="size-10 shrink-0 rounded-full" />
                    </div>
                ))}
            </section>

            <section className="rounded-[20px] border border-border bg-card p-5 shadow-2xs">
                <div className="mb-5 flex items-center gap-3">
                    <Skeleton className="size-9 rounded-xl" />
                    <div className="space-y-1.5">
                        <Skeleton className="h-4 w-56" />
                        <Skeleton className="h-3 w-24" />
                    </div>
                </div>
                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    {Array.from({ length: 4 }, (_, index) => (
                        <Skeleton key={index} className="h-40 rounded-[20px]" />
                    ))}
                </div>
            </section>
        </div>
    );
}
