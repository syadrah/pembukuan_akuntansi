<?php

if (!isset($_SESSION['user_id'])) {
    return;
}

$conn = getDBConnection();
$userId = $_SESSION['user_id'];
$userRole = $_SESSION['user_role'] ?? 'user';

$permissions = [];
if ($userRole !== 'admin') {
    $sql = "SELECT m.menu_code FROM hak_akses ha 
            JOIN menu m ON ha.id_menu = m.id 
            WHERE ha.id_pengguna = ? AND ha.status = 'aktif'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $permissions[] = $row['menu_code'];
    }
}

function hasPermission($menuCode) {
    global $userRole, $permissions;
    return $userRole === 'admin' || in_array($menuCode, $permissions);
}

$currentFile = basename($_SERVER['PHP_SELF']);
$currentPath = dirname($_SERVER['PHP_SELF']);
$pathParts = explode('/', trim($currentPath, '/'));
$currentModule = $pathParts[0] ?? '';
?>

<nav class="sidebar">
    <div class="sidebar-header">
        <div class="logo">
            <i class="fas fa-chart-line"></i>
            <span>AKUNTANSI</span>
        </div>
        <div class="company-name">
            <?= getSetting('nama_perusahaan', 'PLANET') ?>
        </div>
    </div>
    
    <div class="sidebar-content">
        <ul class="nav flex-column">
            <!-- Dashboard -->
            <?php if (hasPermission('dashboard')): ?>
            <li class="nav-item">
                <a href="../dashboard/" class="nav-link <?= $currentModule === 'dashboard' ? 'active' : '' ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if (hasPermission('transaksi')): ?>
            <li class="nav-item">
                <a href="#transaksiMenu" class="nav-link <?= $currentModule === 'transaksi' ? 'active' : '' ?>" data-bs-toggle="collapse">
                    <i class="fas fa-exchange-alt"></i>
                    <span>Transaksi</span>
                    <i class="fas fa-chevron-down ms-auto"></i>
                </a>
                <div class="collapse <?= $currentModule === 'transaksi' ? 'show' : '' ?>" id="transaksiMenu">
                    <ul class="nav flex-column sub-menu">
                        <li class="nav-item">
                            <a href="../transaksi/penjualan.php" class="nav-link <?= $currentFile === 'penjualan.php' ? 'active' : '' ?>">
                                <i class="fas fa-shopping-cart"></i>
                                Penjualan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../transaksi/pembelian.php" class="nav-link <?= $currentFile === 'pembelian.php' ? 'active' : '' ?>">
                                <i class="fas fa-shopping-bag"></i>
                                Pembelian
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../transaksi/penerimaan-kas.php" class="nav-link <?= $currentFile === 'penerimaan-kas.php' ? 'active' : '' ?>">
                                <i class="fas fa-arrow-down"></i>
                                Penerimaan Kas
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../transaksi/pengeluaran-kas.php" class="nav-link <?= $currentFile === 'pengeluaran-kas.php' ? 'active' : '' ?>">
                                <i class="fas fa-arrow-up"></i>
                                Pengeluaran Kas
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            <?php endif; ?>
            
            <?php if (hasPermission('akuntansi')): ?>
            <li class="nav-item">
                <a href="#akuntansiMenu" class="nav-link <?= $currentModule === 'akuntansi' ? 'active' : '' ?>" data-bs-toggle="collapse">
                    <i class="fas fa-calculator"></i>
                    <span>Akuntansi</span>
                    <i class="fas fa-chevron-down ms-auto"></i>
                </a>
                <div class="collapse <?= $currentModule === 'akuntansi' ? 'show' : '' ?>" id="akuntansiMenu">
                    <ul class="nav flex-column sub-menu">
                        <li class="nav-item">
                            <a href="../akuntansi/jurnal-umum.php" class="nav-link <?= $currentFile === 'jurnal-umum.php' ? 'active' : '' ?>">
                                <i class="fas fa-book"></i>
                                Jurnal Umum
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../akuntansi/buku-besar.php" class="nav-link <?= $currentFile === 'buku-besar.php' ? 'active' : '' ?>">
                                <i class="fas fa-list"></i>
                                Buku Besar
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../akuntansi/akun.php" class="nav-link <?= $currentFile === 'akun.php' ? 'active' : '' ?>">
                                <i class="fas fa-folder"></i>
                                Daftar Akun
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            <?php endif; ?>
            
            <?php if (hasPermission('laporan')): ?>
            <li class="nav-item">
                <a href="#laporanMenu" class="nav-link <?= $currentModule === 'laporan' ? 'active' : '' ?>" data-bs-toggle="collapse">
                    <i class="fas fa-chart-bar"></i>
                    <span>Laporan</span>
                    <i class="fas fa-chevron-down ms-auto"></i>
                </a>
                <div class="collapse <?= $currentModule === 'laporan' ? 'show' : '' ?>" id="laporanMenu">
                    <ul class="nav flex-column sub-menu">
                        <li class="nav-item">
                            <a href="../laporan/laba-rugi.php" class="nav-link <?= $currentFile === 'laba-rugi.php' ? 'active' : '' ?>">
                                <i class="fas fa-chart-line"></i>
                                Laba Rugi
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../laporan/neraca.php" class="nav-link <?= $currentFile === 'neraca.php' ? 'active' : '' ?>">
                                <i class="fas fa-balance-scale"></i>
                                Neraca
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../laporan/arus-kas.php" class="nav-link <?= $currentFile === 'arus-kas.php' ? 'active' : '' ?>">
                                <i class="fas fa-water"></i>
                                Arus Kas
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            <?php endif; ?>
            
            <?php if (hasPermission('master')): ?>
            <li class="nav-item">
                <a href="#masterMenu" class="nav-link <?= $currentModule === 'master' ? 'active' : '' ?>" data-bs-toggle="collapse">
                    <i class="fas fa-database"></i>
                    <span>Master Data</span>
                    <i class="fas fa-chevron-down ms-auto"></i>
                </a>
                <div class="collapse <?= $currentModule === 'master' ? 'show' : '' ?>" id="masterMenu">
                    <ul class="nav flex-column sub-menu">
                        <li class="nav-item">
                            <a href="../master/pelanggan.php" class="nav-link <?= $currentFile === 'pelanggan.php' ? 'active' : '' ?>">
                                <i class="fas fa-users"></i>
                                Pelanggan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../master/pemasok.php" class="nav-link <?= $currentFile === 'pemasok.php' ? 'active' : '' ?>">
                                <i class="fas fa-truck"></i>
                                Pemasok
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../master/barang.php" class="nav-link <?= $currentFile === 'barang.php' ? 'active' : '' ?>">
                                <i class="fas fa-box"></i>
                                Barang
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../master/gudang.php" class="nav-link <?= $currentFile === 'gudang.php' ? 'active' : '' ?>">
                                <i class="fas fa-warehouse"></i>
                                Gudang
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../master/mata-uang.php" class="nav-link <?= $currentFile === 'mata-uang.php' ? 'active' : '' ?>">
                                <i class="fas fa-dollar-sign"></i>
                                Mata Uang
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            <?php endif; ?>
            
            <?php if (hasPermission('pengaturan')): ?>
            <li class="nav-item">
                <a href="#pengaturanMenu" class="nav-link <?= $currentModule === 'config' || $currentModule === 'pengaturan' ? 'active' : '' ?>" data-bs-toggle="collapse">
                    <i class="fas fa-cog"></i>
                    <span>Pengaturan</span>
                    <i class="fas fa-chevron-down ms-auto"></i>
                </a>
                <div class="collapse <?= $currentModule === 'config' || $currentModule === 'pengaturan' ? 'show' : '' ?>" id="pengaturanMenu">
                    <ul class="nav flex-column sub-menu">
                        <li class="nav-item">
                            <a href="../config/kurs-mata-uang.php" class="nav-link <?= $currentFile === 'kurs-mata-uang.php' ? 'active' : '' ?>">
                                <i class="fas fa-exchange-alt"></i>
                                Kurs Mata Uang
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../pengaturan/pengguna.php" class="nav-link <?= $currentFile === 'pengguna.php' ? 'active' : '' ?>">
                                <i class="fas fa-user-shield"></i>
                                Pengguna
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../pengaturan/hak-akses.php" class="nav-link <?= $currentFile === 'hak-akses.php' ? 'active' : '' ?>">
                                <i class="fas fa-key"></i>
                                Hak Akses
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../pengaturan/perusahaan.php" class="nav-link <?= $currentFile === 'perusahaan.php' ? 'active' : '' ?>">
                                <i class="fas fa-building"></i>
                                Perusahaan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../pengaturan/periode-akuntansi.php" class="nav-link <?= $currentFile === 'periode-akuntansi.php' ? 'active' : '' ?>">
                                <i class="fas fa-calendar"></i>
                                Periode Akuntansi
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            <?php endif; ?>
            
            <?php if ($userRole === 'admin'): ?>
            <li class="nav-item">
                <a href="#systemMenu" class="nav-link <?= $currentModule === 'system' ? 'active' : '' ?>" data-bs-toggle="collapse">
                    <i class="fas fa-server"></i>
                    <span>System</span>
                    <i class="fas fa-chevron-down ms-auto"></i>
                </a>
                <div class="collapse <?= $currentModule === 'system' ? 'show' : '' ?>" id="systemMenu">
                    <ul class="nav flex-column sub-menu">
                        <li class="nav-item">
                            <a href="../system/backup.php" class="nav-link <?= $currentFile === 'backup.php' ? 'active' : '' ?>">
                                <i class="fas fa-download"></i>
                                Backup Database
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../system/restore.php" class="nav-link <?= $currentFile === 'restore.php' ? 'active' : '' ?>">
                                <i class="fas fa-upload"></i>
                                Restore Database
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../system/log-aktivitas.php" class="nav-link <?= $currentFile === 'log-aktivitas.php' ? 'active' : '' ?>">
                                <i class="fas fa-history"></i>
                                Log Aktivitas
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../system/audit-trail.php" class="nav-link <?= $currentFile === 'audit-trail.php' ? 'active' : '' ?>">
                                <i class="fas fa-clipboard-check"></i>
                                Audit Trail
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            <?php endif; ?>
        </ul>
    </div>
    
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar">
                <i class="fas fa-user"></i>
            </div>
            <div class="user-details">
                <div class="user-name"><?= $_SESSION['nama_lengkap'] ?? 'User' ?></div>
                <div class="user-role"><?= ucfirst($userRole) ?></div>
            </div>
        </div>
        <div class="user-actions">
            <a href="../pengaturan/profil.php" class="btn btn-sm btn-outline-light">
                <i class="fas fa-user-edit"></i>
            </a>
            <a href="../logout.php" class="btn btn-sm btn-outline-danger">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
