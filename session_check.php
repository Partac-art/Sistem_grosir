<?php
// session_check.php - Sederhana tanpa last_login

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Cek jika belum login
if (!isset($_SESSION['user_id'])) {
    // Simpan halaman saat ini untuk redirect setelah login
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    
    // Redirect ke login
    header("Location: index.php");
    exit();
}

// Function untuk cek akses
function checkAccess($allowed_types) {
    if (!isset($_SESSION['user_type'])) {
        header("Location: index.php");
        exit();
    }
    
    if (!in_array($_SESSION['user_type'], $allowed_types)) {
        // Redirect ke halaman sesuai user type
        switch ($_SESSION['user_type']) {
            case 'admin':
                header("Location: dashboard.php");
                break;
            case 'inventory':
                header("Location: stock.php");
                break;
            case 'cashier':
                header("Location: scan.php");
                break;
            default:
                header("Location: index.php");
        }
        exit();
    }
}
?>