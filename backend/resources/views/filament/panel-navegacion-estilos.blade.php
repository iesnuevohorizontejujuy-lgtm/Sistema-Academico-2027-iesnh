<style>
    .fi-panel-admin .fi-topbar {
        background-color: transparent;
        box-shadow: none;
        border-bottom: 1px solid rgba(15, 23, 42, 0.07);
    }

    .dark .fi-panel-admin .fi-topbar {
        border-bottom-color: rgba(255, 255, 255, 0.07);
    }

    .fi-panel-admin #fi-main-sidebar {
        background-color: #fff;
        border-inline-end: 1px solid #e9eef3;
    }

    .dark .fi-panel-admin #fi-main-sidebar {
        background-color: #101318;
        border-inline-end-color: rgba(255, 255, 255, 0.07);
    }

    .fi-panel-admin #fi-main-sidebar .fi-sidebar-header {
        background-color: transparent;
        box-shadow: none;
    }

    .fi-panel-admin #fi-main-sidebar .fi-sidebar-item-has-url > .fi-sidebar-item-btn:hover {
        background-color: rgba(15, 23, 42, 0.04);
    }

    .dark .fi-panel-admin #fi-main-sidebar .fi-sidebar-item-has-url > .fi-sidebar-item-btn:hover {
        background-color: rgba(255, 255, 255, 0.05);
    }

    .fi-panel-admin #fi-main-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn {
        background-color: #eaf6fc;
    }

    .dark .fi-panel-admin #fi-main-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn {
        background-color: rgba(14, 165, 233, 0.12);
    }

    .fi-panel-admin #fi-main-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn > .fi-icon,
    .fi-panel-admin #fi-main-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn > .fi-sidebar-item-label {
        color: #0369a1;
    }

    .dark .fi-panel-admin #fi-main-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn > .fi-icon,
    .dark .fi-panel-admin #fi-main-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn > .fi-sidebar-item-label {
        color: #7dd3fc;
    }

    .fi-panel-admin .marca-sga {
        display: flex;
        align-items: center;
        gap: 0.625rem;
        max-inline-size: 100%;
        text-align: start;
    }

    .fi-panel-admin .marca-sga-emblema {
        flex: none;
        inline-size: 2.75rem;
        block-size: 2.75rem;
        border-radius: 50%;
        object-fit: contain;
    }

    .fi-panel-admin .marca-sga-texto {
        display: grid;
        gap: 0.25rem;
    }

    .fi-panel-admin .marca-sga-titulo {
        color: #0c4865;
        font-size: 0.9375rem;
        font-weight: 750;
        line-height: 1.2;
        letter-spacing: -0.015em;
    }

    .dark .fi-panel-admin .marca-sga-titulo {
        color: #f0f9ff;
    }

    .fi-panel-admin .marca-sga-institucion {
        color: #536374;
        font-size: 0.625rem;
        font-weight: 700;
        line-height: 1.2;
        letter-spacing: 0.11em;
        text-transform: uppercase;
    }

    .dark .fi-panel-admin .marca-sga-institucion {
        color: #a6b9cc;
    }

    .fi-panel-admin #fi-main-sidebar .fi-sidebar-nav {
        scrollbar-width: none;
    }

    .fi-panel-admin #fi-main-sidebar .fi-sidebar-nav::-webkit-scrollbar {
        display: none;
    }

    .fi-panel-admin .tippy-box[data-theme~='light'] {
        background-color: #111;
        color: #fff;
    }

    .fi-panel-admin .tippy-box[data-theme~='light'] > .tippy-arrow {
        color: #111;
    }

    .fi-panel-admin .tippy-box[data-theme~='light'][data-placement^='right'] > .tippy-arrow::before {
        border-right-color: #111;
    }

    .fi-panel-admin .tippy-box[data-theme~='light'][data-placement^='left'] > .tippy-arrow::before {
        border-left-color: #111;
    }

    .fi-panel-admin .tippy-box[data-theme~='light'][data-placement^='top'] > .tippy-arrow::before {
        border-top-color: #111;
    }

    .fi-panel-admin .tippy-box[data-theme~='light'][data-placement^='bottom'] > .tippy-arrow::before {
        border-bottom-color: #111;
    }

    @media (min-width: 64rem) {
        .fi-panel-admin.fi-body-has-navigation.fi-body-has-topbar:not(
            .fi-body-has-top-navigation,
            .fi-body-has-sidebar-collapsible-on-desktop,
            .fi-body-has-sidebar-fully-collapsible-on-desktop
        ) {
            & > .fi-topbar-ctn {
                margin-inline-start: var(--sidebar-width);
            }

            & .fi-topbar-start {
                display: none;
            }

            & #fi-main-sidebar {
                inset-block-start: 0;
                margin-block-start: calc(0px - var(--topbar-height));
                height: 100dvh;
            }

            & .fi-sidebar-header {
                display: flex;
            }

        }

        .fi-panel-admin.fi-body-has-navigation.fi-body-has-topbar.fi-body-has-sidebar-collapsible-on-desktop:not(.fi-body-has-top-navigation) {
            & > .fi-topbar-ctn {
                margin-inline-start: var(--sidebar-collapsed-width);
                transition: margin-inline-start 150ms ease-in;
            }

            &:has(#fi-main-sidebar.fi-sidebar-open) > .fi-topbar-ctn {
                margin-inline-start: var(--sidebar-width);
            }

            & .fi-topbar-start > a,
            & .fi-topbar-start > .fi-logo {
                display: none;
            }

            & .fi-layout > div:has(> #fi-main-sidebar) {
                flex: 0 0 var(--sidebar-collapsed-width);
                min-width: 0;
                transition: flex-basis 150ms ease-in;
            }

            & .fi-layout > div:has(> #fi-main-sidebar.fi-sidebar-open) {
                flex-basis: var(--sidebar-width);
            }

            & #fi-main-sidebar {
                inset-block-start: 0;
                margin-block-start: calc(0px - var(--topbar-height));
                height: 100dvh;
                width: 100%;
                transition: none;
            }

            & .fi-sidebar-header {
                display: flex;
                transition: padding-inline 150ms ease-in;
            }

            & #fi-main-sidebar:not(.fi-sidebar-open) .fi-sidebar-header {
                padding-inline: calc((var(--sidebar-collapsed-width) - 2.75rem) / 2);
            }

            & #fi-main-sidebar:not(.fi-sidebar-open) .fi-sidebar-header .fi-logo {
                margin-inline-start: 0;
            }

            & #fi-main-sidebar .fi-sidebar-header-logo-ctn {
                display: flex !important;
                min-width: 0;
                overflow: hidden;
            }

            & #fi-main-sidebar .marca-sga {
                gap: 0;
            }

            & #fi-main-sidebar .fi-sidebar-nav {
                padding-inline: 1rem;
                scrollbar-gutter: auto;
            }

            & #fi-main-sidebar .fi-sidebar-nav-groups {
                width: 100%;
                max-width: none;
                margin-inline: 0;
                gap: 1rem;
            }

            & #fi-main-sidebar .fi-sidebar-item-btn {
                justify-content: flex-start;
                padding-inline: 0.5rem;
                overflow: hidden;
            }

            & #fi-main-sidebar .fi-sidebar-group-btn {
                position: relative;
                display: flex !important;
                white-space: nowrap;
                overflow: hidden;
            }

            & #fi-main-sidebar .fi-sidebar-group-btn > * {
                transition: opacity 150ms ease-in, visibility 0s linear;
            }

            & #fi-main-sidebar:not(.fi-sidebar-open) .fi-sidebar-group-btn > * {
                opacity: 0;
                visibility: hidden;
                transition: opacity 150ms ease-in, visibility 0s linear 150ms;
            }

            & #fi-main-sidebar .fi-sidebar-group-btn::before {
                position: absolute;
                inset-inline-start: 1.0625rem;
                width: 0.375rem;
                height: 0.375rem;
                border-radius: 50%;
                background: currentColor;
                opacity: 0;
                transition: opacity 150ms ease-in;
                content: '';
            }

            & #fi-main-sidebar:not(.fi-sidebar-open) .fi-sidebar-group-btn::before {
                opacity: 0.45;
            }

            & #fi-main-sidebar .fi-sidebar-item-label,
            & #fi-main-sidebar .fi-sidebar-item-badge-ctn {
                display: block !important;
                min-width: 0;
                white-space: nowrap;
                opacity: 1;
                transition: opacity 150ms ease-in, visibility 0s linear;
            }

            & #fi-main-sidebar:not(.fi-sidebar-open) .fi-sidebar-item-label,
            & #fi-main-sidebar:not(.fi-sidebar-open) .fi-sidebar-item-badge-ctn {
                opacity: 0;
                visibility: hidden;
                transition: opacity 150ms ease-in, visibility 0s linear 150ms;
            }

            & #fi-main-sidebar .marca-sga-texto {
                max-width: 13rem;
                margin-inline-start: 0.625rem;
                overflow: hidden;
                white-space: nowrap;
                opacity: 1;
                transition: opacity 100ms ease, max-width 150ms ease-in, margin-inline-start 150ms ease-in;
            }

            & #fi-main-sidebar:not(.fi-sidebar-open) .marca-sga-texto {
                max-width: 0;
                margin-inline-start: 0;
                opacity: 0;
                transition-delay: 0ms;
            }

            & .fi-main-ctn {
                transition: none;
            }
        }
    }

    @layer base {
        @media (min-width: 64rem) and (prefers-reduced-motion: reduce) {
            .fi-panel-admin.fi-body-has-sidebar-collapsible-on-desktop > .fi-topbar-ctn,
            .fi-panel-admin.fi-body-has-sidebar-collapsible-on-desktop .fi-layout > div:has(> #fi-main-sidebar),
            .fi-panel-admin.fi-body-has-sidebar-collapsible-on-desktop #fi-main-sidebar .fi-sidebar-header,
            .fi-panel-admin.fi-body-has-sidebar-collapsible-on-desktop #fi-main-sidebar .fi-sidebar-group-btn > *,
            .fi-panel-admin.fi-body-has-sidebar-collapsible-on-desktop #fi-main-sidebar .fi-sidebar-group-btn::before,
            .fi-panel-admin.fi-body-has-sidebar-collapsible-on-desktop #fi-main-sidebar .fi-sidebar-item-label,
            .fi-panel-admin.fi-body-has-sidebar-collapsible-on-desktop #fi-main-sidebar .fi-sidebar-item-badge-ctn,
            .fi-panel-admin.fi-body-has-sidebar-collapsible-on-desktop #fi-main-sidebar .marca-sga-texto {
                transition-duration: 150ms !important;
            }
        }
    }
</style>
