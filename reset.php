<?php

// ---------- KONFIGURASI KEAMANAN ----------
// Ganti kode rahasia ini dengan yang Anda inginkan (minimal 12 karakter)
define('EMERGENCY_ACCESS_CODE', '123'); 

// ---------- PROSES AUTENTIKASI ----------
session_start();

// Handle logout — HARUS di paling atas, sebelum ada output HTML apa pun,
// supaya session_destroy() dan header('Location') bisa jalan dengan benar.
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

$is_authenticated = isset($_SESSION['emergency_auth']) && $_SESSION['emergency_auth'] === true;

// Jika kode akses dikirim (baik standalone maupun bareng action dari AJAX modal),
// validasi langsung di sini supaya request yang sama bisa lanjut diproses
// (tidak pakai redirect, karena redirect tidak berguna untuk fetch()/AJAX).
if (!$is_authenticated && isset($_POST['auth_code'])) {
    if ($_POST['auth_code'] === EMERGENCY_ACCESS_CODE) {
        $_SESSION['emergency_auth'] = true;
        $is_authenticated = true;
    } else {
        $auth_error = 'Kode akses salah!';
    }
}

// Jika request ini datang dari modal AJAX (ada 'action') tapi belum/tidak terautentikasi,
// balikin pesan error dalam format yang bisa dibaca JS (div.message), bukan halaman auth penuh.
if (!$is_authenticated && isset($_POST['action'])) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<div class="message error"><i class="fas fa-times-circle"></i><div>Kode akses darurat salah atau belum diisi.</div></div>';
    exit;
}

