<?php

$pageTitle = 'Manajemen Kurs Mata Uang';
require_once __DIR__ . '/includes/header.php';

$conn = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'add_rate') {
        try {
            $idMataUang = intval($_POST['id_mata_uang']);
            $tanggalKurs = sanitize($_POST['tanggal_kurs']);
            $nilaiKurs = floatval($_POST['nilai_kurs']);
            
            $sql = "SELECT id FROM kurs_mata_uang WHERE id_mata_uang = ? AND tanggal_kurs = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("is", $idMataUang, $tanggalKurs);
            $stmt->execute();
            $existing = $stmt->get_result()->fetch_assoc();
            
            if ($existing) {
                $sql = "UPDATE kurs_mata_uang SET nilai_kurs = ?, updated_at = NOW() WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("di", $nilaiKurs, $existing['id']);
            } else {
                $sql = "INSERT INTO kurs_mata_uang (id_mata_uang, tanggal_kurs, nilai_kurs) VALUES (?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("isd", $idMataUang, $tanggalKurs, $nilaiKurs);
            }
            $stmt->execute();
            
            logActivity($_SESSION['user_id'], 'Update kurs mata uang', 'kurs_mata_uang', $existing['id'] ?? $conn->insert_id);
            setFlashMessage('success', 'Kurs mata uang berhasil diperbarui!');
            redirect('kurs-mata-uang.php');
            
        } catch (Exception $e) {
            $error = 'Gagal memperbarui kurs: ' . $e->getMessage();
        }
    } elseif ($action == 'update_rates') {
        try {
            require_once 'currency-converter.php';
            $converter = new CurrencyConverter();
            $converter->updateExchangeRates();
            
            logActivity($_SESSION['user_id'], 'Update semua kurs mata uang otomatis', 'kurs_mata_uang');
            setFlashMessage('success', 'Semua kurs mata uang berhasil diperbarui secara otomatis!');
            redirect('kurs-mata-uang.php');
            
        } catch (Exception $e) {
            $error = 'Gagal update kurs otomatis: ' . $e->getMessage();
        }
    } elseif ($action == 'delete_rate') {
        try {
            $id = intval($_POST['id']);
            
            $sql = "DELETE FROM kurs_mata_uang WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            
            logActivity($_SESSION['user_id'], 'Hapus kurs mata uang', 'kurs_mata_uang', $id);
            setFlashMessage('success', 'Kurs mata uang berhasil dihapus!');
            redirect('kurs-mata-uang.php');
            
        } catch (Exception $e) {
            $error = 'Gagal menghapus kurs: ' . $e->getMessage();
        }
    }
}

$tanggalFilter = sanitize($_GET['tanggal_filter'] ?? date('Y-m-d'));
$idMataUangFilter = intval($_GET['id_mata_uang_filter'] ?? 0);

$sql = "SELECT km.*, mu.kode_mata_uang, mu.nama_mata_uang, mu.simbol
        FROM kurs_mata_uang km
        JOIN mata_uang mu ON km.id_mata_uang = mu.id
        WHERE 1=1";

$params = [];
$types = "";

if ($tanggalFilter) {
    $sql .= " AND km.tanggal_kurs = ?";
    $params[] = $tanggalFilter;
    $types .= "s";
}

if ($idMataUangFilter) {
    $sql .= " AND km.id_mata_uang = ?";
    $params[] = $idMataUangFilter;
    $types .= "i";
}

$sql .= " ORDER BY km.tanggal_kurs DESC, mu.kode_mata_uang";

if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql);
}

$kursList = [];
while ($row = $result->fetch_assoc()) {
    $kursList[] = $row;
}

$mataUangList = $conn->query("SELECT * FROM mata_uang WHERE status = 'aktif' ORDER BY kode_mata_uang");

require_once 'currency-converter.php';
$converter = new CurrencyConverter();
$latestRates = $converter->getCurrencyRates($tanggalFilter);
?>

