<?php

function startSession() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
}

function isLoggedIn() {
    startSession();
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function sanitize($input) {
    $input = trim($input);
    $input = stripslashes($input);
    $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    return $input;
}

function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function generateTransactionNumber($prefix) {
    global $conn;

    $periode = date('Ym'); 

    $sql = "SELECT MAX(CAST(SUBSTRING_INDEX(no_transaksi, '/', -1) AS UNSIGNED)) as last_number
            FROM transaksi
            WHERE no_transaksi LIKE '$prefix/$periode/%'";

    $result = $conn->query($sql);
    $row = $result->fetch_assoc();

    $next = ($row['last_number'] ?? 0) + 1;

    return $prefix . '/' . $periode . '/' . str_pad($next, 4, '0', STR_PAD_LEFT);
}


function formatCurrency($amount, $currency = 'IDR') {
    $conn = getDBConnection();
    $sql = "SELECT simbol FROM mata_uang WHERE kode_mata_uang = '$currency'";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    
    $symbol = $row ? $row['simbol'] : 'Rp';
    
    if ($currency == 'IDR') {
        return $symbol . ' ' . number_format($amount, 0, ',', '.');
    } else {
        return $symbol . ' ' . number_format($amount, 2, '.', ',');
    }
}

function convertCurrency($amount, $fromCurrency, $toCurrency = 'IDR', $date = null) {
    if ($fromCurrency == $toCurrency) {
        return $amount;
    }
    
    if ($date === null) {
        $date = date('Y-m-d');
    }
    
    $conn = getDBConnection();
    
    $sql = "SELECT km.nilai_kurs FROM kurs_mata_uang km 
            JOIN mata_uang mu ON km.id_mata_uang = mu.id 
            WHERE mu.kode_mata_uang = '$fromCurrency' AND km.tanggal_kurs <= '$date' 
            ORDER BY km.tanggal_kurs DESC LIMIT 1";
    $result = $conn->query($sql);
    $fromRate = $result->fetch_assoc();
    
    $sql = "SELECT km.nilai_kurs FROM kurs_mata_uang km 
            JOIN mata_uang mu ON km.id_mata_uang = mu.id 
            WHERE mu.kode_mata_uang = '$toCurrency' AND km.tanggal_kurs <= '$date' 
            ORDER BY km.tanggal_kurs DESC LIMIT 1";
    $result = $conn->query($sql);
    $toRate = $result->fetch_assoc();
    
    if (!$fromRate || !$toRate) {
        return $amount; 
    }
    
    return $amount * $fromRate['nilai_kurs'] / $toRate['nilai_kurs'];
}

function logActivity($userId, $activity, $table = null, $id = null, $details = null) {
    $conn = getDBConnection();
    
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $sql = "INSERT INTO log_aktivitas (id_pengguna, aktivitas, tabel_terkait, id_terkait, detail_aktivitas, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ississs", $userId, $activity, $table, $id, $details, $ipAddress, $userAgent);
    $stmt->execute();
}

function getSetting($settingName, $defaultValue = null) {
    $conn = getDBConnection();
    
    $sql = "SELECT nilai_pengaturan FROM pengaturan_sistem WHERE nama_pengaturan = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $settingName);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        return $row['nilai_pengaturan'];
    }
    
    return $defaultValue;
}

function updateSetting($settingName, $value, $description = null) {
    $conn = getDBConnection();
    
    $sql = "UPDATE pengaturan_sistem SET nilai_pengaturan = ?, keterangan = ? WHERE nama_pengaturan = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $value, $description, $settingName);
    
    if ($stmt->execute()) {
        return $stmt->affected_rows > 0;
    }
    
    $sql = "INSERT INTO pengaturan_sistem (nama_pengaturan, nilai_pengaturan, keterangan) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $settingName, $value, $description);
    
    return $stmt->execute();
}

function generateCSRFToken() {
    startSession();
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    startSession();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function setFlashMessage($type, $message) {
    startSession();
    $_SESSION['flash'][$type] = $message;
}

function getFlashMessage($type) {
    startSession();
    if (isset($_SESSION['flash'][$type])) {
        $message = $_SESSION['flash'][$type];
        unset($_SESSION['flash'][$type]);
        return $message;
    }
    return null;
}

function paginate($query, $page = 1, $perPage = 10) {
    $conn = getDBConnection();
    
    $offset = ($page - 1) * $perPage;
    $limitQuery = $query . " LIMIT $perPage OFFSET $offset";
    
    $result = $conn->query($limitQuery);
    $data = [];
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    $countQuery = "SELECT COUNT(*) as total FROM ($query) as count_table";
    $countResult = $conn->query($countQuery);
    $total = $countResult->fetch_assoc()['total'];
    
    return [
        'data' => $data,
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'total_pages' => ceil($total / $perPage)
    ];
}

function exportToCSV($data, $filename, $headers = []) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    if (!empty($headers)) {
        fputcsv($output, $headers);
    }
    
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit();
}
?>
