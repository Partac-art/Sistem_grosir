<?php
session_start();
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type");

require_once __DIR__ . '/../../backend/config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$conn   = getDBConnection();
date_default_timezone_set('Asia/Jakarta');


// Sinkronisasi stock_batches dengan products.stock
function syncBatchesToProductStock($conn, $product_id) {
    // Cek apakah tabel stock_batches ada
    $tbl = $conn->query("SHOW TABLES LIKE 'stock_batches'");
    if (!$tbl || $tbl->num_rows === 0) return;

    // Ambil stok aktual produk
    $ps = $conn->prepare("SELECT stock FROM products WHERE id = ?");
    $ps->bind_param("i", $product_id);
    $ps->execute();
    $row = $ps->get_result()->fetch_assoc();
    if (!$row) return;

    $actual_stock = (int)$row['stock'];

    // Hitung total quantity_remaining di semua batch aktif
    $bs = $conn->prepare("
        SELECT COALESCE(SUM(quantity_remaining), 0) as total_remaining
        FROM stock_batches
        WHERE product_id = ? AND status = 'active'
    ");
    $bs->bind_param("i", $product_id);
    $bs->execute();
    $br = $bs->get_result()->fetch_assoc();
    $batch_total = (int)$br['total_remaining'];

    // Tidak perlu sinkronisasi jika sudah sama
    if ($batch_total === $actual_stock) return;

    // Hitung selisih yang harus dikurangi dari batch
    $diff = $batch_total - $actual_stock;

    if ($diff > 0) {
        // Batch lebih banyak dari stok nyata → kurangi batch FIFO
        // (expired terdekat duluan)
        $bStmt = $conn->prepare("
            SELECT id, quantity_remaining
            FROM stock_batches
            WHERE product_id = ? AND status = 'active' AND quantity_remaining > 0
            ORDER BY
                CASE WHEN expired_date IS NULL THEN 1 ELSE 0 END ASC,
                expired_date ASC,
                id ASC
        ");
        $bStmt->bind_param("i", $product_id);
        $bStmt->execute();
        $rows = $bStmt->get_result();

        $remaining_to_cut = $diff;
        while ($batch = $rows->fetch_assoc()) {
            if ($remaining_to_cut <= 0) break;
            $cut    = min($remaining_to_cut, (int)$batch['quantity_remaining']);
            $newQty = (int)$batch['quantity_remaining'] - $cut;
            $remaining_to_cut -= $cut;
            $newStatus = $newQty <= 0 ? 'depleted' : 'active';

            $upd = $conn->prepare("UPDATE stock_batches SET quantity_remaining = ?, status = ? WHERE id = ?");
            $upd->bind_param("isi", $newQty, $newStatus, $batch['id']);
            $upd->execute();
        }

    } elseif ($diff < 0) {
        // Stok nyata lebih banyak dari total batch → ini jarang terjadi
        // (mungkin ada penambahan stok tanpa lewat FIFO)
        // Biarkan saja — tidak ada yang perlu dikurangi
    }
}

switch($method) {
    case 'GET':
        $action = $_GET['action'] ?? '';

        // ── Action: expiring_batches ──
        if ($action === 'expiring_batches') {
            try {
                $stmt = $conn->prepare("
                    SELECT
                        sb.id, sb.product_id,
                        p.name AS product_name, p.barcode, p.category,
                        sb.batch_code, sb.quantity_in, sb.quantity_remaining,
                        sb.expired_date,
                        DATEDIFF(sb.expired_date, CURDATE()) AS days_until_expired,
                        sb.expiry_alert_threshold, sb.purchase_price, sb.status, sb.created_at,
                        CASE
                            WHEN DATEDIFF(sb.expired_date, CURDATE()) < 0 THEN 'expired'
                            WHEN DATEDIFF(sb.expired_date, CURDATE()) = 0 THEN 'expires_today'
                            WHEN DATEDIFF(sb.expired_date, CURDATE()) <= sb.expiry_alert_threshold THEN 'expiring_soon'
                            ELSE 'ok'
                        END AS expiry_status
                    FROM stock_batches sb
                    JOIN products p ON sb.product_id = p.id
                    WHERE sb.status = 'active'
                      AND sb.quantity_remaining > 0
                      AND DATEDIFF(sb.expired_date, CURDATE()) <= sb.expiry_alert_threshold
                    ORDER BY sb.expired_date ASC
                ");
                $stmt->execute();
                $result  = $stmt->get_result();
                $batches = [];
                while ($row = $result->fetch_assoc()) $batches[] = $row;
                echo json_encode(['success' => true, 'batches' => $batches, 'total' => count($batches)]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            break;
        }

        // ── Action: product_batches ──
        if ($action === 'product_batches' && isset($_GET['product_id'])) {
            $product_id = (int)$_GET['product_id'];
            try {
                // Sinkronisasi dulu sebelum tampil
                syncBatchesToProductStock($conn, $product_id);

                $stmt = $conn->prepare("
                    SELECT sb.*,
                        DATEDIFF(sb.expired_date, CURDATE()) AS days_until_expired,
                        CASE
                            WHEN DATEDIFF(sb.expired_date, CURDATE()) < 0 THEN 'expired'
                            WHEN DATEDIFF(sb.expired_date, CURDATE()) = 0 THEN 'expires_today'
                            WHEN DATEDIFF(sb.expired_date, CURDATE()) <= sb.expiry_alert_threshold THEN 'expiring_soon'
                            ELSE 'ok'
                        END AS expiry_status
                    FROM stock_batches sb
                    WHERE sb.product_id = ?
                    ORDER BY sb.expired_date ASC, sb.id ASC
                ");
                $stmt->bind_param("i", $product_id);
                $stmt->execute();
                $batches = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                echo json_encode(['success' => true, 'batches' => $batches]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            break;
        }

        // ── GET all_history — riwayat mutasi semua produk 1 bulan ──
        if (isset($_GET['all_history'])) {
            $year  = isset($_GET['year'])  ? (int)$_GET['year']  : (int)date('Y');
            $month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');

            // Bangun range tanggal awal–akhir bulan
            $dateFrom = sprintf('%04d-%02d-01', $year, $month);
            $dateTo   = date('Y-m-t', strtotime($dateFrom)); // akhir bulan

            try {
                $hStmt = $conn->prepare("
                    SELECT
                        sm.id, sm.product_id, sm.type, sm.quantity,
                        sm.stock_after, sm.description, sm.created_at,
                        p.name  AS product_name,
                        p.unit  AS unit,
                        COALESCE(u.full_name, u.username, 'System') AS user_name
                    FROM stock_mutations sm
                    JOIN products p ON sm.product_id = p.id
                    LEFT JOIN users u ON sm.user_id = u.id
                    WHERE sm.created_at >= ? AND sm.created_at <= CONCAT(?, ' 23:59:59')
                    ORDER BY sm.created_at DESC
                    LIMIT 500
                ");
                $hStmt->bind_param("ss", $dateFrom, $dateTo);
                $hStmt->execute();
                $rows = $hStmt->get_result()->fetch_all(MYSQLI_ASSOC);

                // Hitung stock_before dari stock_after
                foreach ($rows as &$r) {
                    $sa  = (int)$r['stock_after'];
                    $qty = (int)$r['quantity'];
                    $tp  = strtolower(trim($r['type']));
                    $r['stock_before'] = ($tp === 'in') ? max(0, $sa - $qty) : $sa + $qty;
                    if (empty($r['description'])) {
                        $r['description'] = $tp === 'in' ? 'Stok masuk' : ($tp === 'out' ? 'Stok keluar' : 'Koreksi stok');
                    }
                }
                unset($r);

                echo json_encode([
                    'success' => true,
                    'period'  => "$year-" . sprintf('%02d', $month),
                    'count'   => count($rows),
                    'history' => $rows
                ]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage(), 'history' => []]);
            }
            break;
        }

        // ── GET single product (dengan history & batches) ──
        if (isset($_GET['product_id'])) {
            $product_id = (int)$_GET['product_id'];
            try {
                // !! Sinkronisasi batch sebelum tampilkan riwayat
                syncBatchesToProductStock($conn, $product_id);

                $stmt = $conn->prepare("
                    SELECT p.*,
                        COALESCE(SUM(CASE WHEN sm.type = 'in'  THEN sm.quantity ELSE 0 END), 0) AS total_in,
                        COALESCE(SUM(CASE WHEN sm.type = 'out' THEN sm.quantity ELSE 0 END), 0) AS total_out
                    FROM products p
                    LEFT JOIN stock_mutations sm ON p.id = sm.product_id
                    WHERE p.id = ?
                    GROUP BY p.id
                ");
                $stmt->bind_param("i", $product_id);
                $stmt->execute();
                $product = $stmt->get_result()->fetch_assoc();
                if (!$product) throw new Exception("Product not found");

                // History
                $hStmt = $conn->prepare("
                    SELECT sm.id, sm.product_id, sm.type, sm.quantity, sm.stock_after,
                           sm.description, sm.user_id, sm.created_at,
                           COALESCE(u.full_name, u.username, 'System') AS user_name
                    FROM stock_mutations sm
                    LEFT JOIN users u ON sm.user_id = u.id
                    WHERE sm.product_id = ?
                    ORDER BY sm.id DESC
                    LIMIT 100
                ");
                $hStmt->bind_param("i", $product_id);
                $hStmt->execute();
                $hResult = $hStmt->get_result();

                $history = [];
                while ($row = $hResult->fetch_assoc()) {
                    $sa  = (int)$row['stock_after'];
                    $qty = (int)$row['quantity'];
                    $tp  = strtolower(trim($row['type']));
                    $row['stock_before'] = ($tp === 'in') ? max(0, $sa - $qty) : $sa + $qty;
                    $row['description']  = !empty($row['description']) ? $row['description'] : ($tp === 'in' ? 'Stok masuk' : 'Stok keluar');
                    $row['user_name']    = !empty($row['user_name']) ? $row['user_name'] : 'System';
                    $history[] = $row;
                }

                // Batches SEMUA (aktif + depleted) untuk tampilan riwayat yang lengkap
                $bStmt = $conn->prepare("
                    SELECT sb.*,
                        DATEDIFF(sb.expired_date, CURDATE()) AS days_until_expired,
                        CASE
                            WHEN sb.status = 'depleted' THEN 'ok'
                            WHEN sb.expired_date IS NULL THEN 'ok'
                            WHEN DATEDIFF(sb.expired_date, CURDATE()) < 0 THEN 'expired'
                            WHEN DATEDIFF(sb.expired_date, CURDATE()) = 0 THEN 'expires_today'
                            WHEN DATEDIFF(sb.expired_date, CURDATE()) <= sb.expiry_alert_threshold THEN 'expiring_soon'
                            ELSE 'ok'
                        END AS expiry_status
                    FROM stock_batches sb
                    WHERE sb.product_id = ?
                    ORDER BY
                        CASE WHEN sb.status = 'active' THEN 0 ELSE 1 END ASC,
                        CASE WHEN sb.expired_date IS NULL THEN 1 ELSE 0 END ASC,
                        sb.expired_date ASC
                ");
                $bStmt->bind_param("i", $product_id);
                $bStmt->execute();
                $batches = $bStmt->get_result()->fetch_all(MYSQLI_ASSOC);

                echo json_encode([
                    'success'   => true,
                    'product'   => $product,
                    'history'   => $history,
                    'batches'   => $batches,
                    'total_in'  => (int)$product['total_in'],
                    'total_out' => (int)$product['total_out']
                ]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            break;
        }

        // ── GET semua produk ──
        $result = $conn->query("
            SELECT p.*,
                COALESCE(SUM(CASE WHEN sm.type = 'in'  THEN sm.quantity ELSE 0 END), 0) AS total_in,
                COALESCE(SUM(CASE WHEN sm.type = 'out' THEN sm.quantity ELSE 0 END), 0) AS total_out
            FROM products p
            LEFT JOIN stock_mutations sm ON p.id = sm.product_id
            GROUP BY p.id
            ORDER BY p.name ASC
        ");
        // p.* sudah mencakup photo_url jika kolom tersebut sudah ada

        // Cek batch table SEKALI di luar loop
        $hasBatchTbl = false;
        $tblChkOnce  = $conn->query("SHOW TABLES LIKE 'stock_batches'");
        if ($tblChkOnce && $tblChkOnce->num_rows > 0) $hasBatchTbl = true;

        $products = [];
        while ($row = $result->fetch_assoc()) {
            $row['stock_value'] = floatval($row['purchase_price']) * intval($row['stock']);

            if ($row['stock'] <= 0) {
                $row['stock_status'] = ['status'=>'out_of_stock','label'=>'Stok Habis','color'=>'#f56565','class'=>'out-of-stock'];
            } elseif ($row['stock'] <= $row['min_stock']) {
                $row['stock_status'] = ['status'=>'low_stock','label'=>'Stok Rendah','color'=>'#ed8936','class'=>'low-stock'];
            } else {
                $row['stock_status'] = ['status'=>'normal','label'=>'Stok Normal','color'=>'#48bb78','class'=>'normal-stock'];
            }

            $row['expiring_batches_count'] = 0;
            $row['nearest_expiry_days']    = null;
            $row['active_batches']         = [];   // ← detail semua batch aktif (FIFO)
            $row['total_active_batches']   = 0;

            if ($hasBatchTbl) {
                try {
                    // Cek kolom yang tersedia (aman untuk semua versi DB)
                    static $batchCols = null;
                    if ($batchCols === null) {
                        $colRes    = $conn->query("SHOW COLUMNS FROM `stock_batches`");
                        $batchCols = [];
                        if ($colRes) while ($c = $colRes->fetch_assoc()) $batchCols[] = $c['Field'];
                    }

                    $hasEntryDate   = in_array('entry_date',             $batchCols);
                    $hasExpiredDate = in_array('expired_date',           $batchCols);
                    $hasThreshold   = in_array('expiry_alert_threshold', $batchCols);

                    $selEntry    = $hasEntryDate   ? ', entry_date'           : ', NULL AS entry_date';
                    $selExpired  = $hasExpiredDate ? ', expired_date'         : ', NULL AS expired_date';
                    $expDiff     = $hasExpiredDate ? 'DATEDIFF(expired_date, CURDATE())' : 'NULL';
                    $thresh      = $hasThreshold   ? 'expiry_alert_threshold' : '7';

                    $caseExpr = $hasExpiredDate
                        ? "CASE
                            WHEN expired_date IS NULL THEN 'no_date'
                            WHEN DATEDIFF(expired_date, CURDATE()) < 0 THEN 'expired'
                            WHEN DATEDIFF(expired_date, CURDATE()) = 0 THEN 'expires_today'
                            WHEN DATEDIFF(expired_date, CURDATE()) <= {$thresh} THEN 'expiring_soon'
                            ELSE 'ok'
                           END"
                        : "'no_date'";

                    $orderPart = $hasExpiredDate
                        ? 'CASE WHEN expired_date IS NULL THEN 1 ELSE 0 END ASC, expired_date ASC,'
                        : '';

                    $sql = "SELECT id, batch_code, quantity_in, quantity_remaining, status
                        {$selEntry} {$selExpired},
                        ({$expDiff}) AS days_until_expired,
                        {$thresh}    AS expiry_alert_threshold,
                        {$caseExpr}  AS expiry_status
                        FROM stock_batches
                        WHERE product_id = ? AND status = 'active' AND quantity_remaining > 0
                        ORDER BY {$orderPart} id ASC";

                    $batchAll = $conn->prepare($sql);
                    $batchAll->bind_param("i", $row['id']);
                    $batchAll->execute();
                    $batchRows = $batchAll->get_result()->fetch_all(MYSQLI_ASSOC);

                    $row['active_batches']       = $batchRows;
                    $row['total_active_batches'] = count($batchRows);

                    if (!empty($batchRows)) {
                        $firstBatch = $batchRows[0];
                        $row['nearest_expiry_days'] = $firstBatch['days_until_expired'];
                        $row['nearest_expiry_date'] = $firstBatch['expired_date'];
                        $row['nearest_batch_code']  = $firstBatch['batch_code'];
                        $row['nearest_batch_qty']   = (int)$firstBatch['quantity_remaining'];

                        $row['expiring_batches_count'] = count(array_filter($batchRows, function($b) {
                            return in_array($b['expiry_status'], ['expired','expires_today','expiring_soon']);
                        }));
                    }
                } catch (Exception $batchEx) {
                    error_log("stock.php batch query warning (id={$row['id']}): " . $batchEx->getMessage());
                }
            }

            // ── FALLBACK AKHIR: tidak ada batch → pakai kolom products.expired_date ──
            if ($row['nearest_expiry_days'] === null && !empty($row['expired_date'])) {
                $today = new DateTime(); $today->setTime(0,0,0);
                $exp   = new DateTime($row['expired_date']); $exp->setTime(0,0,0);
                $row['nearest_expiry_days'] = (int)$today->diff($exp)->format('%r%a');
                $row['nearest_expiry_date'] = $row['expired_date'];
            }

            $row['unit'] = $row['unit'] ?: 'pcs';
            $products[]  = $row;
        }

        echo json_encode(['success' => true, 'products' => $products, 'total' => count($products)]);
        break;

    case 'POST':
        $input  = file_get_contents("php://input");
        $data   = json_decode($input, true);
        $action = $data['action'] ?? '';

        if ($action === 'update_alert_threshold') {
            $product_id = isset($data['product_id']) ? (int)$data['product_id'] : 0;
            $batch_id   = isset($data['batch_id'])   ? (int)$data['batch_id']   : 0;
            $threshold  = isset($data['threshold'])  ? (int)$data['threshold']  : 7;

            if ($threshold < 1) {
                echo json_encode(['success' => false, 'message' => 'Threshold minimal 1 hari']);
                break;
            }
            try {
                if ($batch_id > 0) {
                    $stmt = $conn->prepare("UPDATE stock_batches SET expiry_alert_threshold = ? WHERE id = ?");
                    $stmt->bind_param("ii", $threshold, $batch_id);
                } else {
                    $stmt = $conn->prepare("UPDATE stock_batches SET expiry_alert_threshold = ? WHERE product_id = ? AND status = 'active'");
                    $stmt->bind_param("ii", $threshold, $product_id);
                }
                $stmt->execute();
                if ($product_id > 0) {
                    $stmt2 = $conn->prepare("UPDATE products SET expiry_alert_days = ? WHERE id = ?");
                    $stmt2->bind_param("ii", $threshold, $product_id);
                    $stmt2->execute();
                }
                echo json_encode(['success' => true, 'message' => 'Setting alert berhasil disimpan']);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            break;
        }

        echo json_encode(['success' => false, 'message' => 'Gunakan stock_mutation.php untuk update stok']);
        break;
}

$conn->close();
?>