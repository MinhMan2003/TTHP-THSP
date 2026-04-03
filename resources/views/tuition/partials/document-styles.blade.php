<style>
    @page {
        size: A4;
        margin: 14mm 12mm 16mm;
    }

    * {
        box-sizing: border-box;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    body.document-body {
        margin: 0;
        padding: 24px;
        background: #eef3f8;
        color: #111827;
        font-family: "Times New Roman", serif;
        font-size: 14px;
        line-height: 1.45;
    }

    .document-wrapper {
        max-width: 860px;
        margin: 0 auto;
    }

    .document-actions {
        display: flex;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 16px;
    }

    .document-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 120px;
        padding: 11px 18px;
        border: 1px solid #111827;
        border-radius: 999px;
        background: #111827;
        color: #ffffff;
        text-decoration: none;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
    }

    .document-action--secondary {
        background: #ffffff;
        color: #111827;
    }

    .document-sheet {
        background: #ffffff;
        border-radius: 14px;
        padding: 30px 32px 26px;
        box-shadow: 0 24px 60px -42px rgba(15, 23, 42, 0.45);
    }

    .document-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 22px;
    }

    .document-school {
        max-width: 62%;
    }

    .document-school-name {
        font-size: 21px;
        font-weight: 700;
        margin-bottom: 4px;
    }

    .document-school-line {
        font-size: 15px;
    }

    .document-school-line + .document-school-line {
        margin-top: 2px;
    }

    .document-aside {
        width: 220px;
        flex: 0 0 220px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .document-meta-card,
    .document-qr-card {
        border: 1px solid #d1d5db;
        border-radius: 12px;
        padding: 12px 14px;
        background: #f9fafb;
    }

    .document-meta-row + .document-meta-row {
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px dashed #d1d5db;
    }

    .document-meta-label {
        display: block;
        color: #6b7280;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .document-meta-value {
        margin-top: 3px;
        font-size: 15px;
        font-weight: 700;
    }

    .document-qr-card {
        text-align: center;
    }

    .document-qr-card img {
        display: block;
        width: 100%;
        max-width: 150px;
        height: auto;
        margin: 0 auto 10px;
    }

    .document-qr-card--success {
        background: #f0fdf4;
        border-color: #86efac;
    }

    .document-qr-card--warning {
        background: #fffbeb;
        border-color: #fcd34d;
    }

    .document-qr-title {
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        margin-bottom: 6px;
    }

    .document-qr-line {
        font-size: 13px;
        color: #374151;
        font-weight: 700;
    }

    .document-qr-line + .document-qr-line {
        font-size: 13px;
        color: #374151;
        font-weight: 700;
    }

    .document-title-block {
        margin: 20px 0 18px;
        text-align: center;
    }

    .document-title {
        margin: 0;
        font-size: 29px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.02em;
    }

    .document-subtitle {
        margin-top: 4px;
        font-size: 16px;
        font-style: italic;
        font-weight: 700;
    }

    .document-info {
        margin-top: 6px;
    }

    .document-info-line {
        margin: 0 0 9px;
        font-size: 15px;
        font-weight: 700;
        color: #1f2937;
    }

    .document-count {
        margin: 12px 0 18px;
        text-align: center;
        font-size: 15px;
        font-style: italic;
    }

    .document-table-wrap {
        border: 1px solid #6b7280;
    }

    .document-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .document-table th,
    .document-table td {
        border-right: 1px solid #6b7280;
        border-bottom: 1px solid #6b7280;
        padding: 10px 8px;
        vertical-align: top;
        word-break: break-word;
    }

    .document-table th:last-child,
    .document-table td:last-child {
        border-right: 0;
    }

    .document-table tr:last-child td {
        border-bottom: 0;
    }

    .document-table th {
        text-align: center;
        font-size: 14px;
        font-weight: 700;
    }

    .document-col-stt {
        width: 56px;
        text-align: center;
    }

    .document-col-note {
        width: 200px;
    }

    .document-col-money {
        width: 130px;
        text-align: right;
        white-space: nowrap;
        font-weight: 700;
        color: #111827;
    }

    .document-content-line + .document-content-line,
    .document-note-line + .document-note-line {
        margin-top: 3px;
    }

    .document-content-line,
    .document-note-line {
        line-height: 1.4;
    }

    .document-content-line {
        font-weight: 600;
        color: #1f2937;
    }

    .document-note-line {
        font-weight: 700;
        color: #374151;
    }

    .document-summary {
        display: flex;
        justify-content: flex-end;
        padding: 6px 12px 0;
    }

    .document-summary-table {
        width: min(100%, 320px);
        border-collapse: collapse;
    }

    .document-summary-table td {
        border: 0;
        padding: 4px 0;
        font-size: 15px;
        font-weight: 600;
    }

    .document-summary-table td:last-child {
        text-align: right;
        font-weight: 700;
        white-space: nowrap;
    }

    .document-summary-table .is-total td {
        font-weight: 700;
    }

    .document-words {
        padding: 6px 12px 10px;
        font-size: 15px;
        font-weight: 700;
        color: #1f2937;
    }

    .document-bottom {
        display: flex;
        justify-content: center;
        margin-top: 10px;
    }

    .document-bottom-qr {
        width: 340px;
    }

    .document-warning {
        margin-top: 10px;
        text-align: center;
        color: #dc2626;
        font-size: 14px;
        font-style: italic;
        font-weight: 700;
    }

    .document-footer {
        margin-top: 8px;
        text-align: center;
        font-size: 14px;
        font-style: italic;
        font-weight: 700;
        color: #1f2937;
    }

    .document-sheet--compact {
        border-radius: 0;
        padding: 20px 22px 16px;
        box-shadow: none;
    }

    .document-sheet--compact .document-header {
        gap: 12px;
    }

    .document-sheet--compact .document-school-name {
        font-size: 17px;
        margin-bottom: 2px;
    }

    .document-sheet--compact .document-school-line {
        font-size: 13px;
        color: #6b7280;
    }

    .document-sheet--compact .document-aside {
        width: 150px;
        flex-basis: 150px;
        gap: 6px;
    }

    .document-sheet--compact .document-qr-card {
        border: 0;
        border-radius: 0;
        background: transparent;
        padding: 0;
    }

    .document-sheet--compact .document-qr-card img {
        max-width: 118px;
        margin-bottom: 6px;
    }

    .document-sheet--compact .document-qr-title {
        margin-bottom: 4px;
        font-size: 12px;
    }

    .document-sheet--compact .document-qr-line {
        font-size: 12px;
        color: #4b5563;
        font-weight: 700;
    }

    .document-sheet--compact .document-title-block {
        margin: 8px 0 12px;
    }

    .document-sheet--compact .document-title {
        font-size: 22px;
        letter-spacing: 0;
        color: #253246;
    }

    .document-sheet--compact .document-subtitle {
        margin-top: 4px;
        font-size: 16px;
        font-style: italic;
        font-weight: 700;
    }

    .document-sheet--compact .document-info {
        margin-top: 2px;
    }

    .document-sheet--compact .document-info-line {
        margin: 0 0 8px;
        font-size: 14px;
        font-weight: 700;
    }

    .document-sheet--compact .document-table th,
    .document-sheet--compact .document-table td {
        padding: 7px 8px;
        font-size: 12.5px;
    }

    .document-sheet--compact .document-col-stt {
        width: 46px;
    }

    .document-sheet--compact .document-col-note {
        width: 145px;
    }

    .document-sheet--compact .document-col-money {
        width: 130px;
        text-align: right;
        white-space: nowrap;
        font-weight: 700;
        color: #111827;
    }

    .document-sheet--compact .document-summary {
        padding: 4px 10px 0;
    }

    .document-sheet--compact .document-summary-table {
        width: 300px;
    }

    .document-sheet--compact .document-summary-table td {
        border: 0;
        padding: 4px 0;
        font-size: 15px;
        font-weight: 600;
    }

    .document-sheet--compact .document-words {
        padding: 6px 12px 10px;
        font-size: 15px;
        font-weight: 700;
        color: #1f2937;
    }

    .document-sheet--compact .document-bottom {
        display: flex;
        justify-content: center;
        margin-top: 10px;
    }

    .document-sheet--compact .document-bottom-qr {
        width: 340px;
    }

    .document-sheet--compact .document-bottom-qr .document-qr-card {
        border: 0;
        border-radius: 0;
        background: transparent;
        padding: 0;
    }

    .document-sheet--compact .document-bottom-qr .document-qr-card img {
        max-width: 122px;
        margin-bottom: 6px;
    }

    .document-sheet--compact .document-bottom-qr .document-qr-line {
        font-size: 13px;
        color: #374151;
        font-weight: 700;
    }

    .document-sheet--compact .document-warning {
        margin-top: 8px;
        font-size: 12px;
        font-weight: 800;
    }

    .document-sheet--compact .document-footer {
        margin-top: 6px;
        font-size: 12px;
        font-weight: 700;
    }

    @media (max-width: 900px) {
        body.document-body {
            padding: 16px;
        }

        .document-sheet {
            padding: 22px 18px;
        }

        .document-sheet--compact {
            padding: 18px 14px 14px;
        }

        .document-header {
            flex-direction: column;
        }

        .document-school,
        .document-aside {
            max-width: none;
            width: 100%;
            flex-basis: auto;
        }

        .document-title {
            font-size: 24px;
        }

        .document-bottom {
        display: flex;
        justify-content: center;
        margin-top: 10px;
    }
    }

    @media print {
        body.document-body {
            padding: 0;
            background: #ffffff;
        }

        .document-wrapper {
            max-width: none;
        }

        .document-actions {
            display: none;
        }

        .document-sheet {
            padding: 0;
            box-shadow: none;
            border-radius: 0;
        }
    }
</style>