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
        padding: 0.55rem 0.3rem;
    }

    .inspection-table-exterior th:first-child,
    .inspection-table-exterior td:first-child {
        width: 32%;
        text-align: center;
        font-weight: 600;
    }

    .inspection-table-exterior th.paint-col,
    .inspection-table-exterior td.paint-col {
        width: 22.666%;
        text-align: center;
    }

    /* 5 columns: part + 4 interior paint options */
    .inspection-table-interior th:first-child,
    .inspection-table-interior td:first-child {
        width: 28%;
        text-align: center;
        font-weight: 600;
    }

    .inspection-table-interior th.paint-col,
    .inspection-table-interior td.paint-col {
        width: 18%;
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

    .part-diagram-img {
        display: block;
        width: 72px;
        height: 72px;
        max-width: 100%;
        object-fit: contain;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 3px;
        margin: 0 auto;
    }

    .inspection-table thead th {
        font-size: 0.78rem;
        line-height: 1.2;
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
        width: 1.3rem;
        height: 1.3rem;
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
            padding: 0.3rem 0.12rem;
            font-size: 0.72rem;
        }

        .inspection-table thead th {
            font-size: 0.62rem;
            padding: 0.28rem 0.1rem;
            line-height: 1.15;
        }

        .inspection-table-exterior th:first-child,
        .inspection-table-exterior td:first-child {
            width: 34%;
        }

        .inspection-table-interior th:first-child,
        .inspection-table-interior td:first-child {
            width: 30%;
        }

        .inspection-table-interior th.paint-col,
        .inspection-table-interior td.paint-col {
            width: 17.5%;
        }

        .part-label-text {
            font-size: 0.68rem;
        }

        .part-diagram-img {
            width: 56px;
            height: 56px;
            border-radius: 8px;
            padding: 2px;
        }

        .inspection-table .form-check-input {
            width: 1.15rem;
            height: 1.15rem;
        }

        .paint-option-label {
            min-height: 38px;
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

    @media (min-width: 577px) {
        .part-diagram-img {
            width: 80px;
            height: 80px;
        }
    }
</style>
