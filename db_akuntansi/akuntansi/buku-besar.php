<?php
$pageTitle = 'Buku Besar';
require_once '../includes/header.php';
require_once '../includes/export.php';


$conn = getDBConnection();

$idAkun = intval($_GET['id_akun'] ?? 0);
$tanggalMulai = sanitize($_GET['tanggal_mulai'] ?? date('Y-m-01'));
$tanggalSelesai = sanitize($_GET['tanggal_selesai'] ?? date('Y-m-t'));

$akunList = $conn->query("SELECT * FROM akun_akuntansi WHERE status = 'aktif' ORDER BY kode_akun");

$selectedAkun = null;
if ($idAkun) {
    $sql = "SELECT * FROM akun_akuntansi WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $idAkun);
    $stmt->execute();
    $selectedAkun = $stmt->get_result()->fetch_assoc();
}

$bukuBesarData = [];
$saldoAwal = 0;
$totalDebit = 0;
$totalKredit = 0;
$saldoAkhir = 0;

if ($idAkun) {
    $sql = "SELECT 
            COALESCE(SUM(CASE WHEN dj.debit > 0 THEN dj.debit_idr ELSE 0 END) - 
                   SUM(CASE WHEN dj.kredit > 0 THEN dj.kredit_idr ELSE 0 END), 0) as saldo_awal
            FROM detail_jurnal dj
            JOIN jurnal_umum j ON dj.id_jurnal = j.id
            WHERE dj.id_akun = ? AND j.tanggal_jurnal < ? AND j.status = 'posted'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $idAkun, $tanggalMulai);
    $stmt->execute();
    $result = $stmt->get_result();
    $saldoAwalRow = $result->fetch_assoc();
    $saldoAwal = $saldoAwalRow['saldo_awal'];
    
    if ($selectedAkun['saldo_normal'] == 'kredit') {
        $saldoAwal = -$saldoAwal;
    }
    
    $sql = "SELECT dj.*, j.no_jurnal, j.tanggal_jurnal, j.keterangan as jurnal_keterangan,
                   COALESCE(t.no_transaksi, '') as no_transaksi_ref
            FROM detail_jurnal dj
            JOIN jurnal_umum j ON dj.id_jurnal = j.id
            LEFT JOIN transaksi t ON j.id_transaksi = t.id
            WHERE dj.id_akun = ? AND j.tanggal_jurnal BETWEEN ? AND ? AND j.status = 'posted'
            ORDER BY j.tanggal_jurnal, j.created_at";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iss", $idAkun, $tanggalMulai, $tanggalSelesai);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $runningBalance = $saldoAwal;
    while ($row = $result->fetch_assoc()) {
        $debit = $row['debit_idr'];
        $kredit = $row['kredit_idr'];
        
        if ($selectedAkun['saldo_normal'] == 'debit') {
            $runningBalance += $debit - $kredit;
        } else {
            $runningBalance += $kredit - $debit;
        }
        
        $bukuBesarData[] = [
            'tanggal' => $row['tanggal_jurnal'],
            'no_jurnal' => $row['no_jurnal'],
            'keterangan' => $row['keterangan'] ?: $row['jurnal_keterangan'],
            'no_transaksi_ref' => $row['no_transaksi_ref'],
            'debit' => $debit,
            'kredit' => $kredit,
            'saldo' => $runningBalance
        ];
        
        $totalDebit += $debit;
        $totalKredit += $kredit;
    }
    
    $saldoAkhir = $runningBalance;
}

