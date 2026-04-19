<?php
ob_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

startSession();

if (!isLoggedIn()) {
    redirect('../auth/login.php');
}


$conn = getDBConnection();

$userId = $_SESSION['user_id'];
$sql = "SELECT nama_lengkap, peran FROM pengguna WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$_SESSION['peran'] = $user['peran'];


$companyName = getSetting('nama_perusahaan', 'NEXLY');
$companyLogo = getSetting('logo_perusahaan', '');

$notificationCount = 0;

$sql = "SELECT COUNT(*) as count FROM piutang WHERE status = 'belum_lunas'";
$result = $conn->query($sql);
$row = $result->fetch_assoc();
$notificationCount += $row['count'];

$sql = "SELECT COUNT(*) as count FROM hutang WHERE status = 'belum_lunas' AND tanggal_jatuh_tempo < CURDATE()";
$result = $conn->query($sql);
$row = $result->fetch_assoc();
$notificationCount += $row['count'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' - ' : '' ?><?= $companyName ?></title>


    <link rel="shortcut icon" href="/db_akuntansi/logo.png" type="image/x-icon">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        :root {
            --primary-color: #64748b;     
            --secondary-color: #cbd5e1;   

            --success-color: #22c55e;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --info-color: #0ea5e9;

            --light-color: #f8fafc;
            --dark-color: #1e293b;

            --sidebar-width: 250px;
            --header-height: 60px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f1f5f9;
            overflow-x: hidden;
        }
        
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: linear-gradient(180deg, #334155, #64748b);
            z-index: 1000;
            transition: all 0.3s ease;
            overflow-y: auto;
        }
        
        .sidebar.collapsed {
            width: 70px;
        }
        
        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-logo {
            color: white;
            font-size: 20px;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .sidebar-logo i {
            margin-right: 10px;
            font-size: 24px;
        }
        
        .sidebar.collapsed .sidebar-logo span {
            display: none;
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .menu-item {
            margin-bottom: 5px;
        }
        
        .menu-link {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        
        .menu-link:hover,
        .menu-link.active {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
            border-left-color: white;
        }
        
        .menu-link i {
            width: 20px;
            margin-right: 12px;
            text-align: center;
        }
        
        .sidebar.collapsed .menu-link span {
            display: none;
        }
        
        .sidebar.collapsed .menu-link {
            justify-content: center;
            padding: 12px;
        }
        
        .sidebar.collapsed .menu-link i {
            margin-right: 0;
        }
        
        .menu-submenu {
            background-color: rgba(0, 0, 0, 0.1);
            display: none;
        }
        
        .menu-submenu.show {
            display: block;
        }
        
        .submenu-link {
            display: flex;
            align-items: center;
            padding: 10px 20px 10px 52px;
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 14px;
        }
        
        .submenu-link:hover {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
        }
        
        .sidebar.collapsed .menu-submenu {
            display: none;
        }
        
        .main-header {
            position: fixed;
            top: 0;
            left: var(--sidebar-width);
            right: 0;
            height: var(--header-height);
            background-color: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            z-index: 999;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 30px;
        }
        
        .sidebar.collapsed ~ .main-content .main-header {
            left: 70px;
        }
        
        .header-left {
            display: flex;
            align-items: center;
        }
        
        .menu-toggle {
            background: none;
            border: none;
            font-size: 20px;
            color: var(--dark-color);
            cursor: pointer;
            margin-right: 20px;
            transition: all 0.3s ease;
        }
        
        .menu-toggle:hover {
            color: var(--primary-color);
        }
        
        .search-bar {
            position: relative;
            width: 300px;
        }
        
        .search-bar input {
            width: 100%;
            padding: 8px 40px 8px 15px;
            border: 1px solid #e0e0e0;
            border-radius: 25px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .search-bar input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(100,116,139,0.25);
        }
        
        .search-bar button {
            position: absolute;
            right: 5px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #999;
            cursor: pointer;
            padding: 5px 10px;
        }
        
        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .notification-dropdown {
            position: relative;
        }
        
        .notification-btn {
            background: none;
            border: none;
            font-size: 18px;
            color: var(--dark-color);
            cursor: pointer;
            position: relative;
            transition: all 0.3s ease;
        }
        
        .notification-btn:hover {
            color: var(--primary-color);
        }
        
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: var(--danger-color);
            color: white;
            font-size: 10px;
            padding: 2px 5px;
            border-radius: 10px;
            min-width: 18px;
            text-align: center;
        }
        
        .user-dropdown {
            position: relative;
        }
        
        .user-btn {
            display: flex;
            align-items: center;
            background: none;
            border: 1px solid #e0e0e0;
            border-radius: 25px;
            padding: 5px 15px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .user-btn:hover {
            background-color: var(--light-color);
        }
        
        .user-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            margin-right: 10px;
        }
        
        .user-info {
            text-align: left;
        }
        
        .user-name {
            font-size: 14px;
            font-weight: 500;
            color: var(--dark-color);
            margin: 0;
        }
        
        .user-role {
            font-size: 12px;
            color: #666;
            margin: 0;
        }
        
        .main-content {
            margin-left: var(--sidebar-width);
            padding-top: var(--header-height);
            min-height: 100vh;
            transition: all 0.3s ease;
        }
        
        .sidebar.collapsed ~ .main-content {
            margin-left: 70px;
        }
        
        .content-wrapper {
            padding: 30px;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            margin-bottom: 25px;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }
        
        .card-header {
            background: linear-gradient(135deg, #64748b, #cbd5e1);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 20px;
            border: none;
        }
        
        .card-title {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }
        
        .stat-card.primary {
            border-left-color: var(--primary-color);
        }
        
        .stat-card.success {
            border-left-color: var(--success-color);
        }
        
        .stat-card.warning {
            border-left-color: var(--warning-color);
        }
        
        .stat-card.danger {
            border-left-color: var(--danger-color);
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 15px;
        }
        
        .stat-card.primary .stat-icon {
            background-color: rgba(100,116,139,0.2);
            color: var(--primary-color);
        }
        
        .stat-card.success .stat-icon {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success-color);
        }
        
        .stat-card.warning .stat-icon {
            background-color: rgba(255, 193, 7, 0.1);
            color: var(--warning-color);
        }
        
        .stat-card.danger .stat-icon {
            background-color: rgba(220, 53, 69, 0.1);
            color: var(--danger-color);
        }
        
        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 14px;
            color: #666;
            margin-bottom: 10px;
        }
        
        .stat-change {
            font-size: 12px;
            font-weight: 500;
        }
        
        .stat-change.positive {
            color: var(--success-color);
        }
        
        .stat-change.negative {
            color: var(--danger-color);
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-header {
                left: 0;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .search-bar {
                display: none;
            }
            
            .content-wrapper {
                padding: 20px;
            }
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .fade-in {
            animation: fadeIn 0.5s ease;
        }
        
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #555;
        }
    </style>
</head>
<body>
    <nav class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="../dashboard/" class="sidebar-logo">
                <i class="fas fa-chart-line"></i>
                <span><?= $companyName ?></span>
            </a>
        </div>
        
        <div class="sidebar-menu">
            <div class="menu-item">
                <a href="../dashboard/" class="menu-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </div>
            
            <div class="menu-item">
                <a href="#" class="menu-link" onclick="toggleSubmenu('transaksiMenu')">
                    <i class="fas fa-exchange-alt"></i>
                    <span>Transaksi</span>
                    <i class="fas fa-chevron-down ms-auto"></i>
                </a>
                <div class="menu-submenu" id="transaksiMenu">
                    <a href="../transaksi/penjualan.php" class="submenu-link">Penjualan</a>
                    <a href="../transaksi/pembelian.php" class="submenu-link">Pembelian</a>
                    <a href="../transaksi/penerimaan-kas.php" class="submenu-link">Penerimaan Kas</a>
                    <a href="../transaksi/pengeluaran-kas.php" class="submenu-link">Pengeluaran Kas</a>
                </div>
            </div>
            
            <div class="menu-item">
                <a href="#" class="menu-link" onclick="toggleSubmenu('akuntansiMenu')">
                    <i class="fas fa-book"></i>
                    <span>Akuntansi</span>
                    <i class="fas fa-chevron-down ms-auto"></i>
                </a>
                <div class="menu-submenu" id="akuntansiMenu">
                    <a href="../akuntansi/jurnal-umum.php" class="submenu-link">Jurnal Umum</a>
                    <a href="../akuntansi/buku-besar.php" class="submenu-link">Buku Besar</a>
                    <a href="../akuntansi/akun.php" class="submenu-link">Daftar Akun</a>
                </div>
            </div>
            
            <div class="menu-item">
                <a href="#" class="menu-link" onclick="toggleSubmenu('piutangHutangMenu')">
                    <i class="fas fa-hand-holding-usd"></i>
                    <span>Piutang & Hutang</span>
                    <i class="fas fa-chevron-down ms-auto"></i>
                </a>
                <div class="menu-submenu" id="piutangHutangMenu">
                    <a href="../piutang-hutang/piutang.php" class="submenu-link">Piutang Usaha</a>
                    <a href="../piutang-hutang/hutang.php" class="submenu-link">Hutang Usaha</a>
                    <a href="../piutang-hutang/pembayaran-piutang.php" class="submenu-link">Pembayaran Piutang</a>
                    <a href="../piutang-hutang/pembayaran-hutang.php" class="submenu-link">Pembayaran Hutang</a>
                </div>
            </div>
            
            <div class="menu-item">
                <a href="#" class="menu-link" onclick="toggleSubmenu('masterMenu')">
                    <i class="fas fa-database"></i>
                    <span>Data Master</span>
                    <i class="fas fa-chevron-down ms-auto"></i>
                </a>
                <div class="menu-submenu" id="masterMenu">
                    <a href="../master/pelanggan.php" class="submenu-link">Pelanggan</a>
                    <a href="../master/pemasok.php" class="submenu-link">Pemasok</a>
                    <a href="../master/mata-uang.php" class="submenu-link">Mata Uang</a>
                    <a href="../master/kurs.php" class="submenu-link">Kurs Mata Uang</a>
                </div>
            </div>
            
            <div class="menu-item">
                <a href="#" class="menu-link" onclick="toggleSubmenu('laporanMenu')">
                    <i class="fas fa-chart-bar"></i>
                    <span>Laporan</span>
                    <i class="fas fa-chevron-down ms-auto"></i>
                </a>
                <div class="menu-submenu" id="laporanMenu">
                    <a href="../laporan/laba-rugi.php" class="submenu-link">Laba Rugi</a>
                    <a href="../laporan/neraca.php" class="submenu-link">Neraca</a>
                    <a href="../laporan/arus-kas.php" class="submenu-link">Arus Kas</a>
                    <a href="../laporan/transaksi.php" class="submenu-link">Laporan Transaksi</a>
                </div>
            </div>
            
            <?php if ($_SESSION['peran'] == 'admin'): ?>
            <div class="menu-item">
                <a href="#" class="menu-link" onclick="toggleSubmenu('pengaturanMenu')">
                    <i class="fas fa-cogs"></i>
                    <span>Pengaturan</span>
                    <i class="fas fa-chevron-down ms-auto"></i>
                </a>
                <div class="menu-submenu" id="pengaturanMenu">
                    <a href="../pengaturan/pengguna.php" class="submenu-link">Pengguna</a>
                    <a href="../pengaturan/sistem.php" class="submenu-link">Pengaturan Sistem</a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </nav>
    
    <header class="main-header">
        <div class="header-left">
            <button class="menu-toggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            
        <form class="search-bar" action="../transaksi/search.php" method="GET">
            <input type="text" name="q" placeholder="Cari transaksi, pelanggan, atau lainnya..." required>
            <button type="submit">
                <i class="fas fa-search"></i>
            </button>
        </form>
        </div>
        
        <div class="header-right">
            <div class="notification-dropdown">
                <button class="notification-btn" onclick="toggleNotifications()">
                    <i class="fas fa-bell"></i>
                    <?php if ($notificationCount > 0): ?>
                        <span class="notification-badge"><?= $notificationCount ?></span>
                    <?php endif; ?>
                </button>
            </div>
            
            <div class="user-dropdown">
                <button class="user-btn" onclick="toggleUserMenu()">
                    <div class="user-avatar">
                        <?= strtoupper(substr($user['nama_lengkap'], 0, 1)) ?>
                    </div>
                    <div class="user-info">
                        <p class="user-name"><?= $user['nama_lengkap'] ?></p>
                        <p class="user-role"><?= ucfirst($user['peran']) ?></p>
                    </div>
                    <i class="fas fa-chevron-down ms-2"></i>
                </button>
            </div>
        </div>
    </header>
    
    <main class="main-content">
        <div class="content-wrapper">
            
<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('collapsed');
    
    localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
}

function toggleSubmenu(menuId) {
    const submenu = document.getElementById(menuId);
    submenu.classList.toggle('show');
}

function toggleNotifications() {
    console.log('Toggle notifications');
}

function toggleUserMenu() {
    console.log('Toggle user menu');
}


document.addEventListener('DOMContentLoaded', function() {
    const sidebarCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
    if (sidebarCollapsed) {
        document.getElementById('sidebar').classList.add('collapsed');
    }
});

setTimeout(() => {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000);
</script>