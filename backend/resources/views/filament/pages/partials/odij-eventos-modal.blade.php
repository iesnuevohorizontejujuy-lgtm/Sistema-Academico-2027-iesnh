<div class="space-y-3 text-sm">
    @forelse ($eventos as $evento)
        <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
            <div class="flex items-center justify-between gap-2">
                <span class="font-semibold uppercase">{{ $evento->nivel }}</span>
                <span class="text-xs text-gray-500">
                    {{ $evento->dni ? 'DNI: '.$evento->dni.' · ' : '' }}{{ $evento->created_at?->format('d/m/Y H:i:s') }}
                </span>
            </div>
            <p class="mt-1">{{ $evento->mensaje }}</p>
        </div>
    @empty
        <p class="text-gray-500">No se registraron advertencias ni errores en esta corrida.</p>
    @endforelse
</div>
