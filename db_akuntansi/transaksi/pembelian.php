<?php
$pageTitle = 'Transaksi Pembelian';
require_once '../includes/header.php';

$conn = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'save') {
        $conn->begin_transaction();
        
        try {
            $noTransaksi = generateTransactionNumber('SBL');
            $tanggalTransaksi = $_POST['tanggal_transaksi'];
            $idPemasok = intval($_POST['id_pemasok']);
            $idMataUang = intval($_POST['id_mata_uang']);
            $kursMataUang = floatval($_POST['kurs_mata_uang']);
            $jenisTransaksiEksporImpor = sanitize($_POST['jenis_transaksi_ekspor_impor']);
            $keterangan = sanitize($_POST['keterangan']);
            $totalTransaksi = floatval($_POST['total_transaksi']);
            
            $periodeAktif = getSetting('periode_akuntansi_aktif', 1);
            
            $sql = "INSERT INTO transaksi (no_transaksi, tanggal_transaksi, jenis_transaksi, id_pemasok, id_mata_uang, kurs_mata_uang, jenis_transaksi_ekspor_impor, keterangan, total_transaksi, status, created_by, id_periode_akuntansi) 
                    VALUES (?, ?, 'pembelian', ?, ?, ?, ?, ?, ?, 'draft', ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                "ssiidsdsii",
                $noTransaksi,                 
                $tanggalTransaksi,            
                $idPemasok,                   
                $idMataUang,                  
                $kursMataUang,                
                $jenisTransaksiEksporImpor,   
                $keterangan,                  
                $totalTransaksi,             
                $_SESSION['user_id'],         
                $periodeAktif                 
            );
            $stmt->execute();
            $idTransaksi = $conn->insert_id;
            
            $items = json_decode($_POST['items'], true);
            foreach ($items as $item) {
                $idAkun   = intval($item['akun']);
                $idBarang = intval($item['barang']);
                $jumlah = floatval($item['jumlah']);
                $tipe = $item['tipe'];
                
                $sql = "INSERT INTO detail_transaksi (id_transaksi, id_akun, id_barang, keterangan, jumlah, tipe, id_mata_uang, kurs) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("iiisdsid", $idTransaksi, $idAkun, $idBarang, $keterangan, $jumlah, $tipe, $idMataUang, $kursMataUang);
                $stmt->execute();
                
                if ($idBarang && $tipe == 'debit') {
                    updateStokPembelian($idBarang, $item['jumlah_barang'], 'masuk', 'pembelian', $idTransaksi);
                }
            }
            
            if ($_POST['jenis_pembayaran'] == 'kredit') {
                $noHutang = generateTransactionNumber('HUT');
                $tanggalJatuhTempo = $_POST['tanggal_jatuh_tempo'];
                $jumlahHutang = $totalTransaksi;
                
                $sql = "INSERT INTO hutang (no_hutang, id_pemasok, id_transaksi, jumlah_hutang, tanggal_jatuh_tempo) 
                        VALUES (?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("siids", $noHutang, $idPemasok, $idTransaksi, $jumlahHutang, $tanggalJatuhTempo);
                $stmt->execute();
            }
            
            $conn->commit();
            logActivity($_SESSION['user_id'], 'Tambah pembelian: ' . $noTransaksi, 'transaksi', $idTransaksi);
            setFlashMessage('success', 'Transaksi pembelian berhasil disimpan!');
            redirect('pembelian.php');
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Gagal menyimpan transaksi: ' . $e->getMessage();
        }
    }
}

function updateStokPembelian($idBarang, $jumlah, $tipe, $referensiTipe, $referensiId) {
    $conn = getDBConnection();
    
    $sql = "SELECT * FROM stok_barang WHERE id_barang = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $idBarang);
    $stmt->execute();
    $stok = $stmt->get_result()->fetch_assoc();
    
    if ($stok) {
        $stokSebelum = $stok['jumlah_stok'];
        $stokSesudah = $stokSebelum + $jumlah;
        
        $sql = "UPDATE stok_barang SET jumlah_stok = ?, tanggal_update_terakhir = NOW() WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("di", $stokSesudah, $stok['id']);
        $stmt->execute();
        
        $sql = "INSERT INTO mutasi_stok (id_barang, id_gudang, tipe_mutasi, jumlah_mutasi, stok_sebelum, stok_sesudah, referensi_tipe, referensi_id, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iisddssi", $idBarang, $stok['id_gudang'], $tipe, $jumlah, $stokSebelum, $stokSesudah, $referensiTipe, $referensiId, $_SESSION['user_id']);
        $stmt->execute();
    }
}

$mataUang = $conn->query("SELECT * FROM mata_uang WHERE status = 'aktif' ORDER BY kode_mata_uang");
$pemasok = $conn->query("SELECT * FROM pemasok WHERE status = 'aktif' ORDER BY nama_pemasok");
$akunPembelian = $conn->query("SELECT * FROM akun_akuntansi WHERE jenis_akun = 'beban' AND status = 'aktif' ORDER BY kode_akun");
$barang = $conn->query("SELECT * FROM barang WHERE status_barang = 'aktif' ORDER BY nama_barang");

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$perPage = 10;
$search = sanitize($_GET['search'] ?? '');

$whereClause = "WHERE t.jenis_transaksi = 'pembelian'";
if ($search) {
    $whereClause .= " AND (t.no_transaksi LIKE '%$search%' OR p.nama_pemasok LIKE '%$search%')";
}

$sql = "SELECT t.*, p.nama_pemasok, mu.kode_mata_uang, mu.simbol 
        FROM transaksi t
        LEFT JOIN pemasok p ON t.id_pemasok = p.id
        LEFT JOIN mata_uang mu ON t.id_mata_uang = mu.id
        $whereClause
        ORDER BY t.tanggal_transaksi DESC";
