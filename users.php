<?php
require_once 'session_check.php';
checkAccess(['admin']);

require_once 'backend/config/database.php';

$error = '';
$success = '';
$users = [];
$edit_user = null;

// Handle actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action == 'add_user') {
        $username  = trim($_POST['username'] ?? '');
        $password  = trim($_POST['password'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $user_type = $_POST['user_type'] ?? '';
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        if (empty($username) || empty($password) || empty($full_name) || empty($user_type)) {
            $error = 'Semua field harus diisi';
        } elseif (strlen($password) < 6) {
            $error = 'Password minimal 6 karakter';
        } else {
            try {
                $conn = getDBConnection();
                $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
                $check_stmt->bind_param("s", $username);
                $check_stmt->execute();
                $check_stmt->store_result();

                if ($check_stmt->num_rows > 0) {
                    $error = 'Username sudah digunakan';
                } else {
                    $hashed = password_hash($password, PASSWORD_DEFAULT);
                    $ins = $conn->prepare("INSERT INTO users (username, password, full_name, user_type, is_active, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
                    $ins->bind_param("ssssi", $username, $hashed, $full_name, $user_type, $is_active);
                    $success = $ins->execute() ? 'User berhasil ditambahkan' : 'Gagal menambahkan user: ' . $ins->error;
                    $ins->close();
                }
                $check_stmt->close();
            } catch (Exception $e) {
                $error = 'Terjadi kesalahan sistem: ' . $e->getMessage();
            }
        }

    } elseif ($action == 'edit_user') {
        $user_id   = (int)$_POST['user_id'];
        $username  = trim($_POST['username'] ?? '');
        $password  = trim($_POST['password'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $user_type = $_POST['user_type'] ?? '';
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        if (empty($username) || empty($full_name) || empty($user_type)) {
            $error = 'Username, nama lengkap, dan tipe user harus diisi';
        } else {
            try {
                $conn = getDBConnection();
                $chk = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
                $chk->bind_param("si", $username, $user_id);
                $chk->execute();
                $chk->store_result();

                if ($chk->num_rows > 0) {
                    $error = 'Username sudah digunakan oleh user lain';
                } else {
                    if (!empty($password)) {
                        $hashed = password_hash($password, PASSWORD_DEFAULT);
                        $upd = $conn->prepare("UPDATE users SET username=?, password=?, full_name=?, user_type=?, is_active=? WHERE id=?");
                        $upd->bind_param("ssssii", $username, $hashed, $full_name, $user_type, $is_active, $user_id);
                    } else {
                        $upd = $conn->prepare("UPDATE users SET username=?, full_name=?, user_type=?, is_active=? WHERE id=?");
                        $upd->bind_param("sssii", $username, $full_name, $user_type, $is_active, $user_id);
                    }
                    $success = $upd->execute() ? 'User berhasil diupdate' : 'Gagal mengupdate user: ' . $upd->error;
                    $upd->close();
                }
                $chk->close();
            } catch (Exception $e) {
                $error = 'Terjadi kesalahan sistem: ' . $e->getMessage();
            }
        }

    } elseif ($action == 'toggle_status' && isset($_POST['user_id'])) {
        $user_id = (int)$_POST['user_id'];
        try {
            $conn = getDBConnection();
            $stmt = $conn->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $success = $stmt->execute() ? 'Status user berhasil diubah' : 'Gagal mengubah status: ' . $stmt->error;
            $stmt->close();
        } catch (Exception $e) {
            $error = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }

    } elseif ($action == 'delete_user' && isset($_POST['user_id'])) {
        $user_id = (int)$_POST['user_id'];
        if ($user_id == $_SESSION['user_id']) {
            $error = 'Anda tidak bisa menghapus akun Anda sendiri';
        } else {
            try {
                $conn = getDBConnection();
                $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                $stmt->bind_param("i", $user_id);
                $success = $stmt->execute() ? 'User berhasil dihapus' : 'Gagal menghapus user: ' . $stmt->error;
                $stmt->close();
            } catch (Exception $e) {
                $error = 'Terjadi kesalahan sistem: ' . $e->getMessage();
            }
        }
    }
}

// Load edit user
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    try {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->bind_param("i", (int)$_GET['edit']);
        $stmt->execute();
        $edit_user = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    } catch (Exception $e) {
        $error = 'Gagal memuat data user: ' . $e->getMessage();
    }
}

// Get all users
try {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT id, username, full_name, user_type, is_active, created_at FROM users ORDER BY created_at DESC");
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) $users[] = $row;
    $stmt->close();
} catch (Exception $e) {
    $error = 'Gagal mengambil data user: ' . $e->getMessage();
}

$total_users  = count($users);
$active_users = count(array_filter($users, fn($u) => $u['is_active']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>Manajemen User - Grosir Sembako</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ── Reset & base ── */
        *, *::before, *::after { box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif !important; background: #f4f6fb; }

        /* ── Alert ── */
        .alert {
            padding: 12px 16px; border-radius: 10px; margin-bottom: 16px;
            display: flex; align-items: center; gap: 10px; font-size: 13px; font-weight: 500;
        }
        .alert-error   { background: #fff5f5; color: #742a2a; border-left: 4px solid #f56565; }
        .alert-success { background: #f0fff4; color: #22543d; border-left: 4px solid #48bb78; }

        /* ════════════════════════════════
           RESPONSIVE LAYOUT
        ════════════════════════════════ */
        .desktop-view { display: none !important; }
        .mobile-view  { display: block !important; }

        @media (min-width: 768px) {
            .desktop-view { display: block !important; }
            .mobile-view  { display: none !important; }
        }

        main.container { padding: 16px; }

        /* ════════════════════════════════
           MODERN DESKTOP TABLE
        ════════════════════════════════ */
        .dt-wrapper {
            background: white;
            border-radius: 18px;
            box-shadow: 0 4px 24px rgba(102,126,234,.10);
            overflow: hidden;
        }
        .dt-toolbar {
            display: flex; align-items: center; justify-content: space-between;
            padding: 20px 24px 16px;
            border-bottom: 1px solid #f0f4f8;
            flex-wrap: wrap; gap: 12px;
        }
        .dt-toolbar-left {
            display: flex; align-items: center; gap: 12px;
        }
        .dt-title {
            font-size: 17px; font-weight: 800; color: #1a1d2e;
            display: flex; align-items: center; gap: 8px;
        }
        .dt-title i { color: #667eea; }
        .dt-count {
            background: #f0f0ff; color: #553c9a;
            font-size: 12px; font-weight: 700;
            padding: 3px 10px; border-radius: 20px;
        }
        .dt-btn-add {
            display: flex; align-items: center; gap: 6px;
            background: linear-gradient(135deg,#667eea,#764ba2);
            color: white; border: none; border-radius: 10px;
            padding: 9px 18px; font-size: 13px; font-weight: 700;
            font-family: 'Plus Jakarta Sans', sans-serif; cursor: pointer;
            box-shadow: 0 4px 12px rgba(102,126,234,.3);
            transition: opacity .15s;
        }
        .dt-btn-add:hover { opacity: .88; }

        /* Search bar desktop */
        .dt-search-wrap {
            position: relative; flex: 1; max-width: 280px;
        }
        .dt-search-wrap i {
            position: absolute; left: 12px; top: 50%; transform: translateY(-50%);
            color: #a0aec0; font-size: 13px;
        }
        .dt-search-wrap input {
            width: 100%; padding: 9px 12px 9px 34px;
            border: 1.5px solid #e2e8f0; border-radius: 9px;
            font-size: 13px; font-family: 'Plus Jakarta Sans', sans-serif;
            color: #1a1d2e; outline: none; background: #f8fafc;
        }
        .dt-search-wrap input:focus { border-color: #667eea; background: white; }

        /* Table itself */
        .dt-table-scroll { overflow-x: auto; }
        table.dt-table {
            width: 100%; border-collapse: collapse;
        }
        table.dt-table thead tr {
            background: #f8fafc;
        }
        table.dt-table thead th {
            padding: 12px 20px;
            font-size: 11px; font-weight: 700;
            text-transform: uppercase; letter-spacing: .07em;
            color: #718096; border-bottom: 1px solid #edf2f7;
            white-space: nowrap;
        }
        table.dt-table thead th:first-child { padding-left: 24px; }
        table.dt-table thead th:last-child  { padding-right: 24px; text-align: right; }

        table.dt-table tbody tr {
            border-bottom: 1px solid #f0f4f8;
            transition: background .12s;
        }
        table.dt-table tbody tr:last-child { border-bottom: none; }
        table.dt-table tbody tr:hover { background: #fafbff; }

        table.dt-table tbody td {
            padding: 14px 20px; font-size: 13.5px; color: #2d3748;
            vertical-align: middle;
        }
        table.dt-table tbody td:first-child { padding-left: 24px; }
        table.dt-table tbody td:last-child  { padding-right: 24px; }

        /* Avatar + name cell */
        .dt-user-cell { display: flex; align-items: center; gap: 11px; }
        .dt-avatar {
            width: 38px; height: 38px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 13px; font-weight: 800; flex-shrink: 0;
        }
        .dt-av-admin     { background: #ede9f6; color: #553c9a; }
        .dt-av-inventory { background: #e6f4ea; color: #276749; }
        .dt-av-cashier   { background: #fef3e2; color: #92400e; }
        .dt-user-name  { font-weight: 700; color: #1a1d2e; font-size: 14px; }
        .dt-user-uname { font-size: 12px; color: #a0aec0; margin-top: 1px; }

        /* Role badge */
        .dt-badge {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 5px 11px; border-radius: 20px;
            font-size: 12px; font-weight: 700; white-space: nowrap;
        }
        .dt-badge-admin     { background: #ede9f6; color: #553c9a; }
        .dt-badge-inventory { background: #e6f4ea; color: #276749; }
        .dt-badge-cashier   { background: #fef3e2; color: #92400e; }
        .dt-badge-active    { background: #f0fff4; color: #276749; }
        .dt-badge-inactive  { background: #fff5f5; color: #c53030; }

        /* Date cell */
        .dt-date { color: #718096; font-size: 13px; white-space: nowrap; }

        /* Action buttons in table */
        .dt-actions { display: flex; gap: 6px; justify-content: flex-end; flex-wrap: wrap; }
        .dt-act {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 6px 12px; border-radius: 8px;
            font-size: 12px; font-weight: 700; border: none;
            cursor: pointer; font-family: 'Plus Jakarta Sans', sans-serif;
            transition: opacity .12s, transform .1s;
            white-space: nowrap;
        }
        .dt-act:hover { opacity: .82; transform: translateY(-1px); }
        .dt-act-edit { background: #ede9f6; color: #553c9a; }
        .dt-act-on   { background: #fef3e2; color: #92400e; }
        .dt-act-off  { background: #f0fff4; color: #276749; }
        .dt-act-del  { background: #fff5f5; color: #c53030; }

        /* Empty state in table */
        .dt-empty { text-align: center; padding: 56px 20px; color: #a0aec0; }
        .dt-empty i { font-size: 44px; display: block; margin-bottom: 12px; opacity: .35; }
        .dt-empty p { font-size: 14px; margin: 0; }

        .m-topbar {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 14px;
        }
        .m-topbar-title {
            font-size: 18px; font-weight: 800; color: #1a1d2e;
            display: flex; align-items: center; gap: 8px;
        }
        .m-topbar-title i { color: #667eea; }
        .m-btn-add {
            display: flex; align-items: center; gap: 6px;
            background: linear-gradient(135deg,#667eea,#764ba2);
            color: white; border: none; border-radius: 10px;
            padding: 9px 16px; font-size: 13px; font-weight: 700;
            font-family: 'Plus Jakarta Sans', sans-serif; cursor: pointer;
        }

        .m-stats { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 16px; }
        .m-stat {
            background: white; border-radius: 14px;
            box-shadow: 0 2px 10px rgba(102,126,234,.08); padding: 14px 16px;
        }
        .m-stat-label { font-size: 12px; color: #718096; margin-bottom: 4px; font-weight: 600; }
        .m-stat-value { font-size: 28px; font-weight: 800; color: #1a1d2e; }
        .m-stat-sub   { font-size: 12px; color: #a0aec0; margin-top: 2px; }

        .m-search-row { display: flex; gap: 10px; margin-bottom: 16px; }
        .m-search-wrap { flex: 1; position: relative; }
        .m-search-wrap i {
            position: absolute; left: 12px; top: 50%; transform: translateY(-50%);
            color: #a0aec0; font-size: 14px;
        }
        .m-search-wrap input {
            width: 100%; padding: 11px 12px 11px 36px;
            border: 1.5px solid #e2e8f0; border-radius: 10px;
            font-size: 13px; font-family: 'Plus Jakarta Sans', sans-serif;
            color: #1a1d2e; background: white; outline: none;
        }
        .m-search-wrap input:focus { border-color: #667eea; }
        .m-filter-btn {
            display: flex; align-items: center; gap: 6px;
            padding: 11px 14px; border: 1.5px solid #e2e8f0; border-radius: 10px;
            background: white; font-size: 13px; font-weight: 600;
            color: #4a5568; cursor: pointer; white-space: nowrap;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .m-user-list { display: flex; flex-direction: column; gap: 12px; }
        .m-user-card {
            background: white; border-radius: 14px;
            box-shadow: 0 2px 10px rgba(0,0,0,.06); padding: 16px;
        }
        .m-card-top { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; }
        .m-avatar {
            width: 46px; height: 46px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 15px; font-weight: 800; flex-shrink: 0;
        }
        .m-av-admin     { background: #ede9f6; color: #553c9a; }
        .m-av-inventory { background: #e6f4ea; color: #276749; }
        .m-av-cashier   { background: #fef3e2; color: #92400e; }
        .m-user-info { flex: 1; min-width: 0; }
        .m-user-name {
            font-size: 15px; font-weight: 700; color: #1a1d2e;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .m-user-uname { font-size: 12px; color: #718096; margin-top: 2px; }
        .m-status-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
        .m-dot-active   { background: #48bb78; }
        .m-dot-inactive { background: #f56565; }

        .m-meta { display: flex; align-items: center; gap: 7px; flex-wrap: wrap; margin-bottom: 12px; }
        .m-pill {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700;
        }
        .m-pill-admin     { background: #ede9f6; color: #553c9a; }
        .m-pill-inventory { background: #e6f4ea; color: #276749; }
        .m-pill-cashier   { background: #fef3e2; color: #92400e; }
        .m-pill-active    { background: #f0fff4; color: #276749; }
        .m-pill-inactive  { background: #fff5f5; color: #c53030; }
        .m-date { font-size: 12px; color: #a0aec0; display: flex; align-items: center; gap: 4px; }

        .m-divider { height: 1px; background: #f0f4f8; margin-bottom: 12px; }

        .m-actions { display: flex; gap: 8px; }
        .m-act {
            flex: 1; display: flex; align-items: center; justify-content: center; gap: 5px;
            padding: 9px 4px; border-radius: 9px; font-size: 12px; font-weight: 700;
            border: none; cursor: pointer; font-family: 'Plus Jakarta Sans', sans-serif;
            transition: opacity .12s;
        }
        .m-act:hover { opacity: .8; }
        .m-act-edit    { background: #ede9f6; color: #553c9a; }
        .m-act-on      { background: #fef3e2; color: #92400e; }
        .m-act-off     { background: #f0fff4; color: #276749; }
        .m-act-del     { background: #fff5f5; color: #c53030; }

        .m-empty { text-align: center; padding: 50px 20px; color: #a0aec0; }
        .m-empty i { font-size: 48px; display: block; margin-bottom: 12px; opacity: .4; }
        .m-empty p { font-size: 14px; }

        /* Bottom sheet modal */
        .m-overlay {
            display: none; position: fixed; inset: 0; z-index: 9999;
            background: rgba(15,18,40,.55); backdrop-filter: blur(3px);
            align-items: flex-end; justify-content: center;
        }
        .m-overlay.open { display: flex; }
        .m-sheet {
            background: white; width: 100%; max-width: 600px;
            border-radius: 20px 20px 0 0; padding: 0 20px 36px;
            max-height: 92vh; overflow-y: auto;
            animation: slideUp .22s ease;
        }
        @keyframes slideUp {
            from { transform: translateY(40px); opacity: 0; }
            to   { transform: none; opacity: 1; }
        }
        .m-handle-wrap { display: flex; justify-content: center; padding: 14px 0 10px; }
        .m-handle { width: 40px; height: 4px; background: #e2e8f0; border-radius: 2px; }
        .m-sheet-header {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 20px;
        }
        .m-sheet-title {
            font-size: 17px; font-weight: 800; color: #1a1d2e;
            display: flex; align-items: center; gap: 8px;
        }
        .m-sheet-title i { color: #667eea; }
        .m-close-btn {
            width: 32px; height: 32px; border-radius: 8px; border: none;
            background: #f0f4f8; color: #718096; font-size: 18px;
            cursor: pointer; display: flex; align-items: center; justify-content: center;
        }
        .m-form-group { margin-bottom: 14px; }
        .m-label {
            display: block; font-size: 11px; font-weight: 700;
            text-transform: uppercase; letter-spacing: .05em; color: #4a5568; margin-bottom: 6px;
        }
        .m-input {
            width: 100%; padding: 11px 13px;
            border: 1.5px solid #e2e8f0; border-radius: 10px;
            font-size: 14px; font-family: 'Plus Jakarta Sans', sans-serif;
            color: #1a1d2e; background: white; outline: none;
            transition: border-color .18s;
        }
        .m-input:focus { border-color: #667eea; box-shadow: 0 0 0 3px rgba(102,126,234,.12); }
        .m-form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .m-toggle-row {
            display: flex; align-items: center; justify-content: space-between;
            padding: 14px 0; border-top: 1px solid #f0f4f8; margin-top: 4px;
        }
        .m-toggle-label { font-size: 14px; font-weight: 600; color: #1a1d2e; }
        .m-toggle {
            width: 44px; height: 24px; border-radius: 20px; position: relative;
            cursor: pointer; transition: background .2s;
        }
        .m-toggle-thumb {
            width: 20px; height: 20px; background: white; border-radius: 50%;
            position: absolute; top: 2px; transition: left .2s;
            box-shadow: 0 1px 3px rgba(0,0,0,.2);
        }
        .m-footer { display: flex; gap: 12px; margin-top: 20px; }
        .m-btn-cancel {
            flex: 1; padding: 13px; border: 1.5px solid #e2e8f0; border-radius: 10px;
            background: #f8fafc; color: #4a5568; font-size: 14px; font-weight: 700;
            cursor: pointer; font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .m-btn-save {
            flex: 2; padding: 13px; border: none; border-radius: 10px;
            background: linear-gradient(135deg,#667eea,#764ba2); color: white;
            font-size: 14px; font-weight: 700; cursor: pointer;
            font-family: 'Plus Jakarta Sans', sans-serif;
            box-shadow: 0 4px 14px rgba(102,126,234,.35);
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <main class="container">

        <!-- ─── ALERTS ─── -->
        <?php if($error): ?>
            <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if($success): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <!-- ══════════════════════════════
             DESKTOP VIEW — Modern Table
        ══════════════════════════════ -->
        <div class="desktop-view">
            <div class="dt-wrapper">

                <!-- Toolbar -->
                <div class="dt-toolbar">
                    <div class="dt-toolbar-left">
                        <div class="dt-title">
                            <i class="fas fa-users"></i> Manajemen User
                        </div>
                        <span class="dt-count"><?php echo $total_users; ?> user</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div class="dt-search-wrap">
                            <i class="fas fa-search"></i>
                            <input type="text" id="dt-search" placeholder="Cari nama atau username..." oninput="dtFilter()">
                        </div>
                        <button class="dt-btn-add" onclick="mOpenModal()">
                            <i class="fas fa-user-plus"></i> Tambah User
                        </button>
                    </div>
                </div>

                <!-- Table -->
                <div class="dt-table-scroll">
                    <table class="dt-table" id="dt-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Tipe</th>
                                <th>Status</th>
                                <th>Terdaftar</th>
                                <th style="text-align:right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="dt-tbody">
                        <?php if(empty($users)): ?>
                            <tr><td colspan="5">
                                <div class="dt-empty">
                                    <i class="fas fa-users"></i>
                                    <p>Tidak ada data user</p>
                                </div>
                            </td></tr>
                        <?php else: ?>
                            <?php
                            $dt_av    = ['admin'=>'dt-av-admin','inventory'=>'dt-av-inventory','cashier'=>'dt-av-cashier'];
                            $dt_badge = ['admin'=>'dt-badge-admin','inventory'=>'dt-badge-inventory','cashier'=>'dt-badge-cashier'];
                            $dt_names = ['admin'=>'Administrator','inventory'=>'Staff Inventory','cashier'=>'Kasir'];
                            $dt_icons = ['admin'=>'fa-shield-alt','inventory'=>'fa-boxes','cashier'=>'fa-cash-register'];
                            foreach($users as $user):
                                $initials = '';
                                foreach(explode(' ', $user['full_name']) as $w) $initials .= strtoupper($w[0] ?? '');
                                $initials  = substr($initials, 0, 2);
                                $avCls     = $dt_av[$user['user_type']] ?? '';
                                $badgeCls  = $dt_badge[$user['user_type']] ?? '';
                                $typeName  = $dt_names[$user['user_type']] ?? 'Unknown';
                                $typeIcon  = $dt_icons[$user['user_type']] ?? 'fa-user';
                            ?>
                            <tr data-name="<?php echo strtolower($user['full_name']); ?>"
                                data-uname="<?php echo strtolower($user['username']); ?>">

                                <!-- User col: avatar + nama + username -->
                                <td>
                                    <div class="dt-user-cell">
                                        <div class="dt-avatar <?php echo $avCls; ?>"><?php echo $initials; ?></div>
                                        <div>
                                            <div class="dt-user-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                            <div class="dt-user-uname">@<?php echo htmlspecialchars($user['username']); ?></div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Tipe -->
                                <td>
                                    <span class="dt-badge <?php echo $badgeCls; ?>">
                                        <i class="fas <?php echo $typeIcon; ?>"></i>
                                        <?php echo $typeName; ?>
                                    </span>
                                </td>

                                <!-- Status -->
                                <td>
                                    <?php if($user['is_active']): ?>
                                        <span class="dt-badge dt-badge-active">
                                            <i class="fas fa-check-circle"></i> Aktif
                                        </span>
                                    <?php else: ?>
                                        <span class="dt-badge dt-badge-inactive">
                                            <i class="fas fa-ban"></i> Nonaktif
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Tanggal -->
                                <td>
                                    <span class="dt-date">
                                        <i class="fas fa-calendar-alt" style="color:#cbd5e0;margin-right:5px;"></i>
                                        <?php echo date('d M Y', strtotime($user['created_at'])); ?>
                                    </span>
                                </td>

                                <!-- Aksi -->
                                <td>
                                    <div class="dt-actions">
                                        <button class="dt-act dt-act-edit" onclick="mEditUser(<?php echo $user['id']; ?>)">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <form method="POST" style="display:contents;">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="dt-act <?php echo $user['is_active'] ? 'dt-act-on' : 'dt-act-off'; ?>">
                                                <i class="fas fa-<?php echo $user['is_active'] ? 'ban' : 'check-circle'; ?>"></i>
                                                <?php echo $user['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?>
                                            </button>
                                        </form>
                                        <?php if($user['id'] != $_SESSION['user_id']): ?>
                                        <form method="POST" style="display:contents;"
                                              onsubmit="return confirm('Hapus user <?php echo htmlspecialchars($user['username']); ?>? Data tidak bisa dikembalikan.')">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="dt-act dt-act-del">
                                                <i class="fas fa-trash"></i> Hapus
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div><!-- /dt-table-scroll -->

            </div><!-- /dt-wrapper -->
        </div><!-- /desktop-view -->


        <!-- ══════════════════════════════
             MOBILE VIEW
        ══════════════════════════════ -->
        <div class="mobile-view">

            <!-- Topbar -->
            <div class="m-topbar">
                <div class="m-topbar-title">
                    <i class="fas fa-users"></i> Manajemen User
                </div>
                <button class="m-btn-add" onclick="mOpenModal()">
                    <i class="fas fa-user-plus"></i> Tambah
                </button>
            </div>

            <!-- Stats -->
            <div class="m-stats">
                <div class="m-stat">
                    <div class="m-stat-label">Total user</div>
                    <div class="m-stat-value"><?php echo $total_users; ?></div>
                    <div class="m-stat-sub">terdaftar</div>
                </div>
                <div class="m-stat">
                    <div class="m-stat-label">Aktif</div>
                    <div class="m-stat-value" style="color:#48bb78;"><?php echo $active_users; ?></div>
                    <div class="m-stat-sub"><?php echo ($total_users - $active_users); ?> nonaktif</div>
                </div>
            </div>

            <!-- Search + filter -->
            <div class="m-search-row">
                <div class="m-search-wrap">
                    <i class="fas fa-search"></i>
                    <input type="text" id="m-search" placeholder="Cari nama atau username..." oninput="mFilterCards()">
                </div>
                <button class="m-filter-btn" onclick="mCycleFilter()">
                    <i class="fas fa-filter"></i>
                    <span id="m-filter-label">Semua</span>
                </button>
            </div>

            <!-- User cards -->
            <div class="m-user-list" id="m-user-list">
                <?php if(empty($users)): ?>
                    <div class="m-empty">
                        <i class="fas fa-users"></i>
                        <p>Tidak ada data user</p>
                    </div>
                <?php else: ?>
                    <?php
                    $av_class   = ['admin'=>'m-av-admin','inventory'=>'m-av-inventory','cashier'=>'m-av-cashier'];
                    $pill_class = ['admin'=>'m-pill-admin','inventory'=>'m-pill-inventory','cashier'=>'m-pill-cashier'];
                    $type_names = ['admin'=>'Admin','inventory'=>'Inventory','cashier'=>'Kasir'];
                    $type_icons = ['admin'=>'fa-shield-alt','inventory'=>'fa-boxes','cashier'=>'fa-cash-register'];
                    ?>
                    <?php foreach($users as $user):
                        $initials = '';
                        foreach(explode(' ', $user['full_name']) as $w) $initials .= strtoupper($w[0] ?? '');
                        $initials = substr($initials, 0, 2);
                        $avCls   = $av_class[$user['user_type']] ?? '';
                        $pillCls = $pill_class[$user['user_type']] ?? '';
                        $typeName = $type_names[$user['user_type']] ?? 'Unknown';
                        $typeIcon = $type_icons[$user['user_type']] ?? 'fa-user';
                    ?>
                    <div class="m-user-card"
                         data-name="<?php echo strtolower($user['full_name']); ?>"
                         data-uname="<?php echo strtolower($user['username']); ?>"
                         data-active="<?php echo $user['is_active'] ? '1' : '0'; ?>">

                        <div class="m-card-top">
                            <div class="m-avatar <?php echo $avCls; ?>"><?php echo $initials; ?></div>
                            <div class="m-user-info">
                                <div class="m-user-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                <div class="m-user-uname">@<?php echo htmlspecialchars($user['username']); ?></div>
                            </div>
                            <div class="m-status-dot <?php echo $user['is_active'] ? 'm-dot-active' : 'm-dot-inactive'; ?>"></div>
                        </div>

                        <div class="m-meta">
                            <span class="m-pill <?php echo $pillCls; ?>">
                                <i class="fas <?php echo $typeIcon; ?>"></i> <?php echo $typeName; ?>
                            </span>
                            <span class="m-pill <?php echo $user['is_active'] ? 'm-pill-active' : 'm-pill-inactive'; ?>">
                                <i class="fas <?php echo $user['is_active'] ? 'fa-check-circle' : 'fa-ban'; ?>"></i>
                                <?php echo $user['is_active'] ? 'Aktif' : 'Nonaktif'; ?>
                            </span>
                            <span class="m-date">
                                <i class="fas fa-calendar-alt"></i>
                                <?php echo date('d/m/Y', strtotime($user['created_at'])); ?>
                            </span>
                        </div>

                        <div class="m-divider"></div>

                        <div class="m-actions">
                            <!-- Edit -->
                            <button class="m-act m-act-edit" onclick="mEditUser(<?php echo $user['id']; ?>)">
                                <i class="fas fa-edit"></i> Edit
                            </button>

                            <!-- Toggle status -->
                            <form method="POST" style="flex:1;display:contents;">
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <button type="submit" class="m-act <?php echo $user['is_active'] ? 'm-act-on' : 'm-act-off'; ?>">
                                    <i class="fas fa-<?php echo $user['is_active'] ? 'ban' : 'check-circle'; ?>"></i>
                                    <?php echo $user['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?>
                                </button>
                            </form>

                            <!-- Delete -->
                            <?php if($user['id'] != $_SESSION['user_id']): ?>
                            <form method="POST" style="flex:1;display:contents;"
                                  onsubmit="return confirm('Hapus user <?php echo htmlspecialchars($user["username"]); ?>? Data tidak bisa dikembalikan.')">
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <button type="submit" class="m-act m-act-del">
                                    <i class="fas fa-trash"></i> Hapus
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div><!-- /m-user-list -->

        </div><!-- /mobile-view -->

    <!-- Modal add/edit — di luar mobile-view agar bisa dipakai desktop & mobile -->
    <div class="m-overlay" id="m-modal">
        <div class="m-sheet">
            <div class="m-handle-wrap"><div class="m-handle"></div></div>
            <div class="m-sheet-header">
                <div class="m-sheet-title">
                    <i class="fas fa-user-plus" id="m-modal-icon"></i>
                    <span id="m-modal-title">Tambah user baru</span>
                </div>
                <button class="m-close-btn" onclick="mCloseModal()">&times;</button>
            </div>

            <form method="POST" action="">
                <input type="hidden" name="action" id="m-action" value="add_user">
                <input type="hidden" name="user_id" id="m-user-id" value="">

                <div class="m-form-group">
                    <label class="m-label">Nama Lengkap *</label>
                    <input class="m-input" type="text" name="full_name" id="m-full-name"
                           placeholder="Contoh: John Doe" required>
                </div>

                <div class="m-form-row">
                    <div class="m-form-group">
                        <label class="m-label">Username *</label>
                        <input class="m-input" type="text" name="username" id="m-username"
                               placeholder="johndoe" required>
                    </div>
                    <div class="m-form-group">
                        <label class="m-label" id="m-pw-label">Password *</label>
                        <input class="m-input" type="password" name="password" id="m-password"
                               placeholder="Min 6 karakter" minlength="6">
                    </div>
                </div>

                <div class="m-form-group">
                    <label class="m-label">Tipe User *</label>
                    <select class="m-input" name="user_type" id="m-user-type" required>
                        <option value="">-- Pilih tipe --</option>
                        <option value="admin">Administrator</option>
                        <option value="inventory">Staff Inventory</option>
                        <option value="cashier">Kasir</option>
                    </select>
                </div>

                <div class="m-toggle-row">
                    <span class="m-toggle-label">User aktif</span>
                    <div class="m-toggle" id="m-toggle" onclick="mToggleActive()">
                        <div class="m-toggle-thumb" id="m-thumb"></div>
                    </div>
                    <input type="hidden" name="is_active" id="m-is-active" value="1">
                </div>

                <div class="m-footer">
                    <button type="button" class="m-btn-cancel" onclick="mCloseModal()">Batal</button>
                    <button type="submit" class="m-btn-save">
                        <i class="fas fa-save"></i> <span id="m-save-label">Simpan User</span>
                    </button>
                </div>
            </form>
        </div>
    </div><!-- /m-modal -->

    </main><!-- /container -->

    <script>
        if(window.history.replaceState) window.history.replaceState(null, null, window.location.href);

        /* ── Bottom sheet ── */
        // Pre-fill PHP user data as JSON for JS edit
        const phpUsers = <?php echo json_encode(array_values($users)); ?>;

        let mActiveState = true;

        function mSetToggle(val){
            mActiveState = val;
            const tog = document.getElementById('m-toggle');
            const thumb = document.getElementById('m-thumb');
            tog.style.background = val ? '#48bb78' : '#cbd5e0';
            thumb.style.left = val ? '22px' : '2px';
            document.getElementById('m-is-active').value = val ? '1' : '';
        }

        function mToggleActive(){ mSetToggle(!mActiveState); }

        function mOpenModal(editId = null){
            document.getElementById('m-full-name').value  = '';
            document.getElementById('m-username').value   = '';
            document.getElementById('m-password').value   = '';
            document.getElementById('m-user-type').value  = '';

            if(editId){
                const u = phpUsers.find(x => x.id == editId);
                if(!u) return;
                document.getElementById('m-action').value       = 'edit_user';
                document.getElementById('m-user-id').value      = u.id;
                document.getElementById('m-modal-title').textContent = 'Edit User';
                document.getElementById('m-modal-icon').className = 'fas fa-edit';
                document.getElementById('m-pw-label').textContent = 'Password (kosongkan jika tidak diubah)';
                document.getElementById('m-password').required   = false;
                document.getElementById('m-save-label').textContent = 'Update User';
                document.getElementById('m-full-name').value    = u.full_name;
                document.getElementById('m-username').value     = u.username;
                document.getElementById('m-user-type').value    = u.user_type;
                mSetToggle(u.is_active == 1 || u.is_active === true);
            } else {
                document.getElementById('m-action').value       = 'add_user';
                document.getElementById('m-user-id').value      = '';
                document.getElementById('m-modal-title').textContent = 'Tambah User Baru';
                document.getElementById('m-modal-icon').className = 'fas fa-user-plus';
                document.getElementById('m-pw-label').textContent = 'Password *';
                document.getElementById('m-password').required   = true;
                document.getElementById('m-save-label').textContent = 'Simpan User';
                mSetToggle(true);
            }
            document.getElementById('m-modal').classList.add('open');
        }

        function mCloseModal(){ document.getElementById('m-modal').classList.remove('open'); }

        function mEditUser(id){ mOpenModal(id); }

        // Close sheet on overlay click
        document.getElementById('m-modal').addEventListener('click', function(e){
            if(e.target === this) mCloseModal();
        });

        /* ── Mobile search & filter ── */
        let mFilterIdx = 0;
        const mFilters = ['Semua','Aktif','Nonaktif'];

        function mCycleFilter(){
            mFilterIdx = (mFilterIdx + 1) % mFilters.length;
            document.getElementById('m-filter-label').textContent = mFilters[mFilterIdx];
            mFilterCards();
        }

        function mFilterCards(){
            const q = document.getElementById('m-search').value.toLowerCase();
            const f = mFilters[mFilterIdx];
            document.querySelectorAll('.m-user-card').forEach(card => {
                const matchQ = card.dataset.name.includes(q) || card.dataset.uname.includes(q);
                const matchF = f === 'Semua'
                    || (f === 'Aktif'    && card.dataset.active === '1')
                    || (f === 'Nonaktif' && card.dataset.active === '0');
                card.style.display = (matchQ && matchF) ? '' : 'none';
            });
        }

        // Init toggle thumb position on load
        mSetToggle(true);

        /* ── Desktop table search ── */
        function dtFilter(){
            const q = document.getElementById('dt-search').value.toLowerCase();
            document.querySelectorAll('#dt-tbody tr[data-name]').forEach(row => {
                const match = row.dataset.name.includes(q) || row.dataset.uname.includes(q);
                row.style.display = match ? '' : 'none';
            });
        }
    </script>
</body>
</html>