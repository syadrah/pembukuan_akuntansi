<?php
$pageTitle = 'Manajemen Pemasok';
require_once '../includes/header.php';

$conn = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'add') {
        $kodePemasok = generateSupplierCode();
        $namaPemasok = sanitize($_POST['nama_pemasok']);
        $alamat = sanitize($_POST['alamat']);
        $kota = sanitize($_POST['kota']);
        $provinsi = sanitize($_POST['provinsi']);
        $negara = sanitize($_POST['negara']);
        $kodePos = sanitize($_POST['kode_pos']);
        $telepon = sanitize($_POST['telepon']);
        $email = sanitize($_POST['email']);
        $npwp = sanitize($_POST['npwp']);
        $kontakPerson = sanitize($_POST['kontak_person']);
        $rekening = sanitize($_POST['rekening']);
        $bank = sanitize($_POST['bank']);
        
        $sql = "INSERT INTO pemasok (kode_pemasok, nama_pemasok, alamat, kota, provinsi, negara, kode_pos, telepon, email, npwp, kontak_person, rekening, bank) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssssssssss", $kodePemasok, $namaPemasok, $alamat, $kota, $provinsi, $negara, $kodePos, $telepon, $email, $npwp, $kontakPerson, $rekening, $bank);
        
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Tambah pemasok: ' . $namaPemasok, 'pemasok', $conn->insert_id);
            setFlashMessage('success', 'Pemasok berhasil ditambahkan!');
            redirect('pemasok.php');
        } else {
            $error = 'Gagal menambahkan pemasok!';
        }
    } elseif ($action == 'edit') {
        $id = intval($_POST['id']);
        $namaPemasok = sanitize($_POST['nama_pemasok']);
        $alamat = sanitize($_POST['alamat']);
        $kota = sanitize($_POST['kota']);
        $provinsi = sanitize($_POST['provinsi']);
        $negara = sanitize($_POST['negara']);
        $kodePos = sanitize($_POST['kode_pos']);
        $telepon = sanitize($_POST['telepon']);
        $email = sanitize($_POST['email']);
        $npwp = sanitize($_POST['npwp']);
        $kontakPerson = sanitize($_POST['kontak_person']);
        $rekening = sanitize($_POST['rekening']);
        $bank = sanitize($_POST['bank']);
        $status = sanitize($_POST['status']);
        
        $sql = "UPDATE pemasok SET nama_pemasok = ?, alamat = ?, kota = ?, provinsi = ?, negara = ?, kode_pos = ?, telepon = ?, email = ?, npwp = ?, kontak_person = ?, rekening = ?, bank = ?, status = ? 
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssssssssssi", $namaPemasok, $alamat, $kota, $provinsi, $negara, $kodePos, $telepon, $email, $npwp, $kontakPerson, $rekening, $bank, $status, $id);
        
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Update pemasok: ' . $namaPemasok, 'pemasok', $id);
            setFlashMessage('success', 'Pemasok berhasil diperbarui!');
            redirect('pemasok.php');
        } else {
            $error = 'Gagal memperbarui pemasok!';
        }
    } elseif ($action == 'delete') {
        $id = intval($_POST['id']);
        
        $sql = "SELECT COUNT(*) as count FROM transaksi WHERE id_pemasok = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_assoc()['count'];
        
        if ($count > 0) {
            $error = 'Pemasok tidak dapat dihapus karena memiliki transaksi!';
        } else {
            $sql = "DELETE FROM pemasok WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                logActivity($_SESSION['user_id'], 'Hapus pemasok ID: ' . $id, 'pemasok', $id);
                setFlashMessage('success', 'Pemasok berhasil dihapus!');
                redirect('pemasok.php');
            } else {
                $error = 'Gagal menghapus pemasok!';
            }
        }
    }
}

