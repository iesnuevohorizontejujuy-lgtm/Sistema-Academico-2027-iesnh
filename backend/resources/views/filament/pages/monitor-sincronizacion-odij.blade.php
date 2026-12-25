<x-filament-panels::page>
    @if ($fechaPendiente = $this->fechaPendiente())
        <div class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-100">
            Próxima fecha pendiente de inscripciones: <strong>{{ \Carbon\CarbonImmutable::parse($fechaPendiente)->format('d/m/Y') }}</strong>.
            Se intentará procesar después de una actualización de pagos completada. Revisá los eventos si una fecha requiere atención.
        </div>
    @endif
    {{ $this->table }}
</x-filament-panels::page>
