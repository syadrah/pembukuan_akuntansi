<?php
$pageTitle = 'Laporan Laba Rugi';
require_once '../includes/header.php';

$conn = getDBConnection();
$tanggalMulai = sanitize($_GET['tanggal_mulai'] ?? date('Y-m-01'));
$tanggalSelesai = sanitize($_GET['tanggal_selesai'] ?? date('Y-m-t'));
$idMataUang = intval($_GET['id_mata_uang'] ?? 1);
$format = sanitize($_GET['format'] ?? 'screen');

$sql = "SELECT * FROM mata_uang WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $idMataUang);
$stmt->execute();
$mataUangInfo = $stmt->get_result()->fetch_assoc();

$sql = "SELECT nilai_kurs FROM kurs_mata_uang WHERE id_mata_uang = ? AND tanggal_kurs <= ? ORDER BY tanggal_kurs DESC LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $idMataUang, $tanggalSelesai);
$stmt->execute();
$kursResult = $stmt->get_result();
$kurs = $kursResult->fetch_assoc()['nilai_kurs'] ?? 1;

function calculateLabaRugi($tanggalMulai, $tanggalSelesai, $kurs = 1) {
    $conn = getDBConnection();
    
    $labaRugi = [
        'pendapatan' => [],
        'beban' => [],
        'total_pendapatan' => 0,
        'total_beban' => 0,
        'laba_rugi_bersih' => 0
    ];
    
    $sql = "SELECT aa.kode_akun, aa.nama_akun, 
                   SUM(CASE WHEN aa.saldo_normal = 'kredit' THEN dj.kredit_idr ELSE dj.debit_idr END) as jumlah
            FROM detail_jurnal dj
            JOIN jurnal_umum j ON dj.id_jurnal = j.id
            JOIN akun_akuntansi aa ON dj.id_akun = aa.id
            WHERE aa.jenis_akun = 'pendapatan' AND aa.status = 'aktif' 
            AND j.tanggal_jurnal BETWEEN ? AND ? AND j.status = 'posted'
            GROUP BY aa.id, aa.kode_akun, aa.nama_akun
            ORDER BY aa.kode_akun";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $tanggalMulai, $tanggalSelesai);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $jumlah = $row['jumlah'] / $kurs;
        $labaRugi['pendapatan'][] = [
            'kode_akun' => $row['kode_akun'],
            'nama_akun' => $row['nama_akun'],
            'jumlah' => $jumlah
        ];
        $labaRugi['total_pendapatan'] += $jumlah;
    }
    
    $sql = "SELECT aa.kode_akun, aa.nama_akun, 
                   SUM(CASE WHEN aa.saldo_normal = 'debit' THEN dj.debit_idr ELSE dj.kredit_idr END) as jumlah
            FROM detail_jurnal dj
            JOIN jurnal_umum j ON dj.id_jurnal = j.id
            JOIN akun_akuntansi aa ON dj.id_akun = aa.id
            WHERE aa.jenis_akun = 'beban' AND aa.status = 'aktif' 
            AND j.tanggal_jurnal BETWEEN ? AND ? AND j.status = 'posted'
            GROUP BY aa.id, aa.kode_akun, aa.nama_akun
            ORDER BY aa.kode_akun";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $tanggalMulai, $tanggalSelesai);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $jumlah = $row['jumlah'] / $kurs;
        $labaRugi['beban'][] = [
            'kode_akun' => $row['kode_akun'],
            'nama_akun' => $row['nama_akun'],
            'jumlah' => $jumlah
        ];
        $labaRugi['total_beban'] += $jumlah;
    }
    
    $labaRugi['laba_rugi_bersih'] = $labaRugi['total_pendapatan'] - $labaRugi['total_beban'];
    
    return $labaRugi;
}

$labaRugiData = calculateLabaRugi($tanggalMulai, $tanggalSelesai, $kurs);