</nav>

<style>
.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    height: 100vh;
    width: 280px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    z-index: 1000;
    display: flex;
    flex-direction: column;
    transition: all 0.3s ease;
}

.sidebar-header {
    padding: 20px;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}

.logo {
    display: flex;
    align-items: center;
    font-size: 1.5rem;
    font-weight: bold;
    margin-bottom: 5px;
}

.logo i {
    margin-right: 10px;
    font-size: 1.8rem;
}

.company-name {
    font-size: 0.8rem;
    opacity: 0.8;
}

.sidebar-content {
    flex: 1;
    overflow-y: auto;
    padding: 20px 0;
}

.nav-link {
    color: rgba(255,255,255,0.8);
    padding: 12px 20px;
    display: flex;
    align-items: center;
    text-decoration: none;
    transition: all 0.3s ease;
    border-left: 3px solid transparent;
}

.nav-link:hover {
    color: white;
    background: rgba(255,255,255,0.1);
}

.nav-link.active {
    color: white;
    background: rgba(255,255,255,0.2);
    border-left-color: #ffc107;
}

.nav-link i {
    margin-right: 10px;
    width: 20px;
    text-align: center;
}

.sub-menu {
    background: rgba(0,0,0,0.1);
}

.sub-menu .nav-link {
    padding-left: 50px;
    font-size: 0.9rem;
}

