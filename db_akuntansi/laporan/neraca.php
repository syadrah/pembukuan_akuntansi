<?php
$pageTitle = 'Neraca';
require_once '../includes/header.php';

$conn = getDBConnection();

$tanggalNeraca = sanitize($_GET['tanggal_neraca'] ?? date('Y-m-d'));
$idMataUang = intval($_GET['id_mata_uang'] ?? 1);
$format = sanitize($_GET['format'] ?? 'screen');

$sql = "SELECT * FROM mata_uang WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $idMataUang);
$stmt->execute();
$mataUangInfo = $stmt->get_result()->fetch_assoc();

$sql = "SELECT nilai_kurs FROM kurs_mata_uang WHERE id_mata_uang = ? AND tanggal_kurs <= ? ORDER BY tanggal_kurs DESC LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $idMataUang, $tanggalNeraca);
$stmt->execute();
$kursResult = $stmt->get_result();
$kurs = $kursResult->fetch_assoc()['nilai_kurs'] ?? 1;

function calculateNeraca($tanggalNeraca, $kurs = 1) {
    $conn = getDBConnection();
    
    $neraca = [
        'aset' => [
            'lancar' => [],
            'tetap' => [],
            'total_lancar' => 0,
            'total_tetap' => 0,
            'total_aset' => 0
        ],
        'kewajiban' => [
            'lancar' => [],
            'jangka_panjang' => [],
            'total_lancar' => 0,
            'total_jangka_panjang' => 0,
            'total_kewajiban' => 0
        ],
        'ekuitas' => [],
        'total_ekuitas' => 0
    ];
    
    $sql = "SELECT aa.kode_akun, aa.nama_akun, 
                   SUM(dj.debit_idr - dj.kredit_idr) as jumlah
            FROM detail_jurnal dj
            JOIN jurnal_umum j ON dj.id_jurnal = j.id
            JOIN akun_akuntansi aa ON dj.id_akun = aa.id
            WHERE aa.jenis_akun = 'aset' AND aa.golongan_akun = 'neraca' AND aa.tingkat_akun = 'detail'
            AND aa.kode_akun LIKE '11%'AND aa.tingkat_akun = 'detail' AND j.tanggal_jurnal <= ? AND j.status IN ('posted','draft')
            GROUP BY aa.id, aa.kode_akun, aa.nama_akun
            ORDER BY aa.kode_akun";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $tanggalNeraca);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $jumlah = $row['jumlah'];
        $neraca['aset']['lancar'][] = [
            'kode_akun' => $row['kode_akun'],
            'nama_akun' => $row['nama_akun'],
            'jumlah' => $jumlah
        ];
        $neraca['aset']['total_lancar'] += $jumlah;
    }
    
    $sql = "SELECT aa.kode_akun, aa.nama_akun, 
                   SUM(dj.debit_idr - dj.kredit_idr) as jumlah
            FROM detail_jurnal dj
            JOIN jurnal_umum j ON dj.id_jurnal = j.id
            JOIN akun_akuntansi aa ON dj.id_akun = aa.id
            WHERE aa.jenis_akun = 'aset' AND aa.golongan_akun = 'neraca' AND aa.tingkat_akun = 'detail'
            AND aa.kode_akun LIKE '12%' AND j.tanggal_jurnal <= ? AND j.status = 'posted'
            GROUP BY aa.id, aa.kode_akun, aa.nama_akun
            ORDER BY aa.kode_akun";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $tanggalNeraca);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $jumlah = $row['jumlah'];
        $neraca['aset']['tetap'][] = [
            'kode_akun' => $row['kode_akun'],
            'nama_akun' => $row['nama_akun'],
            'jumlah' => $jumlah
        ];
        $neraca['aset']['total_tetap'] += $jumlah;
    }
    
    $neraca['aset']['total_aset'] = $neraca['aset']['total_lancar'] + $neraca['aset']['total_tetap'];
    
    $sql = "SELECT aa.kode_akun, aa.nama_akun, 
                   SUM(CASE WHEN aa.saldo_normal = 'kredit' THEN dj.kredit_idr ELSE dj.debit_idr END) as jumlah
            FROM detail_jurnal dj
            JOIN jurnal_umum j ON dj.id_jurnal = j.id
            JOIN akun_akuntansi aa ON dj.id_akun = aa.id
            WHERE aa.jenis_akun = 'kewajiban' AND aa.golongan_akun = 'neraca' AND aa.tingkat_akun = 'detail'
            AND aa.kode_akun LIKE '21%' AND j.tanggal_jurnal <= ? AND j.status IN ('posted','draft')
            GROUP BY aa.id, aa.kode_akun, aa.nama_akun
            ORDER BY aa.kode_akun";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $tanggalNeraca);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $jumlah = $row['jumlah'];
        $neraca['kewajiban']['lancar'][] = [
            'kode_akun' => $row['kode_akun'],
            'nama_akun' => $row['nama_akun'],
            'jumlah' => $jumlah
        ];
        $neraca['kewajiban']['total_lancar'] += $jumlah;
    }
    
    $sql = "SELECT aa.kode_akun, aa.nama_akun, 
                   SUM(CASE WHEN aa.saldo_normal = 'kredit' THEN dj.kredit_idr ELSE dj.debit_idr END) as jumlah
            FROM detail_jurnal dj
            JOIN jurnal_umum j ON dj.id_jurnal = j.id
            JOIN akun_akuntansi aa ON dj.id_akun = aa.id
            WHERE aa.jenis_akun = 'kewajiban' AND aa.golongan_akun = 'neraca' AND aa.tingkat_akun = 'detail'
            AND aa.kode_akun LIKE '22%' AND j.tanggal_jurnal <= ? AND j.status = 'posted'
            GROUP BY aa.id, aa.kode_akun, aa.nama_akun
            ORDER BY aa.kode_akun";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $tanggalNeraca);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $jumlah = $row['jumlah'];
        $neraca['kewajiban']['jangka_panjang'][] = [
            'kode_akun' => $row['kode_akun'],
            'nama_akun' => $row['nama_akun'],
            'jumlah' => $jumlah
        ];
        $neraca['kewajiban']['total_jangka_panjang'] += $jumlah;
    }
    
    $neraca['kewajiban']['total_kewajiban'] = $neraca['kewajiban']['total_lancar'] + $neraca['kewajiban']['total_jangka_panjang'];
    
    $sql = "SELECT aa.kode_akun, aa.nama_akun, 
                   SUM(CASE WHEN aa.saldo_normal = 'kredit' THEN dj.kredit_idr ELSE dj.debit_idr END) as jumlah
            FROM detail_jurnal dj
            JOIN jurnal_umum j ON dj.id_jurnal = j.id
            JOIN akun_akuntansi aa ON dj.id_akun = aa.id
            WHERE aa.jenis_akun = 'ekuitas' AND aa.golongan_akun = 'neraca' AND aa.tingkat_akun = 'detail'
            AND j.tanggal_jurnal <= ? AND j.status IN ('posted','draft')
            GROUP BY aa.id, aa.kode_akun, aa.nama_akun
            ORDER BY aa.kode_akun";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $tanggalNeraca);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $jumlah = $row['jumlah'];
        $neraca['ekuitas'][] = [
            'kode_akun' => $row['kode_akun'],
            'nama_akun' => $row['nama_akun'],
            'jumlah' => $jumlah
        ];
        $neraca['total_ekuitas'] += $jumlah;
    }
    
    $sql = "SELECT 
                   SUM(CASE WHEN aa.jenis_akun = 'pendapatan' AND aa.saldo_normal = 'kredit' THEN dj.kredit_idr ELSE 0 END) -
                   SUM(CASE WHEN aa.jenis_akun = 'beban' AND aa.saldo_normal = 'debit' THEN dj.debit_idr ELSE 0 END) as laba_ditahan
            FROM detail_jurnal dj
            JOIN jurnal_umum j ON dj.id_jurnal = j.id
            JOIN akun_akuntansi aa ON dj.id_akun = aa.id
            WHERE aa.golongan_akun = 'laba_rugi' AND aa.tingkat_akun = 'detail'
            AND j.tanggal_jurnal <= ? AND j.status IN ('posted','draft')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $tanggalNeraca);
    $stmt->execute();
    $result = $stmt->get_result();
    $labaDitahan = $result->fetch_assoc()['laba_ditahan'] / $kurs;
    
    $neraca['total_ekuitas'] += $labaDitahan;
    
    return $neraca;
}

