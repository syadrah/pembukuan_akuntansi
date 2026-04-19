<?php
$pageTitle = 'Daftar Akun';
require_once '../includes/header.php';

$conn = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'add') {
        try {
            $kodeAkun = sanitize($_POST['kode_akun']);
            $namaAkun = sanitize($_POST['nama_akun']);
            $jenisAkun = sanitize($_POST['jenis_akun']);
            $golonganAkun = sanitize($_POST['golongan_akun']);
            $saldoNormal = sanitize($_POST['saldo_normal']);
            $tingkatAkun = sanitize($_POST['tingkat_akun']);
            $akunInduk = intval($_POST['akun_induk']) ?: null;
            
            $sql = "INSERT INTO akun_akuntansi (kode_akun, nama_akun, jenis_akun, golongan_akun, saldo_normal, tingkat_akun, akun_induk) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssi", $kodeAkun, $namaAkun, $jenisAkun, $golonganAkun, $saldoNormal, $tingkatAkun, $akunInduk);
            $stmt->execute();
            
            logActivity($_SESSION['user_id'], 'Tambah akun: ' . $kodeAkun . ' - ' . $namaAkun, 'akun_akuntansi', $conn->insert_id);
            setFlashMessage('success', 'Akun berhasil ditambahkan!');
            redirect('akun.php');
            
        } catch (Exception $e) {
            $error = 'Gagal menambahkan akun: ' . $e->getMessage();
        }
    } elseif ($action == 'edit') {
        try {
            $id = intval($_POST['id']);
            $kodeAkun = sanitize($_POST['kode_akun']);
            $namaAkun = sanitize($_POST['nama_akun']);
            $jenisAkun = sanitize($_POST['jenis_akun']);
            $golonganAkun = sanitize($_POST['golongan_akun']);
            $saldoNormal = sanitize($_POST['saldo_normal']);
            $tingkatAkun = sanitize($_POST['tingkat_akun']);
            $akunInduk = intval($_POST['akun_induk']) ?: null;
            $status = sanitize($_POST['status']);
            
            $sql = "UPDATE akun_akuntansi SET kode_akun = ?, nama_akun = ?, jenis_akun = ?, golongan_akun = ?, saldo_normal = ?, tingkat_akun = ?, akun_induk = ?, status = ? 
                    WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssisi", $kodeAkun, $namaAkun, $jenisAkun, $golonganAkun, $saldoNormal, $tingkatAkun, $akunInduk, $status, $id);
            $stmt->execute();
            
            logActivity($_SESSION['user_id'], 'Update akun: ' . $kodeAkun . ' - ' . $namaAkun, 'akun_akuntansi', $id);
            setFlashMessage('success', 'Akun berhasil diperbarui!');
            redirect('akun.php');
            
        } catch (Exception $e) {
            $error = 'Gagal memperbarui akun: ' . $e->getMessage();
        }
    } elseif ($action == 'delete') {
        try {
            $id = intval($_POST['id']);
            
            $sql = "SELECT COUNT(*) as count FROM detail_jurnal WHERE id_akun = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $count = $stmt->get_result()->fetch_assoc()['count'];
            
            if ($count > 0) {
                $error = 'Akun tidak dapat dihapus karena memiliki transaksi!';
            } else {
                $sql = "DELETE FROM akun_akuntansi WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $id);
                $stmt->execute();
                
                logActivity($_SESSION['user_id'], 'Hapus akun ID: ' . $id, 'akun_akuntansi', $id);
                setFlashMessage('success', 'Akun berhasil dihapus!');
                redirect('akun.php');
            }
            
        } catch (Exception $e) {
            $error = 'Gagal menghapus akun: ' . $e->getMessage();
        }
    }
}

$sql = "SELECT a.*, parent.nama_akun as nama_induk 
        FROM akun_akuntansi a 
        LEFT JOIN akun_akuntansi parent ON a.akun_induk = parent.id 
        ORDER BY a.kode_akun";
$result = $conn->query($sql);
$akunList = [];
while ($row = $result->fetch_assoc()) {
    $akunList[] = $row;
}

function buildAkunTree($akunList, $parentId = null, $level = 0) {
    $tree = [];
    foreach ($akunList as $akun) {
        if ($akun['akun_induk'] == $parentId) {
            $akun['level'] = $level;
            $akun['children'] = buildAkunTree($akunList, $akun['id'], $level + 1);
            $tree[] = $akun;
        }
    }
    return $tree;
}

$akunTree = buildAkunTree($akunList);

$editAkun = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $sql = "SELECT * FROM akun_akuntansi WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $editAkun = $stmt->get_result()->fetch_assoc();
}