.sidebar-footer {
    padding: 20px;
    border-top: 1px solid rgba(255,255,255,0.1);
}

.user-info {
    display: flex;
    align-items: center;
    margin-bottom: 15px;
}

.user-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: rgba(255,255,255,0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 10px;
}

.user-details {
    flex: 1;
}

.user-name {
    font-weight: bold;
    font-size: 0.9rem;
}

.user-role {
    font-size: 0.8rem;
    opacity: 0.8;
}

.user-actions {
    display: flex;
    gap: 10px;
}

.user-actions .btn {
    width: 35px;
    height: 35px;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .sidebar {
        transform: translateX(-100%);
    }
    
    .sidebar.show {
        transform: translateX(0);
    }
    
    .main-content {
        margin-left: 0 !important;
    }
}

/* Main Content Adjustment */
.main-content {
    margin-left: 280px;
    min-height: 100vh;
    transition: all 0.3s ease;
}

@media (max-width: 768px) {
    .main-content {
        margin-left: 0;
    }
}
</style>

<script>
function toggleSidebar() {
    document.querySelector('.sidebar').classList.toggle('show');
}

document.addEventListener('click', function(e) {
    const sidebar = document.querySelector('.sidebar');
    const toggleBtn = document.querySelector('.sidebar-toggle');
    
    if (window.innerWidth <= 768 && 
        !sidebar.contains(e.target) && 
        !toggleBtn.contains(e.target) &&
        sidebar.classList.contains('show')) {
        sidebar.classList.remove('show');
    }
});

window.addEventListener('resize', function() {
    const sidebar = document.querySelector('.sidebar');
    if (window.innerWidth > 768) {
        sidebar.classList.remove('show');
    }
});

document.addEventListener('DOMContentLoaded', function() {
    const currentPath = window.location.pathname;
    const navLinks = document.querySelectorAll('.nav-link');
    
    navLinks.forEach(link => {
        if (link.getAttribute('href') && currentPath.includes(link.getAttribute('href'))) {
            link.classList.add('active');
        }
    });
});
</script>
?>
