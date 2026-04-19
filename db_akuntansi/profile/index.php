<?php
$pageTitle = 'Profil';
require_once '../includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$conn = getDBConnection();

$userId = $_SESSION['user_id'];
$sql = "SELECT nama_lengkap, username, email, peran, status, tanggal_dibuat, terakhir_login
        FROM pengguna
        WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    echo "<div class='alert alert-danger'>User tidak ditemukan.</div>";
    require_once '../includes/footer.php';
    exit;
}
?>

<div class="container py-5">

<?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success text-center">
            Profil berhasil diperbarui.
        </div>
    <?php endif; ?>
    
    <div class="row justify-content-center mb-4">
        <div class="col-md-8 text-center">
            <div class="avatar rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3" style="width:100px; height:100px; font-size:36px;">
                <?= strtoupper($user['nama_lengkap'][0]) ?>
            </div>
            <h2 class="fw-bold"><?= htmlspecialchars($user['nama_lengkap']) ?></h2>
            <p class="text-muted mb-0">@<?= htmlspecialchars($user['username']) ?></p>
            <small class="text-secondary"><?= htmlspecialchars($user['email']) ?></small>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-user-circle me-2"></i>Detail Profil</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center text-md-start">
                        <div class="col-md-6 mb-3">
                            <strong>Nama Lengkap</strong>
                            <p class="mb-0"><?= htmlspecialchars($user['nama_lengkap']) ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Username</strong>
                            <p class="mb-0"><?= htmlspecialchars($user['username']) ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Email</strong>
                            <p class="mb-0"><?= htmlspecialchars($user['email']) ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Peran</strong>
                            <p class="mb-0"><?= ucfirst($user['peran']) ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Status</strong>
                            <p class="mb-0">
                                <?php if($user['status'] == 'aktif'): ?>
                                    <span class="badge bg-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Nonaktif</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Tanggal Dibuat</strong>
                            <p class="mb-0"><?= date('d/m/Y H:i', strtotime($user['tanggal_dibuat'])) ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Terakhir Login</strong>
                            <p class="mb-0"><?= $user['terakhir_login'] ? date('d/m/Y H:i', strtotime($user['terakhir_login'])) : '-' ?></p>
                        </div>
                    </div>
                    <div class="text-center mt-4">
                        <a href="edit.php" class="btn btn-primary">
                            <i class="fas fa-edit me-1"></i> Edit Profil
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.avatar {
    font-weight: 700;
}
</style>

<?php require_once '../includes/footer.php'; ?>
