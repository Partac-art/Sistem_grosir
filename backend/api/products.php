<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

session_start();

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

$db_file = __DIR__ . '/../libs/db_connection.php';
if (!file_exists($db_file)) $db_file = __DIR__ . '/../config/database.php';
if (!file_exists($db_file)) {
    ob_end_clean();
    http_response_code(500);
    die(json_encode(['success' => false, 'error' => 'Database config not found']));
}

require_once $db_file;

$method = $_SERVER['REQUEST_METHOD'];

if ($method == 'OPTIONS') { ob_end_clean(); http_response_code(200); exit(); }

try {
    $conn = getDBConnection();
    if (!$conn) throw new Exception("Database connection failed");
} catch (Exception $e) {
    ob_end_clean();
    http_response_code(500);
    die(json_encode(['success' => false, 'error' => $e->getMessage()]));
}

// ============================================================
// CEK KOLOM FIFO — apakah sudah ada di tabel products
// Cek sekali di awal, gunakan di semua query
// ============================================================
$hasFifo = false;
$colChk  = $conn->query("SHOW COLUMNS FROM `products` LIKE 'entry_date'");
if ($colChk && $colChk->num_rows > 0) $hasFifo = true;

// Cek kolom photo_url — auto-create jika belum ada
$hasPhoto = false;
$photoChk = $conn->query("SHOW COLUMNS FROM `products` LIKE 'photo_url'");
if ($photoChk && $photoChk->num_rows > 0) {
    $hasPhoto = true;
} else {
    // Buat kolom secara otomatis (TEXT supaya bisa tampung base64 maupun URL panjang)
    $conn->query("ALTER TABLE `products` ADD COLUMN `photo_url` MEDIUMTEXT NULL DEFAULT NULL AFTER `min_stock`");
    $hasPhoto = ($conn->errno === 0);
}

// Cek kolom product_type — auto-create jika belum ada
$ptChk = $conn->query("SHOW COLUMNS FROM `products` LIKE 'product_type'");
if (!$ptChk || $ptChk->num_rows === 0) {
    $conn->query("ALTER TABLE `products` ADD COLUMN `product_type` VARCHAR(100) NULL DEFAULT NULL AFTER `category`");
}

