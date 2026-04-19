<?php
$pageTitle = 'Edit Jurnal';
require_once '../includes/header.php';

$conn = getDBConnection();

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    echo "<div class='alert alert-danger'>ID tidak valid</div>";
    require_once '../includes/footer.php';
    exit;
}

$stmt = $conn->prepare("SELECT * FROM jurnal_umum WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$jurnal = $stmt->get_result()->fetch_assoc();

if (!$jurnal) {
    echo "<div class='alert alert-danger'>Jurnal tidak ditemukan</div>";
    require_once '../includes/footer.php';
    exit;
}
?>

<div class="container mt-4">
    <h3>Edit Jurnal</h3>

    <form method="POST">
        <div class="mb-3">
            <label>No Jurnal</label>
            <input type="text" class="form-control" value="<?= $jurnal['no_jurnal'] ?>" readonly>
        </div>

        <div class="mb-3">
            <label>Tanggal</label>
            <input type="date" name="tanggal_jurnal" class="form-control" value="<?= $jurnal['tanggal_jurnal'] ?>">
        </div>

        <div class="mb-3">
            <label>Keterangan</label>
            <textarea name="keterangan" class="form-control"><?= $jurnal['keterangan'] ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Simpan</button>
        <a href="jurnal-umum.php" class="btn btn-secondary">Kembali</a>
    </form>
</div>

<?php
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tanggal = $_POST['tanggal_jurnal'];
    $keterangan = $_POST['keterangan'];

    $stmt = $conn->prepare("UPDATE jurnal_umum SET tanggal_jurnal=?, keterangan=? WHERE id=?");
    $stmt->bind_param("ssi", $tanggal, $keterangan, $id);
    $stmt->execute();

    echo "<script>alert('Berhasil diupdate'); window.location='jurnal-umum.php';</script>";
}
?>

<?php require_once '../includes/footer.php'; ?>