<?php
// ============================================================
// STOCK_MUTATION.PHP — v2.2 (FIFO Safe - No Migration Required)
// Operasi stok utama SELALU berhasil.
// FIFO batch tracking hanya jalan jika tabel & kolom sudah ada.
// ============================================================

session_start();
header("Content-Type: application/json");

require_once __DIR__ . '/../../backend/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Only POST allowed']);
    exit;
}

$input = file_get_contents("php://input");
$data  = json_decode($input, true);

// Validasi wajib
if (!isset($data['product_id'], $data['type'], $data['quantity'])) {
    echo json_encode(['success' => false, 'message' => 'Parameter tidak lengkap']);
    exit;
}

$product_id  = (int)$data['product_id'];
$type        = strtolower(trim($data['type']));
$quantity    = (int)$data['quantity'];
$description = isset($data['description']) ? trim($data['description']) : '';
$user_id     = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

// FIFO fields dari form (hanya untuk type='in')
$entry_date      = !empty($data['entry_date'])      ? $data['entry_date']      : date('Y-m-d');
$expired_date    = !empty($data['expired_date'])    ? $data['expired_date']    : null;
$shelf_life_days = !empty($data['shelf_life_days']) ? (int)$data['shelf_life_days'] : null;

// Auto-calc expired dari entry + shelf_life
if (!$expired_date && $shelf_life_days) {
    $d = new DateTime($entry_date);
    $d->modify("+{$shelf_life_days} days");
    $expired_date = $d->format('Y-m-d');
}

if (!in_array($type, ['in', 'out', 'adjustment'])) {
    echo json_encode(['success' => false, 'message' => "Type tidak valid: $type"]);
    exit;
}
if ($quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Quantity harus > 0']);
    exit;
}

if (empty($description)) {
    $description = $type === 'in' ? 'Stok masuk' : ($type === 'out' ? 'Stok keluar' : 'Koreksi stok');
}

$conn = getDBConnection();

// ============================================================
// CEK FITUR FIFO — apakah tabel & kolom sudah ada
// ============================================================
$hasBatchTable  = false;
$hasFifoColumns = false;

try {
    $r = $conn->query("SHOW TABLES LIKE 'stock_batches'");
    if ($r && $r->num_rows > 0) $hasBatchTable = true;
} catch (Exception $e) { /* abaikan */ }

try {
    $r = $conn->query("SHOW COLUMNS FROM `products` LIKE 'entry_date'");
    if ($r && $r->num_rows > 0) $hasFifoColumns = true;
} catch (Exception $e) { /* abaikan */ }

$conn->begin_transaction();

try {
    // ── Ambil stok saat ini ──
    $stmt = $conn->prepare("SELECT `stock`, `name`, `unit`, `purchase_price` FROM `products` WHERE `id` = ? FOR UPDATE");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    if (!$product) throw new Exception("Produk tidak ditemukan (id=$product_id)");

    $old_stock = (int)$product['stock'];
    $unit      = $product['unit'] ?: 'pcs';

    // ── Hitung stok baru ──
    $new_stock = 0;
    $save_type = $type;
    $save_qty  = $quantity;

    if ($type === 'in') {
        $new_stock = $old_stock + $quantity;
    } elseif ($type === 'out') {
        if ($old_stock < $quantity) {
            throw new Exception("Stok tidak cukup! Tersedia: $old_stock $unit, Diminta: $quantity $unit");
        }
        $new_stock = $old_stock - $quantity;
    } elseif ($type === 'adjustment') {
        $new_stock = $quantity;
        $save_qty  = abs($new_stock - $old_stock);
        $save_type = ($new_stock >= $old_stock) ? 'in' : 'out';
    }

    if ($new_stock < 0) throw new Exception("Stok tidak boleh negatif!");

    // ── Update stok di products (HANYA kolom stock, tidak ada entry_date di sini) ──
    $upd = $conn->prepare("UPDATE `products` SET `stock` = ? WHERE `id` = ?");
    $upd->bind_param("ii", $new_stock, $product_id);
    if (!$upd->execute()) throw new Exception("Gagal update stok: " . $upd->error);

    // ── Insert stock_mutations ──
    $ins = $conn->prepare("
        INSERT INTO `stock_mutations`
            (`product_id`, `type`, `quantity`, `stock_after`, `description`, `user_id`, `created_at`)
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    $ins->bind_param("isiisi", $product_id, $save_type, $save_qty, $new_stock, $description, $user_id);
    if (!$ins->execute()) throw new Exception("Gagal insert mutasi: " . $ins->error);
    $mutation_id = $ins->insert_id;

    $conn->commit();

    // ============================================================
    // FIFO BATCH — dijalankan SETELAH commit utama, dalam try terpisah
    // Kalau gagal (misal tabel belum ada), operasi stok tetap berhasil
    // ============================================================
    $fifo_note = '';
    $batch_id_new = null;

    if ($type === 'in' && $hasBatchTable) {
        try {
            $batchCode      = 'BCH-' . date('Ymd') . '-' . str_pad($mutation_id, 4, '0', STR_PAD_LEFT);
            $alertThreshold = $shelf_life_days ? max(7, (int)($shelf_life_days * 0.1)) : 7;
            $purchasePrice  = floatval($product['purchase_price'] ?? 0);
            $shelf_val      = $shelf_life_days ?? 0;

            // Cek kolom stock_batches yang ada
            $colRes = $conn->query("SHOW COLUMNS FROM `stock_batches`");
            $cols   = [];
            while ($col = $colRes->fetch_assoc()) $cols[] = $col['Field'];

            // Bangun query INSERT dinamis sesuai kolom yang ada
            $fields = ['product_id', 'batch_code', 'quantity_in', 'quantity_remaining'];
            $values = ['?', '?', '?', '?'];
            $types  = 'isii';
            $params = [$product_id, $batchCode, $quantity, $quantity];

            if (in_array('entry_date', $cols)) {
                $fields[] = 'entry_date';   $values[] = '?'; $types .= 's'; $params[] = $entry_date;
            }
            if (in_array('expired_date', $cols)) {
                $fields[] = 'expired_date'; $values[] = '?'; $types .= 's'; $params[] = $expired_date;
            }
            if (in_array('shelf_life_days', $cols)) {
                $fields[] = 'shelf_life_days'; $values[] = '?'; $types .= 'i'; $params[] = $shelf_val;
            }
            if (in_array('purchase_price', $cols)) {
                $fields[] = 'purchase_price'; $values[] = '?'; $types .= 'd'; $params[] = $purchasePrice;
            }
            if (in_array('expiry_alert_threshold', $cols)) {
                $fields[] = 'expiry_alert_threshold'; $values[] = '?'; $types .= 'i'; $params[] = $alertThreshold;
            }

            $fields[] = 'status';     $values[] = "'active'";
            $fields[] = 'created_at'; $values[] = 'NOW()';

            $sql = "INSERT INTO `stock_batches` (`" . implode('`, `', $fields) . "`) VALUES (" . implode(', ', $values) . ")";
            $stBatch = $conn->prepare($sql);

            // Bind dinamis
            $bindParams = array_merge([$types], $params);
            $refs = [];
            foreach ($bindParams as $k => $v) $refs[$k] = &$bindParams[$k];
            call_user_func_array([$stBatch, 'bind_param'], $refs);

            $stBatch->execute();
            $batch_id_new = $stBatch->insert_id;

            if ($expired_date) {
                $daysLeft  = (int)(new DateTime())->diff(new DateTime($expired_date))->format('%r%a');
                $fifo_note = "Batch baru ($batchCode): expired $expired_date ($daysLeft hari lagi).";
            } else {
                $fifo_note = "Batch baru ($batchCode) dibuat tanpa expired date.";
            }

        } catch (Exception $batchErr) {
            // FIFO batch gagal → log tapi tidak gagalkan response utama
            error_log("FIFO batch insert warning: " . $batchErr->getMessage());
            $fifo_note = "Stok berhasil ditambah. (FIFO batch: " . $batchErr->getMessage() . ")";
        }
    }

    if ($type === 'out' && $hasBatchTable) {
        try {
            $remaining = $quantity;
            $batchStmt = $conn->prepare("
                SELECT `id`, `quantity_remaining`, `expired_date`, `batch_code`
                FROM `stock_batches`
                WHERE `product_id` = ? AND `status` = 'active' AND `quantity_remaining` > 0
                ORDER BY
                    CASE WHEN `expired_date` IS NULL THEN 1 ELSE 0 END ASC,
                    `expired_date` ASC,
                    `id` ASC
            ");
            $batchStmt->bind_param("i", $product_id);
            $batchStmt->execute();
            $batchRows = $batchStmt->get_result();

            while ($batch = $batchRows->fetch_assoc()) {
                if ($remaining <= 0) break;
                $toDeduct  = min($remaining, (int)$batch['quantity_remaining']);
                $newQty    = (int)$batch['quantity_remaining'] - $toDeduct;
                $remaining -= $toDeduct;
                $newStatus = $newQty <= 0 ? 'depleted' : 'active';
                $updB = $conn->prepare("UPDATE `stock_batches` SET `quantity_remaining` = ?, `status` = ? WHERE `id` = ?");
                $updB->bind_param("isi", $newQty, $newStatus, $batch['id']);
                $updB->execute();
            }
        } catch (Exception $batchErr) {
            error_log("FIFO OUT batch warning: " . $batchErr->getMessage());
        }
    }

    // ── Update kolom FIFO di products (hanya kalau kolom sudah ada) ──
    if ($type === 'in' && $hasFifoColumns && $expired_date) {
        try {
            $updFifo = $conn->prepare("
                UPDATE `products`
                SET `entry_date` = ?, `expired_date` = ?, `shelf_life_days` = ?
                WHERE `id` = ?
            ");
            $updFifo->bind_param("ssii", $entry_date, $expired_date, $shelf_life_days, $product_id);
            $updFifo->execute();
        } catch (Exception $fifoErr) {
            error_log("FIFO products update warning: " . $fifoErr->getMessage());
        }
    }

    echo json_encode([
        'success'     => true,
        'message'     => 'Stok berhasil diupdate',
        'mutation_id' => $mutation_id,
        'batch_id'    => $batch_id_new,
        'old_stock'   => $old_stock,
        'new_stock'   => $new_stock,
        'type'        => $save_type,
        'quantity'    => $save_qty,
        'fifo_note'   => $fifo_note,
    ]);

} catch (Exception $e) {
    $conn->rollback();
    error_log("STOCK MUTATION ERROR: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>