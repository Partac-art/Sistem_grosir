<?php
if (session_status() == PHP_SESSION_NONE) session_start();

if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['user_type'] ?? '') {
        case 'admin':     header("Location: dashboard.php"); break;
        case 'inventory': header("Location: stock.php");     break;
        case 'cashier':   header("Location: scan.php");      break;
        default:          header("Location: dashboard.php");
    }
    exit();
}

require_once 'backend/config/database.php';

$error    = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi';
    } else {
        $login_result = attempt_login($username, $password);

        if ($login_result['success']) {
            $_SESSION['user_id']    = $login_result['user']['id'];
            $_SESSION['username']   = $login_result['user']['username'];
            $_SESSION['full_name']  = $login_result['user']['full_name'];
            $_SESSION['user_type']  = $login_result['user']['user_type'];
            $_SESSION['login_time'] = time();

            switch ($login_result['user']['user_type']) {
                case 'admin':     header("Location: dashboard.php"); break;
                case 'inventory': header("Location: stock.php");     break;
                case 'cashier':   header("Location: scan.php");      break;
                default:          header("Location: dashboard.php");
            }
            exit();
        } else {
            $error = $login_result['error'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Grosir Sembako</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            display: flex;
            background: #0f1117;
            overflow: hidden;
        }

        /* ── KIRI: dekorasi ── */
        .left-panel {
            flex: 1;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
            overflow: hidden;
            background: linear-gradient(145deg, #1a1f35 0%, #0d1024 100%);
        }

        /* Grid dot background */
        .left-panel::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image:
                radial-gradient(circle, rgba(102,126,234,.18) 1px, transparent 1px);
            background-size: 32px 32px;
        }

        /* Glowing orbs */
        .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: .35;
            pointer-events: none;
        }
        .orb-1 { width:420px; height:420px; background:#667eea; top:-100px; left:-80px; }
        .orb-2 { width:300px; height:300px; background:#764ba2; bottom:-60px; right:-40px; }
        .orb-3 { width:200px; height:200px; background:#4fd1c5; top:50%; left:55%; transform:translate(-50%,-50%); }

        .left-content {
            position: relative;
            z-index: 2;
            text-align: center;
            color: white;
        }

        .brand-icon {
            width: 80px; height: 80px;
            background: linear-gradient(135deg,#667eea,#764ba2);
            border-radius: 22px;
            display: flex; align-items: center; justify-content: center;
            font-size: 36px;
            color: white;
            margin: 0 auto 24px;
            box-shadow: 0 16px 40px rgba(102,126,234,.45);
        }

        /* ── RESET MODAL ── */
        #reset-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(10,12,25,.78);
            backdrop-filter: blur(6px);
            z-index: 99999;
            align-items: center;
            justify-content: center;
            padding: 16px;
            animation: fadeIn .2s ease;
        }
        #reset-overlay.show { display: flex; }
        @keyframes fadeIn { from{opacity:0} to{opacity:1} }

        #reset-modal {
            background: white;
            border-radius: 18px;
            width: 100%;
            max-width: 880px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 30px 80px rgba(0,0,0,.55);
            animation: slideUp .25s ease;
        }
        @keyframes slideUp { from{transform:translateY(30px);opacity:0} to{transform:none;opacity:1} }
        #reset-modal::-webkit-scrollbar { width: 5px; }
        #reset-modal::-webkit-scrollbar-thumb { background: #cbd5e0; border-radius: 3px; }

        .modal-header {
            background: linear-gradient(135deg,#1a1f35,#2d3561);
            padding: 22px 28px;
            display: flex;
            align-items: center;
            gap: 16px;
            border-radius: 18px 18px 0 0;
        }
        .modal-header-icon {
            width: 46px; height: 46px;
            background: linear-gradient(135deg,#f56565,#c53030);
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px; color: white; flex-shrink: 0;
            box-shadow: 0 4px 14px rgba(245,101,101,.4);
        }
        .modal-header-text h2 { font-size: 17px; font-weight: 800; color: white; margin-bottom: 3px; }
        .modal-header-text p  { font-size: 12px; color: rgba(255,255,255,.5); }
        .modal-close {
            margin-left: auto;
            background: rgba(255,255,255,.12);
            border: none;
            color: white;
            width: 34px; height: 34px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
            display: flex; align-items: center; justify-content: center;
            transition: background .15s;
            flex-shrink: 0;
        }
        .modal-close:hover { background: rgba(255,255,255,.22); }

        .modal-warn {
            background: linear-gradient(135deg,#9b2c2c,#c53030);
            padding: 11px 24px;
            display: flex; align-items: center; gap: 10px;
            font-size: 12px; font-weight: 600; color: white;
        }

        .modal-sys {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 9px 24px;
            display: flex; gap: 20px; flex-wrap: wrap;
            font-size: 11px; color: #718096;
        }
        .modal-sys span { display: flex; align-items: center; gap: 4px; }

        .modal-msg { padding: 16px 24px 0; }
        .modal-msg .message {
            display: flex; align-items: flex-start; gap: 10px;
            padding: 12px 14px; border-radius: 8px;
            font-size: 13px; line-height: 1.6;
        }
        .modal-msg .message.success { background:#c6f6d5;color:#22543d;border:1px solid #9ae6b4; }
        .modal-msg .message.error   { background:#fed7d7;color:#742a2a;border:1px solid #fc8181; }
        .modal-msg .message.info    { background:#ebf8ff;color:#2a4365;border:1px solid #bee3f8; }

        .modal-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit,minmax(240px,1fr));
            gap: 18px;
            padding: 20px 24px;
        }
        .modal-card {
            background: #fafbfc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px;
        }
        .modal-card-head { display:flex;align-items:center;gap:10px;margin-bottom:5px; }
        .modal-card-icon {
            width: 36px; height: 36px;
            border-radius: 9px;
            display: flex; align-items: center; justify-content: center;
            font-size: 15px; color: white; flex-shrink: 0;
        }
        .modal-card-icon.red    { background: linear-gradient(135deg,#f56565,#c53030); }
        .modal-card-icon.green  { background: linear-gradient(135deg,#48bb78,#276749); }
        .modal-card-icon.purple { background: linear-gradient(135deg,#667eea,#553c9a); }
        .modal-card h3 { font-size: 14px; font-weight: 700; color: #1a1d2e; }
        .modal-card > p { font-size: 11px; color: #8892a4; margin-bottom: 14px; padding-left: 46px; }
        .mdivider { height: 1px; background: #e2e8f0; margin: 12px 0; }
        .mfgroup { margin-bottom: 12px; }
        .mfgroup label {
            display: block; font-size: 10px; font-weight: 700;
            text-transform: uppercase; letter-spacing: .06em; color: #4a5568; margin-bottom: 5px;
        }
        .mfgroup input {
            width: 100%; padding: 9px 12px;
            border: 2px solid #e2e8f0; border-radius: 7px;
            font-size: 13px; font-family: inherit; font-weight: 500; color: #1a1d2e;
            background: white; outline: none; transition: border-color .18s, box-shadow .18s;
        }
        .mfgroup input:focus { border-color: #667eea; box-shadow: 0 0 0 3px rgba(102,126,234,.12); }
        .mbtn {
            width: 100%; padding: 10px 14px; border: none; border-radius: 7px;
            font-size: 13px; font-weight: 700; font-family: inherit; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 6px;
            transition: opacity .15s, transform .13s; margin-top: 3px;
        }
        .mbtn:hover:not(:disabled) { opacity: .88; transform: translateY(-1px); }
        .mbtn:disabled { opacity: .5; cursor: not-allowed; transform: none; }
        .mbtn.red    { background: linear-gradient(135deg,#f56565,#c53030); color:white; box-shadow:0 4px 12px rgba(245,101,101,.3); }
        .mbtn.green  { background: linear-gradient(135deg,#48bb78,#276749); color:white; box-shadow:0 4px 12px rgba(72,187,120,.3); }
        .mbtn.purple { background: linear-gradient(135deg,#667eea,#553c9a); color:white; box-shadow:0 4px 12px rgba(102,126,234,.3); }

        .user-table { width:100%;border-collapse:collapse;font-size:12px; }
        .user-table thead th {
            background:#f0f4ff;color:#553c9a;font-weight:700;font-size:10px;
            text-transform:uppercase;letter-spacing:.06em;padding:8px 10px;text-align:left;
            border-bottom:2px solid #e2e8f0;
        }
        .user-table tbody td { padding:8px 10px;border-bottom:1px solid #f0f4f8; }
        .user-table tbody tr:hover { background:#f7fafc; }
        .badge { display:inline-block;padding:2px 8px;border-radius:10px;font-size:10px;font-weight:700; }
        .badge-ok  { background:#c6f6d5;color:#22543d; }
        .badge-off { background:#fed7d7;color:#742a2a; }

        .modal-footer {
            background: #f8fafc; border-top: 1px solid #e2e8f0;
            padding: 12px 24px;
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;
            border-radius: 0 0 18px 18px;
        }
        .modal-footer p { font-size: 11px; color: #718096; display: flex; align-items: center; gap: 5px; }
        .modal-footer .warn { color: #c53030 !important; font-weight: 600 !important; }



        .left-content h1 {
            font-size: 28px;
            font-weight: 800;
            letter-spacing: -.5px;
            margin-bottom: 10px;
        }
        .left-content p {
            font-size: 14px;
            color: rgba(255,255,255,.55);
            line-height: 1.6;
            max-width: 300px;
            margin: 0 auto 36px;
        }

        /* Feature badges */
        .features {
            display: flex;
            flex-direction: column;
            gap: 12px;
            max-width: 280px;
            margin: 0 auto;
        }
        .feature-item {
            display: flex;
            align-items: center;
            gap: 12px;
            background: rgba(255,255,255,.06);
            border: 1px solid rgba(255,255,255,.09);
            border-radius: 10px;
            padding: 11px 16px;
            text-align: left;
            backdrop-filter: blur(8px);
        }
        .feature-item i {
            width: 32px; height: 32px;
            background: linear-gradient(135deg,#667eea,#764ba2);
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 14px;
            color: white;
            flex-shrink: 0;
        }
        .feature-item span {
            font-size: 13px;
            color: rgba(255,255,255,.75);
            font-weight: 500;
        }

        /* ── KANAN: form ── */
        .right-panel {
            width: 440px;
            flex-shrink: 0;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 48px;
            position: relative;
        }

        .login-form-wrap {
            width: 100%;
        }

        .form-header {
            margin-bottom: 32px;
        }
        .form-header .greeting {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .1em;
            color: #667eea;
            margin-bottom: 8px;
        }
        .form-header h2 {
            font-size: 26px;
            font-weight: 800;
            color: #1a1d2e;
            letter-spacing: -.4px;
            margin-bottom: 6px;
        }
        .form-header p {
            font-size: 13px;
            color: #8892a4;
        }

        /* Error box */
        .error-box {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #fff5f5;
            border: 1px solid #fc8181;
            color: #c53030;
            border-radius: 10px;
            padding: 11px 14px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 22px;
            animation: shake .4s ease;
        }
        @keyframes shake {
            0%,100%{transform:translateX(0)}
            20%{transform:translateX(-6px)}
            40%{transform:translateX(6px)}
            60%{transform:translateX(-4px)}
            80%{transform:translateX(4px)}
        }

        /* Form groups */
        .fgroup {
            margin-bottom: 18px;
        }
        .fgroup label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #4a5568;
            text-transform: uppercase;
            letter-spacing: .06em;
            margin-bottom: 7px;
        }

        .input-wrap {
            position: relative;
        }
        .input-wrap .icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #a0aec0;
            font-size: 14px;
            pointer-events: none;
            transition: color .2s;
        }
        .input-wrap input {
            width: 100%;
            padding: 12px 14px 12px 40px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            font-family: inherit;
            font-weight: 500;
            color: #1a1d2e;
            background: #f8fafc;
            outline: none;
            transition: border-color .2s, background .2s, box-shadow .2s;
        }
        .input-wrap input:focus {
            border-color: #667eea;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(102,126,234,.12);
        }
        .input-wrap input:focus ~ .icon,
        .input-wrap input:focus + .icon { color: #667eea; }
        .input-wrap .icon { pointer-events: none; }

        /* Toggle password */
        .toggle-pw {
            position: absolute;
            right: 13px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #a0aec0;
            font-size: 14px;
            padding: 4px;
            transition: color .2s;
        }
        .toggle-pw:hover { color: #667eea; }

        /* Submit button */
        .btn-login {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg,#667eea 0%,#764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            margin-top: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 6px 20px rgba(102,126,234,.38);
            transition: opacity .2s, transform .15s, box-shadow .2s;
        }
        .btn-login:hover:not(:disabled) {
            opacity: .92;
            transform: translateY(-1px);
            box-shadow: 0 10px 28px rgba(102,126,234,.45);
        }
        .btn-login:disabled {
            opacity: .7;
            cursor: not-allowed;
            transform: none;
        }

        /* Footer note */
        .form-footer {
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid #f0f4f8;
            text-align: center;
        }
        .form-footer p {
            font-size: 11px;
            color: #a0aec0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }
        .form-footer i { color: #48bb78; }

        /* ── RESPONSIVE MOBILE ── */
        @media (max-width: 768px) {
            body {
                flex-direction: column;
                overflow: auto;
                overflow-x: hidden;
            }

            /* Panel kiri: tampil di atas, lebih compact */
            .left-panel {
                flex: none;
                width: 100%;
                padding: 36px 24px 32px;
                min-height: auto;
            }

            .orb-1 { width: 280px; height: 280px; top: -80px; left: -60px; }
            .orb-2 { width: 200px; height: 200px; bottom: -40px; right: -30px; }
            .orb-3 { width: 140px; height: 140px; }

            .brand-icon {
                width: 64px; height: 64px;
                font-size: 28px;
                border-radius: 18px;
                margin-bottom: 16px;
            }

            .left-content h1 { font-size: 22px; margin-bottom: 8px; }
            .left-content p  { font-size: 13px; margin-bottom: 24px; max-width: 100%; }

            /* Feature badges: 2 kolom di mobile */
            .features {
                flex-direction: row;
                flex-wrap: wrap;
                max-width: 100%;
                gap: 8px;
            }
            .feature-item {
                flex: 1 1 calc(50% - 4px);
                padding: 10px 12px;
            }
            .feature-item i  { width: 28px; height: 28px; font-size: 12px; border-radius: 7px; }
            .feature-item span { font-size: 11px; }

            /* Panel kanan: full width di bawah */
            .right-panel {
                width: 100%;
                flex-shrink: 0;
                padding: 32px 24px 40px;
                /* Sambung visual dari panel kiri */
                border-radius: 0;
            }

            .form-header { margin-bottom: 26px; }
            .form-header h2 { font-size: 22px; }

            /* Cegah auto-zoom iOS saat tap input */
            .input-wrap input { font-size: 16px; }
            .btn-login { padding: 14px; font-size: 15px; }

            /* Modal */
            #reset-overlay { padding: 12px; }
            #reset-modal { max-width: 100%; }
            .modal-cards { grid-template-columns: 1fr; }
            .mfgroup input { font-size: 16px; }
        }

        @media (max-width: 400px) {
            .left-panel  { padding: 28px 18px 24px; }
            .right-panel { padding: 28px 18px 36px; }
            .feature-item { flex: 1 1 100%; }
            .form-header h2 { font-size: 20px; }
        }

        /* Safe area iPhone notch / home indicator */
        @supports (padding-bottom: env(safe-area-inset-bottom)) {
            @media (max-width: 768px) {
                .right-panel {
                    padding-bottom: calc(40px + env(safe-area-inset-bottom));
                }
            }
        }
    </style>
</head>
<body>

    <!-- ── KIRI: branding ── -->
    <div class="left-panel">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>

        <div class="left-content">
            <div class="brand-icon" id="brand-logo" title=""><i class="fas fa-store"></i></div>
            <h1>Grosir Sembako</h1>
            <p>Sistem manajemen toko yang cerdas — stok, penjualan, dan laporan dalam satu platform.</p>

            <div class="features">
                <div class="feature-item">
                    <i class="fas fa-boxes"></i>
                    <span>Manajemen stok & produk real-time</span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-cash-register"></i>
                    <span>Point of Sale dengan scanner barcode</span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-clock"></i>
                    <span>Sistem FIFO otomatis anti-kadaluarsa</span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-chart-line"></i>
                    <span>Dashboard monitoring & laporan</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ── KANAN: form login ── -->
    <div class="right-panel">
        <div class="login-form-wrap">

            <div class="form-header">
                <div class="greeting">Selamat Datang</div>
                <h2>Masuk ke Akun</h2>
                <p>Masukkan kredensial Anda untuk melanjutkan</p>
            </div>

            <?php if ($error): ?>
            <div class="error-box">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
            <?php endif; ?>

            <form method="POST" action="" id="login-form">
                <input type="hidden" name="login" value="1">

                <div class="fgroup">
                    <label for="username">Username</label>
                    <div class="input-wrap">
                        <i class="fas fa-user icon"></i>
                        <input type="text"
                               id="username"
                               name="username"
                               value="<?php echo htmlspecialchars($username); ?>"
                               placeholder="Masukkan username"
                               autocomplete="username"
                               required autofocus>
                    </div>
                </div>

                <div class="fgroup">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <i class="fas fa-lock icon"></i>
                        <input type="password"
                               id="password"
                               name="password"
                               placeholder="Masukkan password"
                               autocomplete="current-password"
                               required>
                        <button type="button" class="toggle-pw" id="toggle-pw" title="Tampilkan / sembunyikan password">
                            <i class="fas fa-eye" id="pw-icon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-login" id="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Masuk
                </button>
            </form>

            <div class="form-footer">
                <p><i class="fas fa-shield-alt"></i> Sistem terlindungi — akses terbatas untuk pengguna terdaftar</p>
            </div>

        </div>
    </div>

    <script>
        /* Toggle show/hide password */
        document.getElementById('toggle-pw').addEventListener('click', function () {
            const inp  = document.getElementById('password');
            const icon = document.getElementById('pw-icon');
            if (inp.type === 'password') {
                inp.type  = 'text';
                icon.className = 'fas fa-eye-slash';
            } else {
                inp.type  = 'password';
                icon.className = 'fas fa-eye';
            }
        });

        /* Loading state saat submit */
        document.getElementById('login-form').addEventListener('submit', function (e) {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value.trim();

            if (!username || !password) {
                e.preventDefault();
                return;
            }

            const btn = document.getElementById('btn-login');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memverifikasi...';
        });
    </script>

<!-- ═══════════════════════════════════════
     RESET MODAL OVERLAY
     Muncul setelah klik logo 5× cepat
═══════════════════════════════════════ -->
<div id="reset-overlay" onclick="if(event.target===this)closeResetModal()">
    <div id="reset-modal">

        <!-- Header -->
        <div class="modal-header">
            <div class="modal-header-icon"><i class="fas fa-tools"></i></div>
            <div class="modal-header-text">
                <h2>Emergency Admin Reset Panel</h2>
                <p>Pemulihan akses admin &mdash; Grosir Sembako</p>
            </div>
            <button class="modal-close" onclick="closeResetModal()"><i class="fas fa-times"></i></button>
        </div>

        <!-- Warn banner -->
        <div class="modal-warn">
            <i class="fas fa-radiation-alt"></i>
            <span><strong>FILE DARURAT</strong> &mdash; Hanya gunakan jika benar-benar perlu. Hapus akses ini setelah selesai.</span>
        </div>

        <!-- System info -->
        <div class="modal-sys" id="modal-sys-bar">
            <span><i class="fas fa-clock"></i> <span id="modal-time"></span></span>
            <span style="color:#38a169;"><i class="fas fa-check-circle"></i> Panel aktif</span>
        </div>

        <!-- Message area (diisi via JS setelah fetch) -->
        <div class="modal-msg" id="modal-msg-area"></div>

        <!-- Cards -->
        <div class="modal-cards">

            <!-- Kartu 1: Reset Password -->
            <div class="modal-card">
                <div class="modal-card-head">
                    <div class="modal-card-icon red"><i class="fas fa-key"></i></div>
                    <h3>Reset Password Admin</h3>
                </div>
                <p>Reset password untuk admin yang sudah terdaftar</p>
                <div class="mdivider"></div>
                <div class="mfgroup">
                    <label>Username Admin</label>
                    <input type="text" id="r-username" placeholder="cth: admin">
                </div>
                <div class="mfgroup">
                    <label>Password Baru</label>
                    <input type="text" id="r-newpass" placeholder="Minimal 6 karakter">
                </div>
                <button class="mbtn red" onclick="doReset()">
                    <i class="fas fa-redo"></i> Reset Password
                </button>
            </div>

            <!-- Kartu 2: Buat Admin Baru -->
            <div class="modal-card">
                <div class="modal-card-head">
                    <div class="modal-card-icon green"><i class="fas fa-user-plus"></i></div>
                    <h3>Buat Admin Baru</h3>
                </div>
                <p>Buat akun admin baru jika tidak ada admin aktif</p>
                <div class="mdivider"></div>
                <div class="mfgroup">
                    <label>Username Baru</label>
                    <input type="text" id="c-username" placeholder="cth: admin2">
                </div>
                <div class="mfgroup">
                    <label>Password</label>
                    <input type="text" id="c-pass" placeholder="Password untuk admin baru">
                </div>
                <div class="mfgroup">
                    <label>Nama Lengkap <span style="font-weight:400;text-transform:none;color:#a0aec0;">(opsional)</span></label>
                    <input type="text" id="c-fullname" placeholder="Nama lengkap" value="Administrator">
                </div>
                <button class="mbtn green" onclick="doCreate()">
                    <i class="fas fa-plus"></i> Buat Admin Baru
                </button>
            </div>

            <!-- Kartu 3: Lihat Semua User -->
            <div class="modal-card">
                <div class="modal-card-head">
                    <div class="modal-card-icon purple"><i class="fas fa-users"></i></div>
                    <h3>Lihat Semua User</h3>
                </div>
                <p>Cek semua user yang terdaftar di sistem</p>
                <div class="mdivider"></div>
                <button class="mbtn purple" onclick="doListUsers()">
                    <i class="fas fa-list"></i> Tampilkan Semua User
                </button>
                <div id="user-table-wrap" style="margin-top:14px;overflow-x:auto;border-radius:8px;border:1px solid #e2e8f0;display:none;"></div>
            </div>

        </div><!-- /modal-cards -->

        <!-- Footer -->
        <div class="modal-footer">
            <p><i class="fas fa-shield-alt"></i> Panel darurat &mdash; gunakan dengan hati-hati</p>
            <p class="warn"><i class="fas fa-trash-alt"></i> Nonaktifkan setelah selesai!</p>
        </div>

    </div><!-- /reset-modal -->
</div><!-- /reset-overlay -->

<script>
/* ══════════════════════════════════════════════════════
   LOGO CLICK 5× → BUKA RESET MODAL
══════════════════════════════════════════════════════ */
(function () {
    const logo      = document.getElementById('brand-logo');
    const overlay   = document.getElementById('reset-overlay');
    const modalTime = document.getElementById('modal-time');
    const NEEDED     = 5;
    const TIMEOUT_MS = 2000;  // reset hitungan jika jeda > 2 detik

    let clicks = 0;
    let timer  = null;

    logo.addEventListener('click', function () {
        clicks++;

        clearTimeout(timer);
        timer = setTimeout(() => { clicks = 0; }, TIMEOUT_MS);

        if (clicks >= NEEDED) {
            clicks = 0;
            clearTimeout(timer);
            openResetModal();
        }
    });

    window.openResetModal = function () {
        overlay.classList.add('show');
        // Update jam
        modalTime.textContent = new Date().toLocaleString('id-ID');
        document.body.style.overflow = 'hidden';
    };

    window.closeResetModal = function () {
        overlay.classList.remove('show');
        document.body.style.overflow = '';
        clearModalMsg();
        document.getElementById('user-table-wrap').style.display = 'none';
        document.getElementById('user-table-wrap').innerHTML = '';
    };

    // Tutup dengan Escape
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && overlay.classList.contains('show')) closeResetModal();
    });
})();

/* ══════════════════════════════════════════════════════
   AJAX ACTIONS → reset.php (POST fetch)
══════════════════════════════════════════════════════ */
function showModalMsg(html, type) {
    const area = document.getElementById('modal-msg-area');
    const icons = { success: 'fa-check-circle', error: 'fa-times-circle', info: 'fa-info-circle' };
    area.innerHTML = `<div class="message ${type}">
        <i class="fas ${icons[type]||'fa-info-circle'}" style="margin-top:2px;flex-shrink:0;"></i>
        <div>${html}</div>
    </div>`;
    area.style.display = '';
    // Auto-hide sukses setelah 10 detik
    if (type === 'success') setTimeout(() => clearModalMsg(), 10000);
}

function clearModalMsg() {
    const area = document.getElementById('modal-msg-area');
    area.innerHTML = '';
}

function setBtnLoading(btn, loading) {
    if (loading) {
        btn.disabled = true;
        btn._orig = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
    } else {
        btn.disabled = false;
        btn.innerHTML = btn._orig || btn.innerHTML;
    }
}

async function postReset(formData) {
    const res  = await fetch('reset.php', { method: 'POST', body: formData });
    const text = await res.text();
    // reset.php mereturn full HTML — kita parse pesan dari tag .message
    const parser = new DOMParser();
    const doc    = parser.parseFromString(text, 'text/html');
    const msgEl  = doc.querySelector('.message');
    if (msgEl) {
        const type = ['success','error','info'].find(t => msgEl.classList.contains(t)) || 'info';
        return { type, html: msgEl.querySelector('div')?.innerHTML || msgEl.innerText };
    }
    // Fallback jika tidak ada .message
    return { type: 'error', html: 'Respons tidak terbaca dari server.' };
}

async function doReset() {
    const u = document.getElementById('r-username').value.trim();
    const p = document.getElementById('r-newpass').value.trim();
    if (!u || !p) { showModalMsg('Username dan password baru harus diisi.', 'error'); return; }
    if (!confirm(`Reset password untuk "${u}" menjadi "${p}"?\n\nCatat password baru ini.`)) return;

    const btn = event.currentTarget;
    setBtnLoading(btn, true);
    try {
        const fd = new FormData();
        fd.append('action', 'reset_password');
        fd.append('username', u);
        fd.append('new_password', p);
        const { type, html } = await postReset(fd);
        showModalMsg(html, type);
        if (type === 'success') {
            document.getElementById('r-username').value = '';
            document.getElementById('r-newpass').value  = '';
        }
    } catch(e) {
        showModalMsg('Gagal menghubungi server: ' + e.message, 'error');
    } finally {
        setBtnLoading(btn, false);
    }
}

async function doCreate() {
    const u  = document.getElementById('c-username').value.trim();
    const p  = document.getElementById('c-pass').value.trim();
    const fn = document.getElementById('c-fullname').value.trim() || 'Administrator';
    if (!u || !p) { showModalMsg('Username dan password harus diisi.', 'error'); return; }
    if (!confirm(`Buat admin baru dengan username "${u}"?`)) return;

    const btn = event.currentTarget;
    setBtnLoading(btn, true);
    try {
        const fd = new FormData();
        fd.append('action', 'create_admin');
        fd.append('new_username', u);
        fd.append('new_password', p);
        fd.append('full_name', fn);
        const { type, html } = await postReset(fd);
        showModalMsg(html, type);
        if (type === 'success') {
            document.getElementById('c-username').value  = '';
            document.getElementById('c-pass').value      = '';
            document.getElementById('c-fullname').value  = 'Administrator';
        }
    } catch(e) {
        showModalMsg('Gagal menghubungi server: ' + e.message, 'error');
    } finally {
        setBtnLoading(btn, false);
    }
}

async function doListUsers() {
    const btn  = event.currentTarget;
    const wrap = document.getElementById('user-table-wrap');
    setBtnLoading(btn, true);
    try {
        const fd = new FormData();
        fd.append('action', 'list_users');
        const res  = await fetch('reset.php', { method: 'POST', body: fd });
        const text = await res.text();
        const doc  = new DOMParser().parseFromString(text, 'text/html');
        const tbl  = doc.querySelector('.user-table');
        if (tbl) {
            wrap.innerHTML  = tbl.outerHTML;
            wrap.style.display = '';
        } else {
            showModalMsg('Tidak ada data user atau gagal memuat.', 'error');
        }
    } catch(e) {
        showModalMsg('Gagal menghubungi server: ' + e.message, 'error');
    } finally {
        setBtnLoading(btn, false);
    }
}
</script>
</body>
</html>