$neracaData = calculateNeraca($tanggalNeraca, $kurs);

if ($format === 'excel') {
    $exportData = [];
    
    foreach ($neracaData['aset']['lancar'] as $aset) {
        $exportData[] = [$aset['kode_akun'], $aset['nama_akun'], $aset['jumlah']];
    }
    $exportData[] = ['', 'TOTAL ASET LANCAR', $neracaData['aset']['total_lancar']];
    
    foreach ($neracaData['aset']['tetap'] as $aset) {
        $exportData[] = [$aset['kode_akun'], $aset['nama_akun'], $aset['jumlah']];
    }
    $exportData[] = ['', 'TOTAL ASET TETAP', $neracaData['aset']['total_tetap']];
    $exportData[] = ['', 'TOTAL ASET', $neracaData['aset']['total_aset']];
    
    foreach ($neracaData['kewajiban']['lancar'] as $kewajiban) {
        $exportData[] = [$kewajiban['kode_akun'], $kewajiban['nama_akun'], $kewajiban['jumlah']];
    }
    $exportData[] = ['', 'TOTAL KEWAJIBAN LANCAR', $neracaData['kewajiban']['total_lancar']];
    
    foreach ($neracaData['kewajiban']['jangka_panjang'] as $kewajiban) {
        $exportData[] = [$kewajiban['kode_akun'], $kewajiban['nama_akun'], $kewajiban['jumlah']];
    }
    $exportData[] = ['', 'TOTAL KEWAJIBAN JANGKA PANJANG', $neracaData['kewajiban']['total_jangka_panjang']];
    $exportData[] = ['', 'TOTAL KEWAJIBAN', $neracaData['kewajiban']['total_kewajiban']];
    
    foreach ($neracaData['ekuitas'] as $ekuitas) {
        $exportData[] = [$ekuitas['kode_akun'], $ekuitas['nama_akun'], $ekuitas['jumlah']];
    }
    $exportData[] = ['', 'TOTAL EKUITAS', $neracaData['total_ekuitas']];
    
    exportToExcel($exportData, "neraca-{$tanggalNeraca}", [
        'Kode Akun', 'Nama Akun', 'Jumlah'
    ]);
}
?>