// Jika belum login (dan ini bukan request action AJAX), tampilkan form login sederhana
if (!$is_authenticated) {
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Emergency Access — Grosir Sembako</title>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
        <style>
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body {
                font-family: 'Plus Jakarta Sans', sans-serif;
                min-height: 100vh;
                background: #0f1117;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }
            .auth-box {
                background: white;
                max-width: 400px;
                width: 100%;
                padding: 40px 32px;
                border-radius: 16px;
                box-shadow: 0 20px 60px rgba(0,0,0,.5);
                text-align: center;
            }
            .auth-box .icon {
                font-size: 48px;
                margin-bottom: 12px;
            }
            .auth-box h1 {
                font-size: 20px;
                font-weight: 800;
                color: #1a1d2e;
                margin-bottom: 4px;
            }
            .auth-box p {
                color: #718096;
                font-size: 14px;
                margin-bottom: 24px;
            }
            .auth-box .error {
                background: #fed7d7;
                color: #742a2a;
                padding: 10px 14px;
                border-radius: 8px;
                font-size: 13px;
                margin-bottom: 16px;
                border: 1px solid #fc8181;
            }
            .auth-box input {
                width: 100%;
                padding: 12px 16px;
                border: 2px solid #e2e8f0;
                border-radius: 8px;
                font-size: 14px;
                font-family: inherit;
                outline: none;
                transition: border-color .2s;
                margin-bottom: 16px;
            }
            .auth-box input:focus {
                border-color: #667eea;
                box-shadow: 0 0 0 3px rgba(102,126,234,.15);
            }
            .auth-box button {
                width: 100%;
                padding: 12px;
                background: linear-gradient(135deg,#667eea,#553c9a);
                color: white;
                border: none;
                border-radius: 8px;
                font-size: 15px;
                font-weight: 700;
                font-family: inherit;
                cursor: pointer;
                transition: opacity .2s;
            }
            .auth-box button:hover { opacity: .85; }
        </style>
    </head>
    <body>
        <div class="auth-box">
            <div class="icon">🔐</div>
            <h1>Emergency Access</h1>
            <p>Masukkan kode akses darurat untuk melanjutkan</p>
            <?php if (isset($auth_error)): ?>
                <div class="error">⚠️ <?php echo $auth_error; ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="password" name="auth_code" placeholder="Kode akses" required autofocus>
                <button type="submit">Verifikasi</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Jika berhasil login lewat form standalone (bukan AJAX action), redirect biar rapi
if (isset($_POST['auth_code']) && $is_authenticated && !isset($_POST['action'])) {
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// ---------- LANJUTKAN KE PANEL UTAMA (setelah autentikasi) ----------
require_once 'backend/config/database.php';

$message      = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'reset_password') {
        $username     = $_POST['username']     ?? '';
        $new_password = $_POST['new_password'] ?? '';

        if (!empty($username) && !empty($new_password)) {
            try {
                $conn       = getDBConnection();
                $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
                $check_stmt->bind_param("s", $username);
                $check_stmt->execute();
                $check_stmt->store_result();

                if ($check_stmt->num_rows > 0) {
                    $hashed   = password_hash($new_password, PASSWORD_DEFAULT);
                    $upd_stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
                    $upd_stmt->bind_param("ss", $hashed, $username);
                    if ($upd_stmt->execute()) {
                        $message      = "Password berhasil direset untuk user: <strong>$username</strong>";
                        $message_type = 'success';
                    } else {
                        $message      = "Gagal reset password";
                        $message_type = 'error';
                    }
                    $upd_stmt->close();
                } else {
                    $message      = "User <strong>$username</strong> tidak ditemukan";
                    $message_type = 'error';
                }
                $check_stmt->close();
                $conn->close();
            } catch (Exception $e) {
                $message      = "Error: " . $e->getMessage();
                $message_type = 'error';
            }
        } else {
            $message = "Username dan password baru harus diisi"; $message_type = 'error';
        }

    } elseif ($action === 'create_admin') {
        $username  = $_POST['new_username'] ?? '';
        $password  = $_POST['new_password'] ?? '';
        $full_name = $_POST['full_name']    ?? 'Administrator';
        $user_type = 'admin';
        $is_active = 1;

        if (!empty($username) && !empty($password)) {
            try {
                $conn       = getDBConnection();
                $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
                $check_stmt->bind_param("s", $username);
                $check_stmt->execute();
                $check_stmt->store_result();

                if ($check_stmt->num_rows > 0) {
                    $message = "Username <strong>$username</strong> sudah digunakan"; $message_type = 'error';
                } else {
                    $hashed   = password_hash($password, PASSWORD_DEFAULT);
                    $ins_stmt = $conn->prepare("INSERT INTO users (username, password, full_name, user_type, is_active, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
                    $ins_stmt->bind_param("ssssi", $username, $hashed, $full_name, $user_type, $is_active);
                    if ($ins_stmt->execute()) {
                        $message      = "Admin baru berhasil dibuat — Username: <strong>$username</strong> · Password: <strong>$password</strong> · Tipe: Admin";
                        $message_type = 'success';
                    } else {
                        $message = "Gagal membuat admin baru"; $message_type = 'error';
                    }
                    $ins_stmt->close();
                }
                $check_stmt->close();
                $conn->close();
            } catch (Exception $e) {
                $message = "Error: " . $e->getMessage(); $message_type = 'error';
            }
        } else {
            $message = "Username dan password harus diisi"; $message_type = 'error';
        }

    } elseif ($action === 'list_users') {
        try {
            $conn   = getDBConnection();
            $result = $conn->query("SELECT id, username, full_name, user_type, is_active, created_at FROM users ORDER BY user_type, username");
            $rows   = '';
            while ($row = $result->fetch_assoc()) {
                $badge = $row['is_active']
                    ? '<span class="badge badge-ok">Aktif</span>'
                    : '<span class="badge badge-off">Nonaktif</span>';
                $typeColor = ['admin'=>'#553c9a','inventory'=>'#2b6cb0','cashier'=>'#276749'][$row['user_type']] ?? '#4a5568';
                $rows .= "<tr>
                    <td><strong>" . htmlspecialchars($row['username']) . "</strong></td>
                    <td>" . htmlspecialchars($row['full_name']) . "</td>
                    <td><span style='color:{$typeColor};font-weight:700;'>" . htmlspecialchars($row['user_type']) . "</span></td>
                    <td>{$badge}</td>
                    <td style='color:#718096;'>" . date('d/m/Y', strtotime($row['created_at'])) . "</td>
                </tr>";
            }
            $message      = "<table class='user-table'><thead><tr><th>Username</th><th>Nama</th><th>Tipe</th><th>Status</th><th>Tanggal</th></tr></thead><tbody>{$rows}</tbody></table>";
            $message_type = 'info';
            $conn->close();
        } catch (Exception $e) {
            $message = "Error: " . $e->getMessage(); $message_type = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emergency Reset — Grosir Sembako</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            background: #0f1117;
            padding: 24px 16px 40px;
            color: #1a1d2e;
        }

        .danger-banner {
            max-width: 960px;
            margin: 0 auto 20px;
            background: linear-gradient(135deg,#9b2c2c,#c53030);
            border-radius: 12px;
            padding: 14px 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: white;
            font-size: 13px;
            font-weight: 600;
            box-shadow: 0 4px 20px rgba(197,48,48,.45);
        }
        .danger-banner i { font-size: 20px; flex-shrink: 0; }
        .danger-banner strong { font-size: 14px; display: block; margin-bottom: 2px; }

        .container {
            max-width: 960px;
            margin: 0 auto;
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,.45);
        }

        .page-header {
            background: linear-gradient(135deg,#1a1f35 0%,#2d3561 100%);
            padding: 28px 32px;
            display: flex;
            align-items: center;
            gap: 18px;
            border-bottom: 1px solid rgba(255,255,255,.08);
        }
        .header-icon {
            width: 52px; height: 52px;
            background: linear-gradient(135deg,#f56565,#c53030);
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px;
            color: white;
            flex-shrink: 0;
            box-shadow: 0 6px 18px rgba(245,101,101,.4);
        }
        .header-text h1 { font-size: 20px; font-weight: 800; color: white; margin-bottom: 4px; }
        .header-text p  { font-size: 13px; color: rgba(255,255,255,.5); }

        .sys-bar {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 10px 32px;
            display: flex;
            gap: 24px;
            font-size: 12px;
            color: #718096;
            flex-wrap: wrap;
        }
        .sys-bar span { display: flex; align-items: center; gap: 5px; }
        .sys-bar i { color: #a0aec0; }

        .msg-area { padding: 20px 28px 0; }
        .message {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            padding: 14px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 500;
            line-height: 1.6;
            animation: msgIn .3s ease;
        }
        @keyframes msgIn { from{opacity:0;transform:translateY(-6px)} to{opacity:1;transform:none} }
        .message i { font-size: 17px; flex-shrink: 0; margin-top: 1px; }
        .message.success { background: #c6f6d5; color: #22543d; border: 1px solid #9ae6b4; }
        .message.error   { background: #fed7d7; color: #742a2a; border: 1px solid #fc8181; }
        .message.info    { background: #ebf8ff; color: #2a4365; border: 1px solid #bee3f8; }

        .content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            padding: 24px 28px;
        }

        .card {
            background: #fafbfc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 22px;
            transition: box-shadow .2s;
        }
        .card:hover { box-shadow: 0 4px 18px rgba(0,0,0,.08); }

        .card-head {
            display: flex;
            align-items: center;
            gap: 11px;
            margin-bottom: 6px;
        }
        .card-icon {
            width: 38px; height: 38px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 16px;
            color: white;
            flex-shrink: 0;
        }
        .card-icon.red    { background: linear-gradient(135deg,#f56565,#c53030); }
        .card-icon.green  { background: linear-gradient(135deg,#48bb78,#276749); }
        .card-icon.purple { background: linear-gradient(135deg,#667eea,#553c9a); }

        .card h2 { font-size: 15px; font-weight: 700; color: #1a1d2e; }
        .card > p { font-size: 12px; color: #8892a4; margin-bottom: 18px; padding-left: 49px; }

        .divider { height: 1px; background: #e2e8f0; margin: 16px 0; }

        .fgroup { margin-bottom: 14px; }
        .fgroup label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: #4a5568;
            margin-bottom: 6px;
        }
        .fgroup input {
            width: 100%;
            padding: 10px 13px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 13px;
            font-family: inherit;
            font-weight: 500;
            color: #1a1d2e;
            background: white;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
        }
        .fgroup input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,.12);
        }

        .btn {
            width: 100%;
            padding: 11px 16px;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            transition: opacity .18s, transform .15s;
            margin-top: 4px;
        }
        .btn:hover:not(:disabled) { opacity: .88; transform: translateY(-1px); }
        .btn:disabled { opacity: .55; cursor: not-allowed; transform: none; }

        .btn-red    { background: linear-gradient(135deg,#f56565,#c53030); color: white; box-shadow: 0 4px 12px rgba(245,101,101,.3); }
        .btn-green  { background: linear-gradient(135deg,#48bb78,#276749); color: white; box-shadow: 0 4px 12px rgba(72,187,120,.3); }
        .btn-purple { background: linear-gradient(135deg,#667eea,#553c9a); color: white; box-shadow: 0 4px 12px rgba(102,126,234,.3); }

        .user-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        .user-table thead th {
            background: #f0f4ff;
            color: #553c9a;
            font-weight: 700;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: .06em;
            padding: 9px 12px;
            text-align: left;
            border-bottom: 2px solid #e2e8f0;
        }
        .user-table tbody td {
            padding: 9px 12px;
            border-bottom: 1px solid #f0f4f8;
            vertical-align: middle;
        }
        .user-table tbody tr:hover { background: #f7fafc; }

        .badge {
            display: inline-block;
            padding: 2px 9px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 700;
        }
        .badge-ok  { background: #c6f6d5; color: #22543d; }
        .badge-off { background: #fed7d7; color: #742a2a; }

        .page-footer {
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 14px 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .page-footer p { font-size: 12px; color: #718096; display: flex; align-items: center; gap: 6px; }
        .page-footer a { color: #667eea; text-decoration: none; font-weight: 600; }
        .page-footer a:hover { text-decoration: underline; }
        .footer-warn { color: #c53030 !important; font-weight: 600 !important; }

        @media (max-width: 600px) {
            body { padding: 14px 12px 30px; }
            .content { padding: 16px 16px; gap: 14px; }
            .page-header { padding: 20px 18px; }
            .sys-bar { padding: 9px 18px; }
            .msg-area { padding: 14px 16px 0; }
            .page-footer { padding: 12px 16px; flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>

    <div class="danger-banner">
        <i class="fas fa-radiation-alt"></i>
        <div>
            <strong>⚠️ FILE DARURAT </strong>
            Hapus file ini segera setelah selesai digunakan. Jangan tinggalkan di production server!
        </div>
    </div>

    <div class="container">

        <div class="page-header">
            <div class="header-icon"><i class="fas fa-tools"></i></div>
            <div class="header-text">
                <h1>Emergency Admin Reset Panel</h1>
                <p>Pemulihan akses admin — Grosir Sembako</p>
            </div>
        </div>

        <div class="sys-bar">
            <span><i class="fas fa-network-wired"></i> IP: <?php echo htmlspecialchars($_SERVER['REMOTE_ADDR']); ?></span>
            <span><i class="fas fa-server"></i> Host: <?php echo htmlspecialchars($_SERVER['HTTP_HOST']); ?></span>
            <span><i class="fas fa-clock"></i> <?php echo date('d/m/Y H:i:s'); ?></span>
            <span style="color:#38a169;"><i class="fas fa-check-circle"></i> Akses darurat aktif</span>
        </div>

        <?php if ($message): ?>
        <div class="msg-area">
            <?php
            $icon = $message_type === 'success' ? 'fa-check-circle'
                  : ($message_type === 'error'  ? 'fa-times-circle' : 'fa-info-circle');
            ?>
            <div class="message <?php echo $message_type; ?>">
                <i class="fas <?php echo $icon; ?>"></i>
                <div><?php echo $message; ?></div>
            </div>
        </div>
        <?php endif; ?>

        <div class="content">

            <div class="card">
                <div class="card-head">
                    <div class="card-icon red"><i class="fas fa-key"></i></div>
                    <h2>Reset Password Admin</h2>
                </div>
                <p>Reset password untuk admin yang sudah terdaftar</p>
                <div class="divider"></div>
                <form method="POST" action="" id="form-reset">
                    <input type="hidden" name="action" value="reset_password">
                    <div class="fgroup">
                        <label>Username Admin</label>
                        <input type="text" name="username" required placeholder="cth: admin">
                    </div>
                    <div class="fgroup">
                        <label>Password Baru</label>
                        <input type="text" name="new_password" required placeholder="Minimal 6 karakter">
                    </div>
                    <button type="submit" class="btn btn-red">
                        <i class="fas fa-redo"></i> Reset Password
                    </button>
                </form>
            </div>

            <div class="card">
                <div class="card-head">
                    <div class="card-icon green"><i class="fas fa-user-plus"></i></div>
                    <h2>Buat Admin Baru</h2>
                </div>
                <p>Buat akun admin baru jika tidak ada admin aktif</p>
                <div class="divider"></div>
                <form method="POST" action="" id="form-create">
                    <input type="hidden" name="action" value="create_admin">
                    <div class="fgroup">
                        <label>Username Baru</label>
                        <input type="text" name="new_username" required placeholder="cth: admin2">
                    </div>
                    <div class="fgroup">
                        <label>Password</label>
                        <input type="text" name="new_password" required placeholder="Password untuk admin baru">
                    </div>
                    <div class="fgroup">
                        <label>Nama Lengkap <span style="font-weight:400;text-transform:none;color:#a0aec0;">(opsional)</span></label>
                        <input type="text" name="full_name" placeholder="Nama lengkap" value="Administrator">
                    </div>
                    <button type="submit" class="btn btn-green">
                        <i class="fas fa-plus"></i> Buat Admin Baru
                    </button>
                </form>
            </div>

            <div class="card">
                <div class="card-head">
                    <div class="card-icon purple"><i class="fas fa-users"></i></div>
                    <h2>Lihat Semua User</h2>
                </div>
                <p>Cek semua user yang terdaftar di sistem</p>
                <div class="divider"></div>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="list_users">
                    <button type="submit" class="btn btn-purple">
                        <i class="fas fa-list"></i> Tampilkan Semua User
                    </button>
                </form>

                <?php if ($message_type === 'info' && $message): ?>
                <div style="margin-top:16px;overflow-x:auto;border-radius:8px;border:1px solid #e2e8f0;">
                    <?php echo $message; ?>
                </div>
                <?php endif; ?>
            </div>

        </div>

        <div class="page-footer">
            <p><i class="fas fa-shield-alt"></i> Akses dilindungi kode rahasia</p>
            <p class="footer-warn"><i class="fas fa-trash-alt"></i> Hapus file ini setelah selesai!</p>
            <p><a href="javascript:location.reload()"><i class="fas fa-sync-alt"></i> Reload</a>
               &nbsp;·&nbsp;
               <a href="index.php"><i class="fas fa-sign-in-alt"></i> Ke Halaman Login</a>
               &nbsp;·&nbsp;
               <a href="?logout=1" onclick="return confirm('Logout dari emergency panel?')"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </p>
        </div>
    </div>

    <?php
    // (logout sudah ditangani di paling atas file)
    ?>

    <script>
        setTimeout(function () {
            document.querySelectorAll('.message').forEach(function (el) {
                el.style.transition = 'opacity .8s';
                el.style.opacity    = '0';
                setTimeout(function () { el.closest('.msg-area')?.remove(); }, 800);
            });
        }, 12000);

        document.getElementById('form-reset')?.addEventListener('submit', function (e) {
            const u = this.querySelector('[name=username]').value;
            const p = this.querySelector('[name=new_password]').value;
            if (!confirm(`Reset password untuk "${u}" menjadi "${p}"?\n\nPastikan kamu mencatat password baru ini.`)) e.preventDefault();
        });

        document.getElementById('form-create')?.addEventListener('submit', function (e) {
            const u = this.querySelector('[name=new_username]').value;
            if (!confirm(`Buat admin baru dengan username "${u}"?`)) e.preventDefault();
        });

        document.querySelectorAll('form').forEach(function (form) {
            form.addEventListener('submit', function () {
                const btn = this.querySelector('.btn');
                if (btn && !btn.disabled) {
                    btn.disabled    = true;
                    btn.innerHTML   = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
                }
            });
        });
    </script>
</body>
</html>