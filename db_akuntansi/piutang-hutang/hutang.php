<?php
$pageTitle = 'Hutang';
require_once '../includes/header.php';
require_once '../includes/export.php';

$conn = getDBConnection();

$tanggalMulai = sanitize($_GET['tanggal_mulai'] ?? date('Y-m-01'));
$tanggalSelesai = sanitize($_GET['tanggal_selesai'] ?? date('Y-m-t'));

$pemasokList = $conn->query("SELECT * FROM pemasok ORDER BY nama_pemasok");

$hutangData = [];
$totalHutang = 0;
$totalBayar = 0;
$totalSisa = 0;

$sql = "SELECT h.*, p.nama_pemasok
        FROM hutang h
        JOIN pemasok p ON h.id_pemasok = p.id
        ORDER BY p.nama_pemasok";

$result = $conn->query($sql);

while ($row = $result->fetch_assoc()) {
    $hutangData[] = $row;
    $totalHutang += $row['jumlah_hutang'];
    $totalBayar += $row['jumlah_bayar'];
    $totalSisa += $row['sisa_hutang'];
}

if (isset($_GET['export'])) {
    $filename = "hutang-{$tanggalMulai}-{$tanggalSelesai}";
    if ($_GET['export'] === 'csv') {
        exportToCSV($hutangData, $filename, ['No Hutang','Pemasok','Jumlah','Bayar','Sisa','Jatuh Tempo','Status']);
    } else {
        exportToExcel($hutangData, $filename, ['No Hutang','Pemasok','Jumlah','Bayar','Sisa','Jatuh Tempo','Status']);
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Hutang</h2>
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
    <div class="card-header">Daftar Hutang</div>
    <div class="card-body table-responsive">
        <table class="table table-hover">
            <thead class="table-light">
                <tr>
                    <th>No Hutang</th>
                    <th>Pemasok</th>
                    <th class="text-end">Jumlah</th>
                    <th class="text-end">Bayar</th>
                    <th class="text-end">Sisa</th>
                    <th>Tanggal Jatuh Tempo</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($hutangData)): ?>
                    <?php foreach ($hutangData as $row): ?>
                        <tr>
                            <td><?= $row['no_hutang'] ?></td>
                            <td><?= $row['nama_pemasok'] ?></td>
                            <td class="text-end"><?= formatCurrency($row['jumlah_hutang']) ?></td>
                            <td class="text-end"><?= formatCurrency($row['jumlah_bayar']) ?></td>
                            <td class="text-end"><?= formatCurrency($row['sisa_hutang']) ?></td>
                            <td><?= date('d/m/Y', strtotime($row['tanggal_jatuh_tempo'])) ?></td>
                            <td><?= ucfirst(str_replace('_', ' ', $row['status'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="table-primary fw-bold">
                        <td colspan="2">TOTAL</td>
                        <td class="text-end"><?= formatCurrency($totalHutang) ?></td>
                        <td class="text-end"><?= formatCurrency($totalBayar) ?></td>
                        <td class="text-end"><?= formatCurrency($totalSisa) ?></td>
                        <td colspan="2"></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted">Tidak ada hutang pada periode ini</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
