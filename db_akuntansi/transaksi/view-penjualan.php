<?php

$pageTitle = 'Detail Transaksi Penjualan';
require_once '../includes/header.php';

$conn = getDBConnection();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    setFlashMessage('danger', 'ID transaksi tidak valid');
    redirect('penjualan.php');
}

$sql = "SELECT 
            t.*, 
            p.nama_pelanggan, 
            mu.kode_mata_uang, 
            mu.simbol
        FROM transaksi t
        LEFT JOIN pelanggan p ON t.id_pelanggan = p.id
        LEFT JOIN mata_uang mu ON t.id_mata_uang = mu.id
        WHERE t.id = ? AND t.jenis_transaksi = 'penjualan'";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$transaksi = $stmt->get_result()->fetch_assoc();

if (!$transaksi) {
    setFlashMessage('danger', 'Transaksi tidak ditemukan');
    redirect('penjualan.php');
}

$sqlDetail = "SELECT 
                dt.*, 
                a.kode_akun, 
                a.nama_akun
              FROM detail_transaksi dt
              LEFT JOIN akun_akuntansi a ON dt.id_akun = a.id
              WHERE dt.id_transaksi = ?";

$stmtDetail = $conn->prepare($sqlDetail);
$stmtDetail->bind_param("i", $id);
$stmtDetail->execute();
$details = $stmtDetail->get_result();
?>

<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="mb-0">Detail Transaksi Penjualan</h2>
        <p class="text-muted mb-0">No Transaksi: <strong><?= $transaksi['no_transaksi'] ?></strong></p>
    </div>
    <div>
        <a href="penjualan.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Kembali
        </a>
    </div>
</div>

<div class="card mb-4 fade-in">
    <div class="card-header">
        <h5 class="card-title mb-0">Informasi Transaksi</h5>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <strong>Tanggal</strong><br>
                <?= date('d/m/Y', strtotime($transaksi['tanggal_transaksi'])) ?>
            </div>
            <div class="col-md-4">
                <strong>Pelanggan</strong><br>
                <?= $transaksi['nama_pelanggan'] ?: '-' ?>
            </div>
            <div class="col-md-4">
                <strong>Jenis</strong><br>
                <?= ucfirst($transaksi['jenis_transaksi_ekspor_impor']) ?>
            </div>

            <div class="col-md-4">
                <strong>Mata Uang</strong><br>
                <?= $transaksi['kode_mata_uang'] ?>
            </div>
            <div class="col-md-4">
                <strong>Kurs</strong><br>
                <?= number_format($transaksi['kurs_mata_uang'], 4) ?>
            </div>
            <div class="col-md-4">
                <strong>Status</strong><br>
                <span class="badge bg-<?= $transaksi['status'] == 'posted' ? 'success' : 'warning' ?>">
                    <?= ucfirst($transaksi['status']) ?>
                </span>
            </div>

            <div class="col-md-12">
                <strong>Keterangan</strong><br>
                <?= $transaksi['keterangan'] ?: '-' ?>
            </div>
        </div>
    </div>
</div>

<div class="card fade-in">
    <div class="card-header">
        <h5 class="card-title mb-0">Detail Akun</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Akun</th>
                        <th>Keterangan</th>
                        <th class="text-end">Jumlah</th>
                        <th>Tipe</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($details->num_rows > 0): ?>
                        <?php while ($d = $details->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?= $d['kode_akun'] ?> - <?= $d['nama_akun'] ?>
                                </td>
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
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted">
                                Tidak ada detail transaksi
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="text-end mt-3">
            <h5>
                Total:
                <strong>
                    <?= formatCurrency($transaksi['total_transaksi'], $transaksi['kode_mata_uang']) ?>
                </strong>
            </h5>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