if ($format === 'excel') {
    $exportData = [];
    
    foreach ($labaRugiData['pendapatan'] as $pendapatan) {
        $exportData[] = [
            $pendapatan['kode_akun'],
            $pendapatan['nama_akun'],
            $pendapatan['jumlah']
        ];
    }
    
    $exportData[] = ['', 'TOTAL PENDAPATAN', $labaRugiData['total_pendapatan']];
    
    foreach ($labaRugiData['beban'] as $beban) {
        $exportData[] = [
            $beban['kode_akun'],
            $beban['nama_akun'],
            $beban['jumlah']
        ];
    }
    
    $exportData[] = ['', 'TOTAL BEBAN', $labaRugiData['total_beban']];
    
    $exportData[] = ['', 'LABA RUGI BERSIH', $labaRugiData['laba_rugi_bersih']];
    
    exportToExcel($exportData, "laba-rugi-{$tanggalMulai}-{$tanggalSelesai}", [
        'Kode Akun', 'Nama Akun', 'Jumlah'
    ]);
}
?>

<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="mb-0">Laporan Laba Rugi</h2>
        <p class="text-muted mb-0">Laporan laba rugi periode akuntansi</p>
    </div>
    <div>
        <button class="btn btn-outline-success" onclick="window.print()">
            <i class="fas fa-print me-2"></i>Cetak
        </button>
        <a href="?tanggal_mulai=<?= $tanggalMulai ?>&tanggal_selesai=<?= $tanggalSelesai ?>&id_mata_uang=<?= $idMataUang ?>&format=excel" 
           class="btn btn-outline-primary">
            <i class="fas fa-file-excel me-2"></i>Export Excel
        </a>
    </div>
</div>

<div class="card mb-4 fade-in">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-filter me-2"></i>Filter Laporan
        </h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label for="tanggal_mulai" class="form-label">Tanggal Mulai</label>
                <input type="date" class="form-control" id="tanggal_mulai" name="tanggal_mulai" 
                       value="<?= $tanggalMulai ?>">
            </div>
            <div class="col-md-3">
                <label for="tanggal_selesai" class="form-label">Tanggal Selesai</label>
                <input type="date" class="form-control" id="tanggal_selesai" name="tanggal_selesai" 
                       value="<?= $tanggalSelesai ?>">
            </div>
            <div class="col-md-3">
                <label for="id_mata_uang" class="form-label">Mata Uang</label>
                <select class="form-select" id="id_mata_uang" name="id_mata_uang">
                    <?php
                    $mataUangList = $conn->query("SELECT * FROM mata_uang WHERE status = 'aktif' ORDER BY kode_mata_uang");
                    while ($mu = $mataUangList->fetch_assoc()):
                    ?>
                        <option value="<?= $mu['id'] ?>" <?= $idMataUang == $mu['id'] ? 'selected' : '' ?>>
                            <?= $mu['kode_mata_uang'] ?> - <?= $mu['nama_mata_uang'] ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search me-2"></i>Tampilkan
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card mb-4 fade-in">
    <div class="card-body text-center">
        <h4><?= getSetting('nama_perusahaan', 'PLANET') ?></h4>
        <p class="text-muted mb-1"><?= getSetting('alamat_perusahaan', 'JL Talagasari, No. 35, Kawalimukti, Kawali, Kawalimukti, Ciamis, Kabupaten Ciamis, Jawa Barat 46253') ?></p>
        <p class="text-muted mb-0">LAPORAN LABA RUGI</p>
        <p class="mb-0">
            Periode: <?= date('d F Y', strtotime($tanggalMulai)) ?> - <?= date('d F Y', strtotime($tanggalSelesai)) ?>
        </p>
        <p class="mb-0">
            Mata Uang: <?= $mataUangInfo['kode_mata_uang'] ?> 
            <?php if ($kurs != 1): ?>
                (Kurs: <?= number_format($kurs, 4) ?>)
            <?php endif; ?>
        </p>
    </div>
