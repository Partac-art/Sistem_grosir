<?php
require_once 'session_check.php';
// Admin dan kasir bisa akses penjualan
checkAccess(['admin', 'cashier']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Penjualan - Grosir Sembako</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ══ PAYMENT BADGE ══ */
        .payment-badge {
            padding: 3px 10px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: 700;
            display: inline-block;
            text-transform: capitalize;
            white-space: nowrap;
        }
        .payment-badge.cash     { background:#d4edda; color:#155724; }
        .payment-badge.transfer { background:#cce5ff; color:#004085; }
        .payment-badge.credit   { background:#fff3cd; color:#856404; }

        /* ══ BADGE KASIR ══ */
        .badge-user {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            font-size: 11px;
            font-weight: 500;
            border-radius: 4px;
            background: #6c757d;
            color: white;
            white-space: nowrap;
        }

        /* ══ SALE HEADER INFO (dalam modal) ══ */
        .sale-header-info {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
            margin-bottom: 16px;
            padding: 12px 14px;
            background: #f8f9fa;
            border-radius: 8px;
            font-size: 13px;
            line-height: 1.6;
        }

        /* ══ SEARCH / FILTER SECTION ══ */
        .search-section { margin-bottom: 14px; }

        /* ── Period Shortcut Chips ── */
        .period-chips {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            margin-bottom: 10px;
            align-items: center;
        }
        .period-label {
            font-size: 11.5px;
            font-weight: 700;
            color: #718096;
            text-transform: uppercase;
            letter-spacing: .05em;
            margin-right: 4px;
            white-space: nowrap;
        }
        .chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 13px;
            border-radius: 20px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            border: 1.5px solid #e2e8f0;
            background: #fff;
            color: #4a5568;
            transition: all .18s;
            white-space: nowrap;
        }
        .chip:hover  { border-color: #667eea; color: #667eea; background: #eef0fe; }
        .chip.active { background: #667eea; color: white; border-color: #667eea; box-shadow: 0 2px 8px rgba(102,126,234,.3); }

        /* ── Summary Stat Cards ── */
        .period-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 14px;
        }
        .pstat {
            background: white;
            border-radius: 10px;
            padding: 12px 16px;
            box-shadow: 0 1px 4px rgba(0,0,0,.06);
            border: 1px solid #e2e8f0;
            border-left: 3px solid #667eea;
            display: flex;
            flex-direction: column;
            gap: 3px;
        }
        .pstat.green  { border-left-color: #38a169; }
        .pstat.orange { border-left-color: #ed8936; }
        .pstat.teal   { border-left-color: #319795; }
        .pstat-label  { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: #a0aec0; }
        .pstat-value  { font-size: 18px; font-weight: 800; color: #1a1d2e; line-height: 1.2; }
        .pstat-value.sm { font-size: 13px; font-weight: 700; }
        .pstat-sub    { font-size: 10.5px; color: #718096; }

        .filter-bar {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
        }

        /* Grup tanggal */
        .date-group {
            display: flex;
            gap: 6px;
            align-items: center;
            flex-shrink: 0;
        }
        .date-group label {
            font-size: 12px;
            color: #718096;
            white-space: nowrap;
        }
        .date-group input[type="date"] {
            padding: 8px 10px;
            border: 1.5px solid #e2e8f0;
            border-radius: 7px;
            font-size: 13px;
            background: #fff;
            transition: border-color .2s, box-shadow .2s;
            cursor: pointer;
        }
        .date-group input[type="date"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,.12);
        }

        /* Search invoice */
        .search-invoice-wrap {
            flex: 1;
            min-width: 180px;
            position: relative;
            display: flex;
            align-items: center;
        }
        .search-invoice-wrap .search-icon {
            position: absolute;
            left: 10px;
            color: #a0aec0;
            font-size: 13px;
            pointer-events: none;
        }
        .search-invoice-wrap input {
            width: 100%;
            padding: 8px 10px 8px 32px;
            border: 1.5px solid #e2e8f0;
            border-radius: 7px;
            font-size: 13px;
            box-sizing: border-box;
            background: #fff;
            transition: border-color .2s, box-shadow .2s;
        }
        .search-invoice-wrap input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,.12);
        }

        /* Grup tombol ekspor (admin saja) */
        .export-group {
            display: flex;
            gap: 6px;
            flex-shrink: 0;
        }
        .btn-csv {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            background: #38a169;
            color: white;
            border: none;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: background .2s;
            white-space: nowrap;
        }
        .btn-csv:hover { background: #276749; }

        .btn-word {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            background: #2b579a;
            color: white;
            border: none;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: background .2s;
            white-space: nowrap;
        }
        .btn-word:hover { background: #1e3f6e; }
        .btn-word:disabled { opacity: .6; cursor: not-allowed; }

        /* ── RESPONSIVE for new elements ── */
        @media (max-width: 768px) {
            .period-chips { gap: 5px; }
            .chip { font-size: 12px; padding: 5px 11px; }
            .period-stats { grid-template-columns: repeat(2, 1fr); gap: 8px; }
            .pstat { padding: 10px 12px; }
            .pstat-value { font-size: 16px; }
            .pstat-value.sm { font-size: 12px; }
        }
        @media (max-width: 480px) {
            .period-stats { grid-template-columns: repeat(2, 1fr); }
            .period-chips { flex-wrap: wrap; }
        }

        /* ══ MODAL ══ */
        .modal {
            display: none;
            position: fixed;
            z-index: 9999;
            inset: 0;
            background: rgba(0,0,0,.45);
            align-items: center;
            justify-content: center;
            padding: 16px;
            box-sizing: border-box;
        }
        /* Trick: display:block dari JS, flex via CSS */
        .modal[style*="block"] { display: flex !important; }

        .modal-content {
            background: white;
            width: 100%;
            max-width: 820px;
            border-radius: 12px;
            box-shadow: 0 8px 40px rgba(0,0,0,.22);
            display: flex;
            flex-direction: column;
            max-height: 92vh;
        }
        .modal-header {
            padding: 14px 20px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-shrink: 0;
            background: linear-gradient(135deg,#2d3748,#4a5568);
            border-radius: 12px 12px 0 0;
            color: white;
        }
        .modal-header h3 {
            margin: 0;
            font-size: 15px;
            flex: 1;
            min-width: 0;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
        }
        .modal-body {
            padding: 16px 20px;
            overflow-y: auto;
            overflow-x: hidden;
            flex: 1;
        }
        .modal-footer {
            padding: 12px 20px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            flex-shrink: 0;
        }
        .close-btn {
            font-size: 24px;
            font-weight: bold;
            cursor: pointer;
            color: rgba(255,255,255,.8);
            flex-shrink: 0;
            margin-left: 8px;
            line-height: 1;
            background: none;
            border: none;
        }
        .close-btn:hover { color: #fff; }

        /* ══ ACTION BUTTONS (tabel) ══ */
        .action-buttons {
            display: flex;
            gap: 5px;
            justify-content: center;
            white-space: nowrap;
        }
        .action-buttons button {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 6px 11px;
            font-size: 12px;
            font-weight: 500;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            transition: all .18s;
            white-space: nowrap;
        }

        /* ══ RESPONSIVE MOBILE ══ */
        @media (max-width: 768px) {
            .header-section { flex-direction: column; align-items: stretch; gap: 8px; margin-bottom: 12px; }
            .header-section h1 { font-size: 17px; }
            .header-section .btn-success { width: 100%; justify-content: center; }

            .filter-bar { flex-direction: column; align-items: stretch; }

            .date-group { justify-content: space-between; }
            .date-group input[type="date"] { flex: 1; font-size: 16px; padding: 10px 8px; }
            .date-group label { display: none; } /* sembunyikan label di mobile */

            .search-invoice-wrap { width: 100%; }
            .search-invoice-wrap input { font-size: 16px; padding: 10px 10px 10px 34px; }

            .export-group { gap: 6px; }
            .export-group .btn-csv,
            .export-group .btn-word { flex: 1; justify-content: center; padding: 10px 8px; font-size: 13px; }

            #sales-table thead th,
            #sales-table td { font-size: 11px; padding: 7px 8px; white-space: nowrap; }

            .action-buttons button { padding: 5px 7px; font-size: 10px; }

            .modal { padding: 0; align-items: flex-end; }
            .modal-content { max-width: 100%; max-height: 94vh; border-radius: 18px 18px 0 0; }
            .modal-header { border-radius: 18px 18px 0 0; padding: 13px 16px; }
            .modal-body { padding: 12px 14px; }
            .modal-footer { padding: 10px 14px; gap: 7px; }
            .modal-footer .btn,
            .modal-footer .btn-secondary { flex: 1; justify-content: center; padding: 10px 8px; }

            .sale-header-info { grid-template-columns: 1fr; font-size: 12px; }

            #detail-table thead th,
            #detail-table td { font-size: 11px; padding: 6px 8px; white-space: nowrap; }
        }

        /* ══ PRINT: hanya cetak area modal detail ══ */
        @media print {
            body * { visibility: hidden; }
            #sale-detail-modal, #sale-detail-modal * { visibility: visible; }
            #sale-detail-modal { position: absolute; left: 0; top: 0; width: 100%; }
            .modal-footer { display: none !important; }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <main class="container">

        <!-- ── Header halaman ── -->
        <div class="header-section">
            <h1><i class="fas fa-shopping-cart"></i> Transaksi Penjualan</h1>
            <?php if ($_SESSION['user_type'] === 'cashier'): ?>
                <button onclick="window.location.href='scan.php'" class="btn-success">
                    <i class="fas fa-plus"></i> Transaksi Baru
                </button>
            <?php endif; ?>
        </div>

        <!-- ── Period shortcut chips ── -->
        <div class="search-section">

            <div class="period-chips"<?php echo ($_SESSION['user_type'] !== 'admin') ? ' style="display:none;"' : ''; ?>>
                <span class="period-label"><i class="fas fa-calendar-alt"></i> Periode:</span>
                <button class="chip" onclick="setPeriod('today')"><i class="fas fa-sun"></i> Hari Ini</button>
                <button class="chip" onclick="setPeriod('yesterday')"><i class="fas fa-history"></i> Kemarin</button>
                <button class="chip active" onclick="setPeriod('this_week')"><i class="fas fa-calendar-week"></i> Minggu Ini</button>
                <button class="chip" onclick="setPeriod('last_week')"><i class="fas fa-step-backward"></i> Minggu Lalu</button>
                <button class="chip" onclick="setPeriod('this_month')"><i class="fas fa-calendar"></i> Bulan Ini</button>
                <button class="chip" onclick="setPeriod('last_month')"><i class="fas fa-calendar-minus"></i> Bulan Lalu</button>
                <button class="chip" onclick="setPeriod('this_year')"><i class="fas fa-chart-line"></i> Tahun Ini</button>
                <button class="chip" id="chip-custom" onclick="setPeriod('custom')"><i class="fas fa-sliders-h"></i> Custom</button>
            </div>

            <!-- Summary stat cards — diisi JS (khusus admin) -->
            <?php if ($_SESSION['user_type'] === 'admin'): ?>
            <div class="period-stats">
                <div class="pstat">
                    <div class="pstat-label">Total Transaksi</div>
                    <div class="pstat-value" id="ps-count">—</div>
                    <div class="pstat-sub" id="ps-period">memuat...</div>
                </div>
                <div class="pstat green">
                    <div class="pstat-label">Total Pendapatan</div>
                    <div class="pstat-value sm" id="ps-revenue">—</div>
                    <div class="pstat-sub" id="ps-avg">rata-rata per transaksi</div>
                </div>
                <div class="pstat orange">
                    <div class="pstat-label">Rata-rata / Hari</div>
                    <div class="pstat-value sm" id="ps-daily">—</div>
                    <div class="pstat-sub" id="ps-days">— hari aktif</div>
                </div>
                <div class="pstat teal">
                    <div class="pstat-label">Transaksi Terbesar</div>
                    <div class="pstat-value sm" id="ps-max">—</div>
                    <div class="pstat-sub" id="ps-max-date">—</div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Date range input (tampil saat Custom dipilih) -->
            <div class="filter-bar">
                <div class="date-group" id="date-range-group">
                    <label>Dari</label>
                    <input type="date" id="start-date" value="<?php echo date('Y-m-d', strtotime('monday this week')); ?>"
                           title="Tanggal mulai">
                    <label>s/d</label>
                    <input type="date" id="end-date"   value="<?php echo date('Y-m-d'); ?>"
                           title="Tanggal selesai">
                </div>

                <!-- Search invoice — auto-filter lokal saat ketik -->
                <div class="search-invoice-wrap">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="search-invoice"
                           placeholder="Cari nomor invoice..."
                           autocomplete="off">
                </div>

                <!-- Tombol ekspor (hanya admin) -->
                <?php if ($_SESSION['user_type'] === 'admin'): ?>
                <div class="export-group">
                    <button onclick="exportSales()" class="btn-csv" title="Export ke CSV">
                        <i class="fas fa-file-csv"></i> CSV
                    </button>
                    <button id="btn-export-word" onclick="exportWord()" class="btn-word"
                            title="Export laporan ke Word (.docx)">
                        <i class="fas fa-file-word"></i> Laporan Word
                    </button>
                </div>
                <?php endif; ?>

            </div>
        </div>

        <!-- ── Tabel transaksi ── -->
        <div class="table-container">
            <table id="sales-table">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Tanggal</th>
                        <th>Pelanggan</th>
                        <th>Metode Bayar</th>
                        <th>Total</th>
                        <th>Kasir</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="7" style="text-align:center;padding:20px;">
                            <i class="fas fa-spinner fa-spin"></i> Memuat data...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

    </main>

    <!-- ══ MODAL DETAIL PENJUALAN ══ -->
    <div id="sale-detail-modal" class="modal">
        <div class="modal-content">

            <div class="modal-header">
                <h3 id="detail-title">
                    <i class="fas fa-receipt"></i> Detail Penjualan
                </h3>
                <button class="close-btn" onclick="closeDetailModal()">&times;</button>
            </div>

            <div class="modal-body">
                <!-- Info ringkas transaksi -->
                <div id="sale-info"></div>

                <!-- Tabel item -->
                <div class="table-container">
                    <table id="detail-table">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Harga Satuan</th>
                                <th style="text-align:center;">Jumlah</th>
                                <th style="text-align:right;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody id="detail-items">
                            <tr>
                                <td colspan="4" style="text-align:center;padding:20px;color:#718096;">
                                    Pilih transaksi untuk melihat detail
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="modal-footer">
                <!-- Cetak Invoice → buka modal struk -->
                <button onclick="printInvoice()" class="btn"
                        style="background:#667eea;color:white;border:none;padding:9px 18px;
                               border-radius:7px;font-size:13px;font-weight:600;cursor:pointer;
                               display:inline-flex;align-items:center;gap:6px;">
                    <i class="fas fa-receipt"></i> Cetak Invoice
                </button>
                <button onclick="closeDetailModal()" class="btn-secondary"
                        style="padding:9px 18px;border-radius:7px;font-size:13px;font-weight:600;
                               cursor:pointer;display:inline-flex;align-items:center;gap:6px;">
                    <i class="fas fa-times"></i> Tutup
                </button>
            </div>

        </div>
    </div>

    <!-- ── Store config (dibaca oleh sales.js) ── -->
    <script>
        window.STORE_CONFIG = {
            name    : 'TOKO MATONDANG',
            address : 'Jl. Mutiara, LK.II, Kelurahan Tambangan',
            phone   : 'Telp: 0823-7037-3693',
            footer1 : 'Terima Kasih',
            footer2 : 'Atas Kunjungan Anda',
            footer3 : 'Barang yang sudah dibeli',
            footer4 : 'tidak dapat dikembalikan'
        };
    </script>

    <!-- ── Main JS — cache-bust setiap deploy ── -->
    <script src="js/sales.js?v=4.0.<?php echo time(); ?>"></script>

</body>
</html>