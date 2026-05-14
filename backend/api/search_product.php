<?php
/**
 * search_product.php  — Autocomplete pencarian produk by nama
 * Endpoint: GET ?q=g&limit=10
 * Lokasi  : backend/api/search_product.php  (sama level dengan barcode.php)
 */

ob_start();
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    ob_end_clean(); http_response_code(200); exit;
}

session_start();
require_once __DIR__ . '/../../backend/config/database.php';

function logErr($msg) { error_log('[SEARCH_PRODUCT] ' . $msg); }

try {
    $conn = getDBConnection();
    if (!$conn) throw new Exception('DB connection failed');

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'Method not allowed','products'=>[]]);
        exit;
    }

    $q     = trim($_GET['q'] ?? '');
    $limit = min(max((int)($_GET['limit'] ?? 10), 1), 20);

    // Izinkan dari 1 karakter
    if (strlen($q) < 1) {
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'Query tidak boleh kosong','products'=>[]]);
        exit;
    }

    logErr("Query: '$q', limit=$limit");

    // Pencarian: nama produk yang DIAWALI dengan huruf yang diketik
    // Makin panjang query, makin spesifik hasilnya (aqua → "Aqua ...")
    $startQ    = $q . '%';          // nama dimulai dengan query
    $anywhereQ = '%' . $q . '%';    // query ada di mana saja dalam nama

    $stmt = $conn->prepare("
        SELECT
            id, barcode, name, category,
            purchase_price, selling_price,
            stock, min_stock, unit, photo_url
        FROM products
        WHERE name LIKE ?
        ORDER BY
            CASE
                WHEN name LIKE ? THEN 0    -- dimulai persis dengan query (prioritas)
                ELSE 1
            END,
            name ASC
        LIMIT ?
    ");

    if (!$stmt) throw new Exception('Prepare failed: ' . $conn->error);

    // WHERE pakai startQ → hanya tampilkan yang diawali huruf tersebut
    $stmt->bind_param('ssi', $startQ, $startQ, $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = [
            'id'             => (int)$row['id'],
            'barcode'        => $row['barcode'] ?? '',
            'name'           => $row['name'],
            'category'       => $row['category'] ?? 'Umum',
            'purchase_price' => (float)$row['purchase_price'],
            'selling_price'  => (float)$row['selling_price'],
            'stock'          => (int)$row['stock'],
            'min_stock'      => (int)$row['min_stock'],
            'unit'           => $row['unit'] ?? 'pcs',
            'photo_url'      => $row['photo_url'] ?? null,
        ];
    }
    $stmt->close();

    logErr('Found ' . count($products) . " products for '$q'");

    ob_end_clean();
    echo json_encode([
        'success'  => true,
        'query'    => $q,
        'count'    => count($products),
        'products' => $products,
    ]);

} catch (Exception $e) {
    logErr('Exception: ' . $e->getMessage());
    ob_end_clean();
    http_response_code(500);
    echo json_encode([
        'success'  => false,
        'error'    => 'Server error: ' . $e->getMessage(),
        'products' => [],
    ]);
}

if (isset($conn) && $conn) $conn->close();
ob_end_flush();
exit();
?>