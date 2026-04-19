<?php
$pageTitle = 'Piutang';
require_once '../includes/header.php';
require_once '../includes/export.php';

$conn = getDBConnection();

$tanggalMulai = sanitize($_GET['tanggal_mulai'] ?? date('Y-m-01'));
$tanggalSelesai = sanitize($_GET['tanggal_selesai'] ?? date('Y-m-t'));

$pelangganList = $conn->query("SELECT * FROM pelanggan ORDER BY nama_pelanggan");

$piutangData = [];
$totalPiutang = 0;
$totalBayar = 0;
$totalSisa = 0;

$sql = "SELECT p.*, pel.nama_pelanggan
        FROM piutang p
        JOIN pelanggan pel ON p.id_pelanggan = pel.id
        ORDER BY pel.nama_pelanggan";

$result = $conn->query($sql);


while ($row = $result->fetch_assoc()) {
    $piutangData[] = $row;
    $totalPiutang += $row['jumlah_piutang'];
    $totalBayar += $row['jumlah_bayar'];
    $totalSisa += $row['sisa_piutang'];
}

if (isset($_GET['export'])) {
    $filename = "piutang-{$tanggalMulai}-{$tanggalSelesai}";
    if ($_GET['export'] === 'csv') {
        exportToCSV($piutangData, $filename, ['No Piutang','Pelanggan','Jumlah','Bayar','Sisa','Jatuh Tempo','Status']);
    } else {
        exportToExcel($piutangData, $filename, ['No Piutang','Pelanggan','Jumlah','Bayar','Sisa','Jatuh Tempo','Status']);
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Piutang</h2>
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
    <div class="card-header">Daftar Piutang</div>
    <div class="card-body table-responsive">
        <table class="table table-hover">
            <thead class="table-light">
                <tr>
                    <th>No Piutang</th>
                    <th>Pelanggan</th>
                    <th class="text-end">Jumlah</th>
                    <th class="text-end">Bayar</th>
                    <th class="text-end">Sisa</th>
                    <th>Tanggal Jatuh Tempo</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($piutangData)): ?>
                    <?php foreach ($piutangData as $row): ?>
                        <tr>
                            <td><?= $row['no_piutang'] ?></td>
                            <td><?= $row['pelanggan'] ?></td>
                            <td class="text-end"><?= formatCurrency($row['jumlah_piutang']) ?></td>
                            <td class="text-end"><?= formatCurrency($row['jumlah_bayar']) ?></td>
                            <td class="text-end"><?= formatCurrency($row['sisa_piutang']) ?></td>
                            <td><?= date('d/m/Y', strtotime($row['tanggal_jatuh_tempo'])) ?></td>
                            <td><?= ucfirst($row['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="table-primary fw-bold">
                        <td colspan="2">TOTAL</td>
                        <td class="text-end"><?= formatCurrency($totalPiutang) ?></td>
                        <td class="text-end"><?= formatCurrency($totalBayar) ?></td>
                        <td class="text-end"><?= formatCurrency($totalSisa) ?></td>
                        <td colspan="2"></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted">Tidak ada piutang pada periode ini</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
