import { Skeleton } from '@/components/ui/skeleton';

export default function StudentAreaLoading() {
  return (
    <div
      className="mx-auto w-full max-w-[1160px] space-y-6 pb-10 pt-2"
      aria-label="Cargando contenido académico"
    >
      <section className="rounded-[20px] border border-border bg-card p-5 shadow-2xs sm:p-6">
        <div className="flex flex-wrap items-start justify-between gap-4">
          <div className="space-y-2">
            <Skeleton className="h-3.5 w-48" />
            <Skeleton className="h-8 w-full max-w-md" />
            <Skeleton className="h-4 w-60" />
          </div>
          <Skeleton className="h-9 w-52 rounded-full" />
        </div>
        <div className="mt-5 grid gap-4 border-t border-border pt-5 md:grid-cols-12 md:items-center">
          <div className="space-y-2 md:col-span-8">
            <div className="flex justify-between">
              <Skeleton className="h-4 w-44" />
              <Skeleton className="h-4 w-10" />
            </div>
            <Skeleton className="h-3 w-full rounded-full" />
          </div>
          <div className="flex md:col-span-4 md:justify-end">
            <Skeleton className="h-16 w-48 rounded-xl" />
          </div>
        </div>
      </section>

      <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <div className="space-y-6 lg:col-span-7">
          <Skeleton className="h-64 rounded-[20px]" />
          <Skeleton className="h-28 rounded-[20px]" />
          <Skeleton className="h-24 rounded-[20px]" />
        </div>
        <div className="space-y-6 lg:col-span-5">
          <Skeleton className="h-72 rounded-[20px]" />
          <Skeleton className="h-60 rounded-[20px]" />
        </div>
      </div>
    </div>
  );
}
