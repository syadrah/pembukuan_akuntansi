<?php
$pageTitle = 'Edit Profil';
require_once '../includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$conn = getDBConnection();

$userId = $_SESSION['user_id'];
$sql = "SELECT id, nama_lengkap, username, email, peran, status FROM pengguna WHERE id = ?";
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
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $nama = trim($_POST['nama_lengkap']);
    $email = trim($_POST['email']);

    $checkUser = $conn->prepare("SELECT id FROM pengguna WHERE username = ? AND id != ?");
    $checkUser->bind_param("si", $username, $userId);
    $checkUser->execute();
    $resUser = $checkUser->get_result();
    if ($resUser->num_rows > 0) {
        $errors[] = "Username sudah digunakan oleh user lain.";
    }

    $checkEmail = $conn->prepare("SELECT id FROM pengguna WHERE email = ? AND id != ?");
    $checkEmail->bind_param("si", $email, $userId);
    $checkEmail->execute();
    $resEmail = $checkEmail->get_result();
    if ($resEmail->num_rows > 0) {
        $errors[] = "Email sudah digunakan oleh user lain.";
    }

    if (empty($errors)) {
        $update = $conn->prepare("UPDATE pengguna SET username = ?, nama_lengkap = ?, email = ? WHERE id = ?");
        $update->bind_param("sssi", $username, $nama, $email, $userId);

    if ($update->execute()) {
        header("Location: index.php?updated=1");
        exit;
    } else {
            $errors[] = "Gagal memperbarui profil.";
        }
    }
}
?>

<div class="container fade-in py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-user-edit me-2"></i>Edit Profil</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" name="nama_lengkap" value="<?= htmlspecialchars($user['nama_lengkap']) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Simpan Perubahan
                        </button>
                        <a href="index.php" class="btn btn-secondary ms-2">Batal</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
