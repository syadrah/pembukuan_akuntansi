<?php

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

require_once 'menu.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Sistem Akuntansi' ?> - <?= getSetting('nama_perusahaan', 'PLANET') ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <link href="../assets/css/style.css" rel="stylesheet">
    
    <link rel="icon" type="image/x-icon" href="../assets/images/favicon.ico">
    
    <meta name="description" content="Sistem Akuntansi Professional untuk Perusahaan Ekspor Impor">
    <meta name="author" content="PLANET">
    <meta name="keywords" content="akuntansi, ekspor, impor, sistem akuntansi, multi mata uang">
    
    <meta name="csrf-token" content="<?= generateCSRFToken() ?>">
</head>
<body>
    <button class="sidebar-toggle d-md-none" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>
    
    <?php include 'menu.php'; ?>
    
    <main class="main-content">
        <header class="top-bar">
            <div class="container-fluid">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <div class="page-title">
                            <h4><?= $pageTitle ?? 'Dashboard' ?></h4>
                            <nav aria-label="breadcrumb">
                                <ol class="breadcrumb">
                                    <li class="breadcrumb-item">
                                        <a href="../dashboard/">
                                            <i class="fas fa-home"></i>
                                        </a>
                                    </li>
                                    <?php
                                    $currentPath = dirname($_SERVER['PHP_SELF']);
                                    $pathParts = explode('/', trim($currentPath, '/'));
                                    $breadcrumbPath = '';
                                    
                                    foreach ($pathParts as $part) {
                                        if ($part && $part !== '.') {
                                            $breadcrumbPath .= '/' . $part;
                                            $displayName = match($part) {
                                                'transaksi' => 'Transaksi',
                                                'akuntansi' => 'Akuntansi',
                                                'laporan' => 'Laporan',
                                                'master' => 'Master Data',
                                                'config' => 'Pengaturan',
                                                'pengaturan' => 'Pengaturan',
                                                'system' => 'System',
                                                'auth' => 'Autentikasi',
                                                'dashboard' => 'Dashboard',
                                                default => ucfirst($part)
                                            };
                                            echo '<li class="breadcrumb-item"><a href="' . $breadcrumbPath . '/">' . $displayName . '</a></li>';
                                        }
                                    }
                                    ?>
                                    <li class="breadcrumb-item active" aria-current="page">
                                        <?= $pageTitle ?? 'Dashboard' ?>
                                    </li>
                                </ol>
                            </nav>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="top-bar-actions">
                            <div class="dropdown">
                                <button class="btn btn-outline-light dropdown-toggle" type="button" id="notificationDropdown" data-bs-toggle="dropdown">
                                    <i class="fas fa-bell"></i>
                                    <span class="badge bg-danger">3</span>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><h6 class="dropdown-header">Notifikasi</h6></li>
                                    <li><a class="dropdown-item" href="#">
                                        <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                                        3 transaksi pending approval
                                    </a></li>
                                    <li><a class="dropdown-item" href="#">
                                        <i class="fas fa-info-circle text-info me-2"></i>
                                        Kurs USD updated
                                    </a></li>
                                    <li><a class="dropdown-item" href="#">
                                        <i class="fas fa-check-circle text-success me-2"></i>
                                        Backup berhasil
                                    </a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item text-center" href="#">Lihat Semua</a></li>
                                </ul>
                            </div>
                            
                            <div class="dropdown">
                                <button class="btn btn-outline-light dropdown-toggle" type="button" id="quickActionDropdown" data-bs-toggle="dropdown">
                                    <i class="fas fa-plus"></i>
                                    Quick Action
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="../transaksi/penjualan.php">
                                        <i class="fas fa-shopping-cart me-2"></i>
                                        Transaksi Penjualan
                                    </a></li>
                                    <li><a class="dropdown-item" href="../transaksi/pembelian.php">
                                        <i class="fas fa-shopping-bag me-2"></i>
                                        Transaksi Pembelian
                                    </a></li>
                                    <li><a class="dropdown-item" href="../akuntansi/jurnal-umum.php">
                                        <i class="fas fa-book me-2"></i>
                                        Jurnal Umum
                                    </a></li>
                                    <li><a class="dropdown-item" href="../transaksi/penerimaan-kas.php">
                                        <i class="fas fa-arrow-down me-2"></i>
                                        Penerimaan Kas
                                    </a></li>
                                    <li><a class="dropdown-item" href="../transaksi/pengeluaran-kas.php">
                                        <i class="fas fa-arrow-up me-2"></i>
                                        Pengeluaran Kas
                                    </a></li>
                                </ul>
                            </div>
                            
                            <div class="dropdown">
                                <button class="btn btn-outline-light dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown">
                                    <i class="fas fa-user"></i>
                                    <?= $_SESSION['nama_lengkap'] ?? 'User' ?>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><h6 class="dropdown-header">Akun Saya</h6></li>
                                    <li><a class="dropdown-item" href="../pengaturan/profil.php">
                                        <i class="fas fa-user-edit me-2"></i>
                                        Edit Profil
                                    </a></li>
                                    <li><a class="dropdown-item" href="../pengaturan/password.php">
                                        <i class="fas fa-key me-2"></i>
                                        Ubah Password
                                    </a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="../logout.php">
                                        <i class="fas fa-sign-out-alt me-2"></i>
                                        Logout
                                    </a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </header>
        
        <div class="page-content">
            <div class="container-fluid">
                <?php include $contentFile ?? '../dashboard/index.php'; ?>
            </div>
        </div>
        
        <footer class="main-footer">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-6">
                        <p class="mb-0">
                            &copy; <?= date('Y') ?> <?= getSetting('nama_perusahaan', 'PLANET') ?>. 
                            All rights reserved.
                        </p>
                    </div>
                    <div class="col-md-6 text-end">
                        <p class="mb-0">
                            Sistem Akuntansi v1.0 | 
                            <a href="#" class="text-decoration-none">Bantuan</a> | 
                            <a href="#" class="text-decoration-none">FAQ</a>
                        </p>
                    </div>
                </div>
            </div>
        </footer>
    </main>
    
    <div id="loadingOverlay" class="loading-overlay">
        <div class="loading-spinner">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2">Memuat...</p>
        </div>
    </div>
    
    <div class="toast-container position-fixed top-0 end-0 p-3" id="toastContainer"></div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    
    <script src="../assets/js/app.js"></script>
    
    <?php if (isset($pageScript)): ?>
        <script><?= $pageScript ?></script>
    <?php endif; ?>
</body>
</html>

<?php
function showLoading() {
    echo '<script>document.getElementById("loadingOverlay").style.display = "flex";</script>';
}

function hideLoading() {
    echo '<script>document.getElementById("loadingOverlay").style.display = "none";</script>';
}

function showToast($message, $type = 'info') {
    $toastId = 'toast_' . uniqid();
    $toastHtml = "
        <div id=\"$toastId\" class=\"toast align-items-center text-white bg-$type border-0\" role=\"alert\" aria-live=\"assertive\" aria-atomic=\"true\">
            <div class=\"d-flex\">
                <div class=\"toast-body\">
                    $message
                </div>
                <button type=\"button\" class=\"btn-close btn-close-white me-2 m-auto\" data-bs-dismiss=\"toast\" aria-label=\"Close\"></button>
            </div>
        </div>
    ";
    echo "<script>document.getElementById('toastContainer').insertAdjacentHTML('beforeend', '$toastHtml'); new bootstrap.Toast(document.getElementById('$toastId')).show();</script>";
}
?>