$transactions = paginate($sql, $page, $perPage);
?>

<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="mb-0">Transaksi Pembelian</h2>
        <p class="text-muted mb-0">Kelola transaksi pembelian impor dan lokal</p>
    </div>
    <div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#pembelianModal">
            <i class="fas fa-plus me-2"></i>Transaksi Baru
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
                <a href="pembelian.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card fade-in">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-shopping-cart me-2"></i>Daftar Transaksi Pembelian
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Tanggal</th>
                        <th>Pemasok</th>
                        <th>Jenis</th>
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
                                <td><?= $trans['nama_pemasok'] ?: '-' ?></td>
                                <td>
                                    <span class="badge bg-<?= $trans['jenis_transaksi_ekspor_impor'] == 'impor' ? 'warning' : 'info' ?>">
                                        <?= ucfirst($trans['jenis_transaksi_ekspor_impor']) ?>
                                    </span>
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
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="fas fa-shopping-cart fa-3x mb-3"></i>
                                <p>Belum ada transaksi pembelian</p>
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

<div class="modal fade" id="pembelianModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Transaksi Pembelian Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="pembelianForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <input type="hidden" name="items" id="itemsData">
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="tanggal_transaksi" class="form-label">Tanggal Transaksi *</label>
                            <input type="date" class="form-control" id="tanggal_transaksi" name="tanggal_transaksi" required value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="id_pemasok" class="form-label">Pemasok *</label>
                            <select class="form-select" id="id_pemasok" name="id_pemasok" required>
                                <option value="">Pilih Pemasok</option>
                                <?php while ($pem = $pemasok->fetch_assoc()): ?>
                                    <option value="<?= $pem['id'] ?>"><?= $pem['nama_pemasok'] ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="jenis_transaksi_ekspor_impor" class="form-label">Jenis Transaksi *</label>
                            <select class="form-select" id="jenis_transaksi_ekspor_impor" name="jenis_transaksi_ekspor_impor" required>
                                <option value="lokal">Lokal</option>
                                <option value="impor">Impor</option>
                                <option value="ekspor">Ekspor</option>
                            </select>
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
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="jenis_pembayaran" class="form-label">Jenis Pembayaran</label>
                            <select class="form-select" id="jenis_pembayaran" name="jenis_pembayaran" onchange="toggleJatuhTempo()">
                                <option value="cash">Cash</option>
                                <option value="kredit">Kredit</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="jatuhTempoField" style="display: none;">
                            <label for="tanggal_jatuh_tempo" class="form-label">Tanggal Jatuh Tempo</label>
                            <input type="date" class="form-control" id="tanggal_jatuh_tempo" name="tanggal_jatuh_tempo">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Detail Transaksi</label>
                        <div class="table-responsive">
                            <table class="table" id="itemsTable">
                                <thead>
                                    <tr>
                                        <th>Akun</th>
                                        <th>Barang</th>
                                        <th>Keterangan</th>
                                        <th>Jumlah</th>
                                        <th>Qty</th>
                                        <th>Tipe</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>
                                            <select class="form-select" name="akun[]">
                                                <?php while ($akun = $akunPembelian->fetch_assoc()): ?>
                                                    <option value="<?= $akun['id'] ?>"><?= $akun['kode_akun'] ?> - <?= $akun['nama_akun'] ?></option>
                                                <?php endwhile; ?>
                                            </select>
                                        </td>
                                        <td>
                                            <select class="form-select" name="barang[]">
                                                <option value="">Pilih Barang</option>
                                                <?php while ($brg = $barang->fetch_assoc()): ?>
                                                    <option value="<?= $brg['id'] ?>"><?= $brg['nama_barang'] ?></option>
                                                <?php endwhile; ?>
                                            </select>
                                        </td>
                                        <td><input type="text" class="form-control" name="keterangan[]"></td>
                                        <td><input type="number" class="form-control" name="jumlah[]" step="0.01" required></td>
                                        <td><input type="number" class="form-control" name="qty[]" step="0.001" value="0"></td>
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
                            <label for="total_transaksi" class="form-label">Total Transaksi</label>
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
    tbody.appendChild(newRow);
}

function removeRow(button) {
    const row = button.closest('tr');
    if (document.querySelectorAll('#itemsTable tbody tr').length > 1) {
        row.remove();
    }
}

function toggleJatuhTempo() {
    const jenis = document.getElementById('jenis_pembayaran').value;
    const jatuhTempoField = document.getElementById('jatuhTempoField');
    jatuhTempoField.style.display = jenis === 'kredit' ? 'block' : 'none';
}

function viewTransaction(id) {
    window.location.href = `view-pembelian.php?id=${id}`;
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

document.getElementById('pembelianForm').addEventListener('submit', function(e) {
    const items = [];
    document.querySelectorAll('#itemsTable tbody tr').forEach(row => {
        const akun = row.querySelector('select[name="akun[]"]').value;
        const barang = row.querySelector('select[name="barang[]"]').value;
        const keterangan = row.querySelector('input[name="keterangan[]"]').value;
        const jumlah = row.querySelector('input[name="jumlah[]"]').value;
        const qty = row.querySelector('input[name="qty[]"]').value;
        const tipe = row.querySelector('select[name="tipe[]"]').value;
        
        if (akun && jumlah) {
            items.push({ akun, barang, keterangan, jumlah, qty, tipe });
        }
    });
    
    document.getElementById('itemsData').value = JSON.stringify(items);
});
</script>

<?php require_once '../includes/footer.php'; ?>