$parentOptions = $conn->query("SELECT id, kode_akun, nama_akun FROM akun_akuntansi WHERE tingkat_akun = 'header' AND status = 'aktif' ORDER BY kode_akun");
?>

<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="mb-0">Daftar Akun</h2>
        <p class="text-muted mb-0">Kelola struktur akun akuntansi</p>
    </div>
    <div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#akunModal">
            <i class="fas fa-plus me-2"></i>Tambah Akun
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

<div class="row mb-4">
    <div class="col-md-3">
        <div class="stat-card primary fade-in">
            <div class="stat-icon">
                <i class="fas fa-list"></i>
            </div>
            <div class="stat-value"><?= count($akunList) ?></div>
            <div class="stat-label">Total Akun</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card success fade-in">
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-value"><?= count(array_filter($akunList, fn($a) => $a['status'] == 'aktif')) ?></div>
            <div class="stat-label">Akun Aktif</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card warning fade-in">
            <div class="stat-icon">
                <i class="fas fa-folder"></i>
            </div>
            <div class="stat-value"><?= count(array_filter($akunList, fn($a) => $a['tingkat_akun'] == 'header')) ?></div>
            <div class="stat-label">Header</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card info fade-in">
            <div class="stat-icon">
                <i class="fas fa-file"></i>
            </div>
            <div class="stat-value"><?= count(array_filter($akunList, fn($a) => $a['tingkat_akun'] == 'detail')) ?></div>
            <div class="stat-label">Detail</div>
        </div>
    </div>
</div>

