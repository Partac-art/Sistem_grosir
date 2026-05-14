<?php
require_once 'session_check.php';
checkAccess(['admin', 'inventory']);

require_once 'backend/config/database.php';

try {
    $conn = getDBConnection();
    $today = date('Y-m-d');
    $thisMonth = date('Y-m');

    // Stats dasar
    $total_products = $conn->query("SELECT COUNT(*) as c FROM products")->fetch_assoc()['c'];
    $total_stock    = $conn->query("SELECT COALESCE(SUM(stock),0) as c FROM products")->fetch_assoc()['c'];
    $low_stock      = $conn->query("SELECT COUNT(*) as c FROM products WHERE stock <= min_stock AND stock > 0")->fetch_assoc()['c'];
    $out_of_stock   = $conn->query("SELECT COUNT(*) as c FROM products WHERE stock = 0")->fetch_assoc()['c'];

    // Nilai stok
    $stock_value = $conn->query("SELECT COALESCE(SUM(stock * purchase_price),0) as v FROM products")->fetch_assoc()['v'];

    // Penjualan
    $sales_today = 0; $sales_today_count = 0;
    $sales_month = 0; $sales_month_count = 0;
    $tblSales = $conn->query("SHOW TABLES LIKE 'sales'");
    if ($tblSales && $tblSales->num_rows > 0) {
        $r = $conn->query("SELECT COUNT(*) as c, COALESCE(SUM(total_amount),0) as v FROM sales WHERE DATE(created_at)='$today'");
        $row = $r->fetch_assoc(); $sales_today_count = $row['c']; $sales_today = $row['v'];
        $r = $conn->query("SELECT COUNT(*) as c, COALESCE(SUM(total_amount),0) as v FROM sales WHERE DATE_FORMAT(created_at,'%Y-%m')='$thisMonth'");
        $row = $r->fetch_assoc(); $sales_month_count = $row['c']; $sales_month = $row['v'];
    }

    // alerts produk akan expired 
    $fifo_alerts = [];
    $tblBatch = $conn->query("SHOW TABLES LIKE 'stock_batches'");
    if ($tblBatch && $tblBatch->num_rows > 0) {
        $r = $conn->query("
            SELECT sb.product_id, p.name, p.barcode, p.unit,
                   sb.batch_code, sb.quantity_remaining, sb.expired_date,
                   DATEDIFF(sb.expired_date, CURDATE()) AS days_left
            FROM stock_batches sb
            JOIN products p ON sb.product_id = p.id
            WHERE sb.status = 'active' AND sb.quantity_remaining > 0
              AND sb.expired_date IS NOT NULL
              AND DATEDIFF(sb.expired_date, CURDATE()) <= 30
            ORDER BY days_left ASC
            LIMIT 10
        ");
        while ($row = $r->fetch_assoc()) $fifo_alerts[] = $row;
    } else {
        // Fallback: baca dari products.expired_date
        $r = $conn->query("
            SELECT id as product_id, name, barcode, unit, stock as quantity_remaining,
                   expired_date, DATEDIFF(expired_date, CURDATE()) AS days_left,
                   NULL as batch_code
            FROM products
            WHERE expired_date IS NOT NULL AND stock > 0
              AND DATEDIFF(expired_date, CURDATE()) <= 30
            ORDER BY days_left ASC
            LIMIT 10
        ");
        while ($row = $r->fetch_assoc()) $fifo_alerts[] = $row;
    }

    // Low stock produk
    $low_stock_products = [];
    $r = $conn->query("
        SELECT id, barcode, name, stock, min_stock, unit, purchase_price
        FROM products WHERE stock <= min_stock
        ORDER BY (stock/GREATEST(min_stock,1)) ASC
        LIMIT 8
    ");
    while ($row = $r->fetch_assoc()) $low_stock_products[] = $row;

    // Grafik penjualan 7 hari
    $chart_labels = []; $chart_data = [];
    for ($i = 6; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i days"));
        $label = date('d/m', strtotime("-$i days"));
        $chart_labels[] = $label;
        $val = 0;
        if ($tblSales && $tblSales->num_rows > 0) {
            $r2 = $conn->query("SELECT COALESCE(SUM(total_amount),0) as v FROM sales WHERE DATE(created_at)='$d'");
            $val = $r2->fetch_assoc()['v'];
        }
        $chart_data[] = (float)$val;
    }

    // Top produk terjual bulan ini
    $top_products = [];
    $tblSD = $conn->query("SHOW TABLES LIKE 'sales_details'");
    if ($tblSD && $tblSD->num_rows > 0) {
        $r = $conn->query("
            SELECT p.name, p.unit, SUM(sd.quantity) as qty_sold,
                   SUM(sd.quantity * sd.selling_price) as revenue
            FROM sales_details sd
            JOIN products p ON sd.product_id = p.id
            JOIN sales s ON sd.sale_id = s.id
            WHERE DATE_FORMAT(s.created_at,'%Y-%m')='$thisMonth'
            GROUP BY sd.product_id
            ORDER BY qty_sold DESC
            LIMIT 5
        ");
        while ($row = $r->fetch_assoc()) $top_products[] = $row;
    }

    //Aktivitas terakhir
    $recent_mutations = [];
    $tblMut = $conn->query("SHOW TABLES LIKE 'stock_mutations'");
    if ($tblMut && $tblMut->num_rows > 0) {
        $r = $conn->query("
            SELECT sm.type, sm.quantity, sm.stock_after, sm.description, sm.created_at,
                   p.name as product_name, p.unit,
                   COALESCE(u.full_name, u.username, 'System') as user_name
            FROM stock_mutations sm
            JOIN products p ON sm.product_id = p.id
            LEFT JOIN users u ON sm.user_id = u.id
            ORDER BY sm.id DESC LIMIT 8
        ");
        while ($row = $r->fetch_assoc()) $recent_mutations[] = $row;
    }

    $conn->close();
} catch (Exception $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $total_products = $total_stock = $today_sales = $low_stock = $stock_value = 0;
    $sales_today = $sales_today_count = $sales_month = $sales_month_count = 0;
    $out_of_stock = 0;
    $fifo_alerts = $low_stock_products = $chart_labels = $chart_data = $top_products = $recent_mutations = [];
}

$fifo_critical = array_filter($fifo_alerts, fn($a) => $a['days_left'] <= 7);
$fifo_warning  = array_filter($fifo_alerts, fn($a) => $a['days_left'] > 7 && $a['days_left'] <= 30);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Grosir Sembako</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f0f2f7;
            color: #1a1d2e;
            height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        /* DASH BODY — no scroll, fixed height */
        .dash-body {
            flex: 1;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            padding: 8px 16px 8px;
            gap: 7px;
            min-height: 0;
        }

        /* HEADER ROW */
        .dash-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-shrink: 0;
        }
        .dash-title {
            font-size: 16px;
            font-weight: 800;
            color: #1a1d2e;
            display: flex;
            align-items: center;
            gap: 7px;
        }
        .dash-title span { color: #667eea; }
        .dash-time {
            font-size: 11px;
            color: #8892a4;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .dash-time strong { color: #4a5568; }

        /* ── ALERT BANNER ── */
        .alert-banner {
            display: flex;
            gap: 8px;
            align-items: center;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 11.5px;
            animation: slideIn .4s ease;
            flex-shrink: 0;
        }
        .alert-banner.danger { background: #fff5f5; border: 1px solid #fc8181; color: #9b2c2c; }
        .alert-banner.warning { background: #fffbeb; border: 1px solid #f6e05e; color: #7b5e00; }
        .alert-banner .alert-icon { font-size: 14px; flex-shrink: 0; }
        .alert-banner .alert-body { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .alert-banner .alert-body strong { font-size: 11.5px; font-weight: 700; }
        .alert-banner .alert-chips { display: flex; gap: 5px; flex-wrap: wrap; }
        .alert-chip {
            padding: 1px 7px; border-radius: 8px; font-size: 10px; font-weight: 600;
            background: rgba(0,0,0,.07); white-space: nowrap;
        }
        .alert-chip.red { background: #fed7d7; color: #9b2c2c; }
        .alert-chip.orange { background: #feebc8; color: #9c4221; }
        @keyframes slideIn { from { opacity:0; transform: translateY(-6px); } to { opacity:1; transform:none; } }

        /* ── STAT CARDS — 8 cards in 1 row ── */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(8, 1fr);
            gap: 7px;
            flex-shrink: 0;
        }
        .stat-card {
            background: white;
            border-radius: 9px;
            padding: 9px 10px 8px;
            box-shadow: 0 1px 5px rgba(0,0,0,.06);
            display: flex;
            flex-direction: column;
            gap: 2px;
            position: relative;
            overflow: hidden;
            transition: transform .2s, box-shadow .2s;
        }
        .stat-card:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(0,0,0,.1); }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 2px;
            border-radius: 9px 9px 0 0;
        }
        .stat-card.blue::before   { background: linear-gradient(90deg,#667eea,#764ba2); }
        .stat-card.green::before  { background: linear-gradient(90deg,#48bb78,#38a169); }
        .stat-card.orange::before { background: linear-gradient(90deg,#ed8936,#dd6b20); }
        .stat-card.red::before    { background: linear-gradient(90deg,#f56565,#e53e3e); }
        .stat-card.teal::before   { background: linear-gradient(90deg,#4fd1c5,#38b2ac); }
        .stat-card.purple::before { background: linear-gradient(90deg,#9f7aea,#805ad5); }

        .stat-label {
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: #8892a4;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .stat-value {
            font-size: 18px;
            font-weight: 800;
            color: #1a1d2e;
            line-height: 1.1;
        }
        .stat-value.small { font-size: 12px; font-weight: 700; }
        .stat-sub {
            font-size: 9px;
            color: #8892a4;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .stat-sub.up   { color: #38a169; }
        .stat-sub.down { color: #e53e3e; }
        .stat-icon-bg {
            position: absolute;
            right: 8px; top: 50%;
            transform: translateY(-50%);
            font-size: 22px;
            opacity: .07;
        }

        /* ── MAIN CONTENT GRID ── */
        .content-grid {
            display: grid;
            grid-template-columns: 1.6fr 1fr 1fr;
            gap: 7px;
            flex: 1;
            min-height: 0;
        }

        /* ── PANEL ── */
        .panel {
            background: white;
            border-radius: 9px;
            box-shadow: 0 1px 5px rgba(0,0,0,.06);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            min-height: 0;
        }
        .panel-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 12px;
            border-bottom: 1px solid #f0f4f8;
            flex-shrink: 0;
        }
        .panel-title {
            font-size: 11.5px;
            font-weight: 700;
            color: #2d3748;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .panel-title i { color: #667eea; }
        .panel-badge {
            font-size: 9px;
            font-weight: 700;
            padding: 1px 7px;
            border-radius: 8px;
            background: #fed7d7;
            color: #9b2c2c;
        }
        .panel-badge.orange { background: #feebc8; color: #9c4221; }
        .panel-body { padding: 8px 12px; flex: 1; overflow: hidden; }
        .panel-body.noPad { padding: 0; flex: 1; overflow: hidden; }

        /* Chart panel: left col takes full height */
        .panel-chart { flex: 1; display: flex; flex-direction: column; min-height: 0; }
        .panel-chart canvas { flex: 1; min-height: 0; }

        /* Left column stacks chart on top of top-products */
        .col-left {
            display: flex;
            flex-direction: column;
            gap: 7px;
            min-height: 0;
        }
        .col-left .panel { flex: 1; }
        .col-left .panel-top { flex: 0 0 auto; }

        /* ── FIFO / expired LIST ── */
        .fifo-list { display: flex; flex-direction: column; gap: 5px; padding: 8px 10px; overflow-y: auto; flex: 1; }
        .fifo-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 6px 9px;
            border-radius: 7px;
            background: #f7fafc;
            border: 1px solid #e2e8f0;
            transition: background .15s;
            flex-shrink: 0;
        }
        .fifo-item:hover { background: #edf2f7; }
        .fifo-item.critical { background: #fff5f5; border-color: #fc8181; }
        .fifo-item.warning  { background: #fffbeb; border-color: #f6e05e; }
        .fifo-dot { width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0; }
        .fifo-dot.critical { background: #e53e3e; animation: pulse 1.5s infinite; }
        .fifo-dot.warning  { background: #ed8936; }
        .fifo-dot.safe     { background: #48bb78; }
        @keyframes pulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.5;transform:scale(1.3)} }
        .fifo-name { font-size: 11px; font-weight: 600; color: #2d3748; flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .fifo-sub  { font-size: 9px; color: #8892a4; }
        .fifo-days {
            font-size: 10px;
            font-weight: 700;
            padding: 1px 7px;
            border-radius: 8px;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .fifo-days.critical { background: #fed7d7; color: #9b2c2c; }
        .fifo-days.warning  { background: #feebc8; color: #9c4221; }
        .fifo-days.expired  { background: #2d3748; color: #fc8181; }

        /* ── LOW STOCK TABLE ── */
        .mini-table { width: 100%; border-collapse: collapse; font-size: 11px; }
        .mini-table th {
            padding: 5px 10px;
            text-align: left;
            font-weight: 700;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: #8892a4;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            position: sticky; top: 0;
        }
        .mini-table td {
            padding: 6px 10px;
            border-bottom: 1px solid #f0f4f8;
            vertical-align: middle;
        }
        .mini-table tbody tr:hover { background: #f7fafc; }
        .mini-table tbody tr:last-child td { border-bottom: none; }
        .tbl-scroll { overflow-y: auto; flex: 1; }

        .stock-bar-wrap { display: flex; align-items: center; gap: 5px; }
        .stock-bar { flex: 1; height: 4px; background: #e2e8f0; border-radius: 3px; overflow: hidden; max-width: 50px; }
        .stock-bar-fill { height: 100%; border-radius: 3px; }

        /* ── ACTIVITY FEED ── */
        .activity-list { display: flex; flex-direction: column; padding: 4px 10px; overflow-y: auto; flex: 1; }
        .activity-item {
            display: flex;
            gap: 8px;
            align-items: flex-start;
            padding: 6px 0;
            border-bottom: 1px solid #f0f4f8;
            flex-shrink: 0;
        }
        .activity-item:last-child { border-bottom: none; }
        .act-icon {
            width: 24px; height: 24px; border-radius: 6px;
            display: flex; align-items: center; justify-content: center;
            font-size: 10px; flex-shrink: 0; margin-top: 1px;
        }
        .act-icon.in     { background: #c6f6d5; color: #276749; }
        .act-icon.out    { background: #fed7d7; color: #9b2c2c; }
        .act-icon.adj    { background: #feebc8; color: #9c4221; }
        .act-icon.sale   { background: #ebf8ff; color: #2b6cb0; }
        .act-body { flex: 1; min-width: 0; }
        .act-name  { font-size: 11px; font-weight: 600; color: #2d3748; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .act-desc  { font-size: 10px; color: #8892a4; margin-top: 1px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .act-time  { font-size: 9px; color: #a0aec0; white-space: nowrap; margin-top: 1px; text-align: right; flex-shrink: 0; }

        /* ── TOP PRODUCTS — horizontal row ── */
        .top-prod-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            border-top: 1px solid #f0f4f8;
        }
        .top-prod-item {
            display: flex;
            align-items: center;
            gap: 7px;
            padding: 7px 10px;
            border-right: 1px solid #f0f4f8;
        }
        .top-prod-item:last-child { border-right: none; }
        .top-rank {
            width: 18px; height: 18px; border-radius: 5px;
            background: #f0f4ff; color: #667eea;
            font-size: 10px; font-weight: 800;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .top-rank.gold   { background: #fefcbf; color: #975a16; }
        .top-rank.silver { background: #e2e8f0; color: #4a5568; }
        .top-rank.bronze { background: #feebc8; color: #9c4221; }
        .top-name { font-size: 10px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; flex: 1; min-width: 0; }
        .top-qty  { font-size: 11px; color: #276749; font-weight: 700; flex-shrink: 0; }
        .top-rev  { font-size: 9px; color: #8892a4; }

        /* ── EMPTY STATE ── */
        .empty-state {
            text-align: center;
            padding: 14px;
            color: #a0aec0;
            font-size: 11px;
        }
        .empty-state i { font-size: 20px; display: block; margin-bottom: 4px; }

        /* ── REFRESH BADGE ── */
        .live-dot {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 10px;
            font-weight: 700;
            color: #38a169;
            background: #c6f6d5;
            padding: 2px 8px;
            border-radius: 10px;
        }
        .live-dot::before {
            content: '';
            width: 6px; height: 6px;
            border-radius: 50%;
            background: #38a169;
            animation: pulse 1.5s infinite;
        }

        /* ══════════════════════════════════════
           MOBILE RESPONSIVE (≤768px)
           Layout: vertikal, scrollable, nyaman
        ══════════════════════════════════════ */
        @media (max-width: 768px) {
            body {
                height: auto;
                overflow: auto;
            }

            .dash-body {
                overflow: visible;
                overflow-y: auto;
                padding: 12px 12px 24px;
                gap: 10px;
                flex: unset;
            }

            /* Header mobile */
            .dash-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
            .dash-title { font-size: 18px; }
            .dash-header > div:last-child { width: 100%; justify-content: flex-end; }

            /* Alert banner mobile: block */
            .alert-banner {
                flex-direction: row;
                align-items: flex-start;
                padding: 10px 12px;
                font-size: 12px;
            }
            .alert-banner .alert-body { flex-direction: column; gap: 4px; }

            /* Stat cards mobile: 2 kolom x 4 baris */
            .stats-row {
                grid-template-columns: repeat(2, 1fr);
                gap: 9px;
            }
            .stat-card { padding: 12px 12px 10px; border-radius: 11px; }
            .stat-label { font-size: 10px; }
            .stat-value { font-size: 22px; }
            .stat-value.small { font-size: 14px; }
            .stat-sub { font-size: 10px; }
            .stat-icon-bg { font-size: 28px; right: 10px; }

            /* Content grid mobile: single column */
            .content-grid {
                grid-template-columns: 1fr;
                gap: 10px;
                flex: unset;
            }

            /* Col-left mobile: auto height */
            .col-left {
                gap: 10px;
            }
            .col-left .panel { flex: unset; }

            /* Chart panel mobile: fixed height */
            .panel-body.panel-chart {
                height: 180px;
            }

            /* Top produk mobile: 1 kolom list */
            .top-prod-grid {
                grid-template-columns: 1fr;
            }
            .top-prod-item {
                border-right: none !important;
                border-bottom: 1px solid #f0f4f8;
                padding: 9px 12px;
            }
            .top-prod-item:last-child { border-bottom: none; }
            .top-name { font-size: 12px; }
            .top-qty { font-size: 13px; }
            .top-rev { font-size: 10px; }

            /* Panel mobile */
            .panel { border-radius: 11px; }
            .panel-head { padding: 10px 13px; }
            .panel-title { font-size: 12.5px; }

            /* FIFO list mobile: auto height */
            .fifo-list {
                max-height: none;
                overflow-y: visible;
            }
            .fifo-item { padding: 8px 10px; }
            .fifo-name { font-size: 12px; }
            .fifo-sub { font-size: 10px; }

            /* Low stock + aktivitas mobile: full height */
            .tbl-scroll { overflow-y: visible; max-height: none; }
            .mini-table th { font-size: 10px; padding: 7px 10px; }
            .mini-table td { padding: 8px 10px; font-size: 12px; }

            .activity-list {
                overflow-y: visible;
                max-height: none;
            }
            .activity-item { padding: 8px 0; }
            .act-icon { width: 28px; height: 28px; font-size: 12px; }
            .act-name { font-size: 12px; }
            .act-desc { font-size: 10.5px; }
            .act-time { font-size: 10px; }

            /* Right column mobile: stack panels */
            .content-grid > div:last-child {
                display: flex;
                flex-direction: column;
                gap: 10px;
            }
            .content-grid > div:last-child .panel {
                flex: unset;
                min-height: unset;
            }

            /* Empty state mobile */
            .empty-state { padding: 18px; font-size: 12px; }
            .empty-state i { font-size: 22px; }
        }

        /* Small phones (≤400px) */
        @media (max-width: 400px) {
            .stats-row { grid-template-columns: repeat(2, 1fr); gap: 7px; }
            .stat-value { font-size: 20px; }
            .stat-value.small { font-size: 13px; }
            .dash-body { padding: 10px 10px 20px; }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="dash-body">

        <!-- ── HEADER ── -->
        <div class="dash-header">
            <div>
                <div class="dash-title">
                    <i class="fas fa-chart-pie" style="color:#667eea;"></i>
                    Dashboard <span>Monitoring</span>
                </div>
                <div class="dash-time" style="margin-top:2px;">
                    <i class="fas fa-clock"></i>
                    Login terakhir: <strong><?php echo date('d/m/Y H:i', $_SESSION['login_time'] ?? time()); ?></strong>
                    &nbsp;·&nbsp; Selamat datang, <strong><?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?></strong>
                </div>
            </div>
            <div style="display:flex;gap:8px;align-items:center;">
                <span class="live-dot">LIVE</span>
                <button onclick="refreshDashboard()" style="background:#667eea;color:white;border:none;border-radius:7px;padding:5px 11px;font-size:11px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:5px;">
                    <i class="fas fa-sync-alt" id="refresh-icon"></i> Refresh
                </button>
            </div>
        </div>

        <!-- ── ALERT BANNERS (inline, compact) ── -->
        <?php if (count($fifo_critical) > 0): ?>
        <div class="alert-banner danger">
            <i class="fas fa-exclamation-circle alert-icon"></i>
            <div class="alert-body">
                <strong>🚨 <?php echo count($fifo_critical); ?> Produk Kritis — Expired ≤ 7 Hari!</strong>
                <div class="alert-chips">
                    <?php foreach ($fifo_critical as $a): ?>
                    <span class="alert-chip red"><?php echo htmlspecialchars($a['name']); ?> (<?php echo $a['days_left'] < 0 ? 'EXPIRED' : $a['days_left'].'h'; ?>)</span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($out_of_stock > 0): ?>
        <div class="alert-banner warning">
            <i class="fas fa-box-open alert-icon"></i>
            <div class="alert-body">
                <strong>⚠️ <?php echo $out_of_stock; ?> Produk Stok Habis</strong>
                — Segera lakukan restock.
            </div>
        </div>
        <?php endif; ?>

        <!-- ── STAT CARDS — 8 dalam 1 baris ── -->
        <div class="stats-row">
            <div class="stat-card blue">
                <div class="stat-label">Total Produk</div>
                <div class="stat-value" id="c-products"><?php echo number_format($total_products); ?></div>
                <div class="stat-sub"><?php echo $out_of_stock; ?> habis</div>
                <div class="stat-icon-bg"><i class="fas fa-boxes"></i></div>
            </div>
            <div class="stat-card green">
                <div class="stat-label">Total Unit Stok</div>
                <div class="stat-value" id="c-stock"><?php echo number_format($total_stock); ?></div>
                <div class="stat-sub">semua produk</div>
                <div class="stat-icon-bg"><i class="fas fa-warehouse"></i></div>
            </div>
            <div class="stat-card purple">
                <div class="stat-label">Nilai Stok</div>
                <div class="stat-value small" id="c-value">Rp <?php echo number_format($stock_value, 0, ',', '.'); ?></div>
                <div class="stat-sub">harga beli</div>
                <div class="stat-icon-bg"><i class="fas fa-money-bill-wave"></i></div>
            </div>
            <div class="stat-card orange">
                <div class="stat-label">Stok Rendah</div>
                <div class="stat-value" id="c-low"><?php echo $low_stock; ?></div>
                <div class="stat-sub"><?php echo $out_of_stock; ?> habis total</div>
                <div class="stat-icon-bg"><i class="fas fa-exclamation-triangle"></i></div>
            </div>
            <div class="stat-card teal">
                <div class="stat-label">Jual Hari Ini</div>
                <div class="stat-value small" id="c-today">Rp <?php echo number_format($sales_today, 0, ',', '.'); ?></div>
                <div class="stat-sub"><?php echo $sales_today_count; ?> transaksi</div>
                <div class="stat-icon-bg"><i class="fas fa-shopping-cart"></i></div>
            </div>
            <div class="stat-card blue">
                <div class="stat-label">Jual Bulan Ini</div>
                <div class="stat-value small" id="c-month">Rp <?php echo number_format($sales_month, 0, ',', '.'); ?></div>
                <div class="stat-sub"><?php echo $sales_month_count; ?> transaksi</div>
                <div class="stat-icon-bg"><i class="fas fa-calendar-alt"></i></div>
            </div>
            <div class="stat-card red">
                <div class="stat-label">Alert Expired</div>
                <div class="stat-value" style="color:<?php echo count($fifo_critical)>0?'#e53e3e':'#1a1d2e'; ?>">
                    <?php echo count($fifo_alerts); ?>
                </div>
                <div class="stat-sub"><?php echo count($fifo_critical); ?> kritis ≤7h</div>
                <div class="stat-icon-bg"><i class="fas fa-clock"></i></div>
            </div>
            <div class="stat-card green">
                <div class="stat-label">Produk Normal</div>
                <div class="stat-value"><?php echo $total_products - $low_stock - $out_of_stock; ?></div>
                <div class="stat-sub">stok aman</div>
                <div class="stat-icon-bg"><i class="fas fa-check-circle"></i></div>
            </div>
        </div>

        <!-- ── CONTENT GRID: Chart+TopProduk | FIFO Alert | Low Stock+Aktivitas ── -->
        <div class="content-grid">

            <!-- Kolom Kiri: Grafik atas, Top Produk bawah -->
            <div class="col-left">
                <div class="panel">
                    <div class="panel-head">
                        <div class="panel-title"><i class="fas fa-chart-line"></i> Penjualan 7 Hari Terakhir</div>
                        <div class="dash-time">update otomatis</div>
                    </div>
                    <div class="panel-body panel-chart">
                        <canvas id="salesChart"></canvas>
                    </div>
                </div>

                <?php if (!empty($top_products)): ?>
                <div class="panel panel-top">
                    <div class="panel-head">
                        <div class="panel-title"><i class="fas fa-trophy"></i> Top 5 Terjual — <?php echo date('F Y'); ?></div>
                    </div>
                    <div class="top-prod-grid">
                    <?php foreach ($top_products as $i => $tp):
                        $rankCls = $i === 0 ? 'gold' : ($i === 1 ? 'silver' : ($i === 2 ? 'bronze' : ''));
                    ?>
                    <div class="top-prod-item">
                        <div class="top-rank <?php echo $rankCls; ?>"><?php echo $i+1; ?></div>
                        <div style="flex:1;min-width:0;">
                            <div class="top-name"><?php echo htmlspecialchars($tp['name']); ?></div>
                            <div class="top-rev">Rp <?php echo number_format($tp['revenue'],0,',','.'); ?></div>
                        </div>
                        <div class="top-qty"><?php echo $tp['qty_sold']; ?><br><span style="font-size:9px;color:#8892a4;"><?php echo $tp['unit']; ?></span></div>
                    </div>
                    <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Kolom Tengah: FIFO Alert -->
            <div class="panel">
                <div class="panel-head">
                    <div class="panel-title"><i class="fas fa-clock"></i> Alert FIFO / Expired</div>
                    <?php if(count($fifo_alerts) > 0): ?>
                    <span class="panel-badge <?php echo count($fifo_critical)>0?'':'orange'; ?>"><?php echo count($fifo_alerts); ?> produk</span>
                    <?php endif; ?>
                </div>
                <div class="fifo-list">
                    <?php if (empty($fifo_alerts)): ?>
                    <div class="empty-state"><i class="fas fa-check-circle" style="color:#48bb78;"></i>Semua stok aman</div>
                    <?php else: ?>
                    <?php foreach ($fifo_alerts as $a):
                        $dl = (int)$a['days_left'];
                        $cls = $dl < 0 ? 'critical' : ($dl <= 7 ? 'critical' : 'warning');
                        $dayLabel = $dl < 0 ? 'EXPIRED' : ($dl === 0 ? 'Hari ini!' : $dl.'h lagi');
                    ?>
                    <div class="fifo-item <?php echo $cls; ?>">
                        <div class="fifo-dot <?php echo $cls; ?>"></div>
                        <div style="flex:1;min-width:0;">
                            <div class="fifo-name"><?php echo htmlspecialchars($a['name']); ?></div>
                            <div class="fifo-sub">Sisa: <?php echo $a['quantity_remaining']; ?> <?php echo $a['unit'] ?? 'pcs'; ?><?php if(!empty($a['batch_code'])): ?> · <?php echo $a['batch_code']; ?><?php endif; ?></div>
                        </div>
                        <span class="fifo-days <?php echo $dl<0?'expired':$cls; ?>"><?php echo $dayLabel; ?></span>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Kolom Kanan: Low Stock atas, Aktivitas bawah -->
            <div style="display:flex;flex-direction:column;gap:7px;min-height:0;">
                <div class="panel" style="flex:1;min-height:0;">
                    <div class="panel-head">
                        <div class="panel-title"><i class="fas fa-exclamation-triangle"></i> Stok Rendah / Habis</div>
                        <?php if(count($low_stock_products)>0): ?>
                        <span class="panel-badge orange"><?php echo count($low_stock_products); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="panel-body noPad" style="display:flex;flex-direction:column;overflow:hidden;">
                        <?php if (empty($low_stock_products)): ?>
                        <div class="empty-state"><i class="fas fa-check-circle" style="color:#48bb78;"></i>Semua stok normal</div>
                        <?php else: ?>
                        <div class="tbl-scroll">
                        <table class="mini-table">
                            <thead><tr><th>Produk</th><th>Stok/Min</th><th>Status</th></tr></thead>
                            <tbody>
                            <?php foreach ($low_stock_products as $p):
                                $pct = $p['min_stock'] > 0 ? min(100, ($p['stock'] / $p['min_stock']) * 100) : 0;
                                $barColor = $p['stock'] == 0 ? '#e53e3e' : ($pct < 50 ? '#ed8936' : '#ecc94b');
                                $statusLabel = $p['stock'] == 0 ? 'Habis' : 'Rendah';
                                $statusColor = $p['stock'] == 0 ? '#e53e3e' : '#ed8936';
                            ?>
                            <tr>
                                <td>
                                    <div style="font-weight:600;font-size:11px;"><?php echo htmlspecialchars($p['name']); ?></div>
                                    <div style="font-size:9px;color:#8892a4;"><?php echo $p['barcode']; ?></div>
                                </td>
                                <td>
                                    <div class="stock-bar-wrap">
                                        <span style="font-size:11px;font-weight:700;color:<?php echo $statusColor; ?>;"><?php echo $p['stock']; ?></span>
                                        <span style="font-size:9px;color:#a0aec0;">/<?php echo $p['min_stock']; ?></span>
                                        <div class="stock-bar"><div class="stock-bar-fill" style="width:<?php echo $pct; ?>%;background:<?php echo $barColor; ?>;"></div></div>
                                    </div>
                                </td>
                                <td><span style="background:<?php echo $p['stock']==0?'#fed7d7':'#feebc8'; ?>;color:<?php echo $statusColor; ?>;padding:1px 6px;border-radius:6px;font-size:9px;font-weight:700;"><?php echo $statusLabel; ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="panel" style="flex:1;min-height:0;">
                    <div class="panel-head">
                        <div class="panel-title"><i class="fas fa-stream"></i> Aktivitas Terbaru</div>
                    </div>
                    <div class="activity-list">
                        <?php if (empty($recent_mutations)): ?>
                        <div class="empty-state"><i class="fas fa-inbox"></i>Belum ada aktivitas</div>
                        <?php else: ?>
                        <?php foreach ($recent_mutations as $m):
                            $tp = strtolower($m['type']);
                            $iconCls = $tp === 'in' ? 'in' : ($tp === 'out' ? 'out' : 'adj');
                            $icon    = $tp === 'in' ? 'fa-arrow-down' : ($tp === 'out' ? 'fa-arrow-up' : 'fa-exchange-alt');
                            $typeLabel = $tp === 'in' ? 'Masuk' : ($tp === 'out' ? 'Keluar' : 'Koreksi');
                            $sign    = $tp === 'in' ? '+' : '−';
                            $color   = $tp === 'in' ? '#276749' : ($tp === 'out' ? '#9b2c2c' : '#9c4221');
                            $timeAgo = '';
                            if (!empty($m['created_at'])) {
                                $diff = time() - strtotime($m['created_at']);
                                if ($diff < 60) $timeAgo = 'baru saja';
                                elseif ($diff < 3600) $timeAgo = floor($diff/60).'m lalu';
                                elseif ($diff < 86400) $timeAgo = floor($diff/3600).'j lalu';
                                else $timeAgo = date('d/m H:i', strtotime($m['created_at']));
                            }
                        ?>
                        <div class="activity-item">
                            <div class="act-icon <?php echo $iconCls; ?>"><i class="fas <?php echo $icon; ?>"></i></div>
                            <div class="act-body">
                                <div class="act-name"><?php echo htmlspecialchars($m['product_name']); ?></div>
                                <div class="act-desc"><?php echo $typeLabel; ?> <strong style="color:<?php echo $color; ?>;"><?php echo $sign.abs($m['quantity']); ?> <?php echo $m['unit']; ?></strong> → <?php echo $m['stock_after']; ?> · <?php echo htmlspecialchars($m['description'] ?? ''); ?></div>
                            </div>
                            <div class="act-time"><?php echo $timeAgo; ?><br><span style="color:#c8cfe0;">by <?php echo htmlspecialchars($m['user_name']); ?></span></div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div><!-- /content-grid -->

    </div><!-- /dash-body -->

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    // ── DATA DARI PHP ──
    const chartLabels = <?php echo json_encode($chart_labels); ?>;
    const chartData   = <?php echo json_encode($chart_data); ?>;

    // ── CHART PENJUALAN ──
    const ctx = document.getElementById('salesChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: chartLabels,
                datasets: [
                    {
                        type: 'line',
                        label: 'Tren',
                        data: chartData,
                        borderColor: '#667eea',
                        borderWidth: 2,
                        pointBackgroundColor: '#667eea',
                        pointRadius: 3,
                        tension: 0.4,
                        fill: false,
                        yAxisID: 'y'
                    },
                    {
                        type: 'bar',
                        label: 'Penjualan (Rp)',
                        data: chartData,
                        backgroundColor: chartData.map(v => v > 0 ? 'rgba(102,126,234,0.15)' : 'rgba(229,62,62,0.08)'),
                        borderColor: chartData.map(v => v > 0 ? '#667eea' : '#e53e3e'),
                        borderWidth: 1.5,
                        borderRadius: 6,
                        yAxisID: 'y'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: ctx => ctx.dataset.type === 'bar'
                                ? 'Rp ' + ctx.parsed.y.toLocaleString('id-ID')
                                : null,
                            filter: item => item.dataset.type === 'bar'
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f0f4f8' },
                        ticks: {
                            font: { size: 10 },
                            callback: v => v === 0 ? '0' : 'Rp ' + (v/1000).toFixed(0) + 'k'
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 11 } }
                    }
                }
            }
        });
    }

    // ── REFRESH ──
    let refreshCount = 0;
    async function refreshDashboard() {
        const icon = document.getElementById('refresh-icon');
        icon.style.animation = 'spin .6s linear infinite';
        icon.style.setProperty('--tw-rotate', '360deg');

        // Tambahkan CSS spin jika belum ada
        if (!document.getElementById('spin-style')) {
            const s = document.createElement('style');
            s.id = 'spin-style';
            s.textContent = '@keyframes spin{from{transform:rotate(0)}to{transform:rotate(360deg)}}';
            document.head.appendChild(s);
        }
        icon.style.animation = 'spin .6s linear infinite';

        try {
            const res  = await fetch(`backend/api/stock.php?_=${Date.now()}`);
            const data = await res.json();
            if (data.success && data.products) {
                const prods = data.products;
                document.getElementById('c-products').textContent = prods.length;
                const totalStock = prods.reduce((s,p) => s + parseInt(p.stock||0), 0);
                document.getElementById('c-stock').textContent = totalStock.toLocaleString('id-ID');
                const lowCount = prods.filter(p => parseInt(p.stock||0) <= parseInt(p.min_stock||0) && parseInt(p.stock||0) > 0).length;
                const outCount = prods.filter(p => parseInt(p.stock||0) === 0).length;
                document.getElementById('c-low').textContent = lowCount;
                refreshCount++;
            }
        } catch(e) { console.warn('Refresh error:', e); }

        setTimeout(() => { icon.style.animation = ''; }, 700);
    }

    // Auto-refresh setiap 3 menit
    setInterval(refreshDashboard, 3 * 60 * 1000);

    // Clock update
    function updateClock() {
        const now = new Date();
        const t = now.toLocaleTimeString('id-ID', {hour:'2-digit',minute:'2-digit',second:'2-digit'});
    }
    setInterval(updateClock, 1000);
    </script>
</body>
</html>