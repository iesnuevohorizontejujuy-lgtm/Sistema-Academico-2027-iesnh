<style>
    #fi-main-content {
        --margen-recursos: -0.5rem;
    }

    #fi-main-content .fi-resource-list-records-page .fi-ta-ctn,
    #fi-main-content .fi-resource-create-record-page .fi-page-content,
    #fi-main-content .fi-resource-edit-record-page .fi-page-content,
    #fi-main-content .nomina-comision-tabla,
    #fi-main-content .nomina-comision__resumen {
        margin-inline: var(--margen-recursos);
    }

    @media (min-width: 48rem) {
        #fi-main-content {
            --margen-recursos: -0.75rem;
        }
    }

    @media (min-width: 64rem) {
        #fi-main-content {
            --margen-recursos: -1rem;
        }
    }

    @media (min-width: 96rem) {
        #fi-main-content:has(.fi-resource-list-records-page, .fi-resource-create-record-page, .fi-resource-edit-record-page, .nomina-comision-tabla) {
            max-width: calc((100% + var(--container-7xl, 80rem)) / 2);
        }
    }
    .fi-ta-row.historia-academica-editable {
        cursor: pointer;
        transition: background-color 150ms ease;
    }

    .fi-ta-row.historia-academica-editable:hover {
        background-color: rgb(14 165 233 / 0.08);
    }

    .dark .fi-ta-row.historia-academica-editable:hover {
        background-color: rgb(56 189 248 / 0.12);
    }
</style>
