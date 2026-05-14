<?php
require_once 'session_check.php';
require_once 'backend/config/database.php';

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validasi
    if(empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'Semua field harus diisi';
    } elseif($new_password !== $confirm_password) {
        $error = 'Password baru tidak cocok';
    } elseif(strlen($new_password) < 6) {
        $error = 'Password baru minimal 6 karakter';
    } else {
        try {
            $conn = getDBConnection();
            
            // Verifikasi password saat ini
            $check_stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
            $check_stmt->bind_param("i", $_SESSION['user_id']);
            $check_stmt->execute();
            $check_stmt->bind_result($db_password);
            $check_stmt->fetch();
            $check_stmt->close();
            
            if(password_verify($current_password, $db_password)) {
                // Update password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update_stmt->bind_param("si", $hashed_password, $_SESSION['user_id']);
                
                if($update_stmt->execute()) {
                    $success = 'Password berhasil diubah!';
                } else {
                    $error = 'Gagal mengubah password';
                }
                
                $update_stmt->close();
            } else {
                $error = 'Password saat ini salah';
            }
            
            $conn->close();
        } catch(Exception $e) {
            $error = 'Terjadi kesalahan sistem';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Grosir Sembako</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <main class="container">
        <div class="header-section">
            <h1><i class="fas fa-user-circle"></i> Profile Pengguna</h1>
        </div>
        
        <div class="dashboard-cards">
            <div class="card" style="grid-column: span 2;">
                <h3><i class="fas fa-id-card"></i> Informasi User</h3>
                <div style="padding: 20px;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div>
                            <p><strong>Username:</strong> <?php echo $_SESSION['username']; ?></p>
                            <p><strong>Nama Lengkap:</strong> <?php echo $_SESSION['full_name']; ?></p>
                            <p><strong>Tipe User:</strong> 
                                <?php 
                                    $type_names = [
                                        'admin' => 'Administrator',
                                        'inventory' => 'Staff Inventory',
                                        'cashier' => 'Kasir'
                                    ];
                                    echo $type_names[$_SESSION['user_type']] ?? 'Unknown';
                                ?>
                            </p>
                        </div>
                        <div>
                            <p><strong>Akses Modul:</strong></p>
                            <ul>
                                <?php
                                $access_info = [
                                    'admin' => 'Semua modul (Dashboard, Produk, Penjualan, Stok, Scan, Users)',
                                    'inventory' => 'Manajemen Stok dan produk',
                                    'cashier' => 'Transaksi Penjualan dan Scan Barcode'
                                ];
                                ?>
                                <li><?php echo $access_info[$_SESSION['user_type']] ?? 'Tidak ada akses'; ?></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="table-container">
            <h2><i class="fas fa-key"></i> Ubah Password</h2>
            
            <?php if($error): ?>
                <div class="alert alert-error" style="margin-bottom: 20px;">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="alert alert-success" style="margin-bottom: 20px;">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" style="max-width: 500px;">
                <div class="form-group">
                    <label>Password Saat Ini</label>
                    <input type="password" name="current_password" required>
                </div>
                
                <div class="form-group">
                    <label>Password Baru</label>
                    <input type="password" name="new_password" required minlength="6">
                </div>
                
                <div class="form-group">
                    <label>Konfirmasi Password Baru</label>
                    <input type="password" name="confirm_password" required>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-success">
                        <i class="fas fa-save"></i> Ubah Password
                    </button>
                    <button type="button" onclick="window.history.back()" class="btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </button>
                </div>
            </form>
        </div>
    </main>
</body>
</html>