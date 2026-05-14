<?php
// Prevent any output before JSON
ob_start();

// Set headers first
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    ob_end_clean();
    http_response_code(200);
    exit;
}

// Start session
session_start();

// Include database connection
require_once __DIR__ . '/../../backend/config/database.php';

// Function to log errors
function logError($message, $data = null) {
    error_log("[BARCODE API] " . $message);
    if ($data) {
        error_log("[BARCODE API DATA] " . print_r($data, true));
    }
}

try {
    // Get database connection
    $conn = getDBConnection();
    
    if (!$conn) {
        throw new Exception("Database connection failed");
    }
    
    // GET request - Search product by barcode
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        
        if (!isset($_GET['barcode']) || empty($_GET['barcode'])) {
            ob_end_clean();
            echo json_encode([
                'success' => false,
                'error' => 'Barcode parameter is required'
            ]);
            exit;
        }
        
        $barcode = trim($_GET['barcode']);
        
        logError("Searching for barcode: " . $barcode);
        
        // Search with prepared statement
        $stmt = $conn->prepare("
            SELECT 
                id,
                barcode,
                name,
                category,
                purchase_price,
                selling_price,
                stock,
                min_stock,
                unit,
                photo_url
            FROM products 
            WHERE barcode = ?
            LIMIT 1
        ");
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("s", $barcode);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();
        
        // If not found, try partial match
        if (!$product) {
            $stmt->close();
            
            logError("Exact match not found, trying LIKE search");
            
            $likeBarcode = "%{$barcode}%";
            $stmt = $conn->prepare("
                SELECT 
                    id,
                    barcode,
                    name,
                    category,
                    purchase_price,
                    selling_price,
                    stock,
                    min_stock,
                    unit,
                    photo_url
                FROM products 
                WHERE barcode LIKE ?
                ORDER BY 
                    CASE 
                        WHEN barcode = ? THEN 1
                        ELSE 2
                    END
                LIMIT 1
            ");
            
            $stmt->bind_param("ss", $likeBarcode, $barcode);
            $stmt->execute();
            $result = $stmt->get_result();
            $product = $result->fetch_assoc();
        }
        
        if ($product) {
            logError("Product found: " . $product['name']);
            
            ob_end_clean();
            echo json_encode([
                'success' => true,
                'product' => [
                    'id' => (int)$product['id'],
                    'barcode' => $product['barcode'],
                    'name' => $product['name'],
                    'category' => $product['category'] ?? 'Umum',
                    'purchase_price' => (float)$product['purchase_price'],
                    'selling_price' => (float)$product['selling_price'],
                    'stock' => (int)$product['stock'],
                    'min_stock' => (int)$product['min_stock'],
                    'unit' => $product['unit'] ?? 'pcs',
                    'photo_url' => $product['photo_url'] ?? null,
                ]
            ]);
        } else {
            logError("Product not found for barcode: " . $barcode);
            
            // Count total products for debugging
            $countResult = $conn->query("SELECT COUNT(*) as total FROM products");
            $count = $countResult->fetch_assoc();
            
            logError("Total products in database: " . $count['total']);
            
            ob_end_clean();
            echo json_encode([
                'success' => false,
                'error' => 'Product not found',
                'searched_barcode' => $barcode,
                'total_products' => (int)$count['total']
            ]);
        }
        
        $stmt->close();
    }
    
    // POST request - Add new product
    elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!$data || !isset($data['barcode'])) {
            ob_end_clean();
            echo json_encode([
                'success' => false,
                'error' => 'Invalid request data'
            ]);
            exit;
        }
        
        $barcode = trim($data['barcode']);
        $name = trim($data['name'] ?? '');
        $category = trim($data['category'] ?? 'Umum');
        $purchasePrice = floatval($data['purchase_price'] ?? 0);
        $sellingPrice = floatval($data['selling_price'] ?? 0);
        $stock = intval($data['stock'] ?? 0);
        $minStock = intval($data['min_stock'] ?? 10);
        $unit = trim($data['unit'] ?? 'pcs');
        
        // Validate
        if (empty($barcode) || empty($name) || $sellingPrice <= 0) {
            ob_end_clean();
            echo json_encode([
                'success' => false,
                'error' => 'Barcode, name, and selling price are required'
            ]);
            exit;
        }
        
        // Check if exists
        $checkStmt = $conn->prepare("SELECT id FROM products WHERE barcode = ?");
        $checkStmt->bind_param("s", $barcode);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            ob_end_clean();
            echo json_encode([
                'success' => false,
                'error' => 'Product with this barcode already exists'
            ]);
            exit;
        }
        
        $checkStmt->close();
        
        // Get created_by from session
        $createdBy = $_SESSION['username'] ?? 'System';
        
        // Insert new product
        $stmt = $conn->prepare("
            INSERT INTO products 
            (barcode, name, category, purchase_price, selling_price, stock, min_stock, unit, created_by, created_at) 
            VALUES 
            (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param(
            "sssddisss",
            $barcode,
            $name,
            $category,
            $purchasePrice,
            $sellingPrice,
            $stock,
            $minStock,
            $unit,
            $createdBy
        );
        
        if ($stmt->execute()) {
            $productId = $conn->insert_id;
            
            logError("Product added successfully: " . $name);
            
            ob_end_clean();
            echo json_encode([
                'success' => true,
                'message' => 'Product added successfully',
                'product_id' => (int)$productId,
                'barcode' => $barcode
            ]);
        } else {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        
        $stmt->close();
    }
    
    else {
        ob_end_clean();
        echo json_encode([
            'success' => false,
            'error' => 'Method not allowed'
        ]);
    }
    
} catch (Exception $e) {
    logError("Exception: " . $e->getMessage());
    
    ob_end_clean();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Server error: ' . $e->getMessage()
    ]);
}

// Close connection
if (isset($conn) && $conn) {
    $conn->close();
}

ob_end_flush();
exit();
?>