<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="mb-0">Neraca</h2>
        <p class="text-muted mb-0">Laporan neraca keuangan</p>
    </div>
    <div>
        <button class="btn btn-outline-success" onclick="window.print()">
            <i class="fas fa-print me-2"></i>Cetak
        </button>
        <a href="?tanggal_neraca=<?= $tanggalNeraca ?>&id_mata_uang=<?= $idMataUang ?>&format=excel" 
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
            <div class="col-md-4">
                <label for="tanggal_neraca" class="form-label">Tanggal Neraca</label>
                <input type="date" class="form-control" id="tanggal_neraca" name="tanggal_neraca" 
                       value="<?= $tanggalNeraca ?>">
            </div>
            <div class="col-md-4">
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
            <div class="col-md-4 d-flex align-items-end">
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
        <p class="text-muted mb-0">NERACA</p>
        <p class="mb-0">Per <?= date('d F Y', strtotime($tanggalNeraca)) ?></p>
        <p class="mb-0">
            Mata Uang: <?= $mataUangInfo['kode_mata_uang'] ?> 
            <?php if ($kurs != 1): ?>
                (Kurs: <?= number_format($kurs, 4) ?>)
            <?php endif; ?>
        </p>
    </div>
</div>

<div class="card fade-in" id="neracaCard">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-balance-scale me-2"></i>Neraca
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead class="table-light">
                    <tr>
                        <th style="width: 40%">Akun</th>
                        <th class="text-end" style="width: 15%">Kode</th>
                        <th class="text-end" style="width: 45%">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="table-primary">
                        <th colspan="3">ASET</th>
                    </tr>
                    
                    <tr class="table-info">
                        <th colspan="3">Aset Lancar</th>
                    </tr>
                    <?php if (!empty($neracaData['aset']['lancar'])): ?>
                        <?php foreach ($neracaData['aset']['lancar'] as $aset): ?>
                            <tr>
                                <td><?= $aset['nama_akun'] ?></td>
                                <td class="text-end"><?= $aset['kode_akun'] ?></td>
                                <td class="text-end"><?= formatCurrency($aset['jumlah'], $mataUangInfo['kode_mata_uang']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted">Tidak ada data aset lancar</td>
                        </tr>
                    <?php endif; ?>
                    <tr class="table-info fw-bold">
                        <td colspan="2">Total Aset Lancar</td>
                        <td class="text-end"><?= formatCurrency($neracaData['aset']['total_lancar'], $mataUangInfo['kode_mata_uang']) ?></td>
                    </tr>
                    
                    <tr class="table-info">
                        <th colspan="3">Aset Tetap</th>
                    </tr>
                    <?php if (!empty($neracaData['aset']['tetap'])): ?>
                        <?php foreach ($neracaData['aset']['tetap'] as $aset): ?>
                            <tr>
                                <td><?= $aset['nama_akun'] ?></td>
                                <td class="text-end"><?= $aset['kode_akun'] ?></td>
                                <td class="text-end"><?= formatCurrency($aset['jumlah'], $mataUangInfo['kode_mata_uang']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted">Tidak ada data aset tetap</td>
                        </tr>
                    <?php endif; ?>
                    <tr class="table-info fw-bold">
                        <td colspan="2">Total Aset Tetap</td>
                        <td class="text-end"><?= formatCurrency($neracaData['aset']['total_tetap'], $mataUangInfo['kode_mata_uang']) ?></td>
                    </tr>
                    
                    <tr class="table-primary fw-bold">
                        <td colspan="2">TOTAL ASET</td>
                        <td class="text-end"><?= formatCurrency($neracaData['aset']['total_aset'], $mataUangInfo['kode_mata_uang']) ?></td>
                    </tr>
                    
                    <tr class="table-warning">
                        <th colspan="3">KEWAJIBAN</th>
                    </tr>
                    
                    <tr class="table-secondary">
                        <th colspan="3">Kewajiban Lancar</th>
                    </tr>
                    <?php if (!empty($neracaData['kewajiban']['lancar'])): ?>
                        <?php foreach ($neracaData['kewajiban']['lancar'] as $kewajiban): ?>
                            <tr>
                                <td><?= $kewajiban['nama_akun'] ?></td>
                                <td class="text-end"><?= $kewajiban['kode_akun'] ?></td>
                                <td class="text-end"><?= formatCurrency($kewajiban['jumlah'], $mataUangInfo['kode_mata_uang']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted">Tidak ada data kewajiban lancar</td>
                        </tr>
                    <?php endif; ?>
                    <tr class="table-secondary fw-bold">
                        <td colspan="2">Total Kewajiban Lancar</td>
                        <td class="text-end"><?= formatCurrency($neracaData['kewajiban']['total_lancar'], $mataUangInfo['kode_mata_uang']) ?></td>
                    </tr>
                    
                    <tr class="table-secondary">
                        <th colspan="3">Kewajiban Jangka Panjang</th>
                    </tr>
                    <?php if (!empty($neracaData['kewajiban']['jangka_panjang'])): ?>
                        <?php foreach ($neracaData['kewajiban']['jangka_panjang'] as $kewajiban): ?>
                            <tr>
                                <td><?= $kewajiban['nama_akun'] ?></td>
                                <td class="text-end"><?= $kewajiban['kode_akun'] ?></td>
                                <td class="text-end"><?= formatCurrency($kewajiban['jumlah'], $mataUangInfo['kode_mata_uang']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted">Tidak ada data kewajiban jangka panjang</td>
                        </tr>
                    <?php endif; ?>
                    <tr class="table-secondary fw-bold">
                        <td colspan="2">Total Kewajiban Jangka Panjang</td>
                        <td class="text-end"><?= formatCurrency($neracaData['kewajiban']['total_jangka_panjang'], $mataUangInfo['kode_mata_uang']) ?></td>
                    </tr>
                    
                    <tr class="table-warning fw-bold">
                        <td colspan="2">TOTAL KEWAJIBAN</td>
                        <td class="text-end"><?= formatCurrency($neracaData['kewajiban']['total_kewajiban'], $mataUangInfo['kode_mata_uang']) ?></td>
                    </tr>
                    
                    <tr class="table-success">
                        <th colspan="3">EKUITAS</th>
                    </tr>
                    <?php if (!empty($neracaData['ekuitas'])): ?>
                        <?php foreach ($neracaData['ekuitas'] as $ekuitas): ?>
                            <tr>
                                <td><?= $ekuitas['nama_akun'] ?></td>
                                <td class="text-end"><?= $ekuitas['kode_akun'] ?></td>
                                <td class="text-end"><?= formatCurrency($ekuitas['jumlah'], $mataUangInfo['kode_mata_uang']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted">Tidak ada data ekuitas</td>
                        </tr>
                    <?php endif; ?>
                    <tr class="table-success fw-bold">
                        <td colspan="2">TOTAL EKUITAS</td>
                        <td class="text-end"><?= formatCurrency($neracaData['total_ekuitas'], $mataUangInfo['kode_mata_uang']) ?></td>
                    </tr>
                    
                    <tr class="<?= abs($neracaData['aset']['total_aset'] - ($neracaData['kewajiban']['total_kewajiban'] + $neracaData['total_ekuitas'])) < 0.01 ? 'table-dark' : 'table-danger' ?> fw-bold">
                        <td colspan="2">TOTAL KEWAJIBAN + EKUITAS</td>
                        <td class="text-end">
                            <?= formatCurrency($neracaData['kewajiban']['total_kewajiban'] + $neracaData['total_ekuitas'], $mataUangInfo['kode_mata_uang']) ?>
                            <?php if (abs($neracaData['aset']['total_aset'] - ($neracaData['kewajiban']['total_kewajiban'] + $neracaData['total_ekuitas'])) >= 0.01): ?>
                                <br><small class="text-danger">TIDAK SEIMBANG!</small>
                            <?php endif; ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <div class="row mt-4">
            <div class="col-md-4">
                <div class="card border-primary">
                    <div class="card-body text-center">
                        <h6 class="text-primary">Total Aset</h6>
                        <h4 class="text-primary"><?= formatCurrency($neracaData['aset']['total_aset'], $mataUangInfo['kode_mata_uang']) ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-warning">
                    <div class="card-body text-center">
                        <h6 class="text-warning">Total Kewajiban</h6>
                        <h4 class="text-warning"><?= formatCurrency($neracaData['kewajiban']['total_kewajiban'], $mataUangInfo['kode_mata_uang']) ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-success">
                    <div class="card-body text-center">
                        <h6 class="text-success">Total Ekuitas</h6>
                        <h4 class="text-success"><?= formatCurrency($neracaData['total_ekuitas'], $mataUangInfo['kode_mata_uang']) ?></h4>
                    </div>
                </div>
            </div>
        </div>
         
        <div class="mt-3">
            <?php 
            $isBalanced = abs($neracaData['aset']['total_aset'] - ($neracaData['kewajiban']['total_kewajiban'] + $neracaData['total_ekuitas'])) < 0.01;
            ?>
            <div class="alert <?= $isBalanced ? 'alert-success' : 'alert-danger' ?>">
                <i class="fas <?= $isBalanced ? 'fa-check-circle' : 'fa-exclamation-triangle' ?> me-2"></i>
                <strong>Status Neraca:</strong> 
                <?= $isBalanced ? 'SEIMBANG ✓' : 'TIDAK SEIMBANG ✗' ?>
                <?php if (!$isBalanced): ?>
                    <br><small>Selisih: <?= formatCurrency(abs($neracaData['aset']['total_aset'] - ($neracaData['kewajiban']['total_kewajiban'] + $neracaData['total_ekuitas'])), $mataUangInfo['kode_mata_uang']) ?></small>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style media="print">
    .no-print { display: none !important; }
    .card { border: 1px solid #000 !important; page-break-inside: avoid; }
    .table { font-size: 12px; }
    .text-primary, .text-warning, .text-success, .text-danger { color: #000 !important; }
    .border-primary, .border-warning, .border-success { border-color: #000 !important; }
    .bg-primary, .bg-warning, .bg-success, .bg-danger { background-color: #f8f9fa !important; color: #000 !important; }
    .alert { display: none !important; }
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
        window.location.href = `?tanggal_neraca=<?= $tanggalNeraca ?>&id_mata_uang=<?= $idMataUang ?>&format=excel`;
    }
});

function setQuickDate(type) {
    const today = new Date();
    let targetDate;
    
    switch(type) {
        case 'today':
            targetDate = today;
            break;
        case 'month_end':
            targetDate = new Date(today.getFullYear(), today.getMonth() + 1, 0);
            break;
        case 'quarter_end':
            const quarter = Math.floor(today.getMonth() / 3);
            targetDate = new Date(today.getFullYear(), quarter * 3 + 3, 0);
            break;
        case 'year_end':
            targetDate = new Date(today.getFullYear(), 11, 31);
            break;
    }
    
    if (targetDate) {
        document.getElementById('tanggal_neraca').value = targetDate.toISOString().split('T')[0];
        document.querySelector('form').submit();
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
