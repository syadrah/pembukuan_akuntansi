<?php
$pageTitle = 'Arus Kas';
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
$rowKurs = $kursResult->fetch_assoc();
$kurs = $rowKurs['nilai_kurs'] ?? 1;

function calculateArusKas($tanggalMulai, $tanggalSelesai, $kurs = 1) {
    $conn = getDBConnection();
    
    $arusKas = [
        'operasi' => [
            'masuk' => [],
            'keluar' => [],
            'total_masuk' => 0,
            'total_keluar' => 0,
            'netto' => 0
        ],
        'investasi' => [
            'masuk' => [],
            'keluar' => [],
            'total_masuk' => 0,
            'total_keluar' => 0,
            'netto' => 0
        ],
        'pendanaan' => [
            'masuk' => [],
            'keluar' => [],
            'total_masuk' => 0,
            'total_keluar' => 0,
            'netto' => 0
        ],
        'total_netto' => 0,
        'saldo_awal' => 0,
        'saldo_akhir' => 0
    ];
    
    $sql = "SELECT 
                   SUM(CASE WHEN aa.kode_akun LIKE '11%' AND aa.saldo_normal = 'debit' THEN dj.debit_idr ELSE 0 END) -
                   SUM(CASE WHEN aa.kode_akun LIKE '11%' AND aa.saldo_normal = 'kredit' THEN dj.kredit_idr ELSE 0 END) as saldo_awal
            FROM detail_jurnal dj
            JOIN jurnal_umum j ON dj.id_jurnal = j.id
            JOIN akun_akuntansi aa ON dj.id_akun = aa.id
            WHERE aa.kode_akun LIKE '11%' AND aa.status = 'aktif'
            AND j.tanggal_jurnal < ? AND j.status IN ('posted','approved')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $tanggalMulai);
    $stmt->execute();
    $result = $stmt->get_result();
    $rowSaldo = $result->fetch_assoc();
    $saldoAwal = ($rowSaldo['saldo_awal'] ?? 0) / $kurs;
    $arusKas['saldo_awal'] = $saldoAwal;
    
    $sql = "SELECT aa.kode_akun, aa.nama_akun, 
                   SUM(dj.debit_idr) as jumlah
            FROM detail_jurnal dj
            JOIN jurnal_umum j ON dj.id_jurnal = j.id
            JOIN akun_akuntansi aa ON dj.id_akun = aa.id
            WHERE aa.kode_akun LIKE '1%' AND aa.saldo_normal = 'debit' AND aa.status = 'aktif'
            AND j.tanggal_jurnal BETWEEN ? AND ? AND j.status IN ('posted','approved')
            AND EXISTS (
                SELECT 1 FROM detail_jurnal dj2 
                WHERE dj2.id_jurnal = j.id 
                AND dj2.id_akun IN (
                    SELECT id FROM akun_akuntansi 
                    WHERE jenis_akun IN ('income','expense') AND status = 'aktif'
                )
            )
            GROUP BY aa.id, aa.kode_akun, aa.nama_akun
            ORDER BY aa.kode_akun";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $tanggalMulai, $tanggalSelesai);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $jumlah = ($row['jumlah'] ?? 0) / $kurs;
        $arusKas['operasi']['masuk'][] = [
            'kode_akun' => $row['kode_akun'],
            'nama_akun' => $row['nama_akun'],
            'jumlah' => $jumlah
        ];
        $arusKas['operasi']['total_masuk'] += $jumlah;
    }
    
    $sql = "SELECT aa.kode_akun, aa.nama_akun, 
                   SUM(dj.kredit_idr) as jumlah
            FROM detail_jurnal dj
            JOIN jurnal_umum j ON dj.id_jurnal = j.id
            JOIN akun_akuntansi aa ON dj.id_akun = aa.id
            WHERE aa.kode_akun LIKE '11%' AND aa.saldo_normal = 'debit' AND aa.status = 'aktif'
            AND j.tanggal_jurnal BETWEEN ? AND ? AND j.status IN ('posted','approved')
            AND EXISTS (
                SELECT 1 FROM detail_jurnal dj2 
                WHERE dj2.id_jurnal = j.id 
                AND dj2.id_akun IN (
                    SELECT id FROM akun_akuntansi 
                    WHERE jenis_akun IN ('income','expense') AND status = 'aktif'
                )
            )
            GROUP BY aa.id, aa.kode_akun, aa.nama_akun
            ORDER BY aa.kode_akun";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $tanggalMulai, $tanggalSelesai);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $jumlah = $row['jumlah'] / $kurs;
        $arusKas['operasi']['keluar'][] = [
            'kode_akun' => $row['kode_akun'],
            'nama_akun' => $row['nama_akun'],
            'jumlah' => $jumlah
        ];
        $arusKas['operasi']['total_keluar'] += $jumlah;
    }
    
    $arusKas['operasi']['netto'] = $arusKas['operasi']['total_masuk'] - $arusKas['operasi']['total_keluar'];
    
    $sql = "SELECT aa.kode_akun, aa.nama_akun, aa.saldo_normal,
                   SUM(CASE WHEN aa.saldo_normal = 'debit' THEN dj.debit_idr ELSE dj.kredit_idr END) as jumlah
            FROM detail_jurnal dj
            JOIN jurnal_umum j ON dj.id_jurnal = j.id
            JOIN akun_akuntansi aa ON dj.id_akun = aa.id
            WHERE aa.kode_akun LIKE '1%' AND aa.status = 'aktif'
            AND j.tanggal_jurnal BETWEEN ? AND ? AND j.status IN ('posted','approved')
            GROUP BY aa.id, aa.kode_akun, aa.nama_akun, aa.saldo_normal
            ORDER BY aa.kode_akun";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $tanggalMulai, $tanggalSelesai);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $jumlah = $row['jumlah'] / $kurs;
        if ($row['saldo_normal'] == 'debit') {
            $arusKas['investasi']['keluar'][] = [
                'kode_akun' => $row['kode_akun'],
                'nama_akun' => $row['nama_akun'],
                'jumlah' => $jumlah
            ];
            $arusKas['investasi']['total_keluar'] += $jumlah;
        } else {
            $arusKas['investasi']['masuk'][] = [
                'kode_akun' => $row['kode_akun'],
                'nama_akun' => $row['nama_akun'],
                'jumlah' => $jumlah
            ];
            $arusKas['investasi']['total_masuk'] += $jumlah;
        }
    }
    
    $arusKas['investasi']['netto'] = $arusKas['investasi']['total_masuk'] - $arusKas['investasi']['total_keluar'];
    
    $sql = "SELECT aa.kode_akun, aa.nama_akun, aa.saldo_normal,
                   SUM(CASE WHEN aa.saldo_normal = 'debit' THEN dj.debit_idr ELSE dj.kredit_idr END) as jumlah
            FROM detail_jurnal dj
            JOIN jurnal_umum j ON dj.id_jurnal = j.id
            JOIN akun_akuntansi aa ON dj.id_akun = aa.id
            WHERE (aa.kode_akun LIKE '1%' OR aa.kode_akun LIKE '1%') AND aa.status = 'aktif'
            AND j.tanggal_jurnal BETWEEN ? AND ? AND j.status IN ('posted','approved')
            GROUP BY aa.id, aa.kode_akun, aa.nama_akun, aa.saldo_normal
            ORDER BY aa.kode_akun";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $tanggalMulai, $tanggalSelesai);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $jumlah = $row['jumlah'] / $kurs;
        if ($row['saldo_normal'] == 'debit') {
            $arusKas['pendanaan']['keluar'][] = [
                'kode_akun' => $row['kode_akun'],
                'nama_akun' => $row['nama_akun'],
                'jumlah' => $jumlah
            ];
            $arusKas['pendanaan']['total_keluar'] += $jumlah;
        } else {
            $arusKas['pendanaan']['masuk'][] = [
                'kode_akun' => $row['kode_akun'],
                'nama_akun' => $row['nama_akun'],
                'jumlah' => $jumlah
            ];
            $arusKas['pendanaan']['total_masuk'] += $jumlah;
        }
    }
    
    $arusKas['pendanaan']['netto'] = $arusKas['pendanaan']['total_masuk'] - $arusKas['pendanaan']['total_keluar'];
    
    $arusKas['total_netto'] = $arusKas['operasi']['netto'] + $arusKas['investasi']['netto'] + $arusKas['pendanaan']['netto'];
    $arusKas['saldo_akhir'] = $arusKas['saldo_awal'] + $arusKas['total_netto'];
    
    return $arusKas;
}

