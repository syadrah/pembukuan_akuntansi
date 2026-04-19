<?php
$pageTitle = 'Detail Pemasok';
require_once '../includes/header.php';

$conn = getDBConnection();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    setFlashMessage('danger', 'ID pemasok tidak valid');
    redirect('pemasok.php');
}

$sql = "SELECT * FROM pemasok WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$pemasok = $stmt->get_result()->fetch_assoc();

if (!$pemasok) {
    setFlashMessage('danger', 'Pemasok tidak ditemukan');
    redirect('pemasok.php');
}

$sqlTrans = "SELECT t.*, mu.kode_mata_uang, mu.simbol 
             FROM transaksi t
             LEFT JOIN mata_uang mu ON t.id_mata_uang = mu.id
             WHERE t.id_pemasok = ?
             ORDER BY t.tanggal_transaksi DESC";
$stmtTrans = $conn->prepare($sqlTrans);
$stmtTrans->bind_param("i", $id);
$stmtTrans->execute();
$transaksiPemasok = $stmtTrans->get_result();
?>

<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="mb-0">Detail Pemasok</h2>
        <p class="text-muted mb-0"><?= $pemasok['nama_pemasok'] ?></p>
    </div>
    <div>
        <a href="pemasok.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Kembali
        </a>
    </div>
</div>

<div class="card mb-4 fade-in">
    <div class="card-header">
        <h5 class="card-title mb-0">Informasi Pemasok</h5>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <strong>Kode Pemasok</strong><br>
                <?= $pemasok['kode_pemasok'] ?>
            </div>
            <div class="col-md-4">
                <strong>Kontak Person</strong><br>
                <?= $pemasok['kontak_person'] ?: '-' ?>
            </div>
            <div class="col-md-4">
                <strong>Telepon</strong><br>
                <?= $pemasok['telepon'] ?: '-' ?>
            </div>
            <div class="col-md-4">
                <strong>Email</strong><br>
                <?= $pemasok['email'] ?: '-' ?>
            </div>
            <div class="col-md-8">
                <strong>Alamat</strong><br>
                <?= $pemasok['alamat'] ?: '-' ?> 
                <?= $pemasok['kota'] ? ", ".$pemasok['kota'] : '' ?>
                <?= $pemasok['provinsi'] ? ", ".$pemasok['provinsi'] : '' ?>
                <?= $pemasok['negara'] ? ", ".$pemasok['negara'] : '' ?>
            </div>
            <div class="col-md-4">
                <strong>Status</strong><br>
                <span class="badge bg-<?= $pemasok['status'] == 'aktif' ? 'success' : 'secondary' ?>">
                    <?= ucfirst($pemasok['status']) ?>
                </span>
            </div>
        </div>
    </div>
</div>

<div class="card fade-in">
    <div class="card-header">
        <h5 class="card-title mb-0">Transaksi Pemasok</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>No Transaksi</th>
                        <th>Tanggal</th>
                        <th>Jenis</th>
                        <th>Mata Uang</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($transaksiPemasok->num_rows > 0): ?>
                        <?php while ($t = $transaksiPemasok->fetch_assoc()): ?>
                            <tr>
                                <td><?= $t['no_transaksi'] ?></td>
                                <td><?= date('d/m/Y', strtotime($t['tanggal_transaksi'])) ?></td>
                                <td><?= ucfirst(str_replace('_',' ',$t['jenis_transaksi'])) ?></td>
                                <td><?= $t['simbol'] ?: '-' ?></td>
                                <td class="text-end"><?= formatCurrency($t['total_transaksi'], $t['kode_mata_uang']) ?></td>
                                <td>
                                    <span class="badge bg-<?= $t['status'] == 'posted' ? 'success' : 'warning' ?>">
                                        <?= ucfirst($t['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <a class="btn btn-sm btn-outline-primary" href="view.php?id=<?= $t['id'] ?>">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">Belum ada transaksi</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>