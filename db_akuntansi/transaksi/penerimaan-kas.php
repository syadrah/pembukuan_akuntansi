<?php
$pageTitle = 'Penerimaan Kas';
require_once '../includes/header.php';

$conn = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'save') {
        $conn->begin_transaction();
        
        try {
            $noTransaksi = generateTransactionNumber('PKM');
            $tanggalTransaksi = $_POST['tanggal_transaksi'];
            $idMataUang = intval($_POST['id_mata_uang']);
            $kursMataUang = floatval($_POST['kurs_mata_uang']);
            $keterangan = sanitize($_POST['keterangan']);
            $totalTransaksi = floatval($_POST['total_transaksi']);
            
            $periodeAktif = getSetting('periode_akuntansi_aktif', 1);
            
            $sql = "INSERT INTO transaksi (no_transaksi, tanggal_transaksi, jenis_transaksi, id_mata_uang, kurs_mata_uang, keterangan, total_transaksi, status, created_by, id_periode_akuntansi) 
                    VALUES (?, ?, 'penerimaan_kas', ?, ?, ?, ?, 'draft', ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                "ssidsdii",
                $noTransaksi,
                $tanggalTransaksi,
                $idMataUang,
                $kursMataUang,
                $keterangan,
                $totalTransaksi,
                $_SESSION['user_id'],
                $periodeAktif
            );
            $stmt->execute();
            $idTransaksi = $conn->insert_id;
            
            $items = json_decode($_POST['items'], true);
            foreach ($items as $item) {
                $idAkun = intval($item['akun']);
                $jumlah = floatval($item['jumlah']);
                $tipe = $item['tipe'];
                
                $sql = "INSERT INTO detail_transaksi (id_transaksi, id_akun, keterangan, jumlah, tipe, id_mata_uang, kurs) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("iisdsid", $idTransaksi, $idAkun, $keterangan, $jumlah, $tipe, $idMataUang, $kursMataUang);
                $stmt->execute();
            }
            
            if (!empty($_POST['id_piutang'])) {
                $idPiutang = intval($_POST['id_piutang']);
                $jumlahBayar = floatval($_POST['jumlah_bayar']);
                
                $sql = "UPDATE piutang SET jumlah_bayar = jumlah_bayar + ?, sisa_piutang = jumlah_piutang - jumlah_bayar WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("di", $jumlahBayar, $idPiutang);
                $stmt->execute();
                
                $sql = "SELECT sisa_piutang FROM piutang WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $idPiutang);
                $stmt->execute();
                $sisa = $stmt->get_result()->fetch_assoc()['sisa_piutang'];
                
                if ($sisa <= 0) {
                    $sql = "UPDATE piutang SET status = 'lunas' WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $idPiutang);
                    $stmt->execute();
                }
                
                $noPembayaran = generateTransactionNumber('PPI');
                $sql = "INSERT INTO pembayaran_piutang (no_pembayaran, id_piutang, tanggal_pembayaran, jumlah_bayar, id_mata_uang, kurs, keterangan, id_transaksi, created_by) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sisddssii", $noPembayaran, $idPiutang, $tanggalTransaksi, $jumlahBayar, $idMataUang, $kursMataUang, $keterangan, $idTransaksi, $_SESSION['user_id']);
                $stmt->execute();
                
                checkSelisihKurs($idPiutang, $idTransaksi, $jumlahBayar, $kursMataUang);
            }
            
            $conn->commit();
            logActivity($_SESSION['user_id'], 'Tambah penerimaan kas: ' . $noTransaksi, 'transaksi', $idTransaksi);
            setFlashMessage('success', 'Penerimaan kas berhasil disimpan!');
            redirect('penerimaan-kas.php');
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Gagal menyimpan transaksi: ' . $e->getMessage();
        }
    }
}

function checkSelisihKurs($idPiutang, $idTransaksi, $jumlahBayar, $kursBayar) {
    $conn = getDBConnection();
    
    $sql = "SELECT t.kurs_mata_uang, t.total_transaksi FROM transaksi t 
            JOIN piutang p ON t.id = p.id_transaksi WHERE p.id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $idPiutang);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $kursAwal = $row['kurs_mata_uang'];
        $jumlahTransaksi = $row['total_transaksi'];
        
        if ($kursBayar != $kursAwal) {
            $selisih = ($kursBayar - $kursAwal) * $jumlahBayar;
            $tipeSelisih = $selisih >= 0 ? 'untung' : 'rugi';
            
            $sql = "SELECT id FROM akun_akuntansi WHERE kode_akun IN ('4113', '5236') AND status = 'aktif'";
            $result = $conn->query($sql);
            $akunSelisih = $result->fetch_assoc();
            
            if ($akunSelisih) {
                $sql = "INSERT INTO selisih_kurs (id_transaksi, id_pembayaran, kurs_awal, kurs_bayar, jumlah_transaksi, id_akun_selisih_kurs, keterangan, created_by) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $keterangan = "Selisih kurs pembayaran piutang ID: $idPiutang";
                $stmt->bind_param("iidddisi", $idTransaksi, $idPiutang, $kursAwal, $kursBayar, $jumlahBayar, $akunSelisih['id'], $keterangan, $_SESSION['user_id']);
                $stmt->execute();
            }
        }
    }
}

