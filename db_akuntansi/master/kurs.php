<?php
$pageTitle = 'Master Kurs';
require_once '../includes/header.php';
$conn = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'add') {
        $id_mata_uang = intval($_POST['id_mata_uang']);
        $mata_uang_base = sanitize($_POST['mata_uang_base']);
        $nilai_kurs = floatval($_POST['nilai_kurs']);
        $tanggal_kurs = sanitize($_POST['tanggal_kurs']);
        
        $sql = "INSERT INTO kurs_mata_uang (id_mata_uang, mata_uang_base, nilai_kurs, tanggal_kurs) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isds", $id_mata_uang, $mata_uang_base, $nilai_kurs, $tanggal_kurs);
        $stmt->execute();
        
        setFlashMessage('success', 'Kurs berhasil ditambahkan!');
        redirect('kurs.php');
        
    } elseif ($action == 'edit') {
        $id = intval($_POST['id']);
        $id_mata_uang = intval($_POST['id_mata_uang']);
        $mata_uang_base = sanitize($_POST['mata_uang_base']);
        $nilai_kurs = floatval($_POST['nilai_kurs']);
        $tanggal_kurs = sanitize($_POST['tanggal_kurs']);
        
        $sql = "UPDATE kurs_mata_uang SET id_mata_uang=?, mata_uang_base=?, nilai_kurs=?, tanggal_kurs=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isdsi", $id_mata_uang, $mata_uang_base, $nilai_kurs, $tanggal_kurs, $id);
        $stmt->execute();
        
        setFlashMessage('success', 'Kurs berhasil diperbarui!');
        redirect('kurs.php');
        
    } elseif ($action == 'delete') {
        $id = intval($_POST['id']);
        $sql = "DELETE FROM kurs_mata_uang WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        setFlashMessage('success', 'Kurs berhasil dihapus!');
        redirect('kurs.php');
    }
}

$sql = "SELECT k.*, m.nama_mata_uang, m.kode_mata_uang, m.simbol 
        FROM kurs_mata_uang k 
        JOIN mata_uang m ON k.id_mata_uang = m.id 
        ORDER BY k.tanggal_kurs DESC";
$result = $conn->query($sql);
$kursList = [];
while ($row = $result->fetch_assoc()) {
    $kursList[] = $row;
}

$editKurs = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM kurs_mata_uang WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $editKurs = $stmt->get_result()->fetch_assoc();
}

$mataUang = $conn->query("SELECT * FROM mata_uang WHERE status='aktif' ORDER BY nama_mata_uang");
?>

<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="mb-0">Kurs Mata Uang</h2>
        <p class="text-muted mb-0">Kelola kurs mata uang</p>
    </div>
    <div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#kursModal">
            <i class="fas fa-plus me-2"></i>Tambah Kurs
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
            <div class="stat-value"><?= count($kursList) ?></div>
            <div class="stat-label">Total Kurs</div>
        </div>
    </div>
</div>

<div class="card fade-in">
    <div class="card-header">
        <h5 class="card-title mb-0"><i class="fas fa-money-bill-wave me-2"></i>Daftar Kurs</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Mata Uang</th>
                        <th>Simbol</th>
                        <th>Base</th>
                        <th>Kurs</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($kursList as $kurs): ?>
                    <tr>
                        <td><?= $kurs['nama_mata_uang'] ?> (<?= $kurs['kode_mata_uang'] ?>)</td>
                        <td><?= $kurs['simbol'] ?></td>
                        <td><?= $kurs['mata_uang_base'] ?></td>
                        <td><?= number_format($kurs['nilai_kurs'],4,',','.') ?></td>
                        <td><?= $kurs['tanggal_kurs'] ?></td>
                        <td>
                            <div class="btn-group">
                                <button class="btn btn-sm btn-outline-primary" onclick="editKurs(<?= $kurs['id'] ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger" onclick="deleteKurs(<?= $kurs['id'] ?>)">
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

<div class="modal fade" id="kursModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?= $editKurs ? 'Edit Kurs' : 'Tambah Kurs Baru' ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="kursForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="<?= $editKurs ? 'edit' : 'add' ?>">
                    <input type="hidden" name="id" value="<?= $editKurs['id'] ?? '' ?>">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="id_mata_uang" class="form-label">Mata Uang *</label>
                            <select class="form-select" id="id_mata_uang" name="id_mata_uang" required>
                                <option value="">Pilih Mata Uang</option>
                                <?php while($mu = $mataUang->fetch_assoc()): ?>
                                <option value="<?= $mu['id'] ?>" <?= $editKurs['id_mata_uang']==$mu['id']?'selected':'' ?>>
                                    <?= $mu['nama_mata_uang'] ?> (<?= $mu['kode_mata_uang'] ?>)
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="mata_uang_base" class="form-label">Base *</label>
                            <input type="text" class="form-control" id="mata_uang_base" name="mata_uang_base" required value="<?= $editKurs['mata_uang_base'] ?? 'IDR' ?>">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="nilai_kurs" class="form-label">Kurs *</label>
                            <input type="number" step="0.0001" class="form-control" id="nilai_kurs" name="nilai_kurs" required value="<?= $editKurs['nilai_kurs'] ?? '' ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="tanggal_kurs" class="form-label">Tanggal *</label>
                            <input type="date" class="form-control" id="tanggal_kurs" name="tanggal_kurs" required value="<?= $editKurs['tanggal_kurs'] ?? '' ?>">
                        </div>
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
function editKurs(id) {
    window.location.href = '?edit=' + id;
}
function deleteKurs(id) {
    if(confirm('Apakah Anda yakin ingin menghapus kurs ini?')){
        const form = document.createElement('form');
        form.method='POST';
        form.innerHTML=`<input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="${id}">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">`;
        document.body.appendChild(form);
        form.submit();
    }
}
<?php if($editKurs): ?>
document.addEventListener('DOMContentLoaded',function(){
    const modal = new bootstrap.Modal(document.getElementById('kursModal'));
    modal.show();
});
<?php endif; ?>
</script>

<?php require_once '../includes/footer.php'; ?>
