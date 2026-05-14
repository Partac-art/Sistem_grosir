<?php
session_start();
require_once 'backend/config/database.php';

// Redirect jika sudah login
if(isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$success = '';

// Hanya boleh register untuk inventory dan cashier
$allowed_types = ['inventory', 'cashier'];

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $full_name = $_POST['full_name'] ?? '';
    $user_type = $_POST['user_type'] ?? '';
    
    // Validasi
    if(empty($username) || empty($password) || empty($full_name) || empty($user_type)) {
        $error = 'Semua field harus diisi';
    } elseif(!in_array($user_type, $allowed_types)) {
        $error = 'Tipe user tidak valid';
    } elseif($password !== $confirm_password) {
        $error = 'Password tidak cocok';
    } elseif(strlen($password) < 6) {
        $error = 'Password minimal 6 karakter';
    } else {
        try {
            $conn = getDBConnection();
            
            // Cek apakah username sudah ada
            $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $check_stmt->bind_param("s", $username);
            $check_stmt->execute();
            $check_stmt->store_result();
            
            if($check_stmt->num_rows > 0) {
                $error = 'Username sudah digunakan';
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert user baru
                $insert_stmt = $conn->prepare("
                    INSERT INTO users (username, password, full_name, user_type, is_active) 
                    VALUES (?, ?, ?, ?, 1)
                ");
                $insert_stmt->bind_param("ssss", $username, $hashed_password, $full_name, $user_type);
                
                if($insert_stmt->execute()) {
                    $success = 'Registrasi berhasil! Silakan login.';
                    // Reset form
                    $_POST = array();
                } else {
                    $error = 'Gagal mendaftar. Silakan coba lagi.';
                }
                
                $insert_stmt->close();
            }
            
            $check_stmt->close();
            $conn->close();
        } catch(Exception $e) {
            $error = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Grosir Sembako</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .register-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
        }
        
        .register-box {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 450px;
        }
        
        .register-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .register-header h1 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .register-header p {
            color: #666;
            font-size: 14px;
        }
        
        .register-logo {
            font-size: 3rem;
            color: #667eea;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn-register {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-register:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }
        
        .btn-back {
            display: inline-block;
            width: 100%;
            padding: 12px;
            background: #f8f9fa;
            color: #333;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
            margin-top: 10px;
            transition: all 0.3s;
        }
        
        .btn-back:hover {
            background: #e9ecef;
        }
        
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
            border: 1px solid #c3e6cb;
        }
        
        .error-message {
            background: #fee;
            color: #c33;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
            border: 1px solid #fcc;
        }
        
        .form-row {
            display: flex;
            gap: 15px;
        }
        
        .form-row .form-group {
            flex: 1;
        }
        
        .password-strength {
            margin-top: 5px;
            font-size: 12px;
            color: #666;
        }
        
        .user-type-info {
            background: #f0f4ff;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            font-size: 13px;
            color: #555;
        }
        
        .user-type-info h4 {
            margin-top: 0;
            color: #667eea;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-box">
            <div class="register-header">
                <div class="register-logo">
                    <i class="fas fa-user-plus"></i>
                </div>
                <h1>Registrasi Akun Baru</h1>
                <p>Hanya untuk staf Inventory dan Kasir</p>
            </div>
            
            <?php if($success): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="full_name"><i class="fas fa-id-card"></i> Nama Lengkap</label>
                    <input type="text" id="full_name" name="full_name" required 
                           placeholder="Masukkan nama lengkap" 
                           value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="username"><i class="fas fa-user"></i> Username</label>
                    <input type="text" id="username" name="username" required 
                           placeholder="Masukkan username" 
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="password"><i class="fas fa-lock"></i> Password</label>
                        <input type="password" id="password" name="password" required 
                               placeholder="Minimal 6 karakter">
                        <div class="password-strength">
                            <i class="fas fa-info-circle"></i> Minimal 6 karakter
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password"><i class="fas fa-lock"></i> Konfirmasi Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required 
                               placeholder="Ulangi password">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="user_type"><i class="fas fa-user-tag"></i> Tipe User</label>
                    <select id="user_type" name="user_type" required>
                        <option value="">-- Pilih Tipe User --</option>
                        <option value="inventory" <?php echo ($_POST['user_type'] ?? '') == 'inventory' ? 'selected' : ''; ?>>
                            Inventory Staff
                        </option>
                        <option value="cashier" <?php echo ($_POST['user_type'] ?? '') == 'cashier' ? 'selected' : ''; ?>>
                            Kasir
                        </option>
                    </select>
                </div>
                
                <button type="submit" class="btn-register">
                    <i class="fas fa-user-plus"></i> Daftar
                </button>
                
                <a href="index.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Kembali ke Login
                </a>
            </form>
            
            <div class="user-type-info">
                <h4>Informasi Tipe User:</h4>
                <p><strong>Inventory Staff:</strong> Bertanggung jawab mengelola stok barang, penyesuaian stok, dan monitoring inventori.</p>
                <p><strong>Kasir:</strong> Bertanggung jawab melayani transaksi penjualan menggunakan scanner barcode.</p>
                <p><em>Note: Admin tidak dapat didaftarkan melalui halaman ini.</em></p>
            </div>
        </div>
    </div>
    
    <script>
        // Password confirmation check
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirm_password');
        
        function validatePassword() {
            if(password.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity('Password tidak cocok');
            } else {
                confirmPassword.setCustomValidity('');
            }
        }
        
        password.onchange = validatePassword;
        confirmPassword.onkeyup = validatePassword;
        
        // Prevent form resubmission on refresh
        if(window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
    </script>
</body>
</html>