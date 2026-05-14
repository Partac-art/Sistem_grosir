<?php
require_once 'session_check.php';
checkAccess(['admin', 'inventory']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Produk - Grosir Sembako</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>

        /* ============================================================
           LAYOUT — halaman tidak scroll, hanya tabel yang scroll
        ============================================================ */
        html, body {
            height: 100%;
            margin: 0;
            overflow: hidden;   /* ← tidak ada scroll di luar tabel */
        }

        /* Wrapper utama: kolom vertikal, isi tinggi layar */
        .page-wrapper {
            display: flex;
            flex-direction: column;
            height: 100vh;
            overflow: hidden;
        }

        /* Konten di bawah header */
        .page-body {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            padding: 18px 24px 12px;
            box-sizing: border-box;
        }

        /* Area statis (judul, legend, search) — tidak scroll */
        .static-area {
            flex-shrink: 0;
        }

        /* Area tabel — mengambil sisa tinggi, scroll di sini saja */
        .table-area {
            flex: 1;
            overflow-y: auto;
            overflow-x: auto;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            margin-top: 10px;
        }

        /* Scrollbar cantik */
        .table-area::-webkit-scrollbar { width: 7px; height: 7px; }
        .table-area::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 4px; }
        .table-area::-webkit-scrollbar-thumb { background: #cbd5e0; border-radius: 4px; }
        .table-area::-webkit-scrollbar-thumb:hover { background: #a0aec0; }

        /* ============================================================
           TABEL
        ============================================================ */
        #products-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            table-layout: auto;
        }

        /* Header tabel STICKY agar tetap kelihatan saat scroll */
        #products-table thead th {
            position: sticky;
            top: 0;
            z-index: 10;
            background: #f8f9fa;
            color: #2d3748;
            font-weight: 600;
            font-size: 13px;
            padding: 12px 13px;
            border-bottom: 2px solid #e2e8f0;
            white-space: nowrap;
        }

        #products-table td {
            padding: 11px 13px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
            font-size: 14px;
        }

        #products-table tbody tr:hover { background: #f7fafc; }
        #products-table th:last-child,
        #products-table td:last-child  { text-align: center; white-space: nowrap; }

        /* ============================================================
           MODAL — 1 layar, no scroll, layout 2 kolom
        ============================================================ */
        .modal {
            display: none;
            position: fixed;
            z-index: 99999;
            inset: 0;
            background: rgba(0,0,0,0.55);
            align-items: center;
            justify-content: center;
            box-sizing: border-box;
            padding: 12px;
        }
        .modal.is-open { display: flex; }

        .modal-content {
            background: white;
            width: 100%;
            max-width: 880px;
            border-radius: 12px;
            box-shadow: 0 12px 48px rgba(0,0,0,0.22);
            position: relative;
            display: flex;
            flex-direction: column;
            max-height: 96vh;
        }

        .modal-header {
            padding: 12px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, #2d3748 0%, #4a5568 100%);
            border-radius: 12px 12px 0 0;
            color: white;
            flex-shrink: 0;
        }
        .modal-header h3 {
            margin: 0;
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 1;
            min-width: 0;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
        }

        /* Body: scrollable kalau konten panjang */
        .modal-body {
            padding: 14px 20px 0;
            overflow-y: auto;
            overflow-x: hidden;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        /* 2 kolom di dalam modal */
        .modal-cols {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0 22px;
            flex: 1;
            min-height: 0;
        }
        .modal-col { display: flex; flex-direction: column; min-height: 0; }

        /* Footer tombol — di dalam form, ikut scroll konten */
        .modal-form-footer {
            padding: 14px 0 16px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 14px;
            flex-shrink: 0;
            background: #fff;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 26px;
            line-height: 1;
            color: rgba(255,255,255,0.8);
            cursor: pointer;
            padding: 0 4px;
            transition: color .15s;
            flex-shrink: 0;   /* tidak pernah diperkecil */
            margin-left: 8px;
        }
        .close-btn:hover { color: #fff; }

        /* ============================================================
           BARCODE SCAN BUTTON
        ============================================================ */
        .barcode-input-wrap {
            display: flex;
            gap: 0;
        }
        .barcode-input-wrap input {
            border-radius: 6px 0 0 6px !important;
            flex: 1;
        }
        .btn-scan {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 14px;
            background: #4a5568;
            color: white;
            border: none;
            border-radius: 0 6px 6px 0;
            cursor: pointer;
            font-size: 18px;
            transition: background .2s;
            position: relative;
        }
        .btn-scan:hover { background: #2d3748; }
        .btn-scan.scanning {
            background: #e53e3e;
            animation: scan-pulse 0.8s infinite;
        }
        @keyframes scan-pulse {
            0%,100% { background: #e53e3e; }
            50%      { background: #fc8181; }
        }

        /* Tooltip kecil di btn scan */
        .btn-scan::after {
            content: attr(data-tip);
            position: absolute;
            bottom: calc(100% + 6px);
            right: 0;
            background: #2d3748;
            color: #fff;
            font-size: 11px;
            white-space: nowrap;
            padding: 4px 8px;
            border-radius: 4px;
            opacity: 0;
            pointer-events: none;
            transition: opacity .2s;
        }
        .btn-scan:hover::after { opacity: 1; }

        /* Indikator status scan */
        .scan-status {
            display: none;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            margin-top: 5px;
            padding: 4px 10px;
            border-radius: 6px;
        }
        .scan-status.active {
            display: flex;
            background: #fff5f5;
            color: #c53030;
            border: 1px solid #fc8181;
        }
        .scan-status.success {
            display: flex;
            background: #f0fff4;
            color: #276749;
            border: 1px solid #9ae6b4;
        }
        @keyframes blink { 0%,100%{opacity:1} 50%{opacity:0.3} }
        .blink { animation: blink 1s infinite; }

        /* ============================================================
           FIFO
        ============================================================ */
        .fifo-section {
            background: linear-gradient(135deg,#ebf8ff 0%,#e6fffa 100%);
            border: 2px solid #90cdf4;
            border-radius: 9px;
            padding: 10px 12px;
            margin-bottom: 0;
        }
        .fifo-section-title {
            font-size: 11px;
            font-weight: 700;
            color: #2b6cb0;
            text-transform: uppercase;
            letter-spacing: .05em;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .fifo-info-box {
            background: rgba(66,153,225,.1);
            border-left: 3px solid #4299e1;
            padding: 7px 11px;
            border-radius: 0 6px 6px 0;
            font-size: 12px;
            color: #2c5282;
            margin-bottom: 12px;
            line-height: 1.5;
        }

        /* FIFO badges (tabel) */
        .fifo-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 9px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }
        .fifo-safe     { background:#ebf8ff; color:#2b6cb0; border:1px solid #bee3f8; }
        .fifo-good     { background:#c6f6d5; color:#276749; border:1px solid #9ae6b4; }
        .fifo-warning  { background:#fefcbf; color:#744210; border:1px solid #f6e05e; }
        .fifo-critical { background:#fed7d7; color:#9b2c2c; border:1px solid #fc8181; animation:pulse-red 1.5s infinite; }
        .fifo-expired  { background:#2d3748; color:#fc8181; border:1px solid #4a5568; }
        .fifo-no-date  { background:#f7fafc; color:#a0aec0; border:1px solid #e2e8f0; }
        @keyframes pulse-red { 0%,100%{opacity:1} 50%{opacity:.6} }

        .fifo-progress { width:100%; height:5px; background:#e2e8f0; border-radius:3px; margin-top:5px; overflow:hidden; }
        .fifo-progress-fill { height:100%; border-radius:3px; }
        .fifo-dates { color:#718096; margin-top:3px; line-height:1.4; }
        .row-expired  { background:#fff5f5 !important; }
        .row-critical { background:#fffaf0 !important; }

        /* ============================================================
           LEGEND
        ============================================================ */
        .fifo-legend {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 10px;
            padding: 8px 13px;
            background: #f7fafc;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            font-size: 12px;
            align-items: center;
        }

        /* ============================================================
           MISC
        ============================================================ */
        .header-section { display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; }
        .form-row { display:flex; gap:10px; }
        .form-actions { display:flex; gap:10px; justify-content:flex-end; margin-top:18px; padding-top:14px; border-top:1px solid #e2e8f0; }
        .low-stock { background:#ed8936; color:white; font-weight:700; }
        .badge { display:inline-block; padding:3px 8px; font-size:12px; border-radius:4px; background:#e9ecef; color:#495057; }
        .badge-user { display:inline-block; padding:4px 10px; font-size:12px; font-weight:500; border-radius:4px; background:#28a745; color:white; }
        .form-group { margin-bottom:9px; }
        .form-group label { display:block; margin-bottom:3px; font-weight:500; color:#333; font-size:12px; }
        .form-group input,
        .form-group select { width:100%; padding:6px 10px; border:1px solid #ddd; border-radius:6px; font-size:13px; box-sizing:border-box; }
        .form-group input:focus,
        .form-group select:focus { outline:none; border-color:#4CAF50; box-shadow:0 0 0 2px rgba(76,175,80,.1); }
        .form-section-divider { font-size:10px; font-weight:700; color:#718096; text-transform:uppercase; letter-spacing:.05em; margin:10px 0 8px; padding-bottom:4px; border-bottom:1px solid #e2e8f0; }

        /* action buttons tabel */
        .action-buttons { display:flex; gap:6px; justify-content:center; }
        .action-buttons button {
            display:inline-flex; align-items:center; justify-content:center; gap:4px;
            padding:6px 13px; font-size:13px; font-weight:500;
            border-radius:5px; border:none; cursor:pointer; transition:all .2s; white-space:nowrap;
        }
        .btn-edit  { background:#2196F3; color:white; }
        .btn-edit:hover  { background:#0b7dda; transform:translateY(-1px); }
        .btn-hapus { background:#f44336; color:white; }
        .btn-hapus:hover { background:#da190b; transform:translateY(-1px); }
        .action-buttons button:disabled { opacity:.6; cursor:not-allowed; transform:none !important; }

        /* primary buttons */
        .btn-success  { background:#28a745; color:white; padding:9px 18px; border:none; border-radius:6px; cursor:pointer; font-size:14px; font-weight:500; display:inline-flex; align-items:center; gap:7px; transition:all .2s; }
        .btn-success:hover { background:#218838; }
        .btn-secondary{ background:#6c757d; color:white; padding:9px 18px; border:none; border-radius:6px; cursor:pointer; font-size:14px; font-weight:500; display:inline-flex; align-items:center; gap:7px; }
        .btn-secondary:hover { background:#5a6268; }
        .btn { background:#6558d3; color:white; padding:8px 16px; border:none; border-radius:6px; cursor:pointer; font-size:14px; display:inline-flex; align-items:center; gap:6px; }
        .btn:hover { background:#5348c0; }

        /* search bar */
        .search-bar {
            display: flex;
            gap: 8px;
            margin-bottom: 10px;
            align-items: center;
        }
        .search-bar-input-wrap {
            flex: 0 0 50%;
            max-width: 50%;
            min-width: 0;
            position: relative;
            display: flex;
            align-items: center;
        }
        .search-bar-input-wrap .search-icon {
            position: absolute;
            left: 11px;
            color: #a0aec0;
            font-size: 14px;
            pointer-events: none;
        }
        .search-bar-input-wrap input {
            width: 100%;
            padding: 9px 12px 9px 34px;
            border: 1.5px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            box-sizing: border-box;
            transition: border-color .2s, box-shadow .2s;
            background: #fff;
        }
        .search-bar-input-wrap input:focus {
            outline: none;
            border-color: #4299e1;
            box-shadow: 0 0 0 3px rgba(66,153,225,.12);
        }
        .search-bar select {
            padding: 9px 12px;
            border: 1.5px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            background: #fff;
            color: #2d3748;
            cursor: pointer;
            transition: border-color .2s;
            min-width: 155px;
        }
        .search-bar select:focus {
            outline: none;
            border-color: #4299e1;
            box-shadow: 0 0 0 3px rgba(66,153,225,.12);
        }
        .search-bar .btn-cari {
            padding: 9px 18px;
            background: #4299e1;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
            transition: background .2s;
        }
        .search-bar .btn-cari:hover { background: #2b6cb0; }

        /* ============================================================
           RESPONSIVE MOBILE
        ============================================================ */
        @media (max-width: 768px) {

            /* Layout: page scroll normal */
            html, body    { height: auto; overflow: auto; }
            .page-wrapper { height: auto; overflow: visible; }
            .page-body    { flex: none; overflow: visible; padding: 12px 14px 80px; }
            .table-area   { overflow: visible; overflow-x: auto; -webkit-overflow-scrolling: touch; }

            /* Header: tombol tambah full-width */
            .header-section { flex-direction: column; align-items: stretch; gap: 10px; margin-bottom: 12px; }
            .header-section h1 { font-size: 18px; }
            .header-section .btn-success { width: 100%; justify-content: center; padding: 12px; font-size: 15px; }

            /* FIFO legend: scroll horizontal */
            .fifo-legend { flex-wrap:nowrap; overflow-x:auto; scrollbar-width:none; -webkit-overflow-scrolling:touch; gap:6px; padding:8px 10px; }
            .fifo-legend::-webkit-scrollbar { display:none; }

            /* Search: stack vertikal, perbaikan tampilan mobile */
            .search-bar { flex-direction: column; gap: 8px; }
            .search-bar-input-wrap {
                flex: none;
                width: 100%;
                max-width: 100%;
            }
            .search-bar-input-wrap input {
                font-size: 16px;
                width: 100%;
                padding: 11px 12px 11px 36px;
            }
            .search-bar select {
                font-size: 16px;
                width: 100%;
                box-sizing: border-box;
                padding: 11px 12px;
                min-width: unset;
            }
            .search-bar .btn-cari { width: 100%; justify-content: center; padding: 12px; font-size: 15px; }

            /* Tabel: scroll horizontal, font kecil */
            #products-table thead th,
            #products-table td { font-size: 12px; padding: 8px 10px; white-space: nowrap; }

            /* Foto lebih kecil */
            #products-table td img { width:36px !important; height:36px !important; }

            /* Tombol aksi ramping */
            .action-buttons { gap: 4px; }
            .action-buttons button { padding: 6px 10px; font-size: 12px; }

            /* MODAL: full-screen bottom sheet */
            .modal { padding: 0; align-items: flex-end; }
            .modal-content {
                width: 100%;
                max-width: 100%;
                max-height: 95vh;
                border-radius: 20px 20px 0 0;
                display: flex;
                flex-direction: column;
                overflow: hidden;
            }
            .modal-header {
                position: sticky;
                top: 0;
                z-index: 10;
                border-radius: 20px 20px 0 0;
                padding: 14px 18px;
                flex-shrink: 0;
            }
            .modal-header h3 { font-size: 14px; }

            /* Body modal: scrollable */
            .modal-body {
                display: block;
                overflow-y: auto;
                overflow-x: hidden;
                -webkit-overflow-scrolling: touch;
                padding: 14px 16px 0;
                flex: 1;
            }

            /* Form 1 kolom */
            .modal-cols { display: block; }
            .modal-col  { margin-bottom: 4px; }

            /* form-row tetap 2 kolom di dalam modal */
            .modal-body .form-row { display: flex; gap: 8px; }
            .modal-body .form-row .form-group { flex: 1; }

            /* Cegah zoom iOS */
            .modal-body input,
            .modal-body select { font-size: 16px !important; }

            /* Footer tombol — ikut scroll konten, tidak sticky */
            .modal-form-footer {
                padding: 12px 0 20px;
                margin-top: 12px;
                display: flex;
                flex-direction: row;
                gap: 10px;
            }
            .modal-form-footer .btn-secondary { flex: 1; justify-content: center; }
            .modal-form-footer .btn-success   { flex: 2; justify-content: center; padding: 12px; font-size: 15px; }

            /* Sembunyikan modal-footer lama */
            .modal-footer { display: none !important; }
        }

        @media (max-width: 400px) {
            .page-body { padding: 10px 10px 80px; }
            .action-buttons button { padding: 5px 8px; font-size: 11px; }
            .modal-form-footer .btn-secondary,
            .modal-form-footer .btn-success { font-size: 13px; padding: 10px 8px; }
        }
    </style>
</head>
<body>

<div class="page-wrapper">

    <!-- Header dari file terpisah -->
    <?php include 'header.php'; ?>

    <!-- Konten utama -->
    <div class="page-body">

        <!-- ── STATIC AREA (tidak scroll) ── -->
        <div class="static-area">

            <div class="header-section">
                <h1 style="margin:0;font-size:22px;"><i class="fas fa-boxes"></i> Manajemen Produk</h1>
                <button type="button" id="btn-tambah-produk" class="btn-success">
                    <i class="fas fa-plus"></i> Tambah Produk Baru
                </button>
            </div>

            <!-- FIFO Legend -->
            <div class="fifo-legend">
                <strong style="margin-right:2px;"><i class="fas fa-clock"></i> FIFO:</strong>
                <span class="fifo-badge fifo-safe">🧊 &gt;90 hari</span>
                <span class="fifo-badge fifo-good">✅ 31–90 hari</span>
                <span class="fifo-badge fifo-warning">⚠️ 8–30 hari</span>
                <span class="fifo-badge fifo-critical">🚨 1–7 hari</span>
                <span class="fifo-badge fifo-expired">💀 Expired</span>
                <span class="fifo-badge fifo-no-date">— Belum diset</span>
            </div>

            <!-- Search -->
            <div class="search-bar">
                <div class="search-bar-input-wrap">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="search-product" placeholder="Cari barcode / nama / kategori...">
                </div>
                <select id="filter-category">
                    <option value="">Semua Kategori</option>
                    <option value="Bahan Pokok">Bahan Pokok</option>
                    <option value="Minyak">Minyak</option>
                    <option value="Protein">Protein</option>
                    <option value="Makanan Instan">Makanan Instan</option>
                    <option value="Minuman">Minuman</option>
                    <option value="Snack">Snack</option>
                    <option value="Bumbu">Bumbu</option>
                    <option value="Lainnya">Lainnya</option>
                </select>
                <button type="button" onclick="loadProducts()" class="btn-cari">
                    <i class="fas fa-search"></i> Cari
                </button>
            </div>

        </div><!-- /static-area -->

        <!-- ── TABLE AREA (scroll di sini saja) ── -->
        <div class="table-area">
            <p class="swipe-hint" style="display:none;font-size:11px;color:#a0aec0;text-align:center;padding:5px 0 3px;margin:0;">
                <i class="fas fa-arrows-alt-h"></i> Geser kiri-kanan untuk lihat semua kolom
            </p>
            <table id="products-table">
                <thead>
                    <tr>
                        <th>Foto Produk</th>
                        <th>Barcode</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                        <th>Harga Beli</th>
                        <th>Harga Jual</th>
                        <th>Satuan</th>
                        <th>Ditambahkan Oleh</th>
                        <th><i class="fas fa-clock"></i> FIFO / Expired</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="10" style="text-align:center;padding:40px;color:#718096;">
                            <i class="fas fa-spinner fa-spin"></i> Memuat data produk...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div><!-- /table-area -->

    </div><!-- /page-body -->
</div><!-- /page-wrapper -->


<!-- ═══════════════════════════════════════════════════
     MODAL TAMBAH / EDIT PRODUK
════════════════════════════════════════════════════ -->
<div id="product-modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modal-title"><i class="fas fa-box"></i> Tambah Produk Baru</h3>
            <button type="button" class="close-btn" id="btn-close-modal">&times;</button>
        </div>

        <div class="modal-body">
            <form id="product-form" onsubmit="return false;">
                <input type="hidden" id="product-id">

                <div class="modal-cols">

                    <!-- ══ KOLOM KIRI: Info Produk ══ -->
                    <div class="modal-col">
                        <div class="form-section-divider"><i class="fas fa-info-circle"></i> Informasi Produk</div>

                        <div class="form-group">
                            <label><i class="fas fa-barcode"></i> Barcode *</label>
                            <div class="barcode-input-wrap">
                                <input type="text" id="barcode" placeholder="Ketik atau scan barcode..." required autocomplete="off">
                                <button type="button" id="btn-scan-barcode" class="btn-scan"
                                        data-tip="Aktifkan mode scan (USB/Bluetooth scanner)">
                                    <i class="fas fa-qrcode"></i>
                                </button>
                            </div>
                            <div class="scan-status" id="scan-status">
                                <i class="fas fa-circle blink"></i>
                                <span id="scan-status-text">Mode scan aktif — arahkan scanner ke barcode...</span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Nama Produk *</label>
                            <input type="text" id="name" required>
                        </div>

                        <div class="form-group">
                            <label>Kategori</label>
                            <select id="category">
                                <option value="Bahan Pokok">Bahan Pokok</option>
                                <option value="Minyak">Minyak</option>
                                <option value="Protein">Protein</option>
                                <option value="Makanan Instan">Makanan Instan</option>
                                <option value="Minuman">Minuman</option>
                                <option value="Snack">Snack</option>
                                <option value="Bumbu">Bumbu</option>
                                <option value="Lainnya">Lainnya</option>
                            </select>
                        </div>

                        <div class="form-row">
                            <div class="form-group" style="flex:1;">
                                <label>Harga Beli *</label>
                                <input type="number" id="purchase_price" step="100" min="0" required>
                            </div>
                            <div class="form-group" style="flex:1;">
                                <label>Harga Jual *</label>
                                <input type="number" id="selling_price" step="100" min="0" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group" style="flex:1;">
                                <label>Stok Awal</label>
                                <input type="number" id="stock" value="0" min="0">
                            </div>
                            <div class="form-group" style="flex:1;">
                                <label>Stok Minimum</label>
                                <input type="number" id="min_stock" value="10" min="0">
                            </div>
                            <div class="form-group" style="flex:1;">
                                <label>Satuan</label>
                                <select id="unit">
                                    <option value="pcs">pcs</option>
                                    <option value="kg">kg</option>
                                    <option value="liter">liter</option>
                                    <option value="karung">karung</option>
                                    <option value="dus">dus</option>
                                    <option value="pak">pak</option>
                                    <option value="botol">botol</option>
                                </select>
                            </div>
                        </div>
                    </div><!-- /kolom kiri -->

                    <!-- ══ KOLOM KANAN: FIFO ══ -->
                    <div class="modal-col">
                        <div class="form-section-divider"><i class="fas fa-history"></i> Masa Simpan Gudang</div>

                        <div class="fifo-section">
                            <div class="fifo-section-title">
                                <i class="fas fa-sort-amount-up"></i> First In, First Out (FIFO)
                            </div>

                            <div class="form-group">
                                <label><i class="fas fa-calendar-plus" style="color:#4299e1;"></i> Tanggal Masuk Gudang</label>
                                <input type="date" id="entry_date">
                            </div>

                            <div class="form-group">
                                <label><i class="fas fa-hourglass-half" style="color:#ed8936;"></i> Lama Simpan (hari)</label>
                                <input type="number" id="shelf_life_days" min="1" max="3650" placeholder="0">
                            </div>

                            <div class="form-group" style="margin-bottom:0;">
                                <label>
                                    <i class="fas fa-calendar-times" style="color:#e53e3e;"></i> Tanggal Expired
                                    <small style="color:#718096;font-weight:400;">(otomatis / ubah manual)</small>
                                </label>
                                <input type="date" id="expired_date">
                            </div>
                        </div>

                        <div class="fifo-info-box" style="margin-top:10px;">
                            <i class="fas fa-info-circle"></i>
                            Isi <strong>Tanggal Masuk</strong> + <strong>Lama Simpan</strong> → expired otomatis terhitung.<br>
                            Atau isi <strong>Tanggal Expired</strong> langsung → lama simpan menyesuaikan.
                        </div>
                    </div><!-- /kolom kanan -->

                </div><!-- /modal-cols -->

                <!-- foto produk diinjeksi JS di sini -->

                <!-- ══ TOMBOL — di dalam form, ikut scroll ══ -->
                <div class="modal-form-footer">
                    <button type="button" id="btn-batal" class="btn-secondary">
                        <i class="fas fa-times"></i> Batal
                    </button>
                    <button type="button" id="btn-simpan" class="btn-success">
                        <i class="fas fa-save"></i> Simpan Produk
                    </button>
                </div>

            </form>
        </div><!-- /modal-body -->

        <!-- ══ TOMBOL SIMPAN & BATAL — di luar modal-body, selalu terlihat ══ -->
    </div><!-- /modal-content -->
</div>


<!-- ═══ JS ═══ -->
<script src="js/product.js?v=3.2.<?php echo time(); ?>"></script>

<script>
/* ── Semua event listener dipasang setelah DOM ready ── */
document.addEventListener('DOMContentLoaded', function () {

    /* Tombol utama */
    document.getElementById('btn-tambah-produk').addEventListener('click', showAddProductModal);
    document.getElementById('btn-close-modal').addEventListener('click', closeModal);
    document.getElementById('btn-batal').addEventListener('click', closeModal);
    document.getElementById('btn-simpan').addEventListener('click', saveProduct);

    /* Tutup modal klik backdrop */
    document.getElementById('product-modal').addEventListener('click', function (e) {
        if (e.target === this) closeModal();
    });

    /* FIFO sync */
    document.getElementById('entry_date').addEventListener('change', syncFifo);
    document.getElementById('shelf_life_days').addEventListener('input', syncFifo);
    document.getElementById('expired_date').addEventListener('change', syncFromExpired);

    /* Search */
    document.getElementById('search-product').addEventListener('keyup', function (e) {
        if (e.key === 'Enter') loadProducts();
    });
    document.getElementById('filter-category').addEventListener('change', loadProducts);

    /* ── BARCODE SCANNER ── */
    initBarcodeScanner();

    /* Swipe hint hanya di mobile */
    if (window.innerWidth <= 768) {
        const hint = document.querySelector('.swipe-hint');
        if (hint) hint.style.display = 'block';
    }
});

/* ─────────────────────────────────────────
   FIFO AUTO-SYNC
───────────────────────────────────────── */
function syncFifo() {
    const entry = document.getElementById('entry_date').value;
    const shelf = parseInt(document.getElementById('shelf_life_days').value);
    if (entry && shelf > 0) {
        const d = new Date(entry);
        d.setDate(d.getDate() + shelf);
        document.getElementById('expired_date').value = d.toISOString().split('T')[0];
    }
}
function syncFromExpired() {
    const entry   = document.getElementById('entry_date').value;
    const expired = document.getElementById('expired_date').value;
    if (entry && expired) {
        const diff = Math.ceil((new Date(expired) - new Date(entry)) / 86400000);
        if (diff > 0) document.getElementById('shelf_life_days').value = diff;
    }
}

/* ─────────────────────────────────────────
   BARCODE SCANNER LOGIC
   Bekerja untuk alat scan USB & Bluetooth.
   Alat scan mengirim karakter cepat lalu
   diakhiri Enter — kita deteksi pola itu.
───────────────────────────────────────── */
function initBarcodeScanner() {
    const btn        = document.getElementById('btn-scan-barcode');
    const input      = document.getElementById('barcode');
    const statusEl   = document.getElementById('scan-status');
    const statusText = document.getElementById('scan-status-text');

    let scanMode    = false;   // apakah mode scan aktif
    let scanBuffer  = '';      // buffer karakter dari scanner
    let bufferTimer = null;    // timer reset buffer

    /* Tombol scan: toggle mode */
    btn.addEventListener('click', function () {
        scanMode = !scanMode;

        if (scanMode) {
            btn.classList.add('scanning');
            btn.setAttribute('data-tip', 'Klik untuk nonaktifkan scan');
            statusEl.className = 'scan-status active';
            statusText.textContent = 'Mode scan aktif — arahkan scanner ke barcode produk...';
            input.value = '';
            input.focus();
        } else {
            deactivateScan();
        }
    });

    /* ── Strategi 1: keydown global (USB HID scanner mengirim keydown) ── */
    document.addEventListener('keydown', function (e) {
        /* Hanya proses kalau modal terbuka */
        if (!document.getElementById('product-modal').classList.contains('is-open')) return;

        /* Abaikan kalau fokus ada di field lain (bukan barcode & bukan body) */
        const active = document.activeElement;
        const ignoredFields = ['name','purchase_price','selling_price','stock','min_stock',
                               'entry_date','shelf_life_days','expired_date','category','unit'];
        if (ignoredFields.includes(active.id)) return;

        /* Karakter printable */
        if (e.key.length === 1 && !e.ctrlKey && !e.altKey && !e.metaKey) {
            scanBuffer += e.key;

            /* Reset buffer kalau tidak ada input baru dalam 100ms */
            clearTimeout(bufferTimer);
            bufferTimer = setTimeout(() => { scanBuffer = ''; }, 100);
        }

        /* Enter = scanner selesai kirim barcode */
        if (e.key === 'Enter') {
            const code = scanBuffer.replace(/\r?\n?$/, '').trim();
            scanBuffer = '';
            clearTimeout(bufferTimer);

            if (code.length >= 3) {
                e.preventDefault();
                handleScanResult(code);
            }
        }
    });

    /* ── Strategi 2: input event pada field barcode (Bluetooth HID) ── */
    let prevLength = 0;
    input.addEventListener('input', function () {
        const val = input.value;

        /* Kalau panjang teks bertambah ≥8 karakter sekaligus = dari scanner */
        if (val.length - prevLength >= 6) {
            clearTimeout(bufferTimer);
            bufferTimer = setTimeout(function () {
                const code = input.value.trim();
                if (code.length >= 3) handleScanResult(code);
            }, 80);
        }
        prevLength = val.length;
    });

    /* ── Fungsi handle hasil scan ── */
    function handleScanResult(code) {
        input.value = code;
        prevLength  = code.length;

        /* Feedback visual sukses */
        statusEl.className   = 'scan-status success';
        statusText.textContent = '✅ Barcode terbaca: ' + code;

        /* Nonaktifkan mode scan setelah berhasil */
        setTimeout(deactivateScan, 1800);

        /* Fokus ke nama produk supaya user bisa lanjut isi form */
        setTimeout(function () {
            document.getElementById('name').focus();
        }, 200);
    }

    function deactivateScan() {
        scanMode = false;
        btn.classList.remove('scanning');
        btn.setAttribute('data-tip', 'Aktifkan mode scan (USB/Bluetooth scanner)');
        statusEl.className = 'scan-status';
    }
}
</script>

</body>
</html>