function generateSupplierCode() {
    $conn = getDBConnection();
    $sql = "SELECT COUNT(*) as count FROM pemasok";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    $sequence = str_pad($row['count'] + 1, 4, '0', STR_PAD_LEFT);
    return 'SUP' . date('Y') . $sequence;
}

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$perPage = 10;
$search = sanitize($_GET['search'] ?? '');

$whereClause = '';
if ($search) {
    $whereClause = "WHERE nama_pemasok LIKE '%$search%' OR kode_pemasok LIKE '%$search%' OR email LIKE '%$search%'";
}

$sql = "SELECT * FROM pemasok $whereClause ORDER BY created_at DESC";
$suppliers = paginate($sql, $page, $perPage);

$editSupplier = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $sql = "SELECT * FROM pemasok WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $editSupplier = $result->fetch_assoc();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="mb-0">Manajemen Pemasok</h2>
        <p class="text-muted mb-0">Kelola data pemasok perusahaan</p>
    </div>
    <div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#supplierModal">
            <i class="fas fa-plus me-2"></i>Tambah Pemasok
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
                <input type="text" class="form-control" name="search" placeholder="Cari berdasarkan nama, kode, atau email..." value="<?= $search ?>">
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-outline-primary me-2">
                    <i class="fas fa-search me-2"></i>Cari
                </button>
                <a href="pemasok.php" class="btn btn-outline-secondary">
                    <i class="fas fa-redo me-2"></i>Reset
                </a>
            </div>
        </form>
    </div>
</div>