</div>

<div class="card fade-in" id="labaRugiCard">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-chart-line me-2"></i>Laporan Laba Rugi
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead class="table-light">
                    <tr>
                        <th>Kode Akun</th>
                        <th>Nama Akun</th>
                        <th class="text-end">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="table-success">
                        <th colspan="3">PENDAPATAN</th>
                    </tr>
                    <?php if (!empty($labaRugiData['pendapatan'])): ?>
                        <?php foreach ($labaRugiData['pendapatan'] as $pendapatan): ?>
                            <tr>
                                <td><?= $pendapatan['kode_akun'] ?></td>
                                <td><?= $pendapatan['nama_akun'] ?></td>
                                <td class="text-end"><?= formatCurrency($pendapatan['jumlah'], $mataUangInfo['kode_mata_uang']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted">Tidak ada data pendapatan</td>
                        </tr>
                    <?php endif; ?>
                    <tr class="table-success fw-bold">
                        <td colspan="2">TOTAL PENDAPATAN</td>
                        <td class="text-end"><?= formatCurrency($labaRugiData['total_pendapatan'], $mataUangInfo['kode_mata_uang']) ?></td>
                    </tr>
                    
                    <tr class="table-danger">
                        <th colspan="3">BEBAN</th>
                    </tr>
                    <?php if (!empty($labaRugiData['beban'])): ?>
                        <?php foreach ($labaRugiData['beban'] as $beban): ?>
                            <tr>
                                <td><?= $beban['kode_akun'] ?></td>
                                <td><?= $beban['nama_akun'] ?></td>
                                <td class="text-end"><?= formatCurrency($beban['jumlah'], $mataUangInfo['kode_mata_uang']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted">Tidak ada data beban</td>
                        </tr>
                    <?php endif; ?>
                    <tr class="table-danger fw-bold">
                        <td colspan="2">TOTAL BEBAN</td>
                        <td class="text-end"><?= formatCurrency($labaRugiData['total_beban'], $mataUangInfo['kode_mata_uang']) ?></td>
                    </tr>
                    
                    <tr class="<?= $labaRugiData['laba_rugi_bersih'] >= 0 ? 'table-primary' : 'table-warning' ?> fw-bold">
                        <td colspan="2">LABA RUGI BERSIH</td>
                        <td class="text-end">
                            <?= formatCurrency(abs($labaRugiData['laba_rugi_bersih']), $mataUangInfo['kode_mata_uang']) ?>
                            <?= $labaRugiData['laba_rugi_bersih'] >= 0 ? '(LABA)' : '(RUGI)' ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <div class="row mt-4">
            <div class="col-md-4">
                <div class="card border-success">
                    <div class="card-body text-center">
                        <h6 class="text-success">Total Pendapatan</h6>
                        <h4 class="text-success"><?= formatCurrency($labaRugiData['total_pendapatan'], $mataUangInfo['kode_mata_uang']) ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-danger">
                    <div class="card-body text-center">
                        <h6 class="text-danger">Total Beban</h6>
                        <h4 class="text-danger"><?= formatCurrency($labaRugiData['total_beban'], $mataUangInfo['kode_mata_uang']) ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card <?= $labaRugiData['laba_rugi_bersih'] >= 0 ? 'border-primary' : 'border-warning' ?>">
                    <div class="card-body text-center">
                        <h6 class="<?= $labaRugiData['laba_rugi_bersih'] >= 0 ? 'text-primary' : 'text-warning' ?>">
                            Laba Rugi Bersih
                        </h6>
                        <h4 class="<?= $labaRugiData['laba_rugi_bersih'] >= 0 ? 'text-primary' : 'text-warning' ?>">
                            <?= formatCurrency(abs($labaRugiData['laba_rugi_bersih']), $mataUangInfo['kode_mata_uang']) ?>
                        </h4>
                        <small class="<?= $labaRugiData['laba_rugi_bersih'] >= 0 ? 'text-primary' : 'text-warning' ?>">
                            <?= $labaRugiData['laba_rugi_bersih'] >= 0 ? 'LABA' : 'RUGI' ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-3">
            <div class="progress" style="height: 25px;">
                <?php 
                $margin = $labaRugiData['total_pendapatan'] > 0 ? 
                    ($labaRugiData['laba_rugi_bersih'] / $labaRugiData['total_pendapatan']) * 100 : 0;
                $marginColor = $margin >= 0 ? 'success' : 'danger';
                ?>
                <div class="progress-bar bg-<?= $marginColor ?>" role="progressbar" 
                     style="width: <?= abs($margin) ?>%" aria-valuenow="<?= abs($margin) ?>" aria-valuemin="0" aria-valuemax="100">
                    <strong><?= number_format(abs($margin), 1) ?>%</strong>
                </div>
            </div>
            <small class="text-muted">Profit Margin: <?= number_format(abs($margin), 1) ?>%</small>
        </div>
    </div>
</div>

<style media="print">
    .no-print { display: none !important; }
    .card { border: 1px solid #000 !important; page-break-inside: avoid; }
    .table { font-size: 12px; }
    .text-success, .text-danger, .text-primary, .text-warning { color: #000 !important; }
    .border-success, .border-danger, .border-primary, .border-warning { border-color: #000 !important; }
    .bg-success, .bg-danger, .bg-primary, .bg-warning { background-color: #f8f9fa !important; color: #000 !important; }
    .progress { display: none !important; }
}
</style>

<script>
setInterval(() => {
    // Uncomment to enable auto-refresh
    // location.reload();
}, 300000);

document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.key === 'p') {
        e.preventDefault();
        window.print();
    }
    if (e.ctrlKey && e.key === 'e') {
        e.preventDefault();
        window.location.href = `?tanggal_mulai=<?= $tanggalMulai ?>&tanggal_selesai=<?= $tanggalSelesai ?>&id_mata_uang=<?= $idMataUang ?>&format=excel`;
    }
});

function setQuickRange(type) {
    const today = new Date();
    let startDate, endDate;
    
    switch(type) {
        case 'this_month':
            startDate = new Date(today.getFullYear(), today.getMonth(), 1);
            endDate = new Date(today.getFullYear(), today.getMonth() + 1, 0);
            break;
        case 'last_month':
            startDate = new Date(today.getFullYear(), today.getMonth() - 1, 1);
            endDate = new Date(today.getFullYear(), today.getMonth(), 0);
            break;
        case 'this_quarter':
            const quarter = Math.floor(today.getMonth() / 3);
            startDate = new Date(today.getFullYear(), quarter * 3, 1);
            endDate = new Date(today.getFullYear(), quarter * 3 + 3, 0);
            break;
        case 'this_year':
            startDate = new Date(today.getFullYear(), 0, 1);
            endDate = new Date(today.getFullYear(), 11, 31);
            break;
    }
    
    if (startDate && endDate) {
        document.getElementById('tanggal_mulai').value = startDate.toISOString().split('T')[0];
        document.getElementById('tanggal_selesai').value = endDate.toISOString().split('T')[0];
        document.querySelector('form').submit();
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const filterCard = document.querySelector('.card-body');
    const quickButtons = `
        <div class="mt-3">
            <small class="text-muted">Quick Range:</small>
            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-outline-secondary" onclick="setQuickRange('this_month')">Bulan Ini</button>
                <button type="button" class="btn btn-outline-secondary" onclick="setQuickRange('last_month')">Bulan Lalu</button>
                <button type="button" class="btn btn-outline-secondary" onclick="setQuickRange('this_quarter')">Kuartal Ini</button>
                <button type="button" class="btn btn-outline-secondary" onclick="setQuickRange('this_year')">Tahun Ini</button>
            </div>
        </div>
    `;
});
</script>

<?php require_once '../includes/footer.php'; ?>
