<div style="display: grid; gap: 1.25rem">
    <dl style="display: grid; gap: 0.75rem">
        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 0.5rem">
            <dt>Matrícula</dt>
            <dd>
                <x-filament::badge :color="$inscripcion->matricula_pagada ? 'success' : 'gray'">
                    {{ $inscripcion->matricula_pagada ? 'Pagada' : 'Sin pago registrado' }}
                </x-filament::badge>
            </dd>
        </div>
        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 0.5rem">
            <dt>Práctica profesionalizante</dt>
            <dd>
                <x-filament::badge :color="$inscripcion->practica_profesional_pagada ? 'success' : 'gray'">
                    {{ $inscripcion->practica_profesional_pagada ? 'Pagada' : 'Sin pago registrado' }}
                </x-filament::badge>
            </dd>
        </div>
    </dl>

    <section aria-label="Cuotas" style="display: grid; gap: 0.5rem">
        <h3 style="font-weight: 600">Cuotas</h3>
        @if ($cuotas->isEmpty())
            <p>Sin datos de cuotas para esta inscripción.</p>
        @else
            <dl style="display: grid; gap: 0.5rem">
                @foreach ($cuotas as $numero => $pagada)
                    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 0.5rem">
                        <dt>
                            Cuota {{ $numero }}
                            @isset($mesesPorCuota[$numero])
                                · {{ $mesesPorCuota[$numero] }}
                            @endisset
                        </dt>
                        <dd>
                            <x-filament::badge :color="$pagada === true ? 'success' : 'gray'">
                                {{ match ($pagada) {
                                    true => 'Pagada',
                                    false => 'Sin pago registrado',
                                    default => 'Sin datos',
                                } }}
                            </x-filament::badge>
                        </dd>
                    </div>
                @endforeach
            </dl>
        @endif
    </section>
</div>
