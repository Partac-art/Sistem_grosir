<?php
// fix_session.php - Untuk memperbaiki masalah session
session_start();
session_unset();
session_destroy();

// Hapus semua session cookies
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-3600, '/');
}

// Hapus semua cookies
foreach ($_COOKIE as $key => $value) {
    setcookie($key, '', time()-3600, '/');
}

echo "Session telah dibersihkan. <a href='index.php'>Kembali ke Login</a>";
?>