$arusKasData = calculateArusKas($tanggalMulai, $tanggalSelesai, $kurs);

if ($format === 'excel') {
    $exportData = [];
    
    $exportData[] = ['', 'SALDO AWAL KAS', $arusKasData['saldo_awal']];
    
    foreach ($arusKasData['operasi']['masuk'] as $item) {
        $exportData[] = [$item['kode_akun'], $item['nama_akun'], $item['jumlah']];
    }
    $exportData[] = ['', 'TOTAL MASUK OPERASI', $arusKasData['operasi']['total_masuk']];
    
    foreach ($arusKasData['operasi']['keluar'] as $item) {
        $exportData[] = [$item['kode_akun'], $item['nama_akun'], -$item['jumlah']];
    }
    $exportData[] = ['', 'TOTAL KELUAR OPERASI', -$arusKasData['operasi']['total_keluar']];
    $exportData[] = ['', 'ARUS KAS OPERASI NETTO', $arusKasData['operasi']['netto']];
    
    foreach ($arusKasData['investasi']['masuk'] as $item) {
        $exportData[] = [$item['kode_akun'], $item['nama_akun'], $item['jumlah']];
    }
    $exportData[] = ['', 'TOTAL MASUK INVESTASI', $arusKasData['investasi']['total_masuk']];
    
    foreach ($arusKasData['investasi']['keluar'] as $item) {
        $exportData[] = [$item['kode_akun'], $item['nama_akun'], -$item['jumlah']];
    }
    $exportData[] = ['', 'TOTAL KELUAR INVESTASI', -$arusKasData['investasi']['total_keluar']];
    $exportData[] = ['', 'ARUS KAS INVESTASI NETTO', $arusKasData['investasi']['netto']];
    
    foreach ($arusKasData['pendanaan']['masuk'] as $item) {
        $exportData[] = [$item['kode_akun'], $item['nama_akun'], $item['jumlah']];
    }
    $exportData[] = ['', 'TOTAL MASUK PENDANAAN', $arusKasData['pendanaan']['total_masuk']];
    
    foreach ($arusKasData['pendanaan']['keluar'] as $item) {
        $exportData[] = [$item['kode_akun'], $item['nama_akun'], -$item['jumlah']];
    }
    $exportData[] = ['', 'TOTAL KELUAR PENDANAAN', -$arusKasData['pendanaan']['total_keluar']];
    $exportData[] = ['', 'ARUS KAS PENDANAAN NETTO', $arusKasData['pendanaan']['netto']];
    
    $exportData[] = ['', 'TOTAL ARUS KAS NETTO', $arusKasData['total_netto']];
    $exportData[] = ['', 'SALDO AKHIR KAS', $arusKasData['saldo_akhir']];
    
    exportToExcel($exportData, "arus-kas-{$tanggalMulai}-{$tanggalSelesai}", [
        'Kode Akun', 'Nama Akun', 'Jumlah'
    ]);
}
?>

