<?php
require_once 'session_check.php';
checkAccess(['admin', 'inventory']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Stok - Grosir Sembako</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ══ LAYOUT ══ */
        html, body { height:100%; margin:0; overflow:hidden; }
        .page-wrapper { display:flex; flex-direction:column; height:100vh; overflow:hidden; }
        .page-body    { flex:1; display:flex; flex-direction:column; overflow:hidden; padding:14px 22px 10px; box-sizing:border-box; }
        .static-area  { flex-shrink:0; }
        .table-area   { flex:1; overflow:auto; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,.08); margin-top:8px; }
        .table-area::-webkit-scrollbar       { width:7px; height:7px; }
        .table-area::-webkit-scrollbar-track { background:#f1f5f9; border-radius:4px; }
        .table-area::-webkit-scrollbar-thumb { background:#cbd5e0; border-radius:4px; }
        .table-area::-webkit-scrollbar-thumb:hover { background:#a0aec0; }

        /* ══ STATS ══ */
        .stats-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:10px; margin-bottom:10px; }
        .stat-card  { background:white; border-radius:10px; padding:12px 16px; box-shadow:0 2px 6px rgba(0,0,0,.07); display:flex; align-items:center; gap:12px; }
        .stat-icon  { width:42px; height:42px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:19px; flex-shrink:0; }
        .si-blue   { background:#ebf8ff; color:#2b6cb0; }
        .si-green  { background:#c6f6d5; color:#276749; }
        .si-orange { background:#fefcbf; color:#744210; }
        .si-red    { background:#fed7d7; color:#9b2c2c; }
        .stat-label { font-size:10px; color:#718096; font-weight:600; text-transform:uppercase; letter-spacing:.04em; }
        .stat-value { font-size:19px; font-weight:700; color:#2d3748; margin-top:1px; }

        /* ══ FIFO BADGE ══ */
        .fifo-badge { display:inline-flex; align-items:center; gap:3px; padding:2px 8px; border-radius:10px; font-size:10px; font-weight:700; white-space:nowrap; }
        .fb-safe     { background:#ebf8ff; color:#2b6cb0; border:1px solid #bee3f8; }
        .fb-good     { background:#c6f6d5; color:#276749; border:1px solid #9ae6b4; }
        .fb-warning  { background:#fefcbf; color:#744210; border:1px solid #f6e05e; }
        .fb-critical { background:#fed7d7; color:#9b2c2c; border:1px solid #fc8181; animation:blink 1.4s infinite; }
        .fb-expired  { background:#2d3748; color:#fc8181; border:1px solid #718096; }
        .fb-none     { background:#f7fafc; color:#a0aec0; border:1px solid #e2e8f0; }
        @keyframes blink { 0%,100%{opacity:1} 50%{opacity:.55} }

        .fifo-mini-bar  { width:52px; height:4px; background:#e2e8f0; border-radius:2px; margin-left:4px; overflow:hidden; display:inline-block; vertical-align:middle; }
        .fifo-mini-fill { height:100%; border-radius:2px; }

        /* ══ ALERT BANNER ══ */
        .alert-banner { display:flex; align-items:center; gap:10px; background:#fff5f5; border:1px solid #fc8181; border-radius:8px; padding:9px 14px; margin-bottom:8px; font-size:13px; color:#9b2c2c; }
        .alert-banner i { font-size:17px; flex-shrink:0; }

        /* ══ TOOLBAR ══ */
        .toolbar { display:flex; gap:8px; align-items:center; margin-bottom:8px; }
        .toolbar-search-wrap {
            flex: 0 0 50%;
            min-width: 0;
            position: relative;
            display: flex;
            align-items: center;
        }
        .toolbar-search-wrap .search-icon {
            position: absolute;
            left: 10px;
            color: #a0aec0;
            font-size: 13px;
            pointer-events: none;
        }
        .toolbar-search-wrap input {
            width: 100%;
            padding: 8px 11px 8px 32px;
            border: 1.5px solid #e2e8f0;
            border-radius: 7px;
            font-size: 13px;
            box-sizing: border-box;
            background: #fff;
            transition: border-color .2s, box-shadow .2s;
        }
        .toolbar-search-wrap input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,.12);
        }
        .toolbar select {
            padding: 8px 11px;
            border: 1.5px solid #e2e8f0;
            border-radius: 7px;
            font-size: 13px;
            background: #fff;
            color: #2d3748;
            cursor: pointer;
            transition: border-color .2s;
        }
        .toolbar select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,.12);
        }

        /* ══ TABLE ══ */
        #stock-table { width:100%; border-collapse:collapse; background:white; }
        #stock-table thead th {
            position:sticky; top:0; z-index:10;
            background:#f8f9fa; color:#2d3748; font-weight:600; font-size:11px;
            padding:10px 12px; border-bottom:2px solid #e2e8f0; white-space:nowrap; text-transform:uppercase; letter-spacing:.03em;
        }
        #stock-table td { padding:9px 12px; border-bottom:1px solid #e2e8f0; font-size:13px; vertical-align:middle; }
        #stock-table tbody tr:hover { background:#f7fafc; }
        .col-action { text-align:center; white-space:nowrap; }

        .status-badge { padding:3px 9px; border-radius:9px; font-size:11px; font-weight:700; color:white; white-space:nowrap; }
        .low-stock  { color:#ed8936; font-weight:700; }
        .out-of-stock { color:#f56565; font-weight:700; }
        .normal-stock { color:#48bb78; }

        /* ══ ACTION BUTTONS ══ */
        .act-btns { display:flex; gap:5px; justify-content:center; }
        .act-btns button { display:inline-flex; align-items:center; gap:3px; padding:5px 11px; font-size:12px; font-weight:500; border-radius:5px; border:none; cursor:pointer; transition:all .18s; white-space:nowrap; }
        .btn-sesuai  { background:#ed8936; color:white; }
        .btn-sesuai:hover  { background:#dd6b20; transform:translateY(-1px); }
        .btn-riwayat { background:#667eea; color:white; }
        .btn-riwayat:hover { background:#5a67d8; transform:translateY(-1px); }

        /* ══ MODAL ══ */
        .modal { display:none; position:fixed; inset:0; z-index:99999; background:rgba(0,0,0,.55); align-items:center; justify-content:center; padding:16px; box-sizing:border-box; }
        .modal.is-open { display:flex; }
        .modal-content { background:white; width:100%; max-width:660px; border-radius:12px; box-shadow:0 12px 48px rgba(0,0,0,.22); }
        .modal-content.wide { max-width:920px; }
        .modal-header { padding:11px 18px; display:flex; justify-content:space-between; align-items:center; border-radius:12px 12px 0 0; color:white; }
        .mh-orange { background:linear-gradient(135deg,#9c4221,#ed8936); }
        .mh-purple { background:linear-gradient(135deg,#553c9a,#667eea); }
        .modal-header h3 { margin:0; font-size:14px; display:flex; align-items:center; gap:8px; }
        /* Modal penyesuaian: no scroll, fit screen */
        #modal-penyesuaian .modal-body { padding:14px 18px; overflow:hidden; }
        /* Modal riwayat: boleh scroll karena konten panjang */
        #modal-riwayat .modal-body { padding:14px 18px; max-height:calc(100vh - 120px); overflow-y:auto; overflow-x:hidden; }
        #modal-riwayat .modal-body::-webkit-scrollbar { width:6px; }
        #modal-riwayat .modal-body::-webkit-scrollbar-track { background:#f1f5f9; border-radius:3px; }
        #modal-riwayat .modal-body::-webkit-scrollbar-thumb { background:#a0aec0; border-radius:3px; }
        #modal-riwayat .modal-body::-webkit-scrollbar-thumb:hover { background:#718096; }

        .close-btn { background:none; border:none; font-size:24px; color:rgba(255,255,255,.85); cursor:pointer; padding:0 3px; }
        .close-btn:hover { color:white; }

        /* ══ FORM ══ */
        .form-group { margin-bottom:8px; }
        .form-group label { display:block; margin-bottom:3px; font-weight:500; color:#333; font-size:12px; }
        .form-group input, .form-group select, .form-group textarea {
            width:100%; padding:6px 10px; border:1px solid #ddd; border-radius:6px;
            font-size:13px; box-sizing:border-box; font-family:inherit;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline:none; border-color:#ed8936; box-shadow:0 0 0 2px rgba(237,137,54,.15);
        }
        .form-group textarea { resize:none; height:52px; }
        .form-row { display:flex; gap:10px; }
        .form-actions { display:flex; gap:10px; justify-content:flex-end; margin-top:10px; padding-top:10px; border-top:1px solid #e2e8f0; }
        .section-div { font-size:11px; font-weight:700; color:#718096; text-transform:uppercase; letter-spacing:.05em; margin:8px 0 6px; padding-bottom:4px; border-bottom:1px solid #e2e8f0; }

        /* ══ FIFO SECTION (modal) ══ */
        .fifo-section { background:linear-gradient(135deg,#ebf8ff,#e6fffa); border:2px solid #90cdf4; border-radius:8px; padding:10px; margin-bottom:6px; }
        .fifo-section-title { font-size:11px; font-weight:700; color:#2b6cb0; text-transform:uppercase; letter-spacing:.05em; margin-bottom:6px; display:flex; align-items:center; gap:5px; }
        .fifo-info-box { background:rgba(66,153,225,.1); border-left:3px solid #4299e1; padding:5px 10px; border-radius:0 6px 6px 0; font-size:11px; color:#2c5282; margin-bottom:8px; line-height:1.4; }
        .fifo-note-out { display:none; padding:6px 10px; background:#fefcbf; border:1px solid #f6e05e; border-radius:7px; font-size:12px; color:#744210; margin-bottom:6px; }

        /* ══ CURRENT STOCK BOX ══ */
        .cs-box { padding:6px 12px; background:#f0fff4; border:1px solid #9ae6b4; border-radius:7px; font-size:13px; color:#276749; font-weight:600; margin-bottom:8px; }

        /* ══ RIWAYAT ══ */
        .prod-info-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:9px; margin-bottom:12px; padding:13px 15px; background:linear-gradient(135deg,#f5f7fa,#c3cfe2); border-radius:10px; }
        .prod-info-grid > div { font-size:13px; }
        .prod-info-grid strong { color:#553c9a; display:block; margin-bottom:2px; font-size:10px; text-transform:uppercase; letter-spacing:.04em; }

        .filter-box { background:#f8f9fa; border:1px solid #e2e8f0; border-radius:8px; padding:11px 14px; margin-bottom:10px; }
        .filter-row { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
        .filter-row label { font-size:12px; font-weight:600; color:#4a5568; white-space:nowrap; }
        .filter-row select, .filter-row input[type=date] { padding:6px 10px; border:1px solid #ddd; border-radius:6px; font-size:13px; }
        .filter-summary { padding:7px 12px; background:linear-gradient(135deg,#667eea,#764ba2); color:white; border-radius:6px; font-size:12px; flex:1; text-align:center; }

        /* FIFO batch table */
        .batch-wrap { overflow-x:auto; border-radius:7px; border:1px solid #e2e8f0; margin-bottom:12px; }
        .batch-wrap table { width:100%; border-collapse:collapse; font-size:12px; }
        .batch-wrap thead th { background:#f8f9fa; padding:8px 11px; font-weight:600; text-align:left; border-bottom:1px solid #e2e8f0; white-space:nowrap; }
        .batch-wrap tbody td { padding:8px 11px; border-bottom:1px solid #f0f4f8; vertical-align:middle; }
        .batch-wrap tbody tr:hover { background:#f7fafc; }
        .batch-priority { width:28px; height:28px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-size:11px; font-weight:700; color:white; }

        /* History table */
        .hist-wrap { overflow-x:auto; overflow-y:auto; border-radius:7px; border:1px solid #e2e8f0; }
        .hist-wrap::-webkit-scrollbar { width:5px; height:5px; }
        .hist-wrap::-webkit-scrollbar-thumb { background:#cbd5e0; border-radius:3px; }
        #history-table { width:100%; border-collapse:collapse; background:white; }
        #history-table thead th { position:sticky; top:0; z-index:5; background:#f8f9fa; padding:8px 11px; font-weight:600; font-size:11px; text-align:left; border-bottom:2px solid #e2e8f0; white-space:nowrap; }
        #history-table td { padding:8px 11px; border-bottom:1px solid #f0f4f8; font-size:12px; vertical-align:middle; }
        #history-table tbody tr:hover { background:#f7fafc; }

        .type-in  { background:#c6f6d5; color:#276749; padding:2px 8px; border-radius:5px; font-weight:700; font-size:11px; }
        .type-out { background:#fed7d7; color:#c53030; padding:2px 8px; border-radius:5px; font-weight:700; font-size:11px; }
        .type-adj { background:#feebc8; color:#9c4221; padding:2px 8px; border-radius:5px; font-weight:700; font-size:11px; }
        .badge-user { display:inline-block; padding:2px 7px; font-size:10px; border-radius:4px; background:#667eea; color:white; font-weight:500; }

        /* ══ BUTTONS ══ */
        .btn-orange   { background:#ed8936; color:white; padding:8px 15px; border:none; border-radius:6px; cursor:pointer; font-size:13px; font-weight:500; display:inline-flex; align-items:center; gap:6px; }
        .btn-orange:hover   { background:#dd6b20; }
        .btn-secondary{ background:#6c757d; color:white; padding:8px 15px; border:none; border-radius:6px; cursor:pointer; font-size:13px; font-weight:500; display:inline-flex; align-items:center; gap:6px; }
        .btn-secondary:hover { background:#5a6268; }
        .btn-export   { background:#2d3748; color:white; padding:8px 15px; border:none; border-radius:6px; cursor:pointer; font-size:13px; font-weight:500; display:inline-flex; align-items:center; gap:6px; }
        .btn-export:hover { background:#1a202c; }
        .btn-reset    { background:#f56565; color:white; padding:6px 12px; border:none; border-radius:6px; cursor:pointer; font-size:12px; font-weight:600; display:inline-flex; align-items:center; gap:4px; flex-shrink:0; }
        .btn-reset:hover { background:#e53e3e; }

        /* ══ FIFO LEGEND ══ */
        .fifo-legend { display:flex; gap:6px; flex-wrap:wrap; align-items:center; margin-bottom:8px; padding:7px 11px; background:#f7fafc; border:1px solid #e2e8f0; border-radius:7px; font-size:11px; }

        /* ══ PAGE HEADER ══ */
        .page-header-row { display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; }
        .page-title { margin:0; font-size:21px; }
        .page-header-actions { display:flex; gap:8px; }

        /* ══ RESPONSIVE MOBILE ══ */
        @media (max-width: 768px) {

            /* Layout: scroll normal */
            html, body    { height:auto; overflow:auto; }
            .page-wrapper { height:auto; overflow:visible; }
            .page-body    { flex:none; overflow:visible; padding:10px 12px 80px; box-sizing:border-box; }
            .table-area   { overflow:visible; overflow-x:auto; -webkit-overflow-scrolling:touch; margin-top:6px; }

            /* Header judul + tombol */
            .page-header-row { flex-direction:column; align-items:stretch; gap:8px; margin-bottom:8px; }
            .page-title { font-size: 17px; }
            .page-header-actions { display:flex; gap:7px; }
            .btn-orange, .btn-export {
                flex: 1;
                justify-content: center;
                padding: 10px 8px;
                font-size: 12px;
            }

            /* Stats: 2x2 grid */
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 7px;
                margin-bottom: 8px;
            }
            .stat-card  { padding: 9px 11px; gap: 9px; }
            .stat-icon  { width: 34px; height: 34px; font-size: 15px; }
            .stat-label { font-size: 9px; }
            .stat-value { font-size: 15px; }
            /* nilai stok font lebih kecil */
            #stock-value { font-size: 12px !important; }

            /* FIFO legend: scroll horizontal */
            .fifo-legend {
                flex-wrap: nowrap;
                overflow-x: auto;
                scrollbar-width: none;
                -webkit-overflow-scrolling: touch;
                gap: 5px;
                padding: 6px 8px;
            }
            .fifo-legend::-webkit-scrollbar { display: none; }

            /* Toolbar: stack vertikal */
            .toolbar { flex-direction: column; gap: 7px; }
            .toolbar-search-wrap {
                flex: none;
                width: 100%;
                max-width: 100%;
            }
            .toolbar-search-wrap input {
                font-size: 16px;
                padding: 10px 11px 10px 34px;
            }
            .toolbar select {
                font-size: 16px;
                width: 100%;
                box-sizing: border-box;
                padding: 10px 11px;
            }

            /* Tabel: font & padding kecil, scroll horizontal */
            #stock-table thead th,
            #stock-table td { font-size: 11px; padding: 7px 9px; white-space: nowrap; }
            #stock-table td img { width:34px !important; height:34px !important; }

            /* Tombol aksi di tabel */
            .act-btns { gap: 4px; }
            .act-btns button { padding: 5px 9px; font-size: 11px; }

            /* Alert banner */
            .alert-banner { font-size: 12px; padding: 7px 11px; gap: 7px; }
            .alert-banner i { font-size: 14px; }

            /* Modal: bottom sheet */
            .modal { padding: 0; align-items: flex-end; }
            .modal-content, .modal-content.wide {
                width: 100%;
                max-width: 100%;
                max-height: 94vh;
                border-radius: 18px 18px 0 0;
                display: flex;
                flex-direction: column;
                overflow: hidden;
            }
            .modal-header {
                border-radius: 18px 18px 0 0;
                padding: 13px 16px;
                flex-shrink: 0;
            }
            .modal-header h3 {
                font-size: 13px;
                flex: 1;
                min-width: 0;
                overflow: hidden;
                white-space: nowrap;
                text-overflow: ellipsis;
            }
            .close-btn { flex-shrink: 0; margin-left: 8px; }

            /* Modal body scrollable */
            #modal-penyesuaian .modal-body,
            #modal-riwayat .modal-body {
                overflow-y: auto;
                overflow-x: hidden;
                -webkit-overflow-scrolling: touch;
                padding: 12px 14px;
                flex: 1;
                max-height: none;
            }

            /* FIFO batch 3 kolom → 1 kolom */
            #fifo-batch-section [style*="grid-template-columns:1fr 1fr 1fr"] {
                display: flex !important;
                flex-direction: column !important;
                gap: 8px !important;
            }

            /* Form inputs cegah zoom iOS */
            .modal-body input,
            .modal-body select,
            .modal-body textarea { font-size: 16px !important; }

            /* Form actions (tombol modal) */
            .form-actions {
                flex-direction: row;
                gap: 8px;
                padding-top: 10px;
                margin-top: 8px;
                padding-bottom: 6px;
            }
            .form-actions .btn-secondary { flex: 1; justify-content: center; }
            .form-actions .btn-orange    { flex: 2; justify-content: center; padding: 11px; font-size: 14px; }

            /* Prod info grid riwayat: 1 kolom */
            .prod-info-grid { grid-template-columns: 1fr 1fr; gap: 6px; padding: 10px 12px; }

            /* Filter riwayat: stack */
            #riwayat-filter-box [style*="display:flex"] {
                flex-wrap: wrap !important;
                gap: 6px !important;
            }
        }

        @media (max-width: 400px) {
            .page-body { padding: 8px 10px 80px; }
            .stats-grid { gap: 5px; }
            .stat-card  { padding: 8px 9px; }
            .stat-value { font-size: 14px; }
            .act-btns button { padding: 4px 7px; font-size: 10px; }
        }
    </style>
</head>
<body>
<div class="page-wrapper">
    <?php include 'header.php'; ?>

    <div class="page-body">
        <!-- ══ STATIC AREA ══ -->
        <div class="static-area">

            <!-- Title + Export -->
            <div class="page-header-row">
                <h1 class="page-title"><i class="fas fa-warehouse"></i> Manajemen Stok</h1>
                <div class="page-header-actions">
                    <button type="button" id="btn-penyesuaian" class="btn-orange">
                        <i class="fas fa-sliders-h"></i> Penyesuaian Stok
                    </button>
                    <button type="button" onclick="exportStockReport()" class="btn-export">
                        <i class="fas fa-file-csv"></i> Export CSV
                    </button>
                </div>
            </div>

            <!-- Alert banner (diisi JS) -->
            <div id="fifo-alert-area"></div>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon si-blue"><i class="fas fa-boxes"></i></div>
                    <div><div class="stat-label">Total Produk</div><div class="stat-value" id="total-products-stock">—</div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-green"><i class="fas fa-money-bill-wave"></i></div>
                    <div><div class="stat-label">Nilai Stok</div><div class="stat-value" id="stock-value" style="font-size:14px;">—</div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-orange"><i class="fas fa-exclamation-triangle"></i></div>
                    <div><div class="stat-label">Stok Rendah</div><div class="stat-value" id="low-stock-count">—</div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-red"><i class="fas fa-times-circle"></i></div>
                    <div><div class="stat-label">Stok Habis</div><div class="stat-value" id="out-of-stock">—</div></div>
                </div>
            </div>

            <!-- FIFO legend -->
            <div class="fifo-legend">
                <strong><i class="fas fa-clock" style="color:#667eea;"></i> Expired:</strong>
                <span class="fifo-badge fb-safe">🧊 &gt;90 hari</span>
                <span class="fifo-badge fb-good">✅ 31–90 hari</span>
                <span class="fifo-badge fb-warning">⚠️ 8–30 hari</span>
                <span class="fifo-badge fb-critical">🚨 1–7 hari — SEGERA JUAL</span>
                <span class="fifo-badge fb-expired">💀 Expired</span>
                <span class="fifo-badge fb-none">— Belum diset</span>
                <span style="color:#718096;margin-left:6px;font-size:10px;"></span>
            </div>

            <!-- Search + filter -->
            <div class="toolbar">
                <div class="toolbar-search-wrap">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="search-stock" placeholder="Cari barcode / nama produk...">
                </div>
                <select id="stock-filter">
                    <option value="all">Semua Status</option>
                    <option value="low">Stok Rendah</option>
                    <option value="out">Stok Habis</option>
                    <option value="normal">Stok Normal</option>
                    <option value="expiring">Akan Expired</option>
                </select>
            </div>
        </div>

        <!-- ══ TABLE AREA (scroll disini saja) ══ -->
        <div class="table-area">
            <table id="stock-table">
                <thead>
                    <tr>
                        <th>Foto Produk</th>
                        <th>Barcode</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                        <th>Min Stok</th>
                        <th>Status Stok</th>
                        <th>Harga Beli</th>
                        <th>Nilai Stok</th>
                        <th><i class="fas fa-clock"></i>Batch Expired Terdekat</th>
                        <th class="col-action">Aksi</th>
                    </tr>
                </thead>
                <tbody id="stock-tbody">
                    <tr><td colspan="10" style="text-align:center;padding:40px;color:#718096;">
                        <i class="fas fa-spinner fa-spin"></i> Memuat data stok...
                    </td></tr>
                </tbody>
            </table>
        </div>
    </div><!-- /page-body -->
</div>


<!-- ══════════════════════════════════════════
     MODAL PENYESUAIAN STOK
     (Stok Masuk Baru | Stok Keluar | Koreksi)
══════════════════════════════════════════ -->
<div id="modal-penyesuaian" class="modal">
    <div class="modal-content">
        <div class="modal-header mh-orange">
            <h3><i class="fas fa-sliders-h"></i> Penyesuaian Stok</h3>
            <button type="button" class="close-btn" data-close="modal-penyesuaian">&times;</button>
        </div>
        <div class="modal-body">
            <form id="form-penyesuaian" onsubmit="return false;">

                <!-- Produk -->
                <div class="form-group">
                    <label><i class="fas fa-box"></i> Produk *</label>
                    <select id="sesuai-product" required>
                        <option value="">-- Pilih Produk --</option>
                    </select>
                </div>

                <!-- Info stok saat ini -->
                <div class="cs-box" id="cs-box" style="display:none;">
                    <i class="fas fa-layer-group"></i>
                    Stok saat ini: <strong id="cs-val">0</strong> <span id="cs-unit">pcs</span>
                    <span id="cs-batch-info" style="margin-left:12px;font-size:12px;color:#276749;"></span>
                </div>

                <!-- Tipe + Jumlah -->
                <div class="form-row">
                    <div class="form-group" style="flex:1;">
                        <label>Tipe Penyesuaian *</label>
                        <select id="sesuai-type" required>
                            <option value="">-- Pilih Tipe --</option>
                            <option value="in">Stok Masuk (tambah batch baru)</option>
                            <option value="out">Stok Keluar</option>
                            <option value="adjustment">🔄 Koreksi / Opname</option>
                        </select>
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label>Jumlah *</label>
                        <input type="number" id="sesuai-quantity" min="1" placeholder="cth: 20" required>
                    </div>
                </div>

                <!-- Info FIFO OUT -->
                <div id="fifo-note-out" style="display:none;padding:6px 10px;background:#fefcbf;border:1px solid #f6e05e;border-radius:7px;font-size:12px;color:#744210;margin-bottom:8px;">
                    <i class="fas fa-info-circle"></i> <strong>FIFO Keluar Otomatis:</strong>
                    Batch dengan expired paling dekat dikeluarkan terlebih dahulu.
                </div>

                <!-- Keterangan -->
                <div class="form-group">
                    <label>Keterangan</label>
                    <textarea id="sesuai-description" placeholder="cth: Pembelian dari Supplier X, stok opname, barang rusak..."></textarea>
                </div>

                <!-- ══ FIFO BATCH (hanya muncul saat type = IN) ══ -->
                <div id="fifo-batch-section" style="display:none;">
                    <div class="section-div"><i class="fas fa-sort-amount-up"></i> Info Batch FIFO — Stok Masuk Baru</div>
                    <div class="fifo-section">
                        <div class="fifo-section-title"><i class="fas fa-layer-group"></i> Data Expired Batch Baru Ini</div>
                        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;">
                            <div class="form-group" style="margin-bottom:0;">
                                <label><i class="fas fa-calendar-plus" style="color:#4299e1;"></i> Tanggal Masuk</label>
                                <input type="date" id="batch-entry-date">
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <label><i class="fas fa-hourglass-half" style="color:#ed8936;"></i> Lama Simpan (hari)</label>
                                <input type="number" id="batch-shelf-life" min="1" max="3650" placeholder="cth: 90">
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <label><i class="fas fa-calendar-times" style="color:#e53e3e;"></i> Tgl Expired
                                    <small style="color:#718096;font-weight:400;">(otomatis)</small>
                                </label>
                                <input type="date" id="batch-expired-date">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-secondary" data-close="modal-penyesuaian">
                        <i class="fas fa-times"></i> Batal
                    </button>
                    <button type="button" id="btn-simpan-sesuai" class="btn-orange">
                        <i class="fas fa-save"></i> Simpan Penyesuaian
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- ══════════════════════════════════════════
     MODAL RIWAYAT STOK
══════════════════════════════════════════ -->
<div id="modal-riwayat" class="modal">
    <div class="modal-content wide">
        <div class="modal-header mh-purple">
            <h3><i class="fas fa-history"></i> <span id="riwayat-title">Riwayat Stok</span></h3>
            <button type="button" class="close-btn" data-close="modal-riwayat">&times;</button>
        </div>
        <div class="modal-body">

            <!-- Info produk -->
            <div id="riwayat-prod-info"></div>

            <!-- Antrian batch FIFO -->
            <div id="riwayat-fifo-area" style="display:none;">
                <div class="section-div"><i class="fas fa-sort-amount-up"></i> Antrian Batch FIFO — Urutan Jual (Expired Terdekat → Pertama)</div>
                <div class="batch-wrap" id="batch-table-wrap"></div>
            </div>

            <!-- Filter compact 1 baris -->
            <div id="riwayat-filter-box" style="display:none;background:#f8f9fa;border:1px solid #e2e8f0;border-radius:8px;padding:8px 12px;margin-bottom:10px;">
                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                    <span style="font-size:11px;font-weight:700;color:#4a5568;white-space:nowrap;"><i class="fas fa-calendar-alt" style="color:#667eea;"></i> Periode:</span>
                    <select id="riwayat-month" onchange="filterRiwayat()" style="padding:5px 8px;border:1px solid #ddd;border-radius:5px;font-size:12px;flex:1;min-width:120px;">
                        <option value="all">Semua</option>
                    </select>
                    <span style="font-size:11px;font-weight:700;color:#4a5568;white-space:nowrap;"><i class="fas fa-calendar-week" style="color:#667eea;"></i> Range:</span>
                    <input type="date" id="riwayat-date-start" onchange="filterRiwayat()" style="padding:5px 8px;border:1px solid #ddd;border-radius:5px;font-size:12px;">
                    <span style="color:#718096;font-size:12px;">–</span>
                    <input type="date" id="riwayat-date-end" onchange="filterRiwayat()" style="padding:5px 8px;border:1px solid #ddd;border-radius:5px;font-size:12px;">
                    <button onclick="resetRiwayatFilter()" class="btn-reset" style="padding:5px 10px;font-size:11px;"><i class="fas fa-redo"></i> Reset</button>
                    <div id="riwayat-summary" style="padding:4px 10px;background:linear-gradient(135deg,#667eea,#764ba2);color:white;border-radius:5px;font-size:11px;white-space:nowrap;">Semua transaksi</div>
                </div>
            </div>

            <!-- Tabel riwayat -->
            <div class="hist-wrap">
                <table id="history-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Waktu</th>
                            <th>Tipe</th>
                            <th>Jumlah</th>
                            <th>Sebelum</th>
                            <th>Sesudah</th>
                            <th>Keterangan</th>
                            <th>Oleh</th>
                        </tr>
                    </thead>
                    <tbody id="history-items">
                        <tr><td colspan="8" style="text-align:center;padding:30px;color:#718096;">
                            <i class="fas fa-spinner fa-spin"></i> Memuat...
                        </td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>


<script src="js/stock.js?v=3.1.<?php echo time(); ?>"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    /* ── Tombol utama ── */
    document.getElementById('btn-penyesuaian').addEventListener('click', function () {
        resetFormPenyesuaian();
        openModal('modal-penyesuaian');
    });

    /* ── Tombol simpan ── */
    document.getElementById('btn-simpan-sesuai').addEventListener('click', savePenyesuaian);

    /* ── Close buttons ── */
    document.querySelectorAll('[data-close]').forEach(btn => {
        btn.addEventListener('click', function () { closeModal(this.dataset.close); });
    });

    /* ── Backdrop click ── */
    document.querySelectorAll('.modal').forEach(m => {
        m.addEventListener('click', function (e) { if (e.target === this) closeModal(this.id); });
    });

    /* ── Product select → tampilkan stok saat ini ── */
    document.getElementById('sesuai-product').addEventListener('change', onProductChange);

    /* ── Tipe select → tampilkan/hide FIFO section ── */
    document.getElementById('sesuai-type').addEventListener('change', onTypeChange);

    /* ── FIFO sync (batch IN) ── */
    document.getElementById('batch-entry-date').addEventListener('change', syncBatchFifo);
    document.getElementById('batch-shelf-life').addEventListener('input', syncBatchFifo);
    document.getElementById('batch-expired-date').addEventListener('change', syncBatchFromExpired);

    /* ── Search & filter tabel ── */
    document.getElementById('search-stock').addEventListener('input', applyFiltersAndRender);
    document.getElementById('stock-filter').addEventListener('change', applyFiltersAndRender);

    /* ── ESC ── */
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') document.querySelectorAll('.modal.is-open').forEach(m => closeModal(m.id));
    });
});

function onProductChange() {
    const sel = document.getElementById('sesuai-product');
    const opt = sel.options[sel.selectedIndex];
    if (!opt?.value) {
        document.getElementById('cs-box').style.display = 'none';
        return;
    }
    document.getElementById('cs-val').textContent  = opt.dataset.stock || 0;
    document.getElementById('cs-unit').textContent = opt.dataset.unit  || 'pcs';
    document.getElementById('cs-box').style.display = 'block';

    // Tampilkan info batch jika ada
    const batchCount = opt.dataset.batchCount;
    const nearDays   = opt.dataset.nearDays;
    let batchInfo = '';
    if (batchCount > 0) {
        batchInfo = `| <span style="color:${parseInt(nearDays)<8?'#e53e3e':'#ed8936'}">⚠️ ${batchCount} batch aktif, expired terdekat: ${nearDays} hari lagi</span>`;
    }
    document.getElementById('cs-batch-info').innerHTML = batchInfo;
}

function onTypeChange() {
    const type = document.getElementById('sesuai-type').value;

    // FIFO section hanya muncul untuk IN
    document.getElementById('fifo-batch-section').style.display = type === 'in' ? 'block' : 'none';
    document.getElementById('fifo-note-out').style.display      = type === 'out' ? 'block' : 'none';

    // Set default entry date = hari ini jika section tampil
    if (type === 'in') {
        const entryInput = document.getElementById('batch-entry-date');
        if (!entryInput.value) entryInput.value = new Date().toISOString().split('T')[0];
    }
}

/* FIFO sync helpers */
function syncBatchFifo() {
    const entry = document.getElementById('batch-entry-date').value;
    const shelf = parseInt(document.getElementById('batch-shelf-life').value);
    if (entry && shelf > 0) {
        const d = new Date(entry); d.setDate(d.getDate() + shelf);
        document.getElementById('batch-expired-date').value = d.toISOString().split('T')[0];
    }
}
function syncBatchFromExpired() {
    const entry = document.getElementById('batch-entry-date').value;
    const exp   = document.getElementById('batch-expired-date').value;
    if (entry && exp) {
        const diff = Math.ceil((new Date(exp) - new Date(entry)) / 86400000);
        if (diff > 0) document.getElementById('batch-shelf-life').value = diff;
    }
}

function resetFormPenyesuaian() {
    document.getElementById('form-penyesuaian').reset();
    document.getElementById('cs-box').style.display           = 'none';
    document.getElementById('fifo-batch-section').style.display = 'none';
    document.getElementById('fifo-note-out').style.display    = 'none';
    document.getElementById('cs-batch-info').innerHTML        = '';
}
</script>
</body>
</html>