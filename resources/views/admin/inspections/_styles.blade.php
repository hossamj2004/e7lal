<style>
    /* Keep paint table as a real table that fits the viewport — no inner horizontal scroll */
    .paint-table-wrap {
        overflow-x: hidden;
        width: 100%;
        max-width: 100%;
    }

    .inspection-table {
        table-layout: fixed;
        width: 100%;
        max-width: 100%;
        margin-bottom: 0;
    }

    .inspection-table th,
    .inspection-table td {
        word-wrap: break-word;
        overflow-wrap: anywhere;
        vertical-align: middle;
        padding: 0.55rem 0.35rem;
    }

    .inspection-table th:first-child,
    .inspection-table td:first-child {
        width: 32%;
        text-align: right;
        font-weight: 600;
    }

    .inspection-table th.paint-col,
    .inspection-table td.paint-col {
        width: 22.666%;
        text-align: center;
    }

    .part-label-cell {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.35rem;
        text-align: center;
        max-width: 100%;
    }

    .part-label-text {
        font-size: 0.82rem;
        line-height: 1.25;
        font-weight: 700;
        word-break: break-word;
    }

    .part-diagram {
        display: block;
        line-height: 0;
        max-width: 100%;
    }

    .part-diagram svg {
        display: block;
        width: 64px;
        height: auto;
        max-width: 100%;
        margin: 0 auto;
    }

    .inspection-table thead th {
        font-size: 0.82rem;
        line-height: 1.25;
        font-weight: 700;
        white-space: normal;
    }

    .paint-option-label {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 44px;
        width: 100%;
        margin: 0;
        cursor: pointer;
    }

    .inspection-table .form-check-input {
        width: 1.35rem;
        height: 1.35rem;
        margin: 0;
        cursor: pointer;
        flex-shrink: 0;
    }

    .inspection-table tbody tr:hover { background: #f8fafb; }

    .bulk-select {
        display: flex;
        flex-wrap: wrap;
        gap: 0.4rem;
        width: 100%;
        max-width: 100%;
    }

    .bulk-select .bulk-btn {
        font-size: 0.8rem;
        white-space: normal;
        text-align: center;
        line-height: 1.25;
        flex: 1 1 auto;
    }

    .section-toolbar {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: flex-start;
        gap: 0.75rem;
        margin-bottom: 0.85rem;
        max-width: 100%;
    }

    .mechanical-item { background: #fff; max-width: 100%; }

    .mechanical-item .btn {
        white-space: normal;
    }

    .sticky-actions {
        position: sticky;
        bottom: 0;
        background: rgba(248, 249, 250, 0.95);
        padding: 12px 0;
        z-index: 10;
        border-top: 1px solid #e9ecef;
        max-width: 100%;
    }

    .sticky-actions .btn {
        max-width: 100%;
    }

    /* Report / list tables */
    .report-table,
    .list-table {
        table-layout: fixed;
        width: 100%;
        max-width: 100%;
    }

    .report-table th,
    .report-table td,
    .list-table th,
    .list-table td {
        word-wrap: break-word;
        overflow-wrap: anywhere;
        white-space: normal;
        vertical-align: middle;
    }

    .report-table td:first-child {
        width: 52%;
    }

    .report-table-wrap,
    .list-table-wrap {
        overflow-x: hidden;
        width: 100%;
        max-width: 100%;
    }

    @media (max-width: 576px) {
        .inspection-table th,
        .inspection-table td {
            padding: 0.4rem 0.2rem;
            font-size: 0.78rem;
        }

        .inspection-table thead th {
            font-size: 0.7rem;
            padding: 0.35rem 0.15rem;
        }

        .inspection-table th:first-child,
        .inspection-table td:first-child {
            width: 34%;
            font-size: 0.78rem;
            padding-inline: 0.2rem;
        }

        .part-label-text {
            font-size: 0.72rem;
        }

        .part-diagram svg {
            width: 56px;
        }

        .inspection-table .form-check-input {
            width: 1.25rem;
            height: 1.25rem;
        }

        .paint-option-label {
            min-height: 40px;
        }

        .bulk-select .bulk-btn {
            flex: 1 1 100%;
            font-size: 0.78rem;
            padding: 0.45rem 0.5rem;
        }

        .section-toolbar h6 {
            width: 100%;
        }

        .report-table th,
        .report-table td,
        .list-table th,
        .list-table td {
            padding: 0.45rem 0.35rem;
            font-size: 0.8rem;
        }

        .list-table .btn {
            padding: 0.2rem 0.4rem;
        }

        .share-url-group {
            flex-wrap: wrap;
        }

        .share-url-group .form-control,
        .share-url-group .btn {
            width: 100%;
            border-radius: 0.375rem !important;
        }
    }
</style>
