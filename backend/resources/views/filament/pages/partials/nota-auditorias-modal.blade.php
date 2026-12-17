<div class="space-y-3 text-sm">
    @forelse ($auditorias as $item)
        <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
            <div class="flex items-center justify-between gap-2">
                <span class="font-semibold">{{ $item->origen }}</span>
                <span class="text-xs text-gray-500">
                    {{ $item->actor?->name ?? 'Sistema' }} · {{ $item->created_at?->format('d/m/Y H:i:s') }}
                </span>
            </div>
            <div class="mt-1">
                <span>Anterior: {{ $item->condicion_anterior ?? '-' }} ({{ $item->nota_anterior ?? '-' }})</span>
                <span> → </span>
                <span>Nueva: {{ $item->condicion_nueva ?? '-' }} ({{ $item->nota_nueva ?? '-' }})</span>
            </div>
            @if ($item->motivo)
                <p class="mt-1 text-xs text-gray-600">Motivo: {{ $item->motivo }}</p>
            @endif
        </div>
    @empty
        <p class="text-gray-500">Sin movimientos registrados para esta materia.</p>
    @endforelse
</div>
