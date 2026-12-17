@php
    $logoPath = public_path('assets/site/images/iuhm_logo.png');
    $logoData = is_file($logoPath)
        ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
        : null;
@endphp
<style>
    @page {
        margin: 20mm 14mm 18mm 14mm;
    }

    * {
        box-sizing: border-box;
    }

    body {
        font-family: "DejaVu Sans", Arial, sans-serif;
        font-size: 10px;
        color: #1f2937;
        line-height: 1.4;
        margin: 0;
    }

    .brand-table {
        width: 100%;
        border-collapse: collapse;
        border-bottom: 2px solid #2a7fb8;
        margin-bottom: 14px;
    }

    .brand-table td {
        vertical-align: middle;
        padding: 0 0 10px 0;
    }

    .brand-logo {
        width: 54px;
        height: 54px;
        object-fit: contain;
        border: 1px solid #dbe7f1;
        border-radius: 8px;
        padding: 4px;
        background: #ffffff;
    }

    .brand-title {
        font-size: 18px;
        font-weight: bold;
        color: #0f3d66;
        margin: 0 0 2px 0;
    }

    .brand-subtitle {
        font-size: 10px;
        color: #5b6473;
        margin: 0;
    }

    .brand-org {
        text-align: right;
        font-size: 10px;
        color: #0f3d66;
        font-weight: bold;
    }

    .meta-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 6px;
        margin: 0 -6px 12px -6px;
    }

    .meta-cell {
        width: 25%;
        background: #edf5fb;
        border: 1px solid #dbe7f1;
        border-radius: 6px;
        padding: 6px 8px;
        vertical-align: top;
    }

    .meta-label {
        display: block;
        font-size: 8px;
        font-weight: bold;
        letter-spacing: 0.4px;
        text-transform: uppercase;
        color: #5b6473;
        margin-bottom: 2px;
    }

    .meta-value {
        display: block;
        font-size: 10px;
        font-weight: bold;
        color: #1f2937;
    }

    .section {
        border: 1px solid #dbe7f1;
        border-radius: 8px;
        padding: 9px 11px;
        margin-bottom: 10px;
        page-break-inside: auto;
    }

    .section-title {
        font-size: 12px;
        font-weight: bold;
        color: #0f3d66;
        border-bottom: 1px dashed #dbe7f1;
        padding-bottom: 5px;
        margin-bottom: 7px;
    }

    .qa {
        margin-bottom: 6px;
        page-break-inside: avoid;
    }

    .q {
        font-size: 9px;
        font-weight: bold;
        color: #5b6473;
        margin-bottom: 1px;
    }

    .a {
        font-size: 10px;
        color: #1f2937;
        white-space: pre-wrap;
        word-break: break-word;
    }

    .table-block {
        margin-top: 8px;
        margin-bottom: 8px;
    }

    .table-title {
        font-size: 10px;
        font-weight: bold;
        color: #0f3d66;
        margin-bottom: 4px;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 8.5px;
    }

    .data-table th,
    .data-table td {
        border: 1px solid #dbe7f1;
        padding: 4px 5px;
        text-align: left;
        vertical-align: top;
        word-break: break-word;
    }

    .data-table th {
        background: #edf5fb;
        color: #0f3d66;
        font-weight: bold;
    }

    .empty-note {
        font-size: 10px;
        color: #6b7280;
        font-style: italic;
    }

    .footer-note {
        margin-top: 10px;
        font-size: 8px;
        text-align: right;
        color: #6b7280;
    }

    .page-break {
        page-break-after: always;
    }
</style>
