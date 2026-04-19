<?php
$pageTitle = 'Detail Pengeluaran Kas';
require_once '../includes/header.php';

$conn = getDBConnection();

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    setFlashMessage('error', 'ID transaksi tidak valid');
    redirect('pengeluaran-kas.php');
}

$sql = "SELECT t.*, mu.kode_mata_uang, mu.simbol
        FROM transaksi t
        LEFT JOIN mata_uang mu ON t.id_mata_uang = mu.id
        WHERE t.id = ? AND t.jenis_transaksi = 'pengeluaran_kas'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$transaksi = $stmt->get_result()->fetch_assoc();

if (!$transaksi) {
    setFlashMessage('error', 'Transaksi tidak ditemukan');
    redirect('pengeluaran-kas.php');
}

$sql = "SELECT dt.*, a.kode_akun, a.nama_akun
        FROM detail_transaksi dt
        JOIN akun_akuntansi a ON dt.id_akun = a.id
        WHERE dt.id_transaksi = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$detail = $stmt->get_result();

$sql = "SELECT ph.*, h.id AS id_hutang, p.nama_pemasok
        FROM pembayaran_hutang ph
        JOIN hutang h ON ph.id_hutang = h.id
        JOIN pemasok p ON h.id_pemasok = p.id
        WHERE ph.id_transaksi = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$pembayaranHutang = $stmt->get_result()->fetch_assoc();
?>

<div class="mb-4">
    <a href="pengeluaran-kas.php" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>Kembali
    </a>
</div>

<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-file-invoice-dollar me-2"></i>Detail Pengeluaran Kas
        </h5>
    </div>
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-4">
                <strong>No. Transaksi</strong><br>
                <?= $transaksi['no_transaksi'] ?>
            </div>
            <div class="col-md-4">
                <strong>Tanggal</strong><br>
                <?= date('d/m/Y', strtotime($transaksi['tanggal_transaksi'])) ?>
            </div>
            <div class="col-md-4">
                <strong>Status</strong><br>
                <span class="badge bg-<?= $transaksi['status'] == 'posted' ? 'success' : 'warning' ?>">
                    <?= ucfirst($transaksi['status']) ?>
                </span>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-md-4">
                <strong>Mata Uang</strong><br>
                <?= $transaksi['kode_mata_uang'] ?> (<?= $transaksi['simbol'] ?>)
            </div>
            <div class="col-md-4">
                <strong>Kurs</strong><br>
                <?= number_format($transaksi['kurs_mata_uang'], 4) ?>
            </div>
            <div class="col-md-4">
                <strong>Total</strong><br>
                <?= formatCurrency($transaksi['total_transaksi'], $transaksi['kode_mata_uang']) ?>
            </div>
        </div>

        <div class="mb-3">
            <strong>Keterangan</strong><br>
            <?= $transaksi['keterangan'] ?: '-' ?>
        </div>

        <div class="mb-3">
            <strong>Dibuat Oleh</strong><br>
            <?= $transaksi['nama_user'] ?? '-' ?>
        </div>
    </div>
</div>

<?php if ($pembayaranHutang): ?>
<div class="card mb-4">
    <div class="card-header">
        <h6 class="mb-0">
            <i class="fas fa-hand-holding-usd me-2"></i>Pembayaran Hutang
        </h6>
    </div>
    <div class="card-body">
        <p><strong>Pemasok:</strong> <?= $pembayaranHutang['nama_pemasok'] ?></p>
        <p><strong>No Pembayaran:</strong> <?= $pembayaranHutang['no_pembayaran'] ?></p>
        <p><strong>Jumlah Bayar:</strong>
            <?= formatCurrency($pembayaranHutang['jumlah_bayar'], $transaksi['kode_mata_uang']) ?>
        </p>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h6 class="mb-0">
            <i class="fas fa-list me-2"></i>Detail Akun
        </h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead class="table-light">
                    <tr>
                        <th>Kode Akun</th>
                        <th>Nama Akun</th>
                        <th>Keterangan</th>
                        <th class="text-end">Debit</th>
                        <th class="text-end">Kredit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $totalDebit = 0;
                    $totalKredit = 0;
                    while ($row = $detail->fetch_assoc()):
                        if ($row['tipe'] == 'debit') {
                            $totalDebit += $row['jumlah'];
                        } else {
                            $totalKredit += $row['jumlah'];
                        }
                    ?>
                    <tr>
                        <td><?= $row['kode_akun'] ?></td>
                        <td><?= $row['nama_akun'] ?></td>
                        <td><?= $row['keterangan'] ?: '-' ?></td>
                        <td class="text-end">
                            <?= $row['tipe'] == 'debit' ? formatCurrency($row['jumlah'], $transaksi['kode_mata_uang']) : '-' ?>
                        </td>
                        <td class="text-end">
                            <?= $row['tipe'] == 'kredit' ? formatCurrency($row['jumlah'], $transaksi['kode_mata_uang']) : '-' ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td colspan="3" class="text-end">Total</td>
                        <td class="text-end"><?= formatCurrency($totalDebit, $transaksi['kode_mata_uang']) ?></td>
                        <td class="text-end"><?= formatCurrency($totalKredit, $transaksi['kode_mata_uang']) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
