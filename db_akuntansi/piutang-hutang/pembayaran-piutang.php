<?php
$pageTitle = 'Pembayaran Piutang';
require_once '../includes/header.php';
require_once '../includes/export.php';

$conn = getDBConnection();

$tanggalMulai = sanitize($_GET['tanggal_mulai'] ?? date('Y-m-01'));
$tanggalSelesai = sanitize($_GET['tanggal_selesai'] ?? date('Y-m-t'));

$piutangList = $conn->query("SELECT p.id, p.no_piutang, pel.nama_pelanggan
                             FROM piutang p
                             JOIN pelanggan pel ON p.id_pelanggan = pel.id
                             ORDER BY pel.nama_pelanggan");

$bayarPiutangData = [];
$totalBayar = 0;

$sql = "SELECT pp.*, p.no_piutang, pel.nama_pelanggan
        FROM pembayaran_piutang pp
        JOIN piutang p ON pp.id_piutang = p.id
        JOIN pelanggan pel ON p.id_pelanggan = pel.id
        WHERE pp.tanggal_pembayaran BETWEEN ? AND ?
        ORDER BY pp.tanggal_pembayaran DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $tanggalMulai, $tanggalSelesai);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $bayarPiutangData[] = $row;
    $totalBayar += $row['jumlah_bayar'];
}

if (isset($_GET['export'])) {
    $filename = "pembayaran-piutang-{$tanggalMulai}-{$tanggalSelesai}";
    if ($_GET['export'] === 'csv') {
        exportToCSV($bayarPiutangData, $filename, ['No Pembayaran','No Piutang','Pelanggan','Tanggal Bayar','Jumlah','Keterangan']);
    } else {
        exportToExcel($bayarPiutangData, $filename, ['No Pembayaran','No Piutang','Pelanggan','Tanggal Bayar','Jumlah','Keterangan']);
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Pembayaran Piutang</h2>
    <div>
        <a href="?tanggal_mulai=<?= $tanggalMulai ?>&tanggal_selesai=<?= $tanggalSelesai ?>&export=excel" class="btn btn-outline-primary">Export Excel</a>
        <a href="?tanggal_mulai=<?= $tanggalMulai ?>&tanggal_selesai=<?= $tanggalSelesai ?>&export=csv" class="btn btn-outline-success">Export CSV</a>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">Filter</div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label for="tanggal_mulai">Tanggal Mulai</label>
                <input type="date" class="form-control" id="tanggal_mulai" name="tanggal_mulai" value="<?= $tanggalMulai ?>">
            </div>
            <div class="col-md-3">
                <label for="tanggal_selesai">Tanggal Selesai</label>
                <input type="date" class="form-control" id="tanggal_selesai" name="tanggal_selesai" value="<?= $tanggalSelesai ?>">
            </div>
            <div class="col-md-3 align-self-end">
                <button type="submit" class="btn btn-primary">Tampilkan</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">Daftar Pembayaran Piutang</div>
    <div class="card-body table-responsive">
        <table class="table table-hover">
            <thead class="table-light">
                <tr>
                    <th>No Pembayaran</th>
                    <th>No Piutang</th>
                    <th>Pelanggan</th>
                    <th>Tanggal Bayar</th>
                    <th class="text-end">Jumlah</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($bayarPiutangData)): ?>
                    <?php foreach ($bayarPiutangData as $row): ?>
                        <tr>
                            <td><?= $row['no_pembayaran'] ?></td>
                            <td><?= $row['no_piutang'] ?></td>
                            <td><?= $row['nama_pelanggan'] ?></td>
                            <td><?= date('d/m/Y', strtotime($row['tanggal_pembayaran'])) ?></td>
                            <td class="text-end"><?= formatCurrency($row['jumlah_bayar']) ?></td>
                            <td><?= $row['keterangan'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="table-primary fw-bold">
                        <td colspan="4">TOTAL</td>
                        <td class="text-end"><?= formatCurrency($totalBayar) ?></td>
                        <td></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted">Tidak ada pembayaran piutang pada periode ini</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
