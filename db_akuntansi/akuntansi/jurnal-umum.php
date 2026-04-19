<?php
 $pageTitle = 'Jurnal Umum';
require_once '../includes/header.php';

 $conn = getDBConnection();

function generateJournalNumber(mysqli $conn) {
    $prefix = 'JRN';
    $yearMonth = date('Y-m'); 

    $sql = "SELECT no_jurnal FROM jurnal_umum WHERE no_jurnal LIKE ? ORDER BY id DESC LIMIT 1";
    $stmt = $conn->prepare($sql);
    $likePattern = $prefix . '/' . $yearMonth . '/%';
    $stmt->bind_param("s", $likePattern);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    if ($result && preg_match('/\/(\d+)$/', $result['no_jurnal'], $matches)) {
        $lastNumber = intval($matches[1]);
        $nextNumber = $lastNumber + 1;
    } else {
        $nextNumber = 1; 
    }

    $nextNumberPadded = str_pad($nextNumber, 2, '0', STR_PAD_LEFT);

    return "{$prefix}/{$yearMonth}/{$nextNumberPadded}";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if (function_exists('validateCSRFToken')) {
        if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
            setFlashMessage('error', 'Sesi tidak valid (CSRF Token mismatch).');
            redirect('jurnal-umum.php');
        }
    }

    if ($action == 'save') {
        try {
            $conn->begin_transaction();

            $noJurnal = generateJournalNumber($conn);

            $tanggalJurnal = $_POST['tanggal_jurnal'];
            $keterangan = sanitize($_POST['keterangan']);
            $idTransaksi = !empty($_POST['id_transaksi']) ? intval($_POST['id_transaksi']) : null;
            
            $sql = "INSERT INTO jurnal_umum (no_jurnal, tanggal_jurnal, keterangan, id_transaksi, status, created_by) 
                    VALUES (?, ?, ?, ?, 'draft', ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssii", $noJurnal, $tanggalJurnal, $keterangan, $idTransaksi, $_SESSION['user_id']);
            $stmt->execute();
            $idJurnal = $conn->insert_id;
            
            $totalDebitIDR = 0;
            $totalKreditIDR = 0;
            
            $items = json_decode($_POST['items'], true);
            
            if (empty($items)) {
                throw new Exception("Detail jurnal tidak boleh kosong.");
            }

            $sqlDetail = "INSERT INTO detail_jurnal (id_jurnal, id_akun, keterangan, debit, kredit, id_mata_uang, kurs, debit_idr, kredit_idr) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmtDetail = $conn->prepare($sqlDetail);

            foreach ($items as $item) {
                $idAkun = intval($item['id_akun']);
                $keteranganItem = sanitize($item['keterangan']);
                $debit = floatval($item['debit']);
                $kredit = floatval($item['kredit']);
                $idMataUang = intval($item['id_mata_uang']);
                $kurs = floatval($item['kurs']);

                $debitIDR = $debit * $kurs;
                $kreditIDR = $kredit * $kurs;

                $totalDebitIDR += $debitIDR;
                $totalKreditIDR += $kreditIDR;

                $stmtDetail->bind_param("iisddiddd", $idJurnal, $idAkun, $keteranganItem, $debit, $kredit, $idMataUang, $kurs, $debitIDR, $kreditIDR);
                $stmtDetail->execute();
            }
            
            if (abs($totalDebitIDR - $totalKreditIDR) > 0.01) {
                throw new Exception("Jurnal tidak balance! Total Debit: " . number_format($totalDebitIDR) . ", Total Kredit: " . number_format($totalKreditIDR));
            }
            
            $conn->commit();
            logActivity($_SESSION['user_id'], 'Tambah jurnal umum: ' . $noJurnal, 'jurnal_umum', $idJurnal);
            setFlashMessage('success', 'Jurnal umum berhasil disimpan!');
            redirect('jurnal-umum.php');

        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Gagal menyimpan jurnal: ' . $e->getMessage();
        }
    } elseif ($action == 'post') {
        $idJurnal = intval($_POST['id'] ?? 0);
        
        try {
            $conn->begin_transaction();

            $sql = "SELECT SUM(debit_idr) as total_debit, SUM(kredit_idr) as total_kredit 
                    FROM detail_jurnal WHERE id_jurnal = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $idJurnal);
            $stmt->execute();
            $balance = $stmt->get_result()->fetch_assoc();
            
            if (abs($balance['total_debit'] - $balance['total_kredit']) > 0.01) {
                throw new Exception("Jurnal tidak balance! Tidak bisa diposting.");
            }
            
            $sql = "UPDATE jurnal_umum SET status = 'posted' WHERE id = ? AND status = 'draft'";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $idJurnal);
            $stmt->execute();

            if ($stmt->affected_rows === 0) {
                throw new Exception("Jurnal tidak ditemukan atau sudah diposting.");
            }
            
            $conn->commit();
            logActivity($_SESSION['user_id'], 'Post jurnal umum ID: ' . $idJurnal, 'jurnal_umum', $idJurnal);
            setFlashMessage('success', 'Jurnal berhasil diposting!');
            redirect('jurnal-umum.php');
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Gagal posting jurnal: ' . $e->getMessage();
        }
    } elseif ($action == 'delete') {
        $idJurnal = intval($_POST['id'] ?? 0);
        try {
            $conn->begin_transaction();
            $stmt = $conn->prepare("DELETE FROM detail_jurnal WHERE id_jurnal = ?");
            $stmt->bind_param("i", $idJurnal);
            $stmt->execute();

            $stmt = $conn->prepare("DELETE FROM jurnal_umum WHERE id = ? AND status = 'draft'");
            $stmt->bind_param("i", $idJurnal);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                $conn->commit();
                logActivity($_SESSION['user_id'], 'Hapus jurnal umum ID: ' . $idJurnal, 'jurnal_umum', $idJurnal);
                setFlashMessage('success', 'Jurnal berhasil dihapus!');
            } else {
                throw new Exception("Jurnal tidak ditemukan atau status sudah Posted.");
            }
            redirect('jurnal-umum.php');
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Gagal menghapus jurnal: ' . $e->getMessage();
        }
    }
}

 $akunResult = $conn->query("SELECT * FROM akun_akuntansi WHERE status = 'aktif' ORDER BY kode_akun");
 $mataUangResult = $conn->query("SELECT * FROM mata_uang WHERE status = 'aktif' ORDER BY kode_mata_uang");

 $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
 $perPage = 10;
 $search = sanitize($_GET['search'] ?? '');
 $statusFilter = sanitize($_GET['status'] ?? '');

 $whereClause = "WHERE 1=1";
