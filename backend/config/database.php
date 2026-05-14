<?php
// Pastikan tidak ada output sebelumnya
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// Konfigurasi database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'grosir_sembako');

/**
 * Koneksi database dengan error handling yang aman
 */
function getDBConnection() {
    static $connections = [];
    $key = DB_HOST . DB_USER . DB_NAME;
    
    if (!isset($connections[$key])) {
        $connections[$key] = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($connections[$key]->connect_error) {
            error_log("Database connection error: " . $connections[$key]->connect_error);
            
            if (!defined('API_CALL')) {
                $_SESSION['error'] = 'Sistem sedang dalam perbaikan. Silakan coba lagi nanti.';
                header('Location: ../index.php?error=db');
                exit();
            }
            return null;
        }
        
        $connections[$key]->set_charset("utf8mb4");
    }
    
    return $connections[$key];
}

/**
 * Query helper dengan prepared statements
 */
function db_query($sql, $params = [], $types = '') {
    $conn = getDBConnection();
    
    if (!$conn) {
        return false;
    }
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error . " | SQL: " . $sql);
        return false;
    }
    
    if (!empty($params) && !empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    
    if (!$stmt->execute()) {
        error_log("Execute failed: " . $stmt->error . " | SQL: " . $sql);
        $stmt->close();
        return false;
    }
    
    $result = $stmt->get_result();
    $stmt->close();
    
    return $result;
}

/**
 * Login function tanpa last_login
 */
function attempt_login($username, $password) {
    $sql = "SELECT id, username, password, full_name, user_type, is_active 
            FROM users 
            WHERE username = ? AND is_active = 1 
            LIMIT 1";
    
    $result = db_query($sql, [$username], 's');
    
    if (!$result || $result->num_rows === 0) {
        return ['success' => false, 'error' => 'Username tidak ditemukan atau akun tidak aktif'];
    }
    
    $user = $result->fetch_assoc();
    
    if (!password_verify($password, $user['password'])) {
        return ['success' => false, 'error' => 'Password salah'];
    }
    
    // HAPUS BARIS INI KARENA KOLOM last_login TIDAK ADA
    // db_query("UPDATE users SET last_login = NOW() WHERE id = ?", [$user['id']], 'i');
    
    return [
        'success' => true,
        'user' => [
            'id' => $user['id'],
            'username' => $user['username'],
            'full_name' => $user['full_name'],
            'user_type' => $user['user_type']
        ]
    ];
}
?>