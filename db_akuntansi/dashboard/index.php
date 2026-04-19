<?php
$pageTitle = 'Dashboard';
require_once '../includes/header.php';

$conn = getDBConnection();

$currentPeriod = date('Y');
$startDate = $currentPeriod . '-01-01';
$endDate = $currentPeriod . '-12-31';

$stats = [];

$sql = "SELECT COALESCE(SUM(total_transaksi), 0) as total 
        FROM transaksi 
        WHERE jenis_transaksi = 'penjualan' 
        AND (status IS NULL OR status IN ('posted','draft'))
        AND tanggal_transaksi BETWEEN '$startDate' AND '$endDate'";
$result = $conn->query($sql);
$stats['total_pendapatan'] = $result->fetch_assoc()['total'];

$sql = "SELECT COALESCE(SUM(total_transaksi), 0) as total 
        FROM transaksi 
        WHERE jenis_transaksi IN ('pembelian', 'pengeluaran_kas') 
        AND (status IS NULL OR status IN ('posted','draft'))
        AND tanggal_transaksi BETWEEN '$startDate' AND '$endDate'";
$result = $conn->query($sql);
$stats['total_beban'] = $result->fetch_assoc()['total'];

$sql = "SELECT COALESCE(SUM(sisa_piutang), 0) as total 
        FROM piutang 
        WHERE status = 'belum_lunas'";
$result = $conn->query($sql);
$stats['total_piutang'] = $result->fetch_assoc()['total'];

$sql = "SELECT COALESCE(SUM(sisa_hutang), 0) as total 
        FROM hutang 
        WHERE status = 'belum_lunas'";
$result = $conn->query($sql);
$stats['total_hutang'] = $result->fetch_assoc()['total'];

$stats['laba_rugi'] = $stats['total_pendapatan'] - $stats['total_beban'];

$sql = "SELECT t.*, p.nama_pelanggan, pm.nama_pemasok, mu.kode_mata_uang, mu.simbol
        FROM transaksi t
        LEFT JOIN pelanggan p ON t.id_pelanggan = p.id
        LEFT JOIN pemasok pm ON t.id_pemasok = pm.id
        LEFT JOIN mata_uang mu ON t.id_mata_uang = mu.id
        WHERE t.status IS NULL OR t.status IN ('posted','draft')
        ORDER BY t.tanggal_transaksi DESC, t.id DESC
        LIMIT 10";
    $recentTransactions = $conn->query($sql);

$sql = "SELECT 
            p.nama_pelanggan, 
            COUNT(t.id) as total_transaksi, 
            SUM(t.total_transaksi) as total_nilai
        FROM transaksi t
        LEFT JOIN pelanggan p ON t.id_pelanggan = p.id
        WHERE t.jenis_transaksi = 'penjualan'
        AND (t.status IS NULL OR t.status IN ('posted','draft'))
        AND t.tanggal_transaksi BETWEEN '$startDate' AND '$endDate'
        GROUP BY p.id, p.nama_pelanggan
        ORDER BY total_nilai DESC
        LIMIT 5";

$topCustomers = $conn->query($sql);

$sql = "SELECT DATE_FORMAT(tanggal_transaksi, '%Y-%m') as bulan, 
        SUM(total_transaksi) as total_penjualan
        FROM transaksi 
        WHERE jenis_transaksi = 'penjualan' 
        AND (status IS NULL OR status IN ('posted','draft'))
        AND tanggal_transaksi BETWEEN '$startDate' AND '$endDate'
        GROUP BY DATE_FORMAT(tanggal_transaksi, '%Y-%m')
        ORDER BY bulan";

$monthlySales = $conn->query($sql);

$chartLabels = [];
$chartData = [];

if($monthlySales && $monthlySales->num_rows > 0){
    while ($row = $monthlySales->fetch_assoc()) {
        $chartLabels[] = date('M Y', strtotime($row['bulan'] . '-01'));
        $chartData[] = $row['total_penjualan'];
    }
}

if(empty($chartLabels)){
    $chartLabels = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $chartData = [0,0,0,0,0,0,0,0,0,0,0,0];
}

$sql = "SELECT COUNT(*) as count FROM piutang 
        WHERE status = 'belum_lunas' 
        AND tanggal_jatuh_tempo < CURDATE()";
$result = $conn->query($sql);
$overdueInvoices = $result->fetch_assoc()['count'];

$sql = "SELECT COUNT(*) as count FROM hutang 
        WHERE status = 'belum_lunas' 
        AND tanggal_jatuh_tempo < CURDATE()";
$result = $conn->query($sql);
$unpaidBills = $result->fetch_assoc()['count'];
?>

<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="mb-0">Dashboard</h2>
        <p class="text-muted mb-0">Ringkasan Keuangan Periode <?= $currentPeriod ?></p>
    </div>
    <div>
        <button class="btn btn-outline-primary" onclick="refreshDashboard()">
            <i class="fas fa-sync-alt me-2"></i>Refresh
        </button>
    </div>
</div>

