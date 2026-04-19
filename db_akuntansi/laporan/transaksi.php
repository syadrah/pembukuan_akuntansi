<?php
$pageTitle = 'Laporan Transaksi';
require_once '../includes/header.php';

$conn = getDBConnection();

$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';

$where = '';
$params = [];
$types = '';

if ($startDate) {
    $where .= ' AND ju.tanggal_jurnal >= ?';
    $params[] = $startDate;
    $types .= 's';
}
if ($endDate) {
    $where .= ' AND ju.tanggal_jurnal <= ?';
    $params[] = $endDate;
    $types .= 's';
}


$sql = "SELECT dj.id, ju.tanggal_jurnal AS tanggal_transaksi, ju.keterangan AS keterangan_jurnal,
               a.kode_akun, a.nama_akun, dj.debit, dj.kredit
        FROM detail_jurnal dj
        JOIN jurnal_umum ju ON dj.id_jurnal = ju.id
        JOIN akun_akuntansi a ON dj.id_akun = a.id
        WHERE 1=1 $where
        ORDER BY ju.tanggal_jurnal DESC";

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$transaksiList = $result->fetch_all(MYSQLI_ASSOC);
?>

<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="mb-0">Laporan Transaksi</h2>
        <p class="text-muted mb-0">Daftar transaksi dengan filter tanggal</p>
    </div>
</div>

<div class="card mb-4 fade-in">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="start_date" class="form-label">Tanggal Mulai</label>
                <input type="date" id="start_date" name="start_date" class="form-control" value="<?= htmlspecialchars($startDate) ?>">
            </div>
            <div class="col-md-3">
                <label for="end_date" class="form-label">Tanggal Akhir</label>
                <input type="date" id="end_date" name="end_date" class="form-control" value="<?= htmlspecialchars($endDate) ?>">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter me-2"></i>Filter
                </button>
                <a href="transaksi.php" class="btn btn-secondary">
                    <i class="fas fa-redo me-2"></i>Reset
                </a>
            </div>
        </form>
    </div>
</div>

<div class="card fade-in">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Daftar Transaksi</h5>
        <div>
            <a href="export_transaksi.php?start_date=<?= $startDate ?>&end_date=<?= $endDate ?>" class="btn btn-success btn-sm">
                <i class="fas fa-file-excel me-2"></i>Export Excel
            </a>
            <a href="export_transaksi_pdf.php?start_date=<?= $startDate ?>&end_date=<?= $endDate ?>" class="btn btn-danger btn-sm">
                <i class="fas fa-file-pdf me-2"></i>Export PDF
            </a>
        </div>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-hover table-striped">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Keterangan</th>
                    <th>Kode Akun</th>
                    <th>Nama Akun</th>
                    <th>Debit</th>
                    <th>Kredit</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$transaksiList): ?>
                    <tr>
                        <td colspan="6" class="text-center">Tidak ada transaksi ditemukan</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transaksiList as $t): ?>
                        <tr>
                            <td><?= htmlspecialchars($t['tanggal_transaksi']) ?></td>
                            <td><?= htmlspecialchars($t['keterangan_jurnal']) ?></td>
                            <td><?= htmlspecialchars($t['kode_akun']) ?></td>
                            <td><?= htmlspecialchars($t['nama_akun']) ?></td>
                            <td><?= number_format($t['debit'], 2, ',', '.') ?></td>
                            <td><?= number_format($t['kredit'], 2, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