<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="mb-0">Manajemen Kurs Mata Uang</h2>
        <p class="text-muted mb-0">Kelola kurs mata uang untuk konversi transaksi</p>
    </div>
    <div>
        <button class="btn btn-success" onclick="updateAllRates()">
            <i class="fas fa-sync me-2"></i>Update Otomatis
        </button>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addRateModal">
            <i class="fas fa-plus me-2"></i>Tambah Kurs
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
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-chart-line me-2"></i>Kurs Mata Uang Terkini
            <small class="text-muted">(<?= date('d/m/Y', strtotime($tanggalFilter)) ?>)</small>
        </h5>
    </div>
    <div class="card-body">
        <div class="row">
            <?php foreach ($latestRates as $currency): ?>
                <div class="col-md-3 mb-3">
                    <div class="card border-primary">
                        <div class="card-body text-center">
                            <h6 class="text-primary"><?= $currency['kode_mata_uang'] ?></h6>
                            <h5><?= $currency['nama_mata_uang'] ?></h5>
                            <h4 class="text-primary"><?= number_format($currency['kurs'], 2, ',', '.') ?></h4>
                            <small class="text-muted">per 1 <?= $currency['kode_mata_uang'] ?></small>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="card mb-4 fade-in">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-filter me-2"></i>Filter Data
        </h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label for="tanggal_filter" class="form-label">Tanggal</label>
                <input type="date" class="form-control" id="tanggal_filter" name="tanggal_filter" 
                       value="<?= $tanggalFilter ?>">
            </div>
            <div class="col-md-4">
                <label for="id_mata_uang_filter" class="form-label">Mata Uang</label>
                <select class="form-select" id="id_mata_uang_filter" name="id_mata_uang_filter">
                    <option value="">Semua Mata Uang</option>
                    <?php 
                    $mataUangList->data_seek(0);
                    while ($mu = $mataUangList->fetch_assoc()): 
                    ?>
                        <option value="<?= $mu['id'] ?>" <?= $idMataUangFilter == $mu['id'] ? 'selected' : '' ?>>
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

<div class="card fade-in">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-table me-2"></i>Daftar Kurs Mata Uang
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Mata Uang</th>
                        <th>Nama Mata Uang</th>
                        <th class="text-end">Nilai Kurs</th>
                        <th class="text-end">Per</th>
                        <th>Trend</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($kursList)): ?>
                        <?php foreach ($kursList as $kurs): ?>
                            <?php 
                            $trend = $converter->getRateTrend($kurs['kode_mata_uang'], 7);
                            $trendIcon = match($trend) {
                                'up' => '<i class="fas fa-arrow-up text-success"></i>',
                                'down' => '<i class="fas fa-arrow-down text-danger"></i>',
                                default => '<i class="fas fa-minus text-muted"></i>'
                            };
                            ?>
                            <tr>
                                <td><?= date('d/m/Y', strtotime($kurs['tanggal_kurs'])) ?></td>
                                <td>
                                    <span class="badge bg-primary"><?= $kurs['kode_mata_uang'] ?></span>
                                </td>
                                <td><?= $kurs['nama_mata_uang'] ?></td>
                                <td class="text-end fw-bold">
                                    <?= number_format($kurs['nilai_kurs'], 4, ',', '.') ?>
                                </td>
                                <td class="text-end">1 <?= $kurs['kode_mata_uang'] ?></td>
                                <td class="text-center"><?= $trendIcon ?></td>
                                <td>
                                    <div class="btn-group">
                                        <button class="btn btn-sm btn-outline-primary" onclick="editRate(<?= $kurs['id'] ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-info" onclick="viewHistory('<?= $kurs['kode_mata_uang'] ?>')">
                                            <i class="fas fa-history"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteRate(<?= $kurs['id'] ?>, '<?= $kurs['kode_mata_uang'] ?>')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                Tidak ada data kurs mata uang
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="addRateModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Tambah Kurs Mata Uang</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="rateForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_rate">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    
                    <div class="mb-3">
                        <label for="id_mata_uang" class="form-label">Mata Uang *</label>
                        <select class="form-select" id="id_mata_uang" name="id_mata_uang" required>
                            <option value="">Pilih Mata Uang</option>
                            <?php 
                            $mataUangList->data_seek(0);
                            while ($mu = $mataUangList->fetch_assoc()): 
                            ?>
                                <option value="<?= $mu['id'] ?>">
                                    <?= $mu['kode_mata_uang'] ?> - <?= $mu['nama_mata_uang'] ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="tanggal_kurs" class="form-label">Tanggal Kurs *</label>
                        <input type="date" class="form-control" id="tanggal_kurs" name="tanggal_kurs" 
                               required value="<?= date('Y-m-d') ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="nilai_kurs" class="form-label">Nilai Kurs *</label>
                        <input type="number" class="form-control" id="nilai_kurs" name="nilai_kurs" 
                               required step="0.0001" min="0" placeholder="Contoh: 15000">
                        <small class="form-text text-muted">Nilai kurs untuk 1 unit mata uang asing ke IDR</small>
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

