@if ($getRecord()->estado === 'egresado')
    <x-filament::badge color="info">
        Egresado
    </x-filament::badge>
@else
    {!! $column->toEmbeddedHtml() !!}
@endif
