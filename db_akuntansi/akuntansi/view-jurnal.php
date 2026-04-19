<?php
$pageTitle = 'Detail Jurnal';
require_once '../includes/header.php';

$conn = getDBConnection();

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    echo "<div class='alert alert-danger'>ID tidak valid</div>";
    require_once '../includes/footer.php';
    exit;
}

$sql = "SELECT * FROM jurnal_umum WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$jurnal = $stmt->get_result()->fetch_assoc();

if (!$jurnal) {
    echo "<div class='alert alert-danger'>Jurnal tidak ditemukan</div>";
    require_once '../includes/footer.php';
    exit;
}

$sqlDetail = "SELECT dj.*, a.kode_akun, a.nama_akun
              FROM detail_jurnal dj
              JOIN akun_akuntansi a ON dj.id_akun = a.id
              WHERE dj.id_jurnal = ?";
$stmt = $conn->prepare($sqlDetail);
$stmt->bind_param("i", $id);
$stmt->execute();
$details = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<div class="container mt-4">
    <h3>Detail Jurnal</h3>

    <div class="card mb-3">
        <div class="card-body">
            <p><strong>No Jurnal:</strong> <?= htmlspecialchars($jurnal['no_jurnal']) ?></p>
            <p><strong>Tanggal:</strong> <?= date('d/m/Y', strtotime($jurnal['tanggal_jurnal'])) ?></p>
            <p><strong>Keterangan:</strong> <?= htmlspecialchars($jurnal['keterangan'] ?? '-') ?></p>
            <p><strong>Status:</strong> <?= ucfirst($jurnal['status']) ?></p>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            Detail Transaksi
        </div>
        <div class="card-body table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Kode Akun</th>
                        <th>Nama Akun</th>
                        <th>Keterangan</th>
                        <th>Debit</th>
                        <th>Kredit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $totalDebit = 0;
                    $totalKredit = 0;
                    ?>

                    <?php foreach ($details as $d): ?>
                        <?php 
                        $totalDebit += $d['debit'];
                        $totalKredit += $d['kredit'];
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($d['kode_akun']) ?></td>
                            <td><?= htmlspecialchars($d['nama_akun']) ?></td>
                            <td><?= htmlspecialchars($d['keterangan'] ?? '-') ?></td>
                            <td><?= number_format($d['debit'], 2, ',', '.') ?></td>
                            <td><?= number_format($d['kredit'], 2, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <tr class="table-primary">
                        <th colspan="3">TOTAL</th>
                        <th><?= number_format($totalDebit, 2, ',', '.') ?></th>
                        <th><?= number_format($totalKredit, 2, ',', '.') ?></th>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <a href="jurnal-umum.php" class="btn btn-secondary mt-3">← Kembali</a>
</div>

<?php require_once '../includes/footer.php'; ?>