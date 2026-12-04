<style>
    .rkbu-filter-layout {
        display: grid;
        grid-template-columns: minmax(150px, 1.15fr) minmax(220px, 1.65fr) minmax(145px, .9fr) auto;
        align-items: end;
        gap: 12px;
    }

    .rkbu-filter-layout--admin {
        grid-template-columns: minmax(150px, 1.05fr) minmax(220px, 1.55fr) minmax(145px, .85fr) minmax(190px, 1.2fr) auto;
    }

    .rkbu-filter-layout--single {
        grid-template-columns: minmax(0, 1fr) auto;
    }

    .rkbu-filter-field {
        min-width: 0;
    }

    .rkbu-filter-actions {
        display: flex;
        flex-wrap: nowrap;
        align-items: end;
        gap: 8px;
    }

    @media (max-width: 1199.98px) {
        .rkbu-filter-layout:not(.rkbu-filter-layout--single),
        .rkbu-filter-layout--admin {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .rkbu-filter-layout:not(.rkbu-filter-layout--single) .rkbu-filter-actions,
        .rkbu-filter-layout--admin .rkbu-filter-actions {
            grid-column: 1 / -1;
        }
    }

    @media (max-width: 767.98px) {
        .rkbu-filter-layout,
        .rkbu-filter-layout--admin,
        .rkbu-filter-layout--single {
            grid-template-columns: minmax(0, 1fr);
        }

        .rkbu-filter-actions {
            grid-column: auto;
            flex-wrap: wrap;
        }
    }
</style>