<div class="card fade-in">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-truck me-2"></i>Daftar Pemasok
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Pemasok</th>
                        <th>Kontak</th>
                        <th>Alamat</th>
                        <th>Bank Info</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($suppliers['data'])): ?>
                        <?php foreach ($suppliers['data'] as $supplier): ?>
                            <tr>
                                <td><strong><?= $supplier['kode_pemasok'] ?></strong></td>
                                <td>
                                    <div>
                                        <strong><?= $supplier['nama_pemasok'] ?></strong>
                                        <?php if ($supplier['kontak_person']): ?>
                                            <br><small class="text-muted">Contact: <?= $supplier['kontak_person'] ?></small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        <?php if ($supplier['telepon']): ?>
                                            <div><i class="fas fa-phone me-1"></i><?= $supplier['telepon'] ?></div>
                                        <?php endif; ?>
                                        <?php if ($supplier['email']): ?>
                                            <div><i class="fas fa-envelope me-1"></i><?= $supplier['email'] ?></div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <small>
                                        <?= $supplier['alamat'] ?: '-' ?>
                                        <?php if ($supplier['kota']): ?>
                                            <br><?= $supplier['kota'] ?>, <?= $supplier['provinsi'] ?>
                                        <?php endif; ?>
                                        <?php if ($supplier['negara']): ?>
                                            <br><?= $supplier['negara'] ?>
                                        <?php endif; ?>
                                    </small>
                                </td>
                                <td>
                                    <small>
                                        <?php if ($supplier['bank']): ?>
                                            <div><strong><?= $supplier['bank'] ?></strong></div>
                                        <?php endif; ?>
                                        <?php if ($supplier['rekening']): ?>
                                            <div><?= $supplier['rekening'] ?></div>
                                        <?php endif; ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $supplier['status'] == 'aktif' ? 'success' : 'secondary' ?>">
                                        <?= ucfirst($supplier['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <button class="btn btn-sm btn-outline-primary" onclick="editSupplier(<?= $supplier['id'] ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a class="btn btn-sm btn-outline-info" href="pemasok_view.php?id=<?= $supplier['id'] ?>">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteSupplier(<?= $supplier['id'] ?>, '<?= $supplier['nama_pemasok'] ?>')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="fas fa-truck fa-3x mb-3"></i>
                                <p>Belum ada data pemasok</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($suppliers['total_pages'] > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <?php if ($suppliers['page'] > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $suppliers['page'] - 1 ?>&search=<?= $search ?>">Previous</a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $suppliers['total_pages']; $i++): ?>
                        <li class="page-item <?= $i == $suppliers['page'] ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>&search=<?= $search ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($suppliers['page'] < $suppliers['total_pages']): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $suppliers['page'] + 1 ?>&search=<?= $search ?>">Next</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="supplierModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">
                    <?= $editSupplier ? 'Edit Pemasok' : 'Tambah Pemasok Baru' ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="supplierForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="<?= $editSupplier ? 'edit' : 'add' ?>">
                    <input type="hidden" name="id" value="<?= $editSupplier['id'] ?? '' ?>">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="nama_pemasok" class="form-label">Nama Pemasok *</label>
                                <input type="text" class="form-control" id="nama_pemasok" name="nama_pemasok" 
                                       required value="<?= $editSupplier['nama_pemasok'] ?? '' ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="kontak_person" class="form-label">Kontak Person</label>
                                <input type="text" class="form-control" id="kontak_person" name="kontak_person" 
                                       value="<?= $editSupplier['kontak_person'] ?? '' ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="telepon" class="form-label">Telepon</label>
                                <input type="tel" class="form-control" id="telepon" name="telepon" 
                                       value="<?= $editSupplier['telepon'] ?? '' ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?= $editSupplier['email'] ?? '' ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="alamat" class="form-label">Alamat</label>
                        <textarea class="form-control" id="alamat" name="alamat" rows="2"><?= $editSupplier['alamat'] ?? '' ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="kota" class="form-label">Kota</label>
                                <input type="text" class="form-control" id="kota" name="kota" 
                                       value="<?= $editSupplier['kota'] ?? '' ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="provinsi" class="form-label">Provinsi</label>
                                <input type="text" class="form-control" id="provinsi" name="provinsi" 
                                       value="<?= $editSupplier['provinsi'] ?? '' ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="negara" class="form-label">Negara</label>
                                <input type="text" class="form-control" id="negara" name="negara" 
                                       value="<?= $editSupplier['negara'] ?? '' ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="kode_pos" class="form-label">Kode Pos</label>
                                <input type="text" class="form-control" id="kode_pos" name="kode_pos" 
                                       value="<?= $editSupplier['kode_pos'] ?? '' ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="npwp" class="form-label">NPWP</label>
                                <input type="text" class="form-control" id="npwp" name="npwp" 
                                       value="<?= $editSupplier['npwp'] ?? '' ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="bank" class="form-label">Bank</label>
                                <input type="text" class="form-control" id="bank" name="bank" 
                                       value="<?= $editSupplier['bank'] ?? '' ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="rekening" class="form-label">No. Rekening</label>
                                <input type="text" class="form-control" id="rekening" name="rekening" 
                                       value="<?= $editSupplier['rekening'] ?? '' ?>">
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($editSupplier): ?>
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="aktif" <?= $editSupplier['status'] == 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                <option value="nonaktif" <?= $editSupplier['status'] == 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                            </select>
                        </div>
                    <?php endif; ?>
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
function editSupplier(id) {
    window.location.href = `?edit=${id}`;
}

function viewSupplier(id) {
    console.log('View supplier:', id);
}

function deleteSupplier(id, name) {
    if (confirm(`Apakah Anda yakin ingin menghapus pemasok "${name}"?`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="${id}">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

<?php if ($editSupplier): ?>
document.addEventListener('DOMContentLoaded', function() {
    const modal = new bootstrap.Modal(document.getElementById('supplierModal'));
    modal.show();
});
<?php endif; ?>

document.getElementById('supplierForm').addEventListener('submit', function(e) {
    const email = document.getElementById('email').value;
    if (email && !validateEmail(email)) {
        e.preventDefault();
        alert('Format email tidak valid!');
        return false;
    }
});

function validateEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}
</script>

<?php require_once '../includes/footer.php'; ?>
