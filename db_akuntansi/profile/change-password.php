<?php
$pageTitle = 'Ubah Password';
require_once '../includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$conn = getDBConnection();
$userId = $_SESSION['user_id'];

$sql = "SELECT password_hash, nama_lengkap FROM pengguna WHERE id = ?";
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

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oldPassword = $_POST['old_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($oldPassword === '' || $newPassword === '' || $confirmPassword === '') {
        $errors[] = "Semua kolom wajib diisi.";
    } elseif (!password_verify($oldPassword, $user['password_hash'])) {
        $errors[] = "Password lama tidak cocok.";
    } elseif ($newPassword !== $confirmPassword) {
        $errors[] = "Konfirmasi password baru tidak cocok.";
    } elseif (strlen($newPassword) < 6) {
        $errors[] = "Password baru minimal 6 karakter.";
    }

    if (empty($errors)) {
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $updateSql = "UPDATE pengguna SET password_hash = ? WHERE id = ?";
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param("si", $newHash, $userId);
        if ($updateStmt->execute()) {
            $success = true;
        } else {
            $errors[] = "Gagal memperbarui password. Silakan coba lagi.";
        }
    }
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">

            <div class="text-center mb-4">
                <div class="avatar rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3" style="width:100px; height:100px; font-size:36px;">
                    <?= strtoupper($user['nama_lengkap'][0]) ?>
                </div>
                <h2 class="fw-bold"><?= htmlspecialchars($user['nama_lengkap']) ?></h2>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success text-center">Password berhasil diubah.</div>
            <?php elseif (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $e): ?>
                            <li><?= htmlspecialchars($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-key me-2"></i>Ubah Password</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label for="old_password" class="form-label">Password Lama</label>
                            <input type="password" class="form-control" id="old_password" name="old_password" required>
                        </div>
                        <div class="mb-3">
                            <label for="new_password" class="form-label">Password Baru</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" required>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Konfirmasi Password Baru</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="index.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-1"></i> Batal
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Simpan Password
                            </button>
                        </div>
                    </form>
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
