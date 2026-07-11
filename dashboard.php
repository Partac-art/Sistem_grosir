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

        :root {
            --brand:      #5b6ef5;
            --brand-dark: #3d4fc4;
            --brand-soft: #eef0fe;
            --green:      #22c55e;
            --green-soft: #dcfce7;
            --orange:     #f59e0b;
            --orange-soft:#fef3c7;
            --red:        #ef4444;
            --red-soft:   #fee2e2;
            --teal:       #14b8a6;
            --teal-soft:  #ccfbf1;
            --purple:     #8b5cf6;
            --purple-soft:#ede9fe;
            --gray-50:    #f8fafc;
            --gray-100:   #f1f5f9;
            --gray-200:   #e2e8f0;
            --gray-400:   #94a3b8;
            --gray-600:   #475569;
            --gray-800:   #1e293b;
            --radius:     12px;
            --shadow-sm:  0 1px 3px rgba(0,0,0,.06), 0 1px 2px rgba(0,0,0,.04);
            --shadow:     0 4px 12px rgba(0,0,0,.07), 0 1px 3px rgba(0,0,0,.05);
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--gray-100);
            color: var(--gray-800);
            height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        /* ── SCROLL WRAPPER ── */
        .dash-body {
            flex: 1;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            padding: 16px 20px 12px;
            gap: 12px;
            min-height: 0;
        }

        /* ── HEADER ROW ── */
        .dash-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-shrink: 0;
        }
        .dash-title {
            font-size: 18px;
            font-weight: 800;
            color: var(--gray-800);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .dash-title span { color: var(--brand); }
        .dash-time {
            font-size: 12px;
            color: var(--gray-400);
            display: flex;
            align-items: center;
            gap: 5px;
            margin-top: 2px;
        }
        .dash-time strong { color: var(--gray-600); }

        /* ── ALERT BANNER ── */
        .alert-banner {
            display: flex;
            gap: 10px;
            align-items: center;
            padding: 8px 14px;
            border-radius: var(--radius);
            font-size: 12px;
            animation: slideIn .35s ease;
            flex-shrink: 0;
            border-left: 3px solid;
        }
        .alert-banner.danger  { background: var(--red-soft); border-color: var(--red); color: #7f1d1d; }
        .alert-banner.warning { background: var(--orange-soft); border-color: var(--orange); color: #78350f; }
        .alert-banner .alert-icon { font-size: 15px; flex-shrink: 0; }
        .alert-banner .alert-body { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .alert-banner .alert-body strong { font-weight: 700; }
        .alert-banner .alert-chips { display: flex; gap: 5px; flex-wrap: wrap; }
        .alert-chip {
            padding: 2px 8px; border-radius: 20px; font-size: 10.5px; font-weight: 600;
            background: rgba(0,0,0,.08); white-space: nowrap;
        }
        .alert-chip.red    { background: #fecaca; color: #7f1d1d; }
        .alert-chip.orange { background: #fed7aa; color: #7c2d12; }
        @keyframes slideIn { from { opacity:0; transform: translateY(-5px); } to { opacity:1; transform:none; } }

        /* ── STAT CARDS ── */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(8, 1fr);
            gap: 10px;
            flex-shrink: 0;
        }
        .stat-card {
            background: white;
            border-radius: var(--radius);
            padding: 12px 13px 10px;
            box-shadow: var(--shadow-sm);
            display: flex;
            flex-direction: column;
            gap: 3px;
            position: relative;
            overflow: hidden;
            transition: transform .2s, box-shadow .2s;
            border: 1px solid transparent;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }
        /* Left accent bar */
        .stat-card::after {
            content: '';
            position: absolute;
            left: 0; top: 0; bottom: 0;
            width: 3px;
            border-radius: var(--radius) 0 0 var(--radius);
        }
        .stat-card.blue::after   { background: var(--brand); }
        .stat-card.green::after  { background: var(--green); }
        .stat-card.orange::after { background: var(--orange); }
        .stat-card.red::after    { background: var(--red); }
        .stat-card.teal::after   { background: var(--teal); }
        .stat-card.purple::after { background: var(--purple); }

        .stat-label {
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: var(--gray-400);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .stat-value {
            font-size: 20px;
            font-weight: 800;
            color: var(--gray-800);
            line-height: 1.1;
        }
        .stat-value.small { font-size: 12.5px; font-weight: 700; }
        .stat-sub {
            font-size: 10px;
            color: var(--gray-400);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .stat-sub.up   { color: var(--green); }
        .stat-sub.down { color: var(--red); }
        .stat-icon-bg {
            position: absolute;
            right: 10px; top: 50%;
            transform: translateY(-50%);
            font-size: 26px;
            opacity: .06;
        }

        /* ── MAIN CONTENT GRID ── */
        .content-grid {
            display: grid;
            grid-template-columns: 1.6fr 1fr 1fr;
            gap: 10px;
            flex: 1;
            min-height: 0;
        }

        /* ── PANEL ── */
        .panel {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--gray-200);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            min-height: 0;
        }
        .panel-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 14px;
            border-bottom: 1px solid var(--gray-100);
            flex-shrink: 0;
            background: var(--gray-50);
        }
        .panel-title {
            font-size: 12px;
            font-weight: 700;
            color: var(--gray-800);
            display: flex;
            align-items: center;
            gap: 7px;
        }
        .panel-title i { color: var(--brand); font-size: 11px; }
        .panel-badge {
            font-size: 10px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 20px;
            background: var(--red-soft);
            color: #7f1d1d;
        }
        .panel-badge.orange { background: var(--orange-soft); color: #7c2d12; }
        .panel-body { padding: 10px 14px; flex: 1; overflow: hidden; }
        .panel-body.noPad { padding: 0; flex: 1; overflow: hidden; }

        .panel-chart { flex: 1; display: flex; flex-direction: column; min-height: 0; }
        .panel-chart canvas { flex: 1; min-height: 0; }

        /* Left column */
        .col-left {
            display: flex;
            flex-direction: column;
            gap: 10px;
            min-height: 0;
        }
        .col-left .panel { flex: 1; }
        .col-left .panel-top { flex: 0 0 auto; }

        /* ── FIFO / Expired LIST ── */
        .fifo-list { display: flex; flex-direction: column; gap: 6px; padding: 10px 12px; overflow-y: auto; flex: 1; }
        .fifo-item {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 8px 10px;
            border-radius: 9px;
            background: var(--gray-50);
            border: 1px solid var(--gray-200);
            transition: background .15s;
            flex-shrink: 0;
        }
        .fifo-item:hover { background: var(--gray-100); }
        .fifo-item.critical { background: var(--red-soft); border-color: #fca5a5; }
        .fifo-item.warning  { background: var(--orange-soft); border-color: #fcd34d; }
        .fifo-dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
        .fifo-dot.critical { background: var(--red); animation: pulse 1.5s infinite; }
        .fifo-dot.warning  { background: var(--orange); }
        .fifo-dot.safe     { background: var(--green); }
        @keyframes pulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.5;transform:scale(1.4)} }
        .fifo-name { font-size: 11.5px; font-weight: 600; color: var(--gray-800); flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .fifo-sub  { font-size: 10px; color: var(--gray-400); }
        .fifo-days {
            font-size: 10.5px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 20px;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .fifo-days.critical { background: #fecaca; color: #7f1d1d; }
        .fifo-days.warning  { background: #fed7aa; color: #7c2d12; }
        .fifo-days.expired  { background: var(--gray-800); color: #fca5a5; }

        /* ── LOW STOCK TABLE ── */
        .mini-table { width: 100%; border-collapse: collapse; font-size: 11.5px; }
        .mini-table th {
            padding: 6px 12px;
            text-align: left;
            font-weight: 700;
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: var(--gray-400);
            background: var(--gray-50);
            border-bottom: 1px solid var(--gray-200);
            position: sticky; top: 0;
        }
        .mini-table td {
            padding: 7px 12px;
            border-bottom: 1px solid var(--gray-100);
            vertical-align: middle;
        }
        .mini-table tbody tr:hover { background: var(--gray-50); }
        .mini-table tbody tr:last-child td { border-bottom: none; }
        .tbl-scroll { overflow-y: auto; flex: 1; }

        .stock-bar-wrap { display: flex; align-items: center; gap: 6px; }
        .stock-bar { flex: 1; height: 5px; background: var(--gray-200); border-radius: 4px; overflow: hidden; max-width: 52px; }
        .stock-bar-fill { height: 100%; border-radius: 4px; }

        /* ── ACTIVITY FEED ── */
        .activity-list { display: flex; flex-direction: column; padding: 4px 12px; overflow-y: auto; flex: 1; }
        .activity-item {
            display: flex;
            gap: 9px;
            align-items: flex-start;
            padding: 7px 0;
            border-bottom: 1px solid var(--gray-100);
            flex-shrink: 0;
        }
        .activity-item:last-child { border-bottom: none; }
        .act-icon {
            width: 26px; height: 26px; border-radius: 7px;
            display: flex; align-items: center; justify-content: center;
            font-size: 11px; flex-shrink: 0; margin-top: 1px;
        }
        .act-icon.in     { background: var(--green-soft);  color: #166534; }
        .act-icon.out    { background: var(--red-soft);    color: #7f1d1d; }
        .act-icon.adj    { background: var(--orange-soft); color: #7c2d12; }
        .act-icon.sale   { background: var(--brand-soft);  color: var(--brand-dark); }
        .act-body { flex: 1; min-width: 0; }
        .act-name  { font-size: 11.5px; font-weight: 600; color: var(--gray-800); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .act-desc  { font-size: 10.5px; color: var(--gray-400); margin-top: 1px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .act-time  { font-size: 9.5px; color: var(--gray-400); white-space: nowrap; margin-top: 2px; text-align: right; flex-shrink: 0; }

        /* ── TOP PRODUCTS — horizontal row ── */
        .top-prod-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            border-top: 1px solid var(--gray-100);
        }
        .top-prod-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 9px 12px;
            border-right: 1px solid var(--gray-100);
            transition: background .15s;
        }
        .top-prod-item:hover { background: var(--gray-50); }
        .top-prod-item:last-child { border-right: none; }
        .top-rank {
            width: 20px; height: 20px; border-radius: 6px;
            background: var(--brand-soft); color: var(--brand);
            font-size: 10.5px; font-weight: 800;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .top-rank.gold   { background: #fef9c3; color: #854d0e; }
        .top-rank.silver { background: var(--gray-100); color: var(--gray-600); }
        .top-rank.bronze { background: var(--orange-soft); color: #7c2d12; }
        .top-name { font-size: 10.5px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; flex: 1; min-width: 0; }
        .top-qty  { font-size: 11.5px; color: #166534; font-weight: 700; flex-shrink: 0; }
        .top-rev  { font-size: 9.5px; color: var(--gray-400); }

        /* ── EMPTY STATE ── */
        .empty-state {
            text-align: center;
            padding: 18px;
            color: var(--gray-400);
            font-size: 11.5px;
        }
        .empty-state i { font-size: 22px; display: block; margin-bottom: 6px; }

        /* ── LIVE BADGE ── */
        .live-dot {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 10.5px;
            font-weight: 700;
            color: #166534;
            background: var(--green-soft);
            padding: 3px 10px;
            border-radius: 20px;
        }
        .live-dot::before {
            content: '';
            width: 7px; height: 7px;
            border-radius: 50%;
            background: var(--green);
            animation: pulse 1.5s infinite;
        }

        /* ── REFRESH BUTTON ── */
        .btn-refresh {
            background: var(--brand);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 6px 13px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: background .2s, transform .15s;
        }
        .btn-refresh:hover { background: var(--brand-dark); transform: translateY(-1px); }

        /* ══════════════════════════════════════
           MOBILE RESPONSIVE (≤768px)
        ══════════════════════════════════════ */
        html { overflow-x: hidden; }
        @media (max-width: 768px) {
            html, body { overflow-x: hidden; max-width: 100%; }
            body { height: auto; overflow-y: auto; }
            .dash-body {
                overflow: visible;
                overflow-y: auto;
                overflow-x: hidden;
                padding: 14px 12px 24px;
                gap: 12px;
                flex: unset;
                max-width: 100vw;
            }
            .dash-header { flex-direction: column; align-items: flex-start; gap: 8px; }
            .dash-title { font-size: 18px; flex-wrap: wrap; }
            .dash-time { flex-wrap: wrap; }
            .dash-header > div:last-child { width: 100%; justify-content: flex-end; }
            .alert-banner { flex-direction: row; align-items: flex-start; padding: 10px 13px; font-size: 12px; }
            .alert-banner .alert-body { flex-direction: column; gap: 5px; min-width: 0; }
            .alert-banner .alert-body strong { display: block; }
            .alert-chips { min-width: 0; }
            .alert-chip { max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: inline-block; }
            .stats-row { grid-template-columns: repeat(2, 1fr); gap: 8px; }
            .stat-card { padding: 11px 11px 9px; min-width: 0; }
            .stat-label { font-size: 9.5px; }
            .stat-value { font-size: 19px; }
            .stat-value.small { font-size: 12.5px; word-break: break-word; }
            .stat-sub { font-size: 10px; }
            .stat-icon-bg { font-size: 24px; right: 8px; }
            .content-grid { grid-template-columns: 1fr; gap: 12px; flex: unset; }
            .col-left { gap: 12px; }
            .col-left .panel { flex: unset; }
            .panel-body.panel-chart { height: 190px; padding: 8px 8px; }
            .top-prod-grid { grid-template-columns: 1fr; }
            .top-prod-item { border-right: none !important; border-bottom: 1px solid var(--gray-100); padding: 10px 13px; min-width: 0; }
            .top-prod-item:last-child { border-bottom: none; }
            .top-name { font-size: 12px; }
            .top-qty { font-size: 13px; text-align: right; }
            .top-rev { font-size: 10.5px; }
            .panel { border-radius: 12px; min-width: 0; }
            .panel-head { padding: 11px 14px; }
            .panel-title { font-size: 13px; flex-wrap: wrap; }
            .fifo-list { max-height: none; overflow-y: visible; }
            .fifo-item { padding: 9px 11px; min-width: 0; }
            .fifo-name { font-size: 12px; }
            .fifo-sub { font-size: 10px; white-space: normal; }
            .fifo-days { font-size: 10px; padding: 2px 7px; }
            .tbl-scroll { overflow-y: visible; overflow-x: auto; max-height: none; -webkit-overflow-scrolling: touch; }
            .mini-table { min-width: 100%; }
            .mini-table th { font-size: 10px; padding: 7px 8px; white-space: nowrap; }
            .mini-table td { padding: 8px; font-size: 11.5px; }
            .mini-table th:first-child, .mini-table td:first-child { max-width: 110px; }
            .mini-table td:first-child > div { white-space: normal; word-break: break-word; }
            .stock-bar { max-width: 40px; }
            .activity-list { overflow-y: visible; max-height: none; }
            .activity-item { padding: 9px 0; flex-wrap: wrap; }
            .act-icon { width: 28px; height: 28px; font-size: 12px; }
            .act-body { min-width: 0; }
            .act-name { font-size: 12px; white-space: normal; word-break: break-word; }
            .act-desc { font-size: 10.5px; white-space: normal; word-break: break-word; }
            .act-time { font-size: 10px; text-align: left; margin-left: 38px; }
            .content-grid > div:last-child { display: flex; flex-direction: column; gap: 12px; }
            .content-grid > div:last-child .panel { flex: unset; min-height: unset; }
            .empty-state { padding: 20px; font-size: 12.5px; }
            .empty-state i { font-size: 24px; }
        }

        @media (max-width: 480px) {
            .dash-title { font-size: 16px; }
            .dash-time { font-size: 11px; }
            .stats-row { grid-template-columns: repeat(2, 1fr); gap: 7px; }
            .stat-card { padding: 10px 10px 8px; }
            .stat-value { font-size: 17px; }
            .stat-value.small { font-size: 11.5px; }
            .stat-label { font-size: 9px; }
            .stat-icon-bg { font-size: 20px; }
            .dash-body { padding: 12px 10px 20px; }
            .mini-table th:first-child, .mini-table td:first-child { max-width: 90px; }
        }

        @media (max-width: 360px) {
            .stats-row { grid-template-columns: 1fr 1fr; gap: 6px; }
            .stat-value { font-size: 16px; }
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
                <button onclick="refreshDashboard()" class="btn-refresh">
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
                        borderColor: '#5b6ef5',
                        borderWidth: 2,
                        pointBackgroundColor: '#5b6ef5',
                        pointRadius: 3,
                        tension: 0.4,
                        fill: false,
                        yAxisID: 'y'
                    },
                    {
                        type: 'bar',
                        label: 'Penjualan (Rp)',
                        data: chartData,
                        backgroundColor: chartData.map(v => v > 0 ? 'rgba(91,110,245,0.12)' : 'rgba(239,68,68,0.08)'),
                        borderColor: chartData.map(v => v > 0 ? '#5b6ef5' : '#ef4444'),
                        borderWidth: 1.5,
                        borderRadius: 7,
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
                        backgroundColor: '#1e293b',
                        titleColor: '#94a3b8',
                        bodyColor: '#f1f5f9',
                        padding: 10,
                        cornerRadius: 8,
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
                        grid: { color: '#f1f5f9' },
                        border: { display: false },
                        ticks: {
                            font: { size: 10, family: "'Plus Jakarta Sans', sans-serif" },
                            color: '#94a3b8',
                            callback: v => v === 0 ? '0' : 'Rp ' + (v/1000).toFixed(0) + 'k'
                        }
                    },
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: {
                            font: { size: 11, family: "'Plus Jakarta Sans', sans-serif" },
                            color: '#64748b'
                        }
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