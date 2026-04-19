<?php
$pageTitle = 'Master Mata Uang';
require_once '../includes/header.php';
$conn = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action == 'add') {
        $kode = sanitize($_POST['kode']);
        $nama = sanitize($_POST['nama']);
        $simbol = sanitize($_POST['simbol']);
        $status = sanitize($_POST['status']);

        $sql = "INSERT INTO mata_uang (kode_mata_uang, nama_mata_uang, simbol, status) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $kode, $nama, $simbol, $status);
        $stmt->execute();

        setFlashMessage('success', 'Mata uang berhasil ditambahkan!');
        redirect('mata-uang.php');

    } elseif ($action == 'edit') {
        $id = intval($_POST['id']);
        $kode = sanitize($_POST['kode']);
        $nama = sanitize($_POST['nama']);
        $simbol = sanitize($_POST['simbol']);
        $status = sanitize($_POST['status']);

        $sql = "UPDATE mata_uang SET kode_mata_uang=?, nama_mata_uang=?, simbol=?, status=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssi", $kode, $nama, $simbol, $status, $id);
        $stmt->execute();

        setFlashMessage('success', 'Mata uang berhasil diperbarui!');
        redirect('mata-uang.php');

    } elseif ($action == 'delete') {
        $id = intval($_POST['id']);
        $sql = "DELETE FROM mata_uang WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();

        setFlashMessage('success', 'Mata uang berhasil dihapus!');
        redirect('mata-uang.php');
    }
}

$result = $conn->query("SELECT * FROM mata_uang ORDER BY kode_mata_uang");
$mataUangList = [];
while ($row = $result->fetch_assoc()) {
    $mataUangList[] = $row;
}

$editMataUang = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM mata_uang WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $editMataUang = $stmt->get_result()->fetch_assoc();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="mb-0">Mata Uang</h2>
        <p class="text-muted mb-0">Kelola daftar mata uang</p>
    </div>
    <div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#mataUangModal">
            <i class="fas fa-plus me-2"></i>Tambah Mata Uang
        </button>
    </div>
</div>

<?php if ($msg = getFlashMessage('success')): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i><?= $msg ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="stat-card primary fade-in">
            <div class="stat-icon"><i class="fas fa-coins"></i></div>
            <div class="stat-value"><?= count($mataUangList) ?></div>
            <div class="stat-label">Total Mata Uang</div>
        </div>
    </div>
</div>

<div class="card fade-in">
    <div class="card-header">
        <h5 class="card-title mb-0"><i class="fas fa-money-bill-wave me-2"></i>Daftar Mata Uang</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Simbol</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mataUangList as $mu): ?>
                    <tr>
                        <td><?= $mu['kode_mata_uang'] ?></td>
                        <td><?= $mu['nama_mata_uang'] ?></td>
                        <td><?= $mu['simbol'] ?></td>
                        <td>
                            <span class="badge bg-<?= $mu['status']=='aktif'?'success':'secondary' ?>"><?= ucfirst($mu['status']) ?></span>
                        </td>
                        <td>
                            <div class="btn-group">
                                <button class="btn btn-sm btn-outline-primary" onclick="editMataUang(<?= $mu['id'] ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger" onclick="deleteMataUang(<?= $mu['id'] ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="mataUangModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?= $editMataUang ? 'Edit Mata Uang' : 'Tambah Mata Uang Baru' ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="mataUangForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="<?= $editMataUang ? 'edit' : 'add' ?>">
                    <input type="hidden" name="id" value="<?= $editMataUang['id'] ?? '' ?>">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">

                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="kode" class="form-label">Kode *</label>
                            <input type="text" class="form-control" id="kode" name="kode" required value="<?= $editMataUang['kode_mata_uang'] ?? '' ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="nama" class="form-label">Nama *</label>
                            <input type="text" class="form-control" id="nama" name="nama" required value="<?= $editMataUang['nama_mata_uang'] ?? '' ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="simbol" class="form-label">Simbol *</label>
                            <input type="text" class="form-control" id="simbol" name="simbol" required value="<?= $editMataUang['simbol'] ?? '' ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="status" class="form-label">Status *</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="aktif" <?= $editMataUang['status']=='aktif'?'selected':'' ?>>Aktif</option>
                            <option value="nonaktif" <?= $editMataUang['status']=='nonaktif'?'selected':'' ?>>Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editMataUang(id) {
    window.location.href = '?edit=' + id;
}
function deleteMataUang(id) {
    if(confirm('Apakah Anda yakin ingin menghapus mata uang ini?')){
        const form = document.createElement('form');
        form.method='POST';
        form.innerHTML=`<input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="${id}">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">`;
        document.body.appendChild(form);
        form.submit();
    }
}
<?php if($editMataUang): ?>
document.addEventListener('DOMContentLoaded',function(){
    const modal = new bootstrap.Modal(document.getElementById('mataUangModal'));
    modal.show();
});
<?php endif; ?>
</script>

<?php require_once '../includes/footer.php'; ?>