<div class="card fade-in">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-sitemap me-2"></i>Struktur Akun
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Kode Akun</th>
                        <th>Nama Akun</th>
                        <th>Jenis</th>
                        <th>Golongan</th>
                        <th>Saldo Normal</th>
                        <th>Tingkat</th>
                        <th>Induk</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    function displayAkunTree($tree, $parentOptions) {
                        foreach ($tree as $akun) {
                            $indent = str_repeat('&nbsp;&nbsp;&nbsp;', $akun['level']);
                            $badgeClass = $akun['status'] == 'aktif' ? 'success' : 'secondary';
                            $levelBadge = $akun['tingkat_akun'] == 'header' ? 'primary' : 'info';
                            $saldoBadge = $akun['saldo_normal'] == 'debit' ? 'warning' : 'success';
                            $jenisBadge = match($akun['jenis_akun']) {
                                'aset' => 'primary',
                                'kewajiban' => 'warning',
                                'ekuitas' => 'success',
                                'pendapatan' => 'info',
                                'beban' => 'danger'
                            };
                            ?>
                            <tr>
                                <td>
                                    <?= $indent ?>
                                    <strong><?= $akun['kode_akun'] ?></strong>
                                </td>
                                <td>
                                    <?= $indent ?>
                                    <?= $akun['nama_akun'] ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $jenisBadge ?>">
                                        <?= ucfirst($akun['jenis_akun']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark">
                                        <?= ucfirst($akun['golongan_akun']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $saldoBadge ?>">
                                        <?= ucfirst($akun['saldo_normal']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $levelBadge ?>">
                                        <?= ucfirst($akun['tingkat_akun']) ?>
                                    </span>
                                </td>
                                <td><?= $akun['nama_induk'] ?: '-' ?></td>
                                <td>
                                    <span class="badge bg-<?= $badgeClass ?>">
                                        <?= ucfirst($akun['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <button class="btn btn-sm btn-outline-primary" onclick="editAkun(<?= $akun['id'] ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-info" onclick="viewBukuBesar(<?= $akun['id'] ?>)">
                                            <i class="fas fa-book"></i>
                                        </button>
                                        <?php if ($akun['tingkat_akun'] == 'detail'): ?>
                                            <button class="btn btn-sm btn-outline-danger" onclick="deleteAkun(<?= $akun['id'] ?>, '<?= $akun['nama_akun'] ?>')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php
                            if (!empty($akun['children'])) {
                                displayAkunTree($akun['children'], $parentOptions);
                            }
                        }
                    }
                    
                    displayAkunTree($akunTree, $parentOptions);
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="akunModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">
                    <?= $editAkun ? 'Edit Akun' : 'Tambah Akun Baru' ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="akunForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="<?= $editAkun ? 'edit' : 'add' ?>">
                    <input type="hidden" name="id" value="<?= $editAkun['id'] ?? '' ?>">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="kode_akun" class="form-label">Kode Akun *</label>
                            <input type="text" class="form-control" id="kode_akun" name="kode_akun" 
                                   required value="<?= $editAkun['kode_akun'] ?? '' ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="nama_akun" class="form-label">Nama Akun *</label>
                            <input type="text" class="form-control" id="nama_akun" name="nama_akun" 
                                   required value="<?= $editAkun['nama_akun'] ?? '' ?>">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="jenis_akun" class="form-label">Jenis Akun *</label>
                            <select class="form-select" id="jenis_akun" name="jenis_akun" required>
                                <option value="">Pilih Jenis</option>
                                <option value="aset" <?= $editAkun['jenis_akun'] == 'aset' ? 'selected' : '' ?>>Aset</option>
                                <option value="kewajiban" <?= $editAkun['jenis_akun'] == 'kewajiban' ? 'selected' : '' ?>>Kewajiban</option>
                                <option value="ekuitas" <?= $editAkun['jenis_akun'] == 'ekuitas' ? 'selected' : '' ?>>Ekuitas</option>
                                <option value="pendapatan" <?= $editAkun['jenis_akun'] == 'pendapatan' ? 'selected' : '' ?>>Pendapatan</option>
                                <option value="beban" <?= $editAkun['jenis_akun'] == 'beban' ? 'selected' : '' ?>>Beban</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="golongan_akun" class="form-label">Golongan Akun *</label>
                            <select class="form-select" id="golongan_akun" name="golongan_akun" required>
                                <option value="">Pilih Golongan</option>
                                <option value="neraca" <?= $editAkun['golongan_akun'] == 'neraca' ? 'selected' : '' ?>>Neraca</option>
                                <option value="laba_rugi" <?= $editAkun['golongan_akun'] == 'laba_rugi' ? 'selected' : '' ?>>Laba Rugi</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="saldo_normal" class="form-label">Saldo Normal *</label>
                            <select class="form-select" id="saldo_normal" name="saldo_normal" required>
                                <option value="">Pilih Saldo Normal</option>
                                <option value="debit" <?= $editAkun['saldo_normal'] == 'debit' ? 'selected' : '' ?>>Debit</option>
                                <option value="kredit" <?= $editAkun['saldo_normal'] == 'kredit' ? 'selected' : '' ?>>Kredit</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="tingkat_akun" class="form-label">Tingkat Akun *</label>
                            <select class="form-select" id="tingkat_akun" name="tingkat_akun" required onchange="toggleAkunInduk()">
                                <option value="">Pilih Tingkat</option>
                                <option value="header" <?= $editAkun['tingkat_akun'] == 'header' ? 'selected' : '' ?>>Header</option>
                                <option value="detail" <?= $editAkun['tingkat_akun'] == 'detail' ? 'selected' : '' ?>>Detail</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="akun_induk" class="form-label">Akun Induk</label>
                            <select class="form-select" id="akun_induk" name="akun_induk">
                                <option value="">Tidak Ada</option>
                                <?php while ($parent = $parentOptions->fetch_assoc()): ?>
                                    <option value="<?= $parent['id'] ?>" <?= $editAkun['akun_induk'] == $parent['id'] ? 'selected' : '' ?>>
                                        <?= $parent['kode_akun'] ?> - <?= $parent['nama_akun'] ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    
                    <?php if ($editAkun): ?>
                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="aktif" <?= $editAkun['status'] == 'aktif' ? 'selected' : '' ?>>Aktif</option>
                            <option value="nonaktif" <?= $editAkun['status'] == 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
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
function toggleAkunInduk() {
    const tingkat = document.getElementById('tingkat_akun').value;
    const akunInduk = document.getElementById('akun_induk');
    
    if (tingkat === 'header') {
        akunInduk.value = '';
        akunInduk.disabled = true;
    } else {
        akunInduk.disabled = false;
    }
}

function editAkun(id) {
    window.location.href = `?edit=${id}`;
}

function viewBukuBesar(id) {
    window.location.href = `buku-besar.php?id_akun=${id}`;
}

function deleteAkun(id, name) {
    if (confirm(`Apakah Anda yakin ingin menghapus akun "${name}"?`)) {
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

<?php if ($editAkun): ?>
document.addEventListener('DOMContentLoaded', function() {
    const modal = new bootstrap.Modal(document.getElementById('akunModal'));
    modal.show();
    toggleAkunInduk();
});
<?php endif; ?>

document.getElementById('akunForm').addEventListener('submit', function(e) {
    const kodeAkun = document.getElementById('kode_akun').value;
    
    if (!/^[0-9]+$/.test(kodeAkun)) {
        e.preventDefault();
        alert('Kode akun hanya boleh mengandung angka!');
        return false;
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
