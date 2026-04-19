<?php
$pageTitle = 'Manajemen Pelanggan';
require_once '../includes/header.php';

$conn = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'add') {
        $kodePelanggan = generateCustomerCode();
        $namaPelanggan = sanitize($_POST['nama_pelanggan']);
        $alamat = sanitize($_POST['alamat']);
        $kota = sanitize($_POST['kota']);
        $provinsi = sanitize($_POST['provinsi']);
        $negara = sanitize($_POST['negara']);
        $kodePos = sanitize($_POST['kode_pos']);
        $telepon = sanitize($_POST['telepon']);
        $email = sanitize($_POST['email']);
        $npwp = sanitize($_POST['npwp']);
        $kontakPerson = sanitize($_POST['kontak_person']);
        $batasKredit = floatval($_POST['batas_kredit']) ?: 0;
        
        $sql = "INSERT INTO pelanggan (kode_pelanggan, nama_pelanggan, alamat, kota, provinsi, negara, kode_pos, telepon, email, npwp, kontak_person, batas_kredit) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssssssssd", $kodePelanggan, $namaPelanggan, $alamat, $kota, $provinsi, $negara, $kodePos, $telepon, $email, $npwp, $kontakPerson, $batasKredit);
        
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Tambah pelanggan: ' . $namaPelanggan, 'pelanggan', $conn->insert_id);
            setFlashMessage('success', 'Pelanggan berhasil ditambahkan!');
            redirect('pelanggan.php');
        } else {
            $error = 'Gagal menambahkan pelanggan!';
        }
    } elseif ($action == 'edit') {
        $id = intval($_POST['id']);
        $namaPelanggan = sanitize($_POST['nama_pelanggan']);
        $alamat = sanitize($_POST['alamat']);
        $kota = sanitize($_POST['kota']);
        $provinsi = sanitize($_POST['provinsi']);
        $negara = sanitize($_POST['negara']);
        $kodePos = sanitize($_POST['kode_pos']);
        $telepon = sanitize($_POST['telepon']);
        $email = sanitize($_POST['email']);
        $npwp = sanitize($_POST['npwp']);
        $kontakPerson = sanitize($_POST['kontak_person']);
        $batasKredit = floatval($_POST['batas_kredit']) ?: 0;
        $status = sanitize($_POST['status']);
        
        $sql = "UPDATE pelanggan SET nama_pelanggan = ?, alamat = ?, kota = ?, provinsi = ?, negara = ?, kode_pos = ?, telepon = ?, email = ?, npwp = ?, kontak_person = ?, batas_kredit = ?, status = ? 
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssssssdssi", $namaPelanggan, $alamat, $kota, $provinsi, $negara, $kodePos, $telepon, $email, $npwp, $kontakPerson, $batasKredit, $status, $id);
        
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Update pelanggan: ' . $namaPelanggan, 'pelanggan', $id);
            setFlashMessage('success', 'Pelanggan berhasil diperbarui!');
            redirect('pelanggan.php');
        } else {
            $error = 'Gagal memperbarui pelanggan!';
        }
    } elseif ($action == 'delete') {
        $id = intval($_POST['id']);
        
        $sql = "SELECT COUNT(*) as count FROM transaksi WHERE id_pelanggan = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_assoc()['count'];
        
        if ($count > 0) {
            $error = 'Pelanggan tidak dapat dihapus karena memiliki transaksi!';
        } else {
            $sql = "DELETE FROM pelanggan WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                logActivity($_SESSION['user_id'], 'Hapus pelanggan ID: ' . $id, 'pelanggan', $id);
                setFlashMessage('success', 'Pelanggan berhasil dihapus!');
                redirect('pelanggan.php');
            } else {
                $error = 'Gagal menghapus pelanggan!';
            }
        }
    }
}

function generateCustomerCode() {
    $conn = getDBConnection();
    $sql = "SELECT COUNT(*) as count FROM pelanggan";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    $sequence = str_pad($row['count'] + 1, 4, '0', STR_PAD_LEFT);
    return 'CUS' . date('Y') . $sequence;
}

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$perPage = 10;
$search = sanitize($_GET['search'] ?? '');

$whereClause = '';
if ($search) {
    $whereClause = "WHERE nama_pelanggan LIKE '%$search%' OR kode_pelanggan LIKE '%$search%' OR email LIKE '%$search%'";
}

$sql = "SELECT * FROM pelanggan $whereClause ORDER BY created_at DESC";
$customers = paginate($sql, $page, $perPage);

$editCustomer = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $sql = "SELECT * FROM pelanggan WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $editCustomer = $result->fetch_assoc();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="mb-0">Manajemen Pelanggan</h2>
        <p class="text-muted mb-0">Kelola data pelanggan perusahaan</p>
    </div>
    <div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#customerModal">
            <i class="fas fa-plus me-2"></i>Tambah Pelanggan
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
                <a href="pelanggan.php" class="btn btn-outline-secondary">
                    <i class="fas fa-redo me-2"></i>Reset
                </a>
            </div>
        </form>
    </div>
</div>

