<?php
$pageTitle = 'Detail Penerimaan Kas';
require_once '../includes/header.php';

$conn = getDBConnection();

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    setFlashMessage('error', 'ID transaksi tidak valid');
    redirect('penerimaan-kas.php');
}

$sql = "SELECT t.*, mu.kode_mata_uang, mu.simbol
        FROM transaksi t
        LEFT JOIN mata_uang mu ON t.id_mata_uang = mu.id
        WHERE t.id = ? AND t.jenis_transaksi = 'penerimaan_kas'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$transaksi = $stmt->get_result()->fetch_assoc();

if (!$transaksi) {
    setFlashMessage('error', 'Transaksi tidak ditemukan');
    redirect('penerimaan-kas.php');
}

$sql = "SELECT d.*, a.kode_akun, a.nama_akun
        FROM detail_transaksi d
        JOIN akun_akuntansi a ON d.id_akun = a.id
        WHERE d.id_transaksi = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$details = $stmt->get_result();
?>

<div class="card fade-in">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-money-bill-wave me-2"></i>
            Detail Penerimaan Kas
        </h5>
    </div>
    <div class="card-body">

        <div class="row mb-3">
            <div class="col-md-4"><strong>No Transaksi</strong></div>
            <div class="col-md-8"><?= $transaksi['no_transaksi'] ?></div>
        </div>

        <div class="row mb-3">
            <div class="col-md-4"><strong>Tanggal</strong></div>
            <div class="col-md-8"><?= date('d/m/Y', strtotime($transaksi['tanggal_transaksi'])) ?></div>
        </div>

        <div class="row mb-3">
            <div class="col-md-4"><strong>Mata Uang</strong></div>
            <div class="col-md-8"><?= $transaksi['kode_mata_uang'] ?></div>
        </div>

        <div class="row mb-3">
            <div class="col-md-4"><strong>Total</strong></div>
            <div class="col-md-8">
                <?= formatCurrency($transaksi['total_transaksi'], $transaksi['kode_mata_uang']) ?>
            </div>
        </div>

        <hr>

        <h6>Detail Akun</h6>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead class="table-light">
                    <tr>
                        <th>Akun</th>
                        <th>Keterangan</th>
                        <th>Debit</th>
                        <th>Kredit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($d = $details->fetch_assoc()): ?>
                        <tr>
                            <td><?= $d['kode_akun'] ?> - <?= $d['nama_akun'] ?></td>
                            <td><?= $d['keterangan'] ?></td>
                            <td class="text-end">
                                <?= $d['tipe'] === 'debit'
                                    ? formatCurrency($d['jumlah'], $transaksi['kode_mata_uang'])
                                    : '-' ?>
                            </td>
                            <td class="text-end">
                                <?= $d['tipe'] === 'kredit'
                                    ? formatCurrency($d['jumlah'], $transaksi['kode_mata_uang'])
                                    : '-' ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            <a href="penerimaan-kas.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Kembali
            </a>
        </div>

    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