<div class="modal fade" id="historyModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Riwayat Kurs Mata Uang</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="historyContent">
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function updateAllRates() {
    if (confirm('Update semua kurs mata uang secara otomatis?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="update_rates">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function editRate(id) {
    fetch(`get-rate.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            document.getElementById('modalTitle').textContent = 'Edit Kurs Mata Uang';
            document.getElementById('id_mata_uang').value = data.id_mata_uang;
            document.getElementById('tanggal_kurs').value = data.tanggal_kurs;
            document.getElementById('nilai_kurs').value = data.nilai_kurs;
            
            const modal = new bootstrap.Modal(document.getElementById('addRateModal'));
            modal.show();
        })
        .catch(error => console.error('Error:', error));
}

function deleteRate(id, currency) {
    if (confirm(`Apakah Anda yakin ingin menghapus kurs mata uang "${currency}"?`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_rate">
            <input type="hidden" name="id" value="${id}">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function viewHistory(currency) {
    fetch(`get-rate-history.php?currency=${currency}`)
        .then(response => response.json())
        .then(data => {
            let html = '<div class="table-responsive"><table class="table table-sm"><thead><tr><th>Tanggal</th><th>Nilai Kurs</th><th>Perubahan</th></tr></thead><tbody>';
            
            let previousRate = null;
            data.forEach(rate => {
                const change = previousRate ? (rate.nilai_kurs - previousRate).toFixed(4) : '-';
                const changeClass = previousRate ? (rate.nilai_kurs > previousRate ? 'text-success' : 'text-danger') : '';
                
                html += `<tr>
                    <td>${rate.tanggal_kurs}</td>
                    <td>${rate.nilai_kurs}</td>
                    <td class="${changeClass}">${change}</td>
                </tr>`;
                previousRate = rate.nilai_kurs;
            });
            
            html += '</tbody></table></div>';
            document.getElementById('historyContent').innerHTML = html;
            
            const modal = new bootstrap.Modal(document.getElementById('historyModal'));
            modal.show();
        })
        .catch(error => console.error('Error:', error));
}

setInterval(() => {
}, 300000);

document.getElementById('rateForm').addEventListener('submit', function(e) {
    const nilaiKurs = parseFloat(document.getElementById('nilai_kurs').value);
    
    if (nilaiKurs <= 0) {
        e.preventDefault();
        alert('Nilai kurs harus lebih dari 0!');
        return false;
    }
    
    if (nilaiKurs > 1000000) {
        e.preventDefault();
        if (!confirm('Nilai kurs terlihat sangat tinggi. Apakah Anda yakin?')) {
            return false;
        }
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
