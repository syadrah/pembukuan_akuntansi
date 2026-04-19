<?php
$pageTitle = 'Pembayaran Hutang';
require_once '../includes/header.php';
require_once '../includes/export.php';

$conn = getDBConnection();

$tanggalMulai = sanitize($_GET['tanggal_mulai'] ?? date('Y-m-01'));
$tanggalSelesai = sanitize($_GET['tanggal_selesai'] ?? date('Y-m-t'));

$hutangList = $conn->query("SELECT h.id, h.no_hutang, p.nama_pemasok
                            FROM hutang h
                            JOIN pemasok p ON h.id_pemasok = p.id
                            ORDER BY p.nama_pemasok");

$bayarHutangData = [];
$totalBayar = 0;

$sql = "SELECT ph.*, h.no_hutang, p.nama_pemasok
        FROM pembayaran_hutang ph
        JOIN hutang h ON ph.id_hutang = h.id
        JOIN pemasok p ON h.id_pemasok = p.id
        WHERE ph.tanggal_pembayaran BETWEEN ? AND ?
        ORDER BY ph.tanggal_pembayaran DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $tanggalMulai, $tanggalSelesai);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $bayarHutangData[] = $row;
    $totalBayar += $row['jumlah_bayar'];
}

if (isset($_GET['export'])) {
    $filename = "pembayaran-hutang-{$tanggalMulai}-{$tanggalSelesai}";
    if ($_GET['export'] === 'csv') {
        exportToCSV($bayarHutangData, $filename, ['No Pembayaran','No Hutang','Pemasok','Tanggal Bayar','Jumlah','Keterangan']);
    } else {
        exportToExcel($bayarHutangData, $filename, ['No Pembayaran','No Hutang','Pemasok','Tanggal Bayar','Jumlah','Keterangan']);
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Pembayaran Hutang</h2>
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
    <div class="card-header">Daftar Pembayaran Hutang</div>
    <div class="card-body table-responsive">
        <table class="table table-hover">
            <thead class="table-light">
                <tr>
                    <th>No Pembayaran</th>
                    <th>No Hutang</th>
                    <th>Pemasok</th>
                    <th>Tanggal Bayar</th>
                    <th class="text-end">Jumlah</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($bayarHutangData)): ?>
                    <?php foreach ($bayarHutangData as $row): ?>
                        <tr>
                            <td><?= $row['no_pembayaran'] ?></td>
                            <td><?= $row['no_hutang'] ?></td>
                            <td><?= $row['nama_pemasok'] ?></td>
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
                        <td colspan="6" class="text-center text-muted">Tidak ada pembayaran hutang pada periode ini</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
