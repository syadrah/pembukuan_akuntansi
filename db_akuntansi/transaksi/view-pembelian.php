<?php
$pageTitle = 'Detail Transaksi Pembelian';
require_once '../includes/header.php';

$conn = getDBConnection();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    setFlashMessage('danger', 'ID transaksi tidak valid');
    redirect('pembelian.php');
}

$sql = "SELECT 
            t.*, 
            p.nama_pemasok, 
            mu.kode_mata_uang, 
            mu.simbol
        FROM transaksi t
        LEFT JOIN pemasok p ON t.id_pemasok = p.id
        LEFT JOIN mata_uang mu ON t.id_mata_uang = mu.id
        WHERE t.id = ? AND t.jenis_transaksi = 'pembelian'";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$transaksi = $stmt->get_result()->fetch_assoc();

if (!$transaksi) {
    setFlashMessage('danger', 'Transaksi pembelian tidak ditemukan');
    redirect('pembelian.php');
}

$sqlDetail = "SELECT 
                dt.*, 
                a.kode_akun, 
                a.nama_akun,
                b.nama_barang
              FROM detail_transaksi dt
              LEFT JOIN akun_akuntansi a ON dt.id_akun = a.id
              LEFT JOIN barang b ON dt.id_barang = b.id
              WHERE dt.id_transaksi = ?";

$stmtDetail = $conn->prepare($sqlDetail);
$stmtDetail->bind_param("i", $id);
$stmtDetail->execute();
$details = $stmtDetail->get_result();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0">Detail Pembelian</h2>
        <p class="text-muted mb-0">No Transaksi: <strong><?= $transaksi['no_transaksi'] ?></strong></p>
    </div>
    <a href="pembelian.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Kembali
    </a>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <strong>Tanggal</strong><br>
                <?= date('d/m/Y', strtotime($transaksi['tanggal_transaksi'])) ?>
            </div>
            <div class="col-md-4">
                <strong>Pemasok</strong><br>
                <?= $transaksi['nama_pemasok'] ?: '-' ?>
            </div>
            <div class="col-md-4">
                <strong>Status</strong><br>
                <span class="badge bg-<?= $transaksi['status'] == 'posted' ? 'success' : 'warning' ?>">
                    <?= ucfirst($transaksi['status']) ?>
                </span>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Detail Akun</h5>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Akun</th>
                    <th>Barang</th>
                    <th>Keterangan</th>
                    <th class="text-end">Jumlah</th>
                    <th>Tipe</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($d = $details->fetch_assoc()): ?>
                    <tr>
                        <td><?= $d['kode_akun'] ?> - <?= $d['nama_akun'] ?></td>
                        <td><?= $d['nama_barang'] ?: '-' ?></td>
                        <td><?= $d['keterangan'] ?: '-' ?></td>
                        <td class="text-end">
                            <?= formatCurrency($d['jumlah'], $transaksi['kode_mata_uang']) ?>
                        </td>
                        <td>
                            <span class="badge bg-<?= $d['tipe'] == 'debit' ? 'success' : 'primary' ?>">
                                <?= ucfirst($d['tipe']) ?>
                            </span>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div class="text-end mt-3">
            <h5>
                Total:
                <strong><?= formatCurrency($transaksi['total_transaksi'], $transaksi['kode_mata_uang']) ?></strong>
            </h5>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