if ($search) {
    $whereClause .= " AND (j.no_jurnal LIKE '%$search%' OR j.keterangan LIKE '%$search%')";
}
if ($statusFilter) {
    $whereClause .= " AND j.status = '$statusFilter'";
}

 $sql = "SELECT j.*, t.no_transaksi as no_transaksi_ref, t.jenis_transaksi,
        COUNT(dj.id) as jumlah_detail,
        SUM(dj.debit_idr) as total_debit,
        SUM(dj.kredit_idr) as total_kredit
        FROM jurnal_umum j
        LEFT JOIN transaksi t ON j.id_transaksi = t.id
        LEFT JOIN detail_jurnal dj ON j.id = dj.id_jurnal
        $whereClause
        GROUP BY j.id
        ORDER BY j.tanggal_jurnal DESC, j.created_at DESC";
 $journals = paginate($sql, $page, $perPage);
?>

<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="mb-0">Jurnal Umum</h2>
        <p class="text-muted mb-0">Kelola jurnal umum sistem akuntansi</p>
    </div>
    <div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#jurnalModal" onclick="resetForm()">
            <i class="fas fa-plus me-2"></i>Jurnal Baru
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
            <div class="col-md-4">
                <input type="text" class="form-control" name="search" placeholder="Cari jurnal..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="status">
                    <option value="">Semua Status</option>
                    <option value="draft" <?= $statusFilter == 'draft' ? 'selected' : '' ?>>Draft</option>
                    <option value="posted" <?= $statusFilter == 'posted' ? 'selected' : '' ?>>Posted</option>
                </select>
            </div>
            <div class="col-md-5">
                <button type="submit" class="btn btn-outline-primary me-2">
                    <i class="fas fa-search me-2"></i>Cari
                </button>
                <a href="jurnal-umum.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card fade-in">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-book me-2"></i>Daftar Jurnal Umum
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>No. Jurnal</th>
                        <th>Tanggal</th>
                        <th>Keterangan</th>
                        <th>Ref. Transaksi</th>
                        <th>Total Debit</th>
                        <th>Total Kredit</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($journals['data'])): ?>
                        <?php foreach ($journals['data'] as $journal): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($journal['no_jurnal']) ?></strong></td>
                                <td><?= date('d/m/Y', strtotime($journal['tanggal_jurnal'])) ?></td>
                                <td><?= htmlspecialchars($journal['keterangan']) ?: '-' ?></td>
                                <td>
                                    <?php if ($journal['no_transaksi_ref']): ?>
                                        <?= htmlspecialchars($journal['no_transaksi_ref']) ?> 
                                        <small class="text-muted">(<?= htmlspecialchars($journal['jenis_transaksi']) ?>)</small>
                                    <?php else: ?>
                                        Manual
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <?= formatCurrency($journal['total_debit']) ?>
                                </td>
                                <td class="text-end">
                                    <?= formatCurrency($journal['total_kredit']) ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $journal['status'] == 'posted' ? 'success' : 'warning' ?>">
                                        <?= ucfirst($journal['status']) ?>
                                    </span>
                                    <?php if (abs($journal['total_debit'] - $journal['total_kredit']) > 0.01): ?>
                                        <span class="badge bg-danger">Unbalanced</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <button class="btn btn-sm btn-outline-primary btn-view" data-id="<?= $journal['id'] ?>" title="View">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-info btn-detail" data-id="<?= $journal['id'] ?>" title="Details">
                                            <i class="fas fa-list"></i>
                                        </button>
                                        <?php if ($journal['status'] == 'draft'): ?>
                                            <button type="button" class="btn btn-sm btn-outline-warning btn-edit" data-id="<?= $journal['id'] ?>" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-success btn-post" data-id="<?= $journal['id'] ?>" title="Post">
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger btn-delete" data-id="<?= $journal['id'] ?>" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="fas fa-book fa-3x mb-3"></i>
                                <p>Belum ada jurnal umum</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($journals['total_pages'] > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <?php if ($journals['page'] > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $journals['page'] - 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($statusFilter) ?>">Previous</a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $journals['total_pages']; $i++): ?>
                        <li class="page-item <?= $i == $journals['page'] ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($statusFilter) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($journals['page'] < $journals['total_pages']): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $journals['page'] + 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($statusFilter) ?>">Next</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="jurnalModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Jurnal Umum Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="jurnalForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <input type="hidden" name="items" id="itemsData">
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">No. Jurnal</label>
                            <input type="text" class="form-control" value="(otomatis saat simpan)" readonly>
                        </div>
                        <div class="col-md-4">
                            <label for="tanggal_jurnal" class="form-label">Tanggal Jurnal *</label>
                            <input type="date" class="form-control" id="tanggal_jurnal" name="tanggal_jurnal" required value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="id_transaksi" class="form-label">Ref. Transaksi</label>
                            <select class="form-select" id="id_transaksi" name="id_transaksi">
                                <option value="">Manual Entry</option>
                                <?php
                                $transaksi = $conn->query("SELECT id, no_transaksi, jenis_transaksi FROM transaksi WHERE status = 'posted' ORDER BY tanggal_transaksi DESC LIMIT 100");
                                while ($trans = $transaksi->fetch_assoc()):
                                ?>
                                    <option value="<?= $trans['id'] ?>"><?= htmlspecialchars($trans['no_transaksi']) ?> (<?= htmlspecialchars($trans['jenis_transaksi']) ?>)</option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="keterangan" class="form-label">Keterangan</label>
                        <textarea class="form-control" id="keterangan" name="keterangan" rows="2"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Detail Jurnal</label>
                        <div class="table-responsive">
                            <table class="table table-bordered" id="itemsTable">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 25%">Akun</th>
                                        <th style="width: 20%">Keterangan</th>
                                        <th style="width: 12%">Debit</th>
                                        <th style="width: 12%">Kredit</th>
                                        <th style="width: 10%">Mata Uang</th>
                                        <th style="width: 10%">Kurs</th>
                                        <th style="width: 11%">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                                <tfoot>
                                    <tr class="table-primary">
                                        <th colspan="2">TOTAL (IDR)</th>
                                        <th><input type="text" class="form-control form-control-sm" id="totalDebit" readonly value="0"></th>
                                        <th><input type="text" class="form-control form-control-sm" id="totalKredit" readonly value="0"></th>
                                        <th colspan="2">
                                            <span id="balanceStatus" class="badge bg-secondary">Unbalanced</span>
                                        </th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addRow()">
                            <i class="fas fa-plus me-2"></i>Tambah Baris
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-warning" onclick="autoBalance()">
                            <i class="fas fa-balance-scale me-2"></i>Auto Balance
                        </button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="saveBtn">
                        <i class="fas fa-save me-2"></i>Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="detailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Jurnal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="journalDetails">Loading...</div>
            </div>
        </div>
    </div>
</div>

<script>
const akunData = [
    <?php 
    mysqli_data_seek($akunResult, 0); 
    while($ak = $akunResult->fetch_assoc()): 
    ?>
    { id: <?= $ak['id'] ?>, kode: "<?= htmlspecialchars($ak['kode_akun']) ?>", nama: "<?= htmlspecialchars($ak['nama_akun']) ?>" },
    <?php endwhile; ?>
];

const mataUangData = [
    <?php 
    mysqli_data_seek($mataUangResult, 0);
    while($mu = $mataUangResult->fetch_assoc()): 
    ?>
    { id: <?= $mu['id'] ?>, kode: "<?= htmlspecialchars($mu['kode_mata_uang']) ?>" },
    <?php endwhile; ?>
];

function createRow() {
    const tbody = document.querySelector('#itemsTable tbody');
    const row = document.createElement('tr');
    
    let akunOptions = '<option value="">Pilih Akun</option>';
    akunData.forEach(ak => {
        akunOptions += `<option value="${ak.id}">${ak.kode} - ${ak.nama}</option>`;
    });

    let muOptions = '';
    mataUangData.forEach(mu => {
        muOptions += `<option value="${mu.id}" data-kode="${mu.kode}">${mu.kode}</option>`;
    });

    row.innerHTML = `
        <td><select class="form-select" name="akun[]" required>${akunOptions}</select></td>
        <td><input type="text" class="form-control" name="keterangan_item[]"></td>
        <td><input type="number" class="form-control" name="debit[]" step="0.01" value="0" onchange="calculateBalance()"></td>
        <td><input type="number" class="form-control" name="kredit[]" step="0.01" value="0" onchange="calculateBalance()"></td>
        <td><select class="form-select" name="mata_uang[]" onchange="updateKurs(this)">${muOptions}</select></td>
        <td><input type="number" class="form-control" name="kurs[]" step="0.0001" value="1" onchange="calculateBalance()"></td>
        <td><button type="button" class="btn btn-sm btn-danger" onclick="removeRow(this)"><i class="fas fa-trash"></i></button></td>
    `;
    
    tbody.appendChild(row);
    
    const muSelect = row.querySelector('select[name="mata_uang[]"]');
    if (muSelect.options.length > 0) {
        updateKurs(muSelect); 
    }
}

function addRow() {
    createRow();
    calculateBalance();
}

function removeRow(button) {
    const row = button.closest('tr');
    if (document.querySelectorAll('#itemsTable tbody tr').length > 1) {
        row.remove();
        calculateBalance();
    } else {
        alert('Minimal satu baris detail jurnal harus ada.');
    }
}

function updateKurs(selectElement) {
    const row = selectElement.closest('tr');
    const kursInput = row.querySelector('input[name="kurs[]"]');
    const selectedOption = selectElement.options[selectElement.selectedIndex];
    const kodeMataUang = selectedOption.dataset.kode;
    
    if (kodeMataUang === 'IDR') {
        kursInput.value = '1';
        kursInput.readOnly = true;
    } else {
        kursInput.readOnly = false;
        fetch(`../api/get-kurs.php?currency=${kodeMataUang}`)
            .then(response => response.json())
            .then(data => {
                kursInput.value = data.kurs || 1;
                calculateBalance();
            })
            .catch(() => {
                kursInput.value = 1; 
            });
    }
    calculateBalance();
}

function calculateBalance() {
    let totalDebit = 0;
    let totalKredit = 0;
    
    document.querySelectorAll('#itemsTable tbody tr').forEach(row => {
        const debit = parseFloat(row.querySelector('input[name="debit[]"]').value) || 0;
        const kredit = parseFloat(row.querySelector('input[name="kredit[]"]').value) || 0;
        const kurs = parseFloat(row.querySelector('input[name="kurs[]"]').value) || 1;
        
        totalDebit += debit * kurs;
        totalKredit += kredit * kurs;
    });
    
    document.getElementById('totalDebit').value = totalDebit.toFixed(2);
    document.getElementById('totalKredit').value = totalKredit.toFixed(2);
    
    const balanceStatus = document.getElementById('balanceStatus');
    const saveBtn = document.getElementById('saveBtn');
    
    if (Math.abs(totalDebit - totalKredit) < 0.01) {
        balanceStatus.textContent = 'Balanced';
        balanceStatus.className = 'badge bg-success';
        saveBtn.disabled = false;
    } else {
        balanceStatus.textContent = 'Unbalanced';
        balanceStatus.className = 'badge bg-danger';
        saveBtn.disabled = true;
    }
}

function autoBalance() {
    const rows = document.querySelectorAll('#itemsTable tbody tr');
    let totalDebit = 0;
    let totalKredit = 0;
    let emptyDebitRow = null;
    let emptyKreditRow = null;
    
    rows.forEach(row => {
        const debit = parseFloat(row.querySelector('input[name="debit[]"]').value) || 0;
        const kredit = parseFloat(row.querySelector('input[name="kredit[]"]').value) || 0;
        const kurs = parseFloat(row.querySelector('input[name="kurs[]"]').value) || 1;

        totalDebit += debit * kurs;
        totalKredit += kredit * kurs;

        if (debit === 0 && kredit === 0) {
            if (!emptyDebitRow) emptyDebitRow = row;
            else if (!emptyKreditRow) emptyKreditRow = row;
        }
    });
        
    const difference = totalDebit - totalKredit;
    
    if (Math.abs(difference) < 0.01) {
        alert('Jurnal sudah balance!');
        return;
    }
    
    if (difference > 0) {
        if (emptyKreditRow) {
            emptyKreditRow.querySelector('input[name="kredit[]"]').value = difference.toFixed(2);
        } else {
            addRow();
            const newRow = document.querySelector('#itemsTable tbody tr:last-child');
            newRow.querySelector('input[name="kredit[]"]').value = difference.toFixed(2);
        }
    } else {
        if (emptyDebitRow) {
            emptyDebitRow.querySelector('input[name="debit[]"]').value = Math.abs(difference).toFixed(2);
        } else {
            addRow();
            const newRow = document.querySelector('#itemsTable tbody tr:last-child');
            newRow.querySelector('input[name="debit[]"]').value = Math.abs(difference).toFixed(2);
        }
    }
    
    calculateBalance();
}

function resetForm() {
    const tbody = document.querySelector('#itemsTable tbody');
    tbody.innerHTML = ''; 
    addRow(); 
    document.getElementById('keterangan').value = '';
    document.getElementById('tanggal_jurnal').value = '<?= date('Y-m-d') ?>';
    document.getElementById('id_transaksi').selectedIndex = 0;
}

document.getElementById('jurnalForm').addEventListener('submit', function(e) {
    const items = [];
    let valid = true;
    
    document.querySelectorAll('#itemsTable tbody tr').forEach(row => {
        const akun = row.querySelector('select[name="akun[]"]').value;
        const keterangan = row.querySelector('input[name="keterangan_item[]"]').value;
        const debit = parseFloat(row.querySelector('input[name="debit[]"]').value) || 0;
        const kredit = parseFloat(row.querySelector('input[name="kredit[]"]').value) || 0;
        const mataUang = row.querySelector('select[name="mata_uang[]"]').value;
        const kurs = parseFloat(row.querySelector('input[name="kurs[]"]').value) || 1;
        
        if (!akun) {
            alert('Silakan pilih akun untuk semua baris.');
            valid = false;
            return;
        }

        if (debit > 0 || kredit > 0) {
            items.push({
                id_akun: akun,
                keterangan: keterangan,
                debit: debit,
                kredit: kredit,
                id_mata_uang: mataUang,
                kurs: kurs
            });
        }
    });
    
    if (!valid) {
        e.preventDefault();
        return;
    }

    if (items.length === 0) {
        alert('Minimal satu detail jurnal dengan nilai debit/kredit harus diisi.');
        e.preventDefault();
        return;
    }
    
    document.getElementById('itemsData').value = JSON.stringify(items);
});

document.addEventListener('click', function(e) {
    const target = e.target.closest('button');
    if (!target || !target.dataset.id) return;
    if (!target) return;

    const id = target.dataset.id;
    if (!id) return;

    if (target.classList.contains('btn-delete')) {
        if (confirm('Apakah Anda yakin ingin menghapus jurnal ini?')) {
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
    } else if (target.classList.contains('btn-post')) {
        if (confirm('Posting jurnal akan mengunci jurnal dan mempengaruhi laporan keuangan. Lanjutkan?')) {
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
    } else if (target.classList.contains('btn-edit') || target.closest('.btn-edit')) {
        const jurnalId = target.dataset.id || target.closest('button').dataset.id;
        if (jurnalId) {
            window.location.href = `edit-jurnal.php?id=${jurnalId}`;
        } else {
            alert('ID jurnal tidak ditemukan!');
        }
    } else if (target.classList.contains('btn-view')) {
        window.location.href = `view-jurnal.php?id=${id}`;
    } else if (target.classList.contains('btn-detail')) {
        const modal = new bootstrap.Modal(document.getElementById('detailsModal'));
        document.getElementById('journalDetails').innerHTML = 'Loading...';
        fetch(`../api/get-jurnal-details.php?id=${id}`)
            .then(response => response.text())
            .then(html => {
                document.getElementById('journalDetails').innerHTML = html;
            });
        modal.show();
    }
});

document.addEventListener('DOMContentLoaded', function() {
    if (document.querySelectorAll('#itemsTable tbody tr').length === 0) {
        addRow();
    }
});

</script>

<?php require_once '../includes/footer.php'; ?>