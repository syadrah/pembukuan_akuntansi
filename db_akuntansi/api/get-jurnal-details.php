<?php
require_once '../config/database.php';

$conn = getDBConnection();

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    echo "ID tidak valid";
    exit;
}

$sql = "SELECT dj.*, a.kode_akun, a.nama_akun
        FROM detail_jurnal dj
        JOIN akun_akuntansi a ON dj.id_akun = a.id
        WHERE dj.id_jurnal = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<p class='text-center'>Tidak ada detail</p>";
    exit;
}

echo "<table class='table table-bordered'>";
echo "<thead>
        <tr>
            <th>Kode Akun</th>
            <th>Nama Akun</th>
            <th>Keterangan</th>
            <th>Debit</th>
            <th>Kredit</th>
        </tr>
      </thead><tbody>";

$totalDebit = 0;
$totalKredit = 0;

while ($row = $result->fetch_assoc()) {
    $totalDebit += $row['debit'];
    $totalKredit += $row['kredit'];

    echo "<tr>
            <td>{$row['kode_akun']}</td>
            <td>{$row['nama_akun']}</td>
            <td>" . ($row['keterangan'] ?? '-') . "</td>
            <td>" . number_format($row['debit'], 2, ',', '.') . "</td>
            <td>" . number_format($row['kredit'], 2, ',', '.') . "</td>
          </tr>";
}

echo "<tr class='table-primary'>
        <th colspan='3'>TOTAL</th>
        <th>" . number_format($totalDebit, 2, ',', '.') . "</th>
        <th>" . number_format($totalKredit, 2, ',', '.') . "</th>
      </tr>";

echo "</tbody></table>";