$mataUang = $conn->query("SELECT * FROM mata_uang WHERE status = 'aktif' ORDER BY kode_mata_uang");
$akunKas = $conn->query("SELECT * FROM akun_akuntansi WHERE kode_akun LIKE '111%' AND status = 'aktif' ORDER BY kode_akun");
$akunPendapatan = $conn->query("SELECT * FROM akun_akuntansi WHERE jenis_akun = 'pendapatan' AND status = 'aktif' ORDER BY kode_akun");

$piutang = $conn->query("SELECT p.*, pl.nama_pelanggan, t.no_transaksi, mu.kode_mata_uang 
                        FROM piutang p 
                        JOIN pelanggan pl ON p.id_pelanggan = pl.id 
                        JOIN transaksi t ON p.id_transaksi = t.id 
                        JOIN mata_uang mu ON t.id_mata_uang = mu.id 
                        WHERE p.status = 'belum_lunas' 
                        ORDER BY p.tanggal_jatuh_tempo");

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$perPage = 10;
$search = sanitize($_GET['search'] ?? '');

$whereClause = "WHERE t.jenis_transaksi = 'penerimaan_kas'";
if ($search) {
    $whereClause .= " AND (t.no_transaksi LIKE '%$search%' OR t.keterangan LIKE '%$search%')";
}

$sql = "SELECT t.*, mu.kode_mata_uang, mu.simbol 
        FROM transaksi t
        LEFT JOIN mata_uang mu ON t.id_mata_uang = mu.id
        $whereClause
        ORDER BY t.tanggal_transaksi DESC";
$transactions = paginate($sql, $page, $perPage);
?>

<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="mb-0">Penerimaan Kas</h2>
        <p class="text-muted mb-0">Kelola penerimaan kas dan pembayaran piutang</p>
    </div>
    <div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#penerimaanModal">
            <i class="fas fa-plus me-2"></i>Penerimaan Baru
        </button>
    </div>
</div>

<?php $success = getFlashMessage('success'); ?>
<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?= $success ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card mb-4 fade-in">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-8">
                <input type="text" class="form-control" name="search" placeholder="Cari transaksi..." value="<?= $search ?>">
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-outline-primary me-2">
                    <i class="fas fa-search me-2"></i>Cari
                </button>
                <a href="penerimaan-kas.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card fade-in">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-money-bill-wave me-2"></i>Daftar Penerimaan Kas
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Tanggal</th>
                        <th>Keterangan</th>
                        <th>Mata Uang</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($transactions['data'])): ?>
                        <?php foreach ($transactions['data'] as $trans): ?>
                            <tr>
                                <td><strong><?= $trans['no_transaksi'] ?></strong></td>
                                <td><?= date('d/m/Y', strtotime($trans['tanggal_transaksi'])) ?></td>
                                <td><?= $trans['keterangan'] ?: '-' ?></td>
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
                                    <div class="btn-group">
                                        <button class="btn btn-sm btn-outline-primary" onclick="viewTransaction(<?= $trans['id'] ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if ($trans['status'] == 'draft'): ?>
                                            <button class="btn btn-sm btn-outline-success" onclick="postTransaction(<?= $trans['id'] ?>)">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="fas fa-money-bill-wave fa-3x mb-3"></i>
                                <p>Belum ada penerimaan kas</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($transactions['total_pages'] > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <?php if ($transactions['page'] > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $transactions['page'] - 1 ?>&search=<?= $search ?>">Previous</a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $transactions['total_pages']; $i++): ?>
                        <li class="page-item <?= $i == $transactions['page'] ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>&search=<?= $search ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($transactions['page'] < $transactions['total_pages']): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $transactions['page'] + 1 ?>&search=<?= $search ?>">Next</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="penerimaanModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Penerimaan Kas Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="penerimaanForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <input type="hidden" name="items" id="itemsData">
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="tanggal_transaksi" class="form-label">Tanggal Transaksi *</label>
                            <input type="date" class="form-control" id="tanggal_transaksi" name="tanggal_transaksi" required value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="id_mata_uang" class="form-label">Mata Uang *</label>
                            <select class="form-select" id="id_mata_uang" name="id_mata_uang" required>
                                <?php while ($mu = $mataUang->fetch_assoc()): ?>
                                    <option value="<?= $mu['id'] ?>"><?= $mu['kode_mata_uang'] ?> - <?= $mu['nama_mata_uang'] ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="kurs_mata_uang" class="form-label">Kurs *</label>
                            <input type="number" class="form-control" id="kurs_mata_uang" name="kurs_mata_uang" step="0.0001" required value="1">
                        </div>
                    </div>
                    
                    <div class="card mb-3">
                        <div class="card-header">
                            <h6 class="mb-0">Pembayaran Piutang (Opsional)</h6>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-8">
                                    <label for="id_piutang" class="form-label">Piutang yang Dibayar</label>
                                    <select class="form-select" id="id_piutang" name="id_piutang" onchange="updatePiutangInfo()">
                                        <option value="">-- Tidak Ada Pembayaran Piutang --</option>
                                        <?php while ($piu = $piutang->fetch_assoc()): ?>
                                            <option value="<?= $piu['id'] ?>" 
                                                    data-jumlah="<?= $piu['sisa_piutang'] ?>" 
                                                    data-mata-uang="<?= $piu['kode_mata_uang'] ?>">
                                                <?= $piu['nama_pelanggan'] ?> - <?= $piu['no_transaksi'] ?> 
                                                (Sisa: <?= formatCurrency($piu['sisa_piutang'], $piu['kode_mata_uang']) ?>)
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="jumlah_bayar" class="form-label">Jumlah Bayar</label>
                                    <input type="number" class="form-control" id="jumlah_bayar" name="jumlah_bayar" step="0.01" value="0">
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Detail Penerimaan</label>
                        <div class="table-responsive">
                            <table class="table" id="itemsTable">
                                <thead>
                                    <tr>
                                        <th>Akun</th>
                                        <th>Keterangan</th>
                                        <th>Jumlah</th>
                                        <th>Tipe</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>
                                            <select class="form-select" name="akun[]">
                                                <option value="">Pilih Akun</option>
                                                <?php while ($akun = $akunKas->fetch_assoc()): ?>
                                                    <option value="<?= $akun['id'] ?>"><?= $akun['kode_akun'] ?> - <?= $akun['nama_akun'] ?></option>
                                                <?php endwhile; ?>
                                                <?php while ($akun = $akunPendapatan->fetch_assoc()): ?>
                                                    <option value="<?= $akun['id'] ?>"><?= $akun['kode_akun'] ?> - <?= $akun['nama_akun'] ?></option>
                                                <?php endwhile; ?>
                                            </select>
                                        </td>
                                        <td><input type="text" class="form-control" name="keterangan[]"></td>
                                        <td><input type="number" class="form-control" name="jumlah[]" step="0.01" required></td>
                                        <td>
                                            <select class="form-select" name="tipe[]">
                                                <option value="debit">Debit</option>
                                                <option value="kredit">Kredit</option>
                                            </select>
                                        </td>
                                        <td><button type="button" class="btn btn-sm btn-danger" onclick="removeRow(this)"><i class="fas fa-trash"></i></button></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addRow()">
                            <i class="fas fa-plus me-2"></i>Tambah Baris
                        </button>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-8">
                            <label for="keterangan" class="form-label">Keterangan</label>
                            <textarea class="form-control" id="keterangan" name="keterangan" rows="3"></textarea>
                        </div>
                        <div class="col-md-4">
                            <label for="total_transaksi" class="form-label">Total Penerimaan</label>
                            <input type="number" class="form-control" id="total_transaksi" name="total_transaksi" step="0.01" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function addRow() {
    const tbody = document.querySelector('#itemsTable tbody');
    const newRow = tbody.rows[0].cloneNode(true);
    
    newRow.querySelectorAll('input').forEach(input => input.value = '');
    newRow.querySelector('select').selectedIndex = 0;
    tbody.appendChild(newRow);
}

function removeRow(button) {
    const row = button.closest('tr');
    if (document.querySelectorAll('#itemsTable tbody tr').length > 1) {
        row.remove();
    }
}

function updatePiutangInfo() {
    const select = document.getElementById('id_piutang');
    const selectedOption = select.options[select.selectedIndex];
    const jumlahBayar = document.getElementById('jumlah_bayar');
    
    if (selectedOption.value) {
        const sisaPiutang = parseFloat(selectedOption.dataset.jumlah) || 0;
        jumlahBayar.value = sisaPiutang;
        jumlahBayar.max = sisaPiutang;
    } else {
        jumlahBayar.value = 0;
        jumlahBayar.removeAttribute('max');
    }
}

function viewTransaction(id) {
    window.location.href = `view-penerimaan.php?id=${id}`;
}

function postTransaction(id) {
    if (confirm('Posting transaksi akan membuat jurnal otomatis. Lanjutkan?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="post">
            <input type="hidden" name="id" value="${id}">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

document.getElementById('penerimaanForm').addEventListener('submit', function(e) {
    const items = [];
    document.querySelectorAll('#itemsTable tbody tr').forEach(row => {
        const akun = row.querySelector('select[name="akun[]"]').value;
        const keterangan = row.querySelector('input[name="keterangan[]"]').value;
        const jumlah = row.querySelector('input[name="jumlah[]"]').value;
        const tipe = row.querySelector('select[name="tipe[]"]').value;
        
        if (akun && jumlah) {
            items.push({ akun, keterangan, jumlah, tipe });
        }
    });
    
    document.getElementById('itemsData').value = JSON.stringify(items);
});
</script>

<?php require_once '../includes/footer.php'; ?>
