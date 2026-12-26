@if ($animarNotificaciones)
<style>
    @layer base {
        [data-filament-notifications] .fi-no .fi-no-notification:not(.fi-inline) {
            /* Filament applies near-zero durations with !important in this layer. */
            animation-duration: 420ms !important;
            transition-duration: 220ms !important;
        }
    }

    [data-filament-notifications] .fi-no .fi-no-notification:not(.fi-inline) {
        transition-property: opacity, translate, scale;
        transition-timing-function: ease-out;
    }

    [data-filament-notifications] .fi-no .fi-no-notification:not(.fi-inline, .fi-transition-leave-start, .fi-transition-leave-end) {
        animation-name: entrada-notificacion-alumnos;
        animation-timing-function: ease-out;
        animation-fill-mode: backwards;
    }

    [data-filament-notifications] .fi-no .fi-no-notification:not(.fi-inline).fi-transition-enter-start {
        opacity: 1;
        translate: none;
    }

    [data-filament-notifications] .fi-no .fi-no-notification:not(.fi-inline).fi-transition-leave-end {
        opacity: 0;
        translate: 32px 0;
    }

    @keyframes entrada-notificacion-alumnos {
        from {
            opacity: 0;
            translate: 32px 0;
        }

        to {
            opacity: 1;
            translate: 0 0;
        }
    }
</style>
@endif