<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="mb-0">Arus Kas</h2>
        <p class="text-muted mb-0">Laporan arus kas (Cash Flow Statement)</p>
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
        <p class="text-muted mb-0">LAPORAN ARUS KAS</p>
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

<div class="card fade-in" id="arusKasCard">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-chart-line me-2"></i>Laporan Arus Kas
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead class="table-light">
                    <tr>
                        <th style="width: 40%">Deskripsi</th>
                        <th class="text-end" style="width: 15%">Kode</th>
                        <th class="text-end" style="width: 45%">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="table-dark fw-bold">
                        <td colspan="2">SALDO AWAL KAS</td>
                        <td class="text-end"><?= formatCurrency($arusKasData['saldo_awal'], $mataUangInfo['kode_mata_uang']) ?></td>
                    </tr>
                    
                    <tr class="table-primary">
                        <th colspan="3">ARUS KAS DARI AKTIVITAS OPERASI</th>
                    </tr>
                    
                    <tr class="table-success">
                        <th colspan="3">Penerimaan Kas Operasi</th>
                    </tr>
                    <?php if (!empty($arusKasData['operasi']['masuk'])): ?>
                        <?php foreach ($arusKasData['operasi']['masuk'] as $item): ?>
                            <tr>
                                <td><?= $item['nama_akun'] ?></td>
                                <td class="text-end"><?= $item['kode_akun'] ?></td>
                                <td class="text-end text-success"><?= formatCurrency($item['jumlah'], $mataUangInfo['kode_mata_uang']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted">Tidak ada penerimaan kas operasi</td>
                        </tr>
                    <?php endif; ?>
                    <tr class="table-success fw-bold">
                        <td colspan="2">Total Penerimaan Operasi</td>
                        <td class="text-end text-success"><?= formatCurrency($arusKasData['operasi']['total_masuk'], $mataUangInfo['kode_mata_uang']) ?></td>
                    </tr>
                    
                    <tr class="table-danger">
                        <th colspan="3">Pengeluaran Kas Operasi</th>
                    </tr>
                    <?php if (!empty($arusKasData['operasi']['keluar'])): ?>
                        <?php foreach ($arusKasData['operasi']['keluar'] as $item): ?>
                            <tr>
                                <td><?= $item['nama_akun'] ?></td>
                                <td class="text-end"><?= $item['kode_akun'] ?></td>
                                <td class="text-end text-danger">(<?= formatCurrency($item['jumlah'], $mataUangInfo['kode_mata_uang']) ?>)</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted">Tidak ada pengeluaran kas operasi</td>
                        </tr>
                    <?php endif; ?>
                    <tr class="table-danger fw-bold">
                        <td colspan="2">Total Pengeluaran Operasi</td>
                        <td class="text-end text-danger">(<?= formatCurrency($arusKasData['operasi']['total_keluar'], $mataUangInfo['kode_mata_uang']) ?>)</td>
                    </tr>
                    
                    <tr class="table-primary fw-bold">
                        <td colspan="2">ARUS KAS OPERASI NETTO</td>
                        <td class="text-end">
                            <?= formatCurrency(abs($arusKasData['operasi']['netto']), $mataUangInfo['kode_mata_uang']) ?>
                            <?= $arusKasData['operasi']['netto'] >= 0 ? '' : '(K)' ?>
                        </td>
                    </tr>
                    
                    <tr class="table-info">
                        <th colspan="3">ARUS KAS DARI AKTIVITAS INVESTASI</th>
                    </tr>
                    
                    <tr class="table-success">
                        <th colspan="3">Penerimaan Kas Investasi</th>
                    </tr>
                    <?php if (!empty($arusKasData['investasi']['masuk'])): ?>
                        <?php foreach ($arusKasData['investasi']['masuk'] as $item): ?>
                            <tr>
                                <td><?= $item['nama_akun'] ?></td>
                                <td class="text-end"><?= $item['kode_akun'] ?></td>
                                <td class="text-end text-success"><?= formatCurrency($item['jumlah'], $mataUangInfo['kode_mata_uang']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted">Tidak ada penerimaan kas investasi</td>
                        </tr>
                    <?php endif; ?>
                    <tr class="table-success fw-bold">
                        <td colspan="2">Total Penerimaan Investasi</td>
                        <td class="text-end text-success"><?= formatCurrency($arusKasData['investasi']['total_masuk'], $mataUangInfo['kode_mata_uang']) ?></td>
                    </tr>
                    
                    <tr class="table-danger">
                        <th colspan="3">Pengeluaran Kas Investasi</th>
                    </tr>
                    <?php if (!empty($arusKasData['investasi']['keluar'])): ?>
                        <?php foreach ($arusKasData['investasi']['keluar'] as $item): ?>
                            <tr>
                                <td><?= $item['nama_akun'] ?></td>
                                <td class="text-end"><?= $item['kode_akun'] ?></td>
                                <td class="text-end text-danger">(<?= formatCurrency($item['jumlah'], $mataUangInfo['kode_mata_uang']) ?>)</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted">Tidak ada pengeluaran kas investasi</td>
                        </tr>
                    <?php endif; ?>
                    <tr class="table-danger fw-bold">
                        <td colspan="2">Total Pengeluaran Investasi</td>
                        <td class="text-end text-danger">(<?= formatCurrency($arusKasData['investasi']['total_keluar'], $mataUangInfo['kode_mata_uang']) ?>)</td>
                    </tr>
                    
                    <tr class="table-info fw-bold">
                        <td colspan="2">ARUS KAS INVESTASI NETTO</td>
                        <td class="text-end">
                            <?= formatCurrency(abs($arusKasData['investasi']['netto']), $mataUangInfo['kode_mata_uang']) ?>
                            <?= $arusKasData['investasi']['netto'] >= 0 ? '' : '(K)' ?>
                        </td>
                    </tr>
                    
                    <tr class="table-warning">
                        <th colspan="3">ARUS KAS DARI AKTIVITAS PENDANAAN</th>
                    </tr>
                    
                    <tr class="table-success">
                        <th colspan="3">Penerimaan Kas Pendanaan</th>
                    </tr>
                    <?php if (!empty($arusKasData['pendanaan']['masuk'])): ?>
                        <?php foreach ($arusKasData['pendanaan']['masuk'] as $item): ?>
                            <tr>
                                <td><?= $item['nama_akun'] ?></td>
                                <td class="text-end"><?= $item['kode_akun'] ?></td>
                                <td class="text-end text-success"><?= formatCurrency($item['jumlah'], $mataUangInfo['kode_mata_uang']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted">Tidak ada penerimaan kas pendanaan</td>
                        </tr>
                    <?php endif; ?>
                    <tr class="table-success fw-bold">
                        <td colspan="2">Total Penerimaan Pendanaan</td>
                        <td class="text-end text-success"><?= formatCurrency($arusKasData['pendanaan']['total_masuk'], $mataUangInfo['kode_mata_uang']) ?></td>
                    </tr>
                    
                    <tr class="table-danger">
                        <th colspan="3">Pengeluaran Kas Pendanaan</th>
                    </tr>
                    <?php if (!empty($arusKasData['pendanaan']['keluar'])): ?>
                        <?php foreach ($arusKasData['pendanaan']['keluar'] as $item): ?>
                            <tr>
                                <td><?= $item['nama_akun'] ?></td>
                                <td class="text-end"><?= $item['kode_akun'] ?></td>
                                <td class="text-end text-danger">(<?= formatCurrency($item['jumlah'], $mataUangInfo['kode_mata_uang']) ?>)</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted">Tidak ada pengeluaran kas pendanaan</td>
                        </tr>
                    <?php endif; ?>
                    <tr class="table-danger fw-bold">
                        <td colspan="2">Total Pengeluaran Pendanaan</td>
                        <td class="text-end text-danger">(<?= formatCurrency($arusKasData['pendanaan']['total_keluar'], $mataUangInfo['kode_mata_uang']) ?>)</td>
                    </tr>
                    
                    <tr class="table-warning fw-bold">
                        <td colspan="2">ARUS KAS PENDANAAN NETTO</td>
                        <td class="text-end">
                            <?= formatCurrency(abs($arusKasData['pendanaan']['netto']), $mataUangInfo['kode_mata_uang']) ?>
                            <?= $arusKasData['pendanaan']['netto'] >= 0 ? '' : '(K)' ?>
                        </td>
                    </tr>
                    
                    <tr class="table-dark fw-bold">
                        <td colspan="2">TOTAL ARUS KAS NETTO</td>
                        <td class="text-end">
                            <?= formatCurrency(abs($arusKasData['total_netto']), $mataUangInfo['kode_mata_uang']) ?>
                            <?= $arusKasData['total_netto'] >= 0 ? '' : '(K)' ?>
                        </td>
                    </tr>
                    
                    <tr class="table-dark fw-bold">
                        <td colspan="2">SALDO AKHIR KAS</td>
                        <td class="text-end"><?= formatCurrency($arusKasData['saldo_akhir'], $mataUangInfo['kode_mata_uang']) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <div class="row mt-4">
            <div class="col-md-3">
                <div class="card border-primary">
                    <div class="card-body text-center">
                        <h6 class="text-primary">Arus Kas Operasi</h6>
                        <h5 class="text-primary"><?= formatCurrency($arusKasData['operasi']['netto'], $mataUangInfo['kode_mata_uang']) ?></h5>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-info">
                    <div class="card-body text-center">
                        <h6 class="text-info">Arus Kas Investasi</h6>
                        <h5 class="text-info"><?= formatCurrency($arusKasData['investasi']['netto'], $mataUangInfo['kode_mata_uang']) ?></h5>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-warning">
                    <div class="card-body text-center">
                        <h6 class="text-warning">Arus Kas Pendanaan</h6>
                        <h5 class="text-warning"><?= formatCurrency($arusKasData['pendanaan']['netto'], $mataUangInfo['kode_mata_uang']) ?></h5>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-success">
                    <div class="card-body text-center">
                        <h6 class="text-success">Total Arus Kas Netto</h6>
                        <h5 class="text-success"><?= formatCurrency($arusKasData['total_netto'], $mataUangInfo['kode_mata_uang']) ?></h5>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-4">
            <h6>Visualisasi Arus Kas</h6>
            <div class="row">
                <div class="col-md-4">
                    <div class="progress" style="height: 30px;">
                        <div class="progress-bar bg-success" role="progressbar" 
                             style="width: <?= min(100, max(0, ($arusKasData['operasi']['total_masuk'] / max($arusKasData['operasi']['total_masuk'] + $arusKasData['operasi']['total_keluar'], 1)) * 100)) ?>%" 
                             title="Penerimaan: <?= formatCurrency($arusKasData['operasi']['total_masuk'], $mataUangInfo['kode_mata_uang']) ?>">
                            Operasi
                        </div>
                    </div>
                    <small class="text-muted">Operasi: <?= formatCurrency($arusKasData['operasi']['netto'], $mataUangInfo['kode_mata_uang']) ?></small>
                </div>
                <div class="col-md-4">
                    <div class="progress" style="height: 30px;">
                        <div class="progress-bar bg-info" role="progressbar" 
                             style="width: <?= min(100, max(0, ($arusKasData['investasi']['total_masuk'] / max($arusKasData['investasi']['total_masuk'] + $arusKasData['investasi']['total_keluar'], 1)) * 100)) ?>%" 
                             title="Penerimaan: <?= formatCurrency($arusKasData['investasi']['total_masuk'], $mataUangInfo['kode_mata_uang']) ?>">
                            Investasi
                        </div>
                    </div>
                    <small class="text-muted">Investasi: <?= formatCurrency($arusKasData['investasi']['netto'], $mataUangInfo['kode_mata_uang']) ?></small>
                </div>
                <div class="col-md-4">
                    <div class="progress" style="height: 30px;">
                        <div class="progress-bar bg-warning" role="progressbar" 
                             style="width: <?= min(100, max(0, ($arusKasData['pendanaan']['total_masuk'] / max($arusKasData['pendanaan']['total_masuk'] + $arusKasData['pendanaan']['total_keluar'], 1)) * 100)) ?>%" 
                             title="Penerimaan: <?= formatCurrency($arusKasData['pendanaan']['total_masuk'], $mataUangInfo['kode_mata_uang']) ?>">
                            Pendanaan
                        </div>
                    </div>
                    <small class="text-muted">Pendanaan: <?= formatCurrency($arusKasData['pendanaan']['netto'], $mataUangInfo['kode_mata_uang']) ?></small>
                </div>
            </div>
        </div>
    </div>
</div>

<style media="print">
    .no-print { display: none !important; }
    .card { border: 1px solid #000 !important; page-break-inside: avoid; }
    .table { font-size: 12px; }
    .text-primary, .text-info, .text-warning, .text-success, .text-danger { color: #000 !important; }
    .border-primary, .border-info, .border-warning, .border-success { border-color: #000 !important; }
    .bg-primary, .bg-info, .bg-warning, .bg-success, .bg-danger { background-color: #f8f9fa !important; color: #000 !important; }
    .progress { display: none !important; }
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
</script>

<?php require_once '../includes/footer.php'; ?>