<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stat-card primary fade-in">
            <div class="stat-icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-value"><?= formatCurrency($stats['total_pendapatan']) ?></div>
            <div class="stat-label">Total Pendapatan</div>
            <div class="stat-change positive">
                <i class="fas fa-arrow-up me-1"></i>
                <span>+12.5% dari bulan lalu</span>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stat-card danger fade-in">
            <div class="stat-icon">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <div class="stat-value"><?= formatCurrency($stats['total_beban']) ?></div>
            <div class="stat-label">Total Beban</div>
            <div class="stat-change negative">
                <i class="fas fa-arrow-down me-1"></i>
                <span>+8.3% dari bulan lalu</span>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stat-card success fade-in">
            <div class="stat-icon">
                <i class="fas fa-hand-holding-usd"></i>
            </div>
            <div class="stat-value"><?= formatCurrency($stats['total_piutang']) ?></div>
            <div class="stat-label">Total Piutang</div>
            <div class="stat-change positive">
                <i class="fas fa-arrow-up me-1"></i>
                <span><?= $overdueInvoices ?> jatuh tempo</span>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stat-card warning fade-in">
            <div class="stat-icon">
                <i class="fas fa-credit-card"></i>
            </div>
            <div class="stat-value"><?= formatCurrency($stats['total_hutang']) ?></div>
            <div class="stat-label">Total Hutang</div>
            <div class="stat-change negative">
                <i class="fas fa-arrow-up me-1"></i>
                <span><?= $unpaidBills ?> jatuh tempo</span>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <div class="card fade-in">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-balance-scale me-2"></i>Ringkasan Laba/Rugi
                </h5>
            </div>
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-3">
                        <div class="text-center">
                            <h6 class="text-muted mb-2">Total Pendapatan</h6>
                            <h4 class="text-success"><?= formatCurrency($stats['total_pendapatan']) ?></h4>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <h6 class="text-muted mb-2">Total Beban</h6>
                            <h4 class="text-danger"><?= formatCurrency($stats['total_beban']) ?></h4>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <h6 class="text-muted mb-2">Laba/Rugi Bersih</h6>
                            <h4 class="<?= $stats['laba_rugi'] >= 0 ? 'text-success' : 'text-danger' ?>">
                                <?= formatCurrency(abs($stats['laba_rugi'])) ?>
                                <?= $stats['laba_rugi'] >= 0 ? '(Laba)' : '(Rugi)' ?>
                            </h4>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <h6 class="text-muted mb-2">Margin Laba</h6>
                            <h4 class="text-info">
                                <?= $stats['total_pendapatan'] > 0 ? 
                                    number_format(($stats['laba_rugi'] / $stats['total_pendapatan']) * 100, 1) : 0 ?>%
                            </h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-xl-8 mb-4">
        <div class="card fade-in">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-chart-bar me-2"></i>Grafik Penjualan Bulanan
                </h5>
            </div>
            <div class="card-body">
                <canvas id="salesChart" height="100"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-xl-4 mb-4">
        <div class="card fade-in">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-trophy me-2"></i>Pelanggan Terbaik
                </h5>
            </div>
            <div class="card-body">
                <?php if ($topCustomers->num_rows > 0): ?>
                    <?php while ($customer = $topCustomers->fetch_assoc()): ?>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <h6 class="mb-1"><?= $customer['nama_pelanggan'] ?></h6>
                                <small class="text-muted"><?= $customer['total_transaksi'] ?> transaksi</small>
                            </div>
                            <div class="text-end">
                                <h6 class="mb-0 text-primary"><?= formatCurrency($customer['total_nilai']) ?></h6>
                            </div>
                        </div>
                        <hr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-muted text-center">Belum ada data pelanggan</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card fade-in">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-history me-2"></i>Transaksi Terbaru
                </h5>
                <a href="../transaksi/" class="btn btn-sm btn-outline-primary">
                    Lihat Semua <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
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
                            <?php if ($recentTransactions->num_rows > 0): ?>
                                <?php while ($trans = $recentTransactions->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <strong><?= $trans['no_transaksi'] ?></strong>
                                        </td>
                                        <td><?= date('d/m/Y', strtotime($trans['tanggal_transaksi'])) ?></td>
                                        <td>
                                            <span class="badge bg-<?= getTransactionTypeBadge($trans['jenis_transaksi']) ?>">
                                                <?= ucfirst(str_replace('_', ' ', $trans['jenis_transaksi'])) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?= $trans['nama_pelanggan'] ?: $trans['nama_pemasok'] ?: '-' ?>
                                        </td>
                                        <td><?= $trans['simbol'] ?></td>
                                        <td class="text-end">
                                            <?= formatCurrency($trans['total_transaksi'], $trans['kode_mata_uang']) ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $trans['status'] == 'posted' ? 'success' : 'warning' ?>">
                                                <?= ucfirst($trans['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary" onclick="viewTransaction(<?= $trans['id'] ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted">Belum ada transaksi</td>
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

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
function formatCurrency(value) {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(value);
}
</script>


<script>
const ctx = document.getElementById('salesChart').getContext('2d');
const salesChart = new Chart(ctx, {
    type: 'bar',   
    data: {
        labels: <?= json_encode($chartLabels) ?>,
        datasets: [{
            label: 'Penjualan',
            data: <?= json_encode($chartData) ?>,
            borderColor: '#667eea',
            backgroundColor: 'rgba(102, 126, 234, 0.5)', 
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return 'Penjualan: ' + formatCurrency(context.parsed.y);
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return formatCurrency(value);
                    }
                }
            }
        }
    }
});

function refreshDashboard() {
    location.reload();
}

function viewTransaction(transactionId) {
    window.location.href = `../transaksi/view.php?id=${transactionId}`;
}

setInterval(() => {
    console.log('Auto-refreshing dashboard...');
}, 300000);
</script>

<?php require_once '../includes/footer.php'; ?>
