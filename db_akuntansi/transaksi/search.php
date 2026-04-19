<?php
$pageTitle = 'Hasil Pencarian';
require_once '../includes/header.php';

$conn = getDBConnection();

$keyword = isset($_GET['q']) ? trim($_GET['q']) : '';

$results = [];

if ($keyword !== '') {
    $keywordEscaped = $conn->real_escape_string($keyword);

    $sql = "SELECT t.*, p.nama_pelanggan, pm.nama_pemasok, mu.kode_mata_uang, mu.simbol
            FROM transaksi t
            LEFT JOIN pelanggan p ON t.id_pelanggan = p.id
            LEFT JOIN pemasok pm ON t.id_pemasok = pm.id
            LEFT JOIN mata_uang mu ON t.id_mata_uang = mu.id
            WHERE t.no_transaksi LIKE '%$keywordEscaped%'
               OR p.nama_pelanggan LIKE '%$keywordEscaped%'
               OR pm.nama_pemasok LIKE '%$keywordEscaped%'
            ORDER BY t.tanggal_transaksi DESC, t.id DESC
            LIMIT 50";

    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $results[] = $row;
        }
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="mb-0">Hasil Pencarian</h2>
        <p class="text-muted mb-0">Keyword: <strong><?= htmlspecialchars($keyword) ?></strong></p>
    </div>
    <div>
        <a href="../dashboard/" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Dashboard
        </a>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card fade-in">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>No. Transaksi</th>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>Pelanggan/Pemasok</th>
                                <th>Mata Uang</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($results)): ?>
                                <?php foreach ($results as $trans): ?>
                                    <tr>
                                        <td><strong><?= $trans['no_transaksi'] ?></strong></td>
                                        <td><?= date('d/m/Y', strtotime($trans['tanggal_transaksi'])) ?></td>
                                        <td>
                                            <span class="badge bg-<?= getTransactionTypeBadge($trans['jenis_transaksi']) ?>">
                                                <?= ucfirst(str_replace('_', ' ', $trans['jenis_transaksi'])) ?>
                                            </span>
                                        </td>
                                        <td><?= $trans['nama_pelanggan'] ?: $trans['nama_pemasok'] ?: '-' ?></td>
                                        <td><?= $trans['simbol'] ?></td>
                                        <td class="text-end"><?= formatCurrency($trans['total_transaksi'], $trans['kode_mata_uang']) ?></td>
                                        <td>
                                            <span class="badge bg-<?= $trans['status'] == 'posted' ? 'success' : 'warning' ?>">
                                                <?= ucfirst($trans['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary" 
                                                    onclick="viewTransaction('<?= $trans['jenis_transaksi'] ?>', <?= $trans['id'] ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted">Tidak ada hasil ditemukan</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
function getTransactionTypeBadge($type) {
    $badges = [
        'penjualan' => 'success',
        'pembelian' => 'danger',
        'penerimaan_kas' => 'info',
        'pengeluaran_kas' => 'warning',
        'penyesuaian' => 'secondary'
    ];
    return $badges[$type] ?? 'primary';
}
?>

<script>
// View transaction detail
function viewTransaction(jenis, id) {
    let file = '';
    switch(jenis) {
        case 'penjualan':
            file = 'view-penjualan.php';
            break;
        case 'pembelian':
            file = 'view-pembelian.php';
            break;
        case 'penerimaan_kas':
            file = 'view-penerimaan.php';
            break;
        case 'pengeluaran_kas':
            file = 'view-pengeluaran.php';
            break;
        default:
            alert('Jenis transaksi tidak dikenal!');
            return;
    }
    window.location.href = `../transaksi/${file}?id=${id}`;
}
</script>

<?php require_once '../includes/footer.php'; ?>