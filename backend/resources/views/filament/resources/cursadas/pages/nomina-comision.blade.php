<x-filament-panels::page>
    @php
        $comision = $this->detalleComision;
        $tecnicatura = $comision->curso->carrera?->nombre;
        $tecnicatura = $tecnicatura ? preg_replace('/^\s*TEC\.\s*SUP\.\s+EN\s+/iu', '', $tecnicatura) : null;
    @endphp

    <div class="nomina-comision">

        <section class="nomina-comision__resumen" aria-label="Información de la comisión">
            <div class="nomina-comision__dato">
                <x-filament::icon icon="heroicon-o-book-open" />
                <div><span>Espacio curricular</span><strong>{{ $comision->materia->nombre }}</strong></div>
            </div>
            <div class="nomina-comision__dato">
                <x-filament::icon icon="heroicon-o-user-group" />
                <div><span>Curso y división</span><strong>{{ $comision->curso->modulo?->nombre }} · {{ $comision->curso->nombre }}</strong></div>
            </div>
            <div class="nomina-comision__dato">
                <x-filament::icon icon="heroicon-o-calendar-days" />
                <div><span>Ciclo lectivo</span><strong>{{ $comision->curso->ciclo_lectivo }}</strong></div>
            </div>
            <div class="nomina-comision__dato">
                <x-filament::icon icon="heroicon-o-academic-cap" />
                <div><span>Tecnicatura</span><strong>{{ $tecnicatura ?: 'Sin tecnicatura asignada' }}</strong></div>
            </div>
        </section>

        <div class="nomina-comision-tabla">
            {{ $this->table }}
        </div>
    </div>

    <style>
        .nomina-comision { display: grid; gap: 1.5rem; }
        .nomina-comision__resumen { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); background: white; border: 1px solid #e5e7eb; border-radius: .85rem; box-shadow: 0 1px 3px rgb(15 23 42 / .06); padding: 1.2rem .5rem; }
        .nomina-comision__dato { display: flex; align-items: center; gap: .85rem; min-width: 0; padding: .25rem 1.1rem; }
        .nomina-comision__dato + .nomina-comision__dato { border-left: 1px solid #e5e7eb; }
        .nomina-comision__dato > svg { width: 1.5rem; height: 1.5rem; flex: none; color: #64748b; }
        .nomina-comision__dato div { display: grid; gap: .25rem; min-width: 0; }
        .nomina-comision__dato span { color: #64748b; font-size: .8rem; }
        .nomina-comision__dato strong { color: #0f172a; font-size: .9rem; overflow-wrap: anywhere; }
        .nomina-comision__dato .nomina-comision__estado { border-radius: 9999px; padding: .2rem .7rem; width: fit-content; background: #f1f5f9; color: #475569; font-size: .78rem; }
        .nomina-comision__dato .nomina-comision__estado--activa { background: #dcfce7; color: #166534; }
        .nomina-comision-tabla .nomina-comision__fila-editable { cursor: pointer; }
        .nomina-comision-tabla .fi-ta-row { transition: background-color .15s ease; }
        .nomina-comision-tabla .fi-ta-row:hover { background-color: rgb(14 165 233 / .07); }
        .dark .nomina-comision__resumen { background: #18181b; border-color: #3f3f46; box-shadow: none; }
        .dark .nomina-comision__dato + .nomina-comision__dato { border-color: #3f3f46; }
        .dark .nomina-comision__dato span, .dark .nomina-comision__dato > svg { color: #a1a1aa; }
        .dark .nomina-comision__dato strong { color: #f4f4f5; }
        .dark .nomina-comision__dato .nomina-comision__estado { background: #3f3f46; color: #e4e4e7; }
        .dark .nomina-comision__dato .nomina-comision__estado--activa { background: #14532d; color: #bbf7d0; }
        .dark .nomina-comision-tabla .fi-ta-row:hover { background-color: rgb(56 189 248 / .1); }
        @media (max-width: 767px) {
            .nomina-comision__resumen { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem 0; }
            .nomina-comision__dato:nth-child(3) { border-left: 0; }
        }
        @media (max-width: 400px) {
            .nomina-comision__resumen { grid-template-columns: 1fr; }
            .nomina-comision__dato + .nomina-comision__dato { border-left: 0; }
        }
    </style>
</x-filament-panels::page>
