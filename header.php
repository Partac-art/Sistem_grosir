<?php
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$type_labels = ['admin' => 'Admin', 'inventory' => 'Inventory', 'cashier' => 'Kasir'];
$current_page = basename($_SERVER['PHP_SELF']);
$user_type    = $_SESSION['user_type'] ?? '';
$full_name    = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'User';
$type_label   = $type_labels[$user_type] ?? 'User';
?>
<style>
/* ═══════════════════════════════════════════
   HEADER — Desktop + Mobile Hamburger
═══════════════════════════════════════════ */
*, *::before, *::after { box-sizing: border-box; }

header {
    background: linear-gradient(135deg, #2d3561 0%, #667eea 100%);
    position: sticky;
    top: 0;
    z-index: 9000;
    box-shadow: 0 2px 12px rgba(45,53,97,.35);
}

nav {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 20px;
    height: 56px;
    max-width: 100%;
}

/* ── LOGO ── */
.nav-logo {
    display: flex;
    align-items: center;
    gap: 9px;
    color: white;
    font-size: 16px;
    font-weight: 800;
    letter-spacing: -.3px;
    white-space: nowrap;
    text-decoration: none;
    flex-shrink: 0;
}
.nav-logo i { font-size: 18px; opacity: .9; }
.user-type-badge {
    font-size: 10px;
    font-weight: 700;
    background: rgba(255,255,255,.18);
    color: #fff;
    padding: 2px 8px;
    border-radius: 20px;
    letter-spacing: .04em;
    text-transform: uppercase;
    border: 1px solid rgba(255,255,255,.25);
}

/* ── DESKTOP NAV LINKS ── */
.nav-links {
    display: flex;
    align-items: center;
    gap: 2px;
    flex: 1;
    padding: 0 16px;
}
.nav-links a {
    color: rgba(255,255,255,.82);
    text-decoration: none;
    padding: 7px 12px;
    border-radius: 7px;
    font-size: 13px;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: background .18s, color .18s;
    white-space: nowrap;
}
.nav-links a:hover { background: rgba(255,255,255,.13); color: white; }
.nav-links a.active {
    background: rgba(255,255,255,.2);
    color: white;
    font-weight: 700;
    box-shadow: 0 0 0 1px rgba(255,255,255,.25) inset;
}
.nav-links a.active::after {
    content: '';
    position: absolute;
    bottom: 0; left: 12px; right: 12px;
    height: 2px;
    background: #7ee8a2;
    border-radius: 2px 2px 0 0;
}
.nav-links a { position: relative; }

/* ── USER MENU (desktop) ── */
.user-menu {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
}
.user-name {
    color: white;
    font-size: 13px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 5px 10px;
    background: rgba(255,255,255,.1);
    border-radius: 8px;
    white-space: nowrap;
}
.user-name i { opacity: .75; }
.profile-link, .logout-link {
    color: white;
    text-decoration: none;
    font-size: 13px;
    padding: 6px 11px;
    border-radius: 7px;
    border: 1px solid rgba(255,255,255,.22);
    display: flex;
    align-items: center;
    gap: 5px;
    transition: background .18s, transform .15s;
    white-space: nowrap;
    font-weight: 500;
}
.profile-link:hover { background: rgba(255,255,255,.15); transform: translateY(-1px); }
.logout-link { border-color: rgba(252,129,129,.4); }
.logout-link:hover { background: rgba(245,101,101,.25); transform: translateY(-1px); }

/* ── HAMBURGER BUTTON (hidden on desktop) ── */
.hamburger {
    display: none;
    flex-direction: column;
    justify-content: center;
    gap: 5px;
    width: 38px;
    height: 38px;
    background: rgba(255,255,255,.12);
    border: 1px solid rgba(255,255,255,.2);
    border-radius: 8px;
    cursor: pointer;
    padding: 8px;
    flex-shrink: 0;
    transition: background .2s;
}
.hamburger:hover { background: rgba(255,255,255,.2); }
.hamburger span {
    display: block;
    height: 2px;
    background: white;
    border-radius: 2px;
    transition: all .3s ease;
    transform-origin: center;
}
/* Animasi X saat aktif */
.hamburger.open span:nth-child(1) { transform: translateY(7px) rotate(45deg); }
.hamburger.open span:nth-child(2) { opacity: 0; transform: scaleX(0); }
.hamburger.open span:nth-child(3) { transform: translateY(-7px) rotate(-45deg); }

/* ── MOBILE DROPDOWN MENU ── */
.mobile-menu {
    display: none;
    position: absolute;
    top: 56px;
    left: 0; right: 0;
    background: #2d3561;
    border-top: 1px solid rgba(255,255,255,.1);
    box-shadow: 0 8px 24px rgba(0,0,0,.3);
    z-index: 8999;
    animation: dropDown .2s ease;
    overflow: hidden;
}
.mobile-menu.show { display: block; }
@keyframes dropDown {
    from { opacity: 0; transform: translateY(-8px); }
    to   { opacity: 1; transform: translateY(0); }
}

/* User info di atas mobile menu */
.mobile-user-bar {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 18px;
    background: rgba(255,255,255,.07);
    border-bottom: 1px solid rgba(255,255,255,.08);
}
.mobile-user-avatar {
    width: 36px; height: 36px;
    background: rgba(255,255,255,.2);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 15px; color: white; flex-shrink: 0;
}
.mobile-user-info .mobile-user-name {
    font-size: 13px; font-weight: 700; color: white;
}
.mobile-user-info .mobile-user-role {
    font-size: 10px; color: rgba(255,255,255,.6); text-transform: uppercase; letter-spacing: .05em;
}

/* Nav items di mobile */
.mobile-nav-section {
    padding: 6px 0;
    border-bottom: 1px solid rgba(255,255,255,.06);
}
.mobile-nav-section:last-child { border-bottom: none; }
.mobile-nav-label {
    font-size: 9px;
    font-weight: 700;
    color: rgba(255,255,255,.35);
    text-transform: uppercase;
    letter-spacing: .08em;
    padding: 6px 18px 3px;
}
.mobile-menu a {
    display: flex;
    align-items: center;
    gap: 12px;
    color: rgba(255,255,255,.82);
    text-decoration: none;
    padding: 11px 18px;
    font-size: 14px;
    font-weight: 500;
    transition: background .15s, color .15s;
    border-left: 3px solid transparent;
}
.mobile-menu a:hover { background: rgba(255,255,255,.08); color: white; }
.mobile-menu a.active {
    background: rgba(255,255,255,.12);
    color: white;
    font-weight: 700;
    border-left-color: #7ee8a2;
}
.mobile-menu a i {
    width: 20px;
    text-align: center;
    font-size: 15px;
    opacity: .8;
}
.mobile-menu a.logout-mobile {
    color: #fc8181;
    border-top: 1px solid rgba(255,255,255,.07);
    margin-top: 2px;
}
.mobile-menu a.logout-mobile:hover { background: rgba(245,101,101,.15); }

/* Overlay gelap saat menu terbuka */
.mobile-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.4);
    z-index: 8998;
}
.mobile-overlay.show { display: block; }