<div class="card fade-in">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-users me-2"></i>Daftar Pelanggan
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Pelanggan</th>
                        <th>Kontak</th>
                        <th>Alamat</th>
                        <th>Batas Kredit</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($customers['data'])): ?>
                        <?php foreach ($customers['data'] as $customer): ?>
                            <tr>
                                <td><strong><?= $customer['kode_pelanggan'] ?></strong></td>
                                <td>
                                    <div>
                                        <strong><?= $customer['nama_pelanggan'] ?></strong>
                                        <?php if ($customer['kontak_person']): ?>
                                            <br><small class="text-muted">Contact: <?= $customer['kontak_person'] ?></small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        <?php if ($customer['telepon']): ?>
                                            <div><i class="fas fa-phone me-1"></i><?= $customer['telepon'] ?></div>
                                        <?php endif; ?>
                                        <?php if ($customer['email']): ?>
                                            <div><i class="fas fa-envelope me-1"></i><?= $customer['email'] ?></div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <small>
                                        <?= $customer['alamat'] ?: '-' ?>
                                        <?php if ($customer['kota']): ?>
                                            <br><?= $customer['kota'] ?>, <?= $customer['provinsi'] ?>
                                        <?php endif; ?>
                                        <?php if ($customer['negara']): ?>
                                            <br><?= $customer['negara'] ?>
                                        <?php endif; ?>
                                    </small>
                                </td>
                                <td class="text-end">
                                    <?= formatCurrency($customer['batas_kredit']) ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $customer['status'] == 'aktif' ? 'success' : 'secondary' ?>">
                                        <?= ucfirst($customer['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <a class="btn btn-sm btn-outline-primary" href="pelanggan_view.php?id=<?= $customer['id'] ?>">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <button class="btn btn-sm btn-outline-primary" onclick="editCustomer(<?= $customer['id'] ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteCustomer(<?= $customer['id'] ?>, '<?= $customer['nama_pelanggan'] ?>')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="fas fa-users fa-3x mb-3"></i>
                                <p>Belum ada data pelanggan</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($customers['total_pages'] > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <?php if ($customers['page'] > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $customers['page'] - 1 ?>&search=<?= $search ?>">Previous</a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $customers['total_pages']; $i++): ?>
                        <li class="page-item <?= $i == $customers['page'] ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>&search=<?= $search ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($customers['page'] < $customers['total_pages']): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $customers['page'] + 1 ?>&search=<?= $search ?>">Next</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="customerModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">
                    <?= $editCustomer ? 'Edit Pelanggan' : 'Tambah Pelanggan Baru' ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="customerForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="<?= $editCustomer ? 'edit' : 'add' ?>">
                    <input type="hidden" name="id" value="<?= $editCustomer['id'] ?? '' ?>">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="nama_pelanggan" class="form-label">Nama Pelanggan *</label>
                                <input type="text" class="form-control" id="nama_pelanggan" name="nama_pelanggan" 
                                       required value="<?= $editCustomer['nama_pelanggan'] ?? '' ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="kontak_person" class="form-label">Kontak Person</label>
                                <input type="text" class="form-control" id="kontak_person" name="kontak_person" 
                                       value="<?= $editCustomer['kontak_person'] ?? '' ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="telepon" class="form-label">Telepon</label>
                                <input type="tel" class="form-control" id="telepon" name="telepon" 
                                       value="<?= $editCustomer['telepon'] ?? '' ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?= $editCustomer['email'] ?? '' ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="alamat" class="form-label">Alamat</label>
                        <textarea class="form-control" id="alamat" name="alamat" rows="2"><?= $editCustomer['alamat'] ?? '' ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="kota" class="form-label">Kota</label>
                                <input type="text" class="form-control" id="kota" name="kota" 
                                       value="<?= $editCustomer['kota'] ?? '' ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="provinsi" class="form-label">Provinsi</label>
                                <input type="text" class="form-control" id="provinsi" name="provinsi" 
                                       value="<?= $editCustomer['provinsi'] ?? '' ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="negara" class="form-label">Negara</label>
                                <input type="text" class="form-control" id="negara" name="negara" 
                                       value="<?= $editCustomer['negara'] ?? '' ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="kode_pos" class="form-label">Kode Pos</label>
                                <input type="text" class="form-control" id="kode_pos" name="kode_pos" 
                                       value="<?= $editCustomer['kode_pos'] ?? '' ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="npwp" class="form-label">NPWP</label>
                                <input type="text" class="form-control" id="npwp" name="npwp" 
                                       value="<?= $editCustomer['npwp'] ?? '' ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="batas_kredit" class="form-label">Batas Kredit</label>
                                <input type="number" class="form-control" id="batas_kredit" name="batas_kredit" 
                                       step="0.01" value="<?= $editCustomer['batas_kredit'] ?? '' ?>">
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($editCustomer): ?>
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="aktif" <?= $editCustomer['status'] == 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                <option value="nonaktif" <?= $editCustomer['status'] == 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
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

<div class="modal fade" id="viewCustomerModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Pelanggan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="viewCustomerContent">
                <!-- Data akan diisi via JS -->
                <p class="text-center text-muted">Loading...</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>


<script>
function editCustomer(id) {
    window.location.href = `?edit=${id}`;
}

function viewCustomer(id) {
    const modalEl = document.getElementById('viewCustomerModal');
    const modal = new bootstrap.Modal(modalEl);
    const content = document.getElementById('viewCustomerContent');

    content.innerHTML = `<p class="text-center text-muted">Loading...</p>`; // placeholder

    fetch(`pelanggan_view.php?id=${id}`)
        .then(res => res.text())
        .then(html => {
            content.innerHTML = html;  
            modal.show();              
        })
        .catch(err => {
            content.innerHTML = `<p class="text-center text-danger">Gagal memuat data</p>`;
            console.error(err);
            modal.show();
        });
}

function deleteCustomer(id, name) {
    if (confirm(`Apakah Anda yakin ingin menghapus pelanggan "${name}"?`)) {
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

<?php if ($editCustomer): ?>
document.addEventListener('DOMContentLoaded', function() {
    const modal = new bootstrap.Modal(document.getElementById('customerModal'));
    modal.show();
});
<?php endif; ?>

document.getElementById('customerForm').addEventListener('submit', function(e) {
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