if (isset($_GET['export']) && $idAkun) {
    if ($_GET['export'] === 'csv') {
        exportToCSV($bukuBesarData, "buku-besar-{$selectedAkun['kode_akun']}-{$tanggalMulai}-{$tanggalSelesai}", [
            'Tanggal', 'No. Jurnal', 'Keterangan', 'Ref. Transaksi', 'Debit', 'Kredit', 'Saldo'
        ]);
    } else {
        exportToExcel($bukuBesarData, "buku-besar-{$selectedAkun['kode_akun']}-{$tanggalMulai}-{$tanggalSelesai}", [
            'Tanggal', 'No. Jurnal', 'Keterangan', 'Ref. Transaksi', 'Debit', 'Kredit', 'Saldo'
        ]);
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="mb-0">Buku Besar</h2>
        <p class="text-muted mb-0">Laporan buku besar per akun</p>
    </div>
    <div>
        <?php if ($idAkun): ?>
            <button class="btn btn-outline-success" onclick="window.print()">
                <i class="fas fa-print me-2"></i>Cetak
            </button>
            <a href="?id_akun=<?= $idAkun ?>&tanggal_mulai=<?= $tanggalMulai ?>&tanggal_selesai=<?= $tanggalSelesai ?>&export=excel" 
               class="btn btn-outline-primary">
                <i class="fas fa-file-excel me-2"></i>Export Excel
            </a>
            <a href="?id_akun=<?= $idAkun ?>&tanggal_mulai=<?= $tanggalMulai ?>&tanggal_selesai=<?= $tanggalSelesai ?>&export=csv" 
   class="btn btn-outline-success">
    <i class="fas fa-file-csv me-2"></i>Export CSV
</a>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-4 fade-in">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-filter me-2"></i>Filter Data
        </h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label for="id_akun" class="form-label">Akun</label>
                <select class="form-select" id="id_akun" name="id_akun" required onchange="this.form.submit()">
                    <option value="">Pilih Akun</option>
                    <?php 
                    $akunList->data_seek(0);
                    while ($akun = $akunList->fetch_assoc()): 
                    ?>
                        <option value="<?= $akun['id'] ?>" <?= $idAkun == $akun['id'] ? 'selected' : '' ?>>
                            <?= $akun['kode_akun'] ?> - <?= $akun['nama_akun'] ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="tanggal_mulai" class="form-label">Tanggal Mulai</label>
                <input type="date" class="form-control" id="tanggal_mulai" name="tanggal_mulai" 
                       value="<?= $tanggalMulai ?>" onchange="this.form.submit()">
            </div>
            <div class="col-md-3">
                <label for="tanggal_selesai" class="form-label">Tanggal Selesai</label>
                <input type="date" class="form-control" id="tanggal_selesai" name="tanggal_selesai" 
                       value="<?= $tanggalSelesai ?>" onchange="this.form.submit()">
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="button" class="btn btn-outline-secondary me-2" onclick="resetFilter()">
                    <i class="fas fa-redo me-2"></i>Reset
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search me-2"></i>Tampilkan
                </button>
            </div>
        </form>
    </div>
</div>

<?php if ($selectedAkun): ?>
<div class="card mb-4 fade-in">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <h5 class="mb-1"><?= $selectedAkun['kode_akun'] ?> - <?= $selectedAkun['nama_akun'] ?></h5>
                <p class="text-muted mb-0">
                    Jenis: <?= ucfirst($selectedAkun['jenis_akun']) ?> | 
                    Saldo Normal: <?= ucfirst($selectedAkun['saldo_normal']) ?>
                </p>
            </div>
            <div class="col-md-6 text-end">
                <div class="row">
                    <div class="col-4">
                        <small class="text-muted">Saldo Awal</small>
                        <h6 class="mb-0 <?= $saldoAwal >= 0 ? 'text-success' : 'text-danger' ?>">
                            <?= formatCurrency(abs($saldoAwal)) ?>
                        </h6>
                    </div>
                    <div class="col-4">
                        <small class="text-muted">Total Debit</small>
                        <h6 class="mb-0 text-primary">
                            <?= formatCurrency($totalDebit) ?>
                        </h6>
                    </div>
                    <div class="col-4">
                        <small class="text-muted">Total Kredit</small>
                        <h6 class="mb-0 text-warning">
                            <?= formatCurrency($totalKredit) ?>
                        </h6>
                    </div>
                </div>
                <hr>
                <small class="text-muted">Saldo Akhir</small>
                <h4 class="<?= $saldoAkhir >= 0 ? 'text-success' : 'text-danger' ?>">
                    <?= formatCurrency(abs($saldoAkhir)) ?>
                    <?= $saldoAkhir < 0 ? '(Kredit)' : '(Debit)' ?>
                </h4>
            </div>
        </div>
    </div>
</div>

<div class="card fade-in" id="bukuBesarCard">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-book me-2"></i>Buku Besar - <?= $selectedAkun['nama_akun'] ?>
        </h5>
        <small class="text-muted">Periode: <?= date('d/m/Y', strtotime($tanggalMulai)) ?> - <?= date('d/m/Y', strtotime($tanggalSelesai)) ?></small>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>No. Jurnal</th>
                        <th>Keterangan</th>
                        <th>Ref. Transaksi</th>
                        <th class="text-end">Debit</th>
                        <th class="text-end">Kredit</th>
                        <th class="text-end">Saldo</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="table-secondary">
                        <td><?= date('d/m/Y', strtotime($tanggalMulai)) ?></td>
                        <td colspan="3">Saldo Awal</td>
                        <td class="text-end">
                            <?= $saldoAwal > 0 ? formatCurrency($saldoAwal) : '-' ?>
                        </td>
                        <td class="text-end">
                            <?= $saldoAwal < 0 ? formatCurrency(abs($saldoAwal)) : '-' ?>
                        </td>
                        <td class="text-end fw-bold">
                            <?= formatCurrency(abs($saldoAwal)) ?>
                            <?= $saldoAwal < 0 ? '(K)' : '(D)' ?>
                        </td>
                    </tr>
                    
                    <?php if (!empty($bukuBesarData)): ?>
                        <?php foreach ($bukuBesarData as $index => $row): ?>
                            <tr>
                                <td><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                                <td><?= $row['no_jurnal'] ?></td>
                                <td><?= $row['keterangan'] ?></td>
                                <td>
                                    <?php if ($row['no_transaksi_ref']): ?>
                                        <span class="badge bg-info"><?= $row['no_transaksi_ref'] ?></span>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <?= $row['debit'] > 0 ? formatCurrency($row['debit']) : '-' ?>
                                </td>
                                <td class="text-end">
                                    <?= $row['kredit'] > 0 ? formatCurrency($row['kredit']) : '-' ?>
                                </td>
                                <td class="text-end fw-bold">
                                    <?= formatCurrency(abs($row['saldo'])) ?>
                                    <?= $row['saldo'] < 0 ? '(K)' : '(D)' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                Tidak ada transaksi pada periode ini
                            </td>
                        </tr>
                    <?php endif; ?>
                    
                    <tr class="table-primary">
                        <td colspan="4">TOTAL</td>
                        <td class="text-end fw-bold">
                            <?= formatCurrency($totalDebit) ?>
                        </td>
                        <td class="text-end fw-bold">
                            <?= formatCurrency($totalKredit) ?>
                        </td>
                        <td class="text-end fw-bold">
                            <?= formatCurrency(abs($saldoAkhir)) ?>
                            <?= $saldoAkhir < 0 ? '(K)' : '(D)' ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style media="print">
    .no-print { display: none !important; }
    .card { border: 1px solid #000 !important; }
    .table { font-size: 12px; }
    .text-success, .text-danger, .text-primary, .text-warning { color: #000 !important; }
</style>

<?php else: ?>
<div class="card fade-in">
    <div class="card-body text-center py-5">
        <i class="fas fa-book fa-4x mb-3 text-muted"></i>
        <h4>Pilih Akun untuk Melihat Buku Besar</h4>
        <p class="text-muted">Silakan pilih akun pada filter di atas untuk menampilkan buku besar.</p>
    </div>
</div>
<?php endif; ?>

<script>
function resetFilter() {
    window.location.href = 'buku-besar.php';
}

setInterval(() => {
    if (document.getElementById('id_akun').value) {
    }
}, 30000);

function printBukuBesar() {
    window.print();
}

document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.key === 'p') {
        e.preventDefault();
        if (document.getElementById('id_akun').value) {
            printBukuBesar();
        }
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
