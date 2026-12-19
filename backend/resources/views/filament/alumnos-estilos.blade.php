<style>
    #fi-main-content {
        --margen-alumnos: -0.5rem;
    }

    #fi-main-content .fi-resource-list-records-page .fi-ta-ctn,
    #fi-main-content .fi-resource-edit-record-page .fi-page-content {
        margin-inline: var(--margen-alumnos);
    }

    @media (min-width: 48rem) {
        #fi-main-content {
            --margen-alumnos: -0.75rem;
        }
    }

    @media (min-width: 64rem) {
        #fi-main-content {
            --margen-alumnos: -1rem;
        }
    }

    @media (min-width: 96rem) {
        #fi-main-content {
            max-width: calc((100% + var(--container-7xl, 80rem)) / 2);
        }
    }
</style>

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