/* ═══════════════════════════════════
   RESPONSIVE BREAKPOINTS
═══════════════════════════════════ */
@media (max-width: 900px) {
    .nav-links { display: none; }
    .user-menu { display: none; }
    .hamburger { display: flex; }
}

@media (max-width: 480px) {
    nav { padding: 0 14px; }
    .nav-logo { font-size: 14px; }
    .nav-logo i { font-size: 16px; }
}
</style>

<header>
    <nav>
        <!-- Logo -->
        <a href="<?php echo $user_type === 'admin' ? 'dashboard.php' : 'stock.php'; ?>" class="nav-logo">
            <i class="fas fa-store"></i>
            Grosir Sembako
            <span class="user-type-badge"><?php echo $type_label; ?></span>
        </a>

        <!-- Desktop Nav Links -->
        <div class="nav-links">
            <?php if ($user_type === 'admin'): ?>
                <a href="dashboard.php" class="<?php echo $current_page==='dashboard.php'?'active':''; ?>">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="products.php" class="<?php echo $current_page==='products.php'?'active':''; ?>">
                    <i class="fas fa-boxes"></i> Produk
                </a>
                <a href="stock.php" class="<?php echo $current_page==='stock.php'?'active':''; ?>">
                    <i class="fas fa-warehouse"></i> Stok
                </a>
                <a href="sales.php" class="<?php echo $current_page==='sales.php'?'active':''; ?>">
                    <i class="fas fa-shopping-cart"></i> Penjualan
                </a>
                <a href="scan.php" class="<?php echo $current_page==='scan.php'?'active':''; ?>">
                    <i class="fas fa-barcode"></i> Scan
                </a>
                <a href="users.php" class="<?php echo $current_page==='users.php'?'active':''; ?>">
                    <i class="fas fa-users"></i> Users
                </a>
            <?php elseif ($user_type === 'inventory'): ?>
                <a href="stock.php" class="<?php echo $current_page==='stock.php'?'active':''; ?>">
                    <i class="fas fa-warehouse"></i> Stok
                </a>
                <a href="products.php" class="<?php echo $current_page==='products.php'?'active':''; ?>">
                    <i class="fas fa-boxes"></i> Produk
                </a>
            <?php elseif ($user_type === 'cashier'): ?>
                <a href="scan.php" class="<?php echo $current_page==='scan.php'?'active':''; ?>">
                    <i class="fas fa-barcode"></i> Scan & Transaksi
                </a>
                <a href="sales.php" class="<?php echo $current_page==='sales.php'?'active':''; ?>">
                    <i class="fas fa-shopping-cart"></i> Riwayat Penjualan
                </a>
            <?php endif; ?>
        </div>

        <!-- Desktop User Menu -->
        <div class="user-menu">
            <span class="user-name">
                <i class="fas fa-user-circle"></i>
                <?php echo htmlspecialchars($full_name); ?>
            </span>
            <a href="profile.php" class="profile-link">
                <i class="fas fa-cog"></i> Profile
            </a>
            <a href="logout.php" class="logout-link" onclick="return confirm('Yakin ingin logout?')">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>

        <!-- Hamburger Button (mobile only) -->
        <button class="hamburger" id="hamburger-btn" aria-label="Menu" onclick="toggleMobileMenu()">
            <span></span>
            <span></span>
            <span></span>
        </button>
    </nav>

    <!-- Mobile Dropdown Menu -->
    <div class="mobile-menu" id="mobile-menu">

        <!-- User info bar -->
        <div class="mobile-user-bar">
            <div class="mobile-user-avatar"><i class="fas fa-user"></i></div>
            <div class="mobile-user-info">
                <div class="mobile-user-name"><?php echo htmlspecialchars($full_name); ?></div>
                <div class="mobile-user-role"><?php echo $type_label; ?></div>
            </div>
        </div>

        <!-- Nav items -->
        <div class="mobile-nav-section">
            <div class="mobile-nav-label">Menu Utama</div>

            <?php if ($user_type === 'admin'): ?>
                <a href="dashboard.php" class="<?php echo $current_page==='dashboard.php'?'active':''; ?>" onclick="closeMobileMenu()">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="products.php" class="<?php echo $current_page==='products.php'?'active':''; ?>" onclick="closeMobileMenu()">
                    <i class="fas fa-boxes"></i> Manajemen Produk
                </a>
                <a href="stock.php" class="<?php echo $current_page==='stock.php'?'active':''; ?>" onclick="closeMobileMenu()">
                    <i class="fas fa-warehouse"></i> Manajemen Stok
                </a>
                <a href="sales.php" class="<?php echo $current_page==='sales.php'?'active':''; ?>" onclick="closeMobileMenu()">
                    <i class="fas fa-shopping-cart"></i> Penjualan
                </a>
                <a href="scan.php" class="<?php echo $current_page==='scan.php'?'active':''; ?>" onclick="closeMobileMenu()">
                    <i class="fas fa-barcode"></i> Scan Barcode
                </a>
                <a href="users.php" class="<?php echo $current_page==='users.php'?'active':''; ?>" onclick="closeMobileMenu()">
                    <i class="fas fa-users"></i> Manajemen Users
                </a>
            <?php elseif ($user_type === 'inventory'): ?>
                <a href="stock.php" class="<?php echo $current_page==='stock.php'?'active':''; ?>" onclick="closeMobileMenu()">
                    <i class="fas fa-warehouse"></i> Manajemen Stok
                </a>
                <a href="products.php" class="<?php echo $current_page==='products.php'?'active':''; ?>" onclick="closeMobileMenu()">
                    <i class="fas fa-boxes"></i> Manajemen Produk
                </a>
            <?php elseif ($user_type === 'cashier'): ?>
                <a href="scan.php" class="<?php echo $current_page==='scan.php'?'active':''; ?>" onclick="closeMobileMenu()">
                    <i class="fas fa-barcode"></i> Scan & Transaksi
                </a>
                <a href="sales.php" class="<?php echo $current_page==='sales.php'?'active':''; ?>" onclick="closeMobileMenu()">
                    <i class="fas fa-shopping-cart"></i> Riwayat Penjualan
                </a>
            <?php endif; ?>
        </div>

        <!-- Akun -->
        <div class="mobile-nav-section">
            <div class="mobile-nav-label">Akun</div>
            <a href="profile.php" onclick="closeMobileMenu()">
                <i class="fas fa-cog"></i> Profile & Pengaturan
            </a>
            <a href="logout.php" class="logout-mobile" onclick="return confirm('Yakin ingin logout?')">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>

    </div>
</header>

<!-- Overlay gelap -->
<div class="mobile-overlay" id="mobile-overlay" onclick="closeMobileMenu()"></div>

<script>
function toggleMobileMenu() {
    const menu     = document.getElementById('mobile-menu');
    const btn      = document.getElementById('hamburger-btn');
    const overlay  = document.getElementById('mobile-overlay');
    const isOpen   = menu.classList.contains('show');

    if (isOpen) {
        closeMobileMenu();
    } else {
        menu.classList.add('show');
        btn.classList.add('open');
        overlay.classList.add('show');
        document.body.style.overflow = 'hidden'; // cegah scroll background
    }
}

function closeMobileMenu() {
    document.getElementById('mobile-menu').classList.remove('show');
    document.getElementById('hamburger-btn').classList.remove('open');
    document.getElementById('mobile-overlay').classList.remove('show');
    document.body.style.overflow = '';
}

// Tutup menu saat resize ke desktop
window.addEventListener('resize', function() {
    if (window.innerWidth > 900) closeMobileMenu();
});

// Tutup saat tekan ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeMobileMenu();
});
</script>