try {
    switch ($method) {

        // ══════════════════════════════════════════════════════
        // GET
        // ══════════════════════════════════════════════════════
        case 'GET':

            // GET single by id
            if (isset($_GET['id'])) {
                $id   = (int)$_GET['id'];
                $stmt = $conn->prepare("SELECT * FROM `products` WHERE `id` = ?");
                if (!$stmt) throw new Exception("Prepare failed: " . $conn->error);
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $product = $stmt->get_result()->fetch_assoc();
                ob_end_clean();
                if ($product) echo json_encode($product);
                else { http_response_code(404); echo json_encode(['success'=>false,'error'=>'Produk tidak ditemukan']); }
                break;
            }

            // GET by barcode
            if (isset($_GET['barcode'])) {
                $bc   = $_GET['barcode'];
                $stmt = $conn->prepare("SELECT * FROM `products` WHERE `barcode` = ?");
                if (!$stmt) throw new Exception("Prepare failed: " . $conn->error);
                $stmt->bind_param("s", $bc);
                $stmt->execute();
                $product = $stmt->get_result()->fetch_assoc();
                ob_end_clean();
                if ($product) echo json_encode($product);
                else { http_response_code(404); echo json_encode(['success'=>false,'error'=>'Produk tidak ditemukan']); }
                break;
            }

            // GET all — order by FIFO kalau kolom ada, fallback ke name ASC
            if ($hasFifo) {
                $query = "SELECT * FROM `products`
                          ORDER BY CASE WHEN `expired_date` IS NULL THEN 1 ELSE 0 END ASC,
                                   `expired_date` ASC, `name` ASC";
            } else {
                $query = "SELECT * FROM `products` ORDER BY `name` ASC";
            }

            $result = $conn->query($query);
            if (!$result) throw new Exception("Query failed: " . $conn->error);

            $products = [];
            while ($row = $result->fetch_assoc()) {
                if (empty($row['created_by'])) $row['created_by'] = 'System';
                $products[] = $row;
            }
            ob_end_clean();
            echo json_encode($products);
            break;

        // ══════════════════════════════════════════════════════
        // POST — Tambah produk baru
        // ══════════════════════════════════════════════════════
        case 'POST':
            $data = json_decode(file_get_contents("php://input"), true);
            if (json_last_error() !== JSON_ERROR_NONE) throw new Exception("Invalid JSON input");

            if (empty($data['barcode']) || empty($data['name'])) {
                ob_end_clean(); http_response_code(400);
                echo json_encode(['success'=>false,'error'=>'Barcode dan nama produk wajib diisi']);
                break;
            }

            // Cek barcode duplikat
            $chkStmt = $conn->prepare("SELECT `id` FROM `products` WHERE `barcode` = ?");
            if (!$chkStmt) throw new Exception("Prepare: " . $conn->error);
            $chkStmt->bind_param("s", $data['barcode']);
            $chkStmt->execute();
            $chkResult = $chkStmt->get_result();
            $chkStmt->close();
            if ($chkResult->num_rows > 0) {
                ob_end_clean(); http_response_code(409);
                echo json_encode(['success'=>false,'error'=>'Barcode sudah digunakan produk lain']);
                break;
            }

            $created_by = isset($_SESSION['username']) ? $_SESSION['username'] : 'System';
            $category   = $data['category']   ?? 'Lainnya';
            $unit       = $data['unit']        ?? 'pcs';
            $stock      = (int)($data['stock']     ?? 0);
            $min_stock  = (int)($data['min_stock']  ?? 10);
            $buy_price  = floatval($data['purchase_price'] ?? 0);
            $sell_price = floatval($data['selling_price']  ?? 0);

            // ── Resolve foto: base64 dari upload ATAU URL lama ──
            // JS mengirim photo_base64 (data:image/...) saat foto baru dipilih
            // Kalau tidak ada base64, fallback ke photo_url (string biasa / URL)
            if ($hasPhoto) {
                if (!empty($data['photo_base64']) && strpos($data['photo_base64'], 'data:image') === 0) {
                    // Simpan base64 langsung ke kolom photo_url (kolom MEDIUMTEXT)
                    $data['photo_url'] = $data['photo_base64'];
                } elseif (!isset($data['photo_url'])) {
                    $data['photo_url'] = null;
                }
                // Jika photo_url sudah ada (string kosong atau URL), biarkan apa adanya
            }

            if ($hasFifo) {
                // ── INSERT dengan kolom FIFO ──
                $entry_date      = !empty($data['entry_date'])      ? $data['entry_date']      : null;
                $expired_date    = !empty($data['expired_date'])    ? $data['expired_date']    : null;
                $shelf_life_days = !empty($data['shelf_life_days']) ? (int)$data['shelf_life_days'] : null;

                if ($entry_date && $shelf_life_days && !$expired_date) {
                    $d = new DateTime($entry_date);
                    $d->modify("+{$shelf_life_days} days");
                    $expired_date = $d->format('Y-m-d');
                }

                $photo_url = $hasPhoto ? (!empty($data['photo_url']) ? $data['photo_url'] : null) : null;

                $product_type = !empty($data['product_type']) ? trim($data['product_type']) : null;

                if ($hasPhoto) {
                    $stmt = $conn->prepare("
                        INSERT INTO `products`
                            (`barcode`,`name`,`category`,`product_type`,`unit`,`purchase_price`,`selling_price`,
                             `stock`,`min_stock`,`photo_url`,`entry_date`,`shelf_life_days`,`expired_date`,`created_by`)
                        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)
                    ");
                    if (!$stmt) throw new Exception("Prepare: " . $conn->error);
                    $stmt->bind_param("sssssddiississ",
                        $data['barcode'], $data['name'], $category, $product_type, $unit,
                        $buy_price, $sell_price, $stock, $min_stock,
                        $photo_url, $entry_date, $shelf_life_days, $expired_date, $created_by
                    );
                } else {
                    $stmt = $conn->prepare("
                        INSERT INTO `products`
                            (`barcode`,`name`,`category`,`product_type`,`unit`,`purchase_price`,`selling_price`,
                             `stock`,`min_stock`,`entry_date`,`shelf_life_days`,`expired_date`,`created_by`)
                        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)
                    ");
                    if (!$stmt) throw new Exception("Prepare: " . $conn->error);
                    $stmt->bind_param("sssssddisiss",
                        $data['barcode'], $data['name'], $category, $product_type, $unit,
                        $buy_price, $sell_price, $stock, $min_stock,
                        $entry_date, $shelf_life_days, $expired_date, $created_by
                    );
                }
            } else {
                // ── INSERT tanpa kolom FIFO (belum migrasi) ──
                $product_type = !empty($data['product_type']) ? trim($data['product_type']) : null;
                $photo_url = $hasPhoto ? (!empty($data['photo_url']) ? $data['photo_url'] : null) : null;

                if ($hasPhoto) {
                    $stmt = $conn->prepare("
                        INSERT INTO `products`
                            (`barcode`,`name`,`category`,`product_type`,`unit`,`purchase_price`,`selling_price`,
                             `stock`,`min_stock`,`photo_url`,`created_by`)
                        VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
                    ");
                    if (!$stmt) throw new Exception("Prepare: " . $conn->error);
                    $stmt->bind_param("sssssddiiss",
                        $data['barcode'], $data['name'], $category, $product_type, $unit,
                        $buy_price, $sell_price, $stock, $min_stock, $photo_url, $created_by
                    );
                } else {
                    $stmt = $conn->prepare("
                        INSERT INTO `products`
                            (`barcode`,`name`,`category`,`product_type`,`unit`,`purchase_price`,`selling_price`,
                             `stock`,`min_stock`,`created_by`)
                        VALUES (?,?,?,?,?,?,?,?,?,?)
                    ");
                    if (!$stmt) throw new Exception("Prepare: " . $conn->error);
                    $stmt->bind_param("sssssddiss",
                        $data['barcode'], $data['name'], $category, $product_type, $unit,
                        $buy_price, $sell_price, $stock, $min_stock, $created_by
                    );
                }
            }

            if ($stmt->execute()) {
                $new_product_id = $stmt->insert_id;

                // ── AUTO-CREATE BATCH PERTAMA jika ada stok awal dan tabel stock_batches ada ──
                $batch_created = false;
                $batch_note    = '';
                if ($stock > 0) {
                    try {
                        $tblChk = $conn->query("SHOW TABLES LIKE 'stock_batches'");
                        if ($tblChk && $tblChk->num_rows > 0) {

                            // Cek kolom yang ada di stock_batches
                            $colRes    = $conn->query("SHOW COLUMNS FROM `stock_batches`");
                            $batchCols = [];
                            while ($bc = $colRes->fetch_assoc()) $batchCols[] = $bc['Field'];

                            $hasEntryCol   = in_array('entry_date',             $batchCols);
                            $hasExpCol     = in_array('expired_date',           $batchCols);
                            $hasShelfCol   = in_array('shelf_life_days',        $batchCols);
                            $hasPriceCol   = in_array('purchase_price',         $batchCols);
                            $hasThreshCol  = in_array('expiry_alert_threshold', $batchCols);

                            // Kode batch: BCH-{YYYYMMDD}-0001 (batch pertama produk ini)
                            $batchCode      = 'BCH-' . date('Ymd') . '-' . str_pad($new_product_id, 4, '0', STR_PAD_LEFT);
                            $batchEntryDate = !empty($entry_date) ? $entry_date : date('Y-m-d');
                            $alertThreshold = 7;
                            if ($hasThreshCol && $shelf_life_days) {
                                $alertThreshold = max(7, (int)($shelf_life_days * 0.1));
                            }

                            // Insert mutation log dulu supaya ada mutation_id
                            $user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
                            $mutDesc = 'Stok awal saat produk ditambahkan';
                            $mutStmt = $conn->prepare("
                                INSERT INTO `stock_mutations`
                                    (`product_id`,`type`,`quantity`,`stock_after`,`description`,`user_id`,`created_at`)
                                VALUES (?,?,?,?,?,?,NOW())
                            ");
                            if ($mutStmt) {
                                $type_in = 'in';
                                $mutStmt->bind_param("isiiss", $new_product_id, $type_in, $stock, $stock, $mutDesc, $user_id);
                                $mutStmt->execute();
                            }

                            // Build INSERT batch secara dinamis sesuai kolom yang ada
                            $fields = ['`product_id`', '`batch_code`', '`quantity_in`', '`quantity_remaining`', '`status`', '`created_at`'];
                            $values = ['?', '?', '?', '?', "'active'", 'NOW()'];
                            $types  = 'isii';
                            $params = [$new_product_id, $batchCode, $stock, $stock];

                            if ($hasEntryCol) {
                                $fields[] = '`entry_date`'; $values[] = '?'; $types .= 's'; $params[] = $batchEntryDate;
                            }
                            if ($hasExpCol) {
                                $fields[] = '`expired_date`'; $values[] = '?'; $types .= 's'; $params[] = $expired_date;
                            }
                            if ($hasShelfCol && $shelf_life_days) {
                                $fields[] = '`shelf_life_days`'; $values[] = '?'; $types .= 'i'; $params[] = (int)$shelf_life_days;
                            }
                            if ($hasPriceCol) {
                                $fields[] = '`purchase_price`'; $values[] = '?'; $types .= 'd'; $params[] = (float)$buy_price;
                            }
                            if ($hasThreshCol) {
                                $fields[] = '`expiry_alert_threshold`'; $values[] = '?'; $types .= 'i'; $params[] = $alertThreshold;
                            }

                            $sql = 'INSERT INTO `stock_batches` (' . implode(', ', $fields) . ') VALUES (' . implode(', ', $values) . ')';
                            $bStmt = $conn->prepare($sql);
                            if ($bStmt) {
                                $bindArgs = array_merge([$types], $params);
                                $refs = [];
                                foreach ($bindArgs as $k => $v) $refs[$k] = &$bindArgs[$k];
                                call_user_func_array([$bStmt, 'bind_param'], $refs);
                                if ($bStmt->execute()) {
                                    $batch_created = true;
                                    $batch_note    = "Batch pertama ($batchCode) dibuat otomatis.";
                                }
                            }
                        }
                    } catch (Exception $batchErr) {
                        // Batch gagal tidak membatalkan tambah produk
                        error_log("Auto-create batch warning (product_id=$new_product_id): " . $batchErr->getMessage());
                        $batch_note = 'Produk berhasil, batch perlu dibuat manual via Stok → Penyesuaian.';
                    }
                }

                ob_end_clean();
                http_response_code(201);
                echo json_encode([
                    'success'       => true,
                    'id'            => $new_product_id,
                    'created_by'    => $created_by,
                    'batch_created' => $batch_created,
                    'message'       => 'Produk berhasil ditambahkan'
                        . ($batch_created ? " + {$batch_note}" : '')
                        . ($hasFifo ? '' : ' (FIFO: jalankan migrasi SQL untuk aktifkan fitur expired)')
                ]);
            } else {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            break;

        // ══════════════════════════════════════════════════════
        // PUT — Edit produk
        // ══════════════════════════════════════════════════════
        case 'PUT':
            $data = json_decode(file_get_contents("php://input"), true);
            if (json_last_error() !== JSON_ERROR_NONE) throw new Exception("Invalid JSON input");

            if (empty($data['id']) || empty($data['barcode']) || empty($data['name'])) {
                ob_end_clean(); http_response_code(400);
                echo json_encode(['success'=>false,'error'=>'ID, barcode, dan nama wajib diisi']);
                break;
            }

            // Cek barcode duplikat pada produk lain
            $stmt = $conn->prepare("SELECT `id` FROM `products` WHERE `barcode` = ? AND `id` != ?");
            if (!$stmt) throw new Exception("Prepare: " . $conn->error);
            $stmt->bind_param("si", $data['barcode'], $data['id']);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                ob_end_clean(); http_response_code(409);
                echo json_encode(['success'=>false,'error'=>'Barcode sudah digunakan produk lain']);
                break;
            }

            $buy_price  = floatval($data['purchase_price'] ?? 0);
            $sell_price = floatval($data['selling_price']  ?? 0);
            $stock      = (int)($data['stock']    ?? 0);
            $min_stock  = (int)($data['min_stock'] ?? 10);

            // ── Resolve foto: base64 baru ATAU pertahankan URL lama ──
            if ($hasPhoto) {
                if (!empty($data['photo_base64']) && strpos($data['photo_base64'], 'data:image') === 0) {
                    $data['photo_url'] = $data['photo_base64'];
                } elseif (!isset($data['photo_url'])) {
                    // Ambil photo_url yang tersimpan saat ini agar tidak di-null-kan
                    $curPhotoStmt = $conn->prepare("SELECT `photo_url` FROM `products` WHERE `id` = ?");
                    $curPhotoStmt->bind_param("i", $data['id']);
                    $curPhotoStmt->execute();
                    $curPhotoRow = $curPhotoStmt->get_result()->fetch_assoc();
                    $data['photo_url'] = $curPhotoRow['photo_url'] ?? null;
                    $curPhotoStmt->close();
                }
                // Jika photo_url === '' (user klik Hapus Foto), simpan null
                if (isset($data['photo_url']) && $data['photo_url'] === '') {
                    $data['photo_url'] = null;
                }
            }

            $product_type_upd = !empty($data['product_type']) ? trim($data['product_type']) : null;

            if ($hasFifo) {
                // ── UPDATE dengan kolom FIFO ──
                $entry_date      = !empty($data['entry_date'])      ? $data['entry_date']      : null;
                $expired_date    = !empty($data['expired_date'])    ? $data['expired_date']    : null;
                $shelf_life_days = !empty($data['shelf_life_days']) ? (int)$data['shelf_life_days'] : null;

                if ($entry_date && $shelf_life_days && !$expired_date) {
                    $d = new DateTime($entry_date);
                    $d->modify("+{$shelf_life_days} days");
                    $expired_date = $d->format('Y-m-d');
                }

                $photo_url = $hasPhoto ? (!empty($data['photo_url']) ? $data['photo_url'] : null) : null;

                if ($hasPhoto) {
                    $stmt = $conn->prepare("
                        UPDATE `products` SET
                            `barcode`         = ?,
                            `name`            = ?,
                            `category`        = ?,
                            `product_type`    = ?,
                            `unit`            = ?,
                            `purchase_price`  = ?,
                            `selling_price`   = ?,
                            `stock`           = ?,
                            `min_stock`       = ?,
                            `photo_url`       = ?,
                            `entry_date`      = ?,
                            `shelf_life_days` = ?,
                            `expired_date`    = ?
                        WHERE `id` = ?
                    ");
                    if (!$stmt) throw new Exception("Prepare: " . $conn->error);
                    $stmt->bind_param("sssssddiissisi",
                        $data['barcode'], $data['name'], $data['category'], $product_type_upd, $data['unit'],
                        $buy_price, $sell_price, $stock, $min_stock,
                        $photo_url, $entry_date, $shelf_life_days, $expired_date,
                        $data['id']
                    );
                } else {
                    $stmt = $conn->prepare("
                        UPDATE `products` SET
                            `barcode`         = ?,
                            `name`            = ?,
                            `category`        = ?,
                            `product_type`    = ?,
                            `unit`            = ?,
                            `purchase_price`  = ?,
                            `selling_price`   = ?,
                            `stock`           = ?,
                            `min_stock`       = ?,
                            `entry_date`      = ?,
                            `shelf_life_days` = ?,
                            `expired_date`    = ?
                        WHERE `id` = ?
                    ");
                    if (!$stmt) throw new Exception("Prepare: " . $conn->error);
                    $stmt->bind_param("sssssddisisi",
                        $data['barcode'], $data['name'], $data['category'], $product_type_upd, $data['unit'],
                        $buy_price, $sell_price, $stock, $min_stock,
                        $entry_date, $shelf_life_days, $expired_date,
                        $data['id']
                    );
                }
            } else {
                // ── UPDATE tanpa kolom FIFO (belum migrasi) ──
                $photo_url = $hasPhoto ? (!empty($data['photo_url']) ? $data['photo_url'] : null) : null;

                if ($hasPhoto) {
                    $stmt = $conn->prepare("
                        UPDATE `products` SET
                            `barcode`        = ?,
                            `name`           = ?,
                            `category`       = ?,
                            `product_type`   = ?,
                            `unit`           = ?,
                            `purchase_price` = ?,
                            `selling_price`  = ?,
                            `stock`          = ?,
                            `min_stock`      = ?,
                            `photo_url`      = ?
                        WHERE `id` = ?
                    ");
                    if (!$stmt) throw new Exception("Prepare: " . $conn->error);
                    $stmt->bind_param("sssssddissi",
                        $data['barcode'], $data['name'], $data['category'], $product_type_upd, $data['unit'],
                        $buy_price, $sell_price, $stock, $min_stock, $photo_url,
                        $data['id']
                    );
                } else {
                    $stmt = $conn->prepare("
                        UPDATE `products` SET
                            `barcode`        = ?,
                            `name`           = ?,
                            `category`       = ?,
                            `product_type`   = ?,
                            `unit`           = ?,
                            `purchase_price` = ?,
                            `selling_price`  = ?,
                            `stock`          = ?,
                            `min_stock`      = ?
                        WHERE `id` = ?
                    ");
                    if (!$stmt) throw new Exception("Prepare: " . $conn->error);
                    $stmt->bind_param("sssssddiii",
                        $data['barcode'], $data['name'], $data['category'], $product_type_upd, $data['unit'],
                        $buy_price, $sell_price, $stock, $min_stock,
                        $data['id']
                    );
                }
            }

            if ($stmt->execute()) {
                $pid = (int)$data['id'];

                try {
                    $tblChk = $conn->query("SHOW TABLES LIKE 'stock_batches'");
                    if ($tblChk && $tblChk->num_rows > 0) {

                        // Cek kolom stock_batches sekali
                        $colRes    = $conn->query("SHOW COLUMNS FROM `stock_batches`");
                        $batchCols = [];
                        while ($col = $colRes->fetch_assoc()) $batchCols[] = $col['Field'];

                        $hasEntryCol  = in_array('entry_date',             $batchCols);
                        $hasExpCol    = in_array('expired_date',           $batchCols);
                        $hasShelfCol  = in_array('shelf_life_days',        $batchCols);
                        $hasPriceCol  = in_array('purchase_price',         $batchCols);
                        $hasThreshCol = in_array('expiry_alert_threshold', $batchCols);

                        // Cek apakah produk ini sudah punya batch AKTIF
                        $cntStmt = $conn->prepare("SELECT COUNT(*) AS cnt, MAX(id) AS max_id FROM `stock_batches` WHERE `product_id` = ? AND `status` = 'active'");
                        $cntStmt->bind_param("i", $pid);
                        $cntStmt->execute();
                        $cntRow = $cntStmt->get_result()->fetch_assoc();

                        if ((int)$cntRow['cnt'] === 0 && $stock > 0) {
                            // ── Belum punya batch sama sekali + ada stok → buat batch sekarang ──
                            $batchCode      = 'BCH-' . date('Ymd') . '-' . str_pad($pid, 4, '0', STR_PAD_LEFT);
                            $batchEntryDate = !empty($entry_date) ? $entry_date : date('Y-m-d');
                            $alertThreshold = ($hasThreshCol && $shelf_life_days) ? max(7, (int)($shelf_life_days * 0.1)) : 7;

                            // Mutation log
                            $user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
                            $mutDesc = 'Stok awal (batch dibuat saat edit produk)';
                            $type_in = 'in';
                            $mutStmt = $conn->prepare("INSERT INTO `stock_mutations` (`product_id`,`type`,`quantity`,`stock_after`,`description`,`user_id`,`created_at`) VALUES (?,?,?,?,?,?,NOW())");
                            if ($mutStmt) { $mutStmt->bind_param("isiiss", $pid, $type_in, $stock, $stock, $mutDesc, $user_id); $mutStmt->execute(); }

                            $fields = ['`product_id`','`batch_code`','`quantity_in`','`quantity_remaining`','`status`','`created_at`'];
                            $values = ['?','?','?','?',"'active'",'NOW()'];
                            $types  = 'isii';
                            $params = [$pid, $batchCode, $stock, $stock];

                            if ($hasEntryCol) { $fields[] = '`entry_date`'; $values[] = '?'; $types .= 's'; $params[] = $batchEntryDate; }
                            if ($hasExpCol)   { $fields[] = '`expired_date`'; $values[] = '?'; $types .= 's'; $params[] = $expired_date; }
                            if ($hasShelfCol && $shelf_life_days) { $fields[] = '`shelf_life_days`'; $values[] = '?'; $types .= 'i'; $params[] = (int)$shelf_life_days; }
                            if ($hasPriceCol) { $fields[] = '`purchase_price`'; $values[] = '?'; $types .= 'd'; $params[] = (float)$buy_price; }
                            if ($hasThreshCol) { $fields[] = '`expiry_alert_threshold`'; $values[] = '?'; $types .= 'i'; $params[] = $alertThreshold; }

                            $sql   = 'INSERT INTO `stock_batches` (' . implode(', ', $fields) . ') VALUES (' . implode(', ', $values) . ')';
                            $bStmt = $conn->prepare($sql);
                            if ($bStmt) {
                                $bindArgs = array_merge([$types], $params);
                                $refs = [];
                                foreach ($bindArgs as $k => $v) $refs[$k] = &$bindArgs[$k];
                                call_user_func_array([$bStmt, 'bind_param'], $refs);
                                $bStmt->execute();
                            }

                        } elseif (!empty($idRow = ['max_id' => $cntRow['max_id']]) && !empty($expired_date)) {
                            // ── Sudah punya batch aktif → update batch TERTUA saja (FIFO: jangan timpa semua) ──
                            // Cari batch aktif yang PALING TUA (id terkecil = masuk pertama)
                            $oldBatchStmt = $conn->prepare("SELECT MIN(id) AS min_id FROM `stock_batches` WHERE `product_id` = ? AND `status` = 'active' AND `quantity_remaining` > 0");
                            $oldBatchStmt->bind_param("i", $pid);
                            $oldBatchStmt->execute();
                            $oldBatchRow = $oldBatchStmt->get_result()->fetch_assoc();

                            if (!empty($oldBatchRow['min_id'])) {
                                $batch_id = (int)$oldBatchRow['min_id'];

                                $sets   = [];
                                $types  = '';
                                $params = [];

                                if ($hasExpCol && !empty($expired_date))    { $sets[] = '`expired_date` = ?';    $types .= 's'; $params[] = $expired_date; }
                                if ($hasShelfCol && !empty($shelf_life_days)){ $sets[] = '`shelf_life_days` = ?'; $types .= 'i'; $params[] = (int)$shelf_life_days; }
                                if ($hasEntryCol && !empty($entry_date))    { $sets[] = '`entry_date` = ?';      $types .= 's'; $params[] = $entry_date; }

                                if (!empty($sets)) {
                                    $types   .= 'i';
                                    $params[] = $batch_id;
                                    $sql      = 'UPDATE `stock_batches` SET ' . implode(', ', $sets) . ' WHERE `id` = ?';
                                    $syncStmt = $conn->prepare($sql);
                                    if ($syncStmt) {
                                        $bindArgs = array_merge([$types], $params);
                                        $refs = [];
                                        foreach ($bindArgs as $k => $v) $refs[$k] = &$bindArgs[$k];
                                        call_user_func_array([$syncStmt, 'bind_param'], $refs);
                                        $syncStmt->execute();
                                    }
                                }
                            }
                        }
                    }
                } catch (Exception $syncErr) {
                    error_log("Batch sync/create warning (PUT product_id=$pid): " . $syncErr->getMessage());
                }

                ob_end_clean();
                echo json_encode([
                    'success' => true,
                    'message' => $stmt->affected_rows > 0 ? 'Produk berhasil diupdate' : 'Tidak ada perubahan data'
                ]);
            } else {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            break;

        // ══════════════════════════════════════════════════════
        // DELETE
        // ══════════════════════════════════════════════════════
        case 'DELETE':
            if (!isset($_GET['id'])) {
                ob_end_clean(); http_response_code(400);
                echo json_encode(['success'=>false,'error'=>'ID produk tidak ditemukan']);
                break;
            }

            $id   = (int)$_GET['id'];
            $stmt = $conn->prepare("SELECT `id`, `name` FROM `products` WHERE `id` = ?");
            if (!$stmt) throw new Exception("Prepare: " . $conn->error);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 0) {
                ob_end_clean(); http_response_code(404);
                echo json_encode(['success'=>false,'error'=>'Produk tidak ditemukan']);
                break;
            }
            $product = $result->fetch_assoc();

            // Cek transaksi
            $chk = $conn->query("SHOW TABLES LIKE 'sales_details'");
            if ($chk && $chk->num_rows > 0) {
                $st = $conn->prepare("SELECT COUNT(*) as c FROM `sales_details` WHERE `product_id` = ?");
                if (!$st) throw new Exception("Prepare: " . $conn->error);
                $st->bind_param("i", $id);
                $st->execute();
                $row = $st->get_result()->fetch_assoc();
                if ($row['c'] > 0) {
                    ob_end_clean(); http_response_code(409);
                    echo json_encode(['success'=>false,'error'=>'Produk tidak dapat dihapus karena memiliki riwayat transaksi','message'=>'Sebaiknya nonaktifkan produk']);
                    break;
                }
            }

            $stmt = $conn->prepare("DELETE FROM `products` WHERE `id` = ?");
            if (!$stmt) throw new Exception("Prepare: " . $conn->error);
            $stmt->bind_param("i", $id);

            if ($stmt->execute() && $stmt->affected_rows > 0) {
                ob_end_clean();
                echo json_encode(['success'=>true,'message'=>'Produk "' . $product['name'] . '" berhasil dihapus']);
            } else {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            break;

        default:
            ob_end_clean(); http_response_code(405);
            echo json_encode(['success'=>false,'error'=>'Method not allowed']);
            break;
    }

} catch (Exception $e) {
    error_log("Products API Error: " . $e->getMessage());
    ob_end_clean();
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=>'Server error','debug'=>$e->getMessage()]);
}

if (isset($conn) && $conn) $conn->close();
exit();
?>