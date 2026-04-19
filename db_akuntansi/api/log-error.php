<?php

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON']);
    exit;
}

$requiredFields = ['type', 'data'];
foreach ($requiredFields as $field) {
    if (!isset($input[$field])) {
        http_response_code(400);
        echo json_encode(['error' => "Missing required field: $field"]);
        exit;
    }
}

$errorType = sanitize($input['type']);
$errorData = $input['data'];

$validTypes = ['404', '403', '500', 'security'];
if (!in_array($errorType, $validTypes)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid error type']);
    exit;
}

$logFile = '../logs/error-' . date('Y-m-d') . '.log';
$logDir = dirname($logFile);

if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}

$logEntry = [
    'timestamp' => date('Y-m-d H:i:s'),
    'type' => $errorType,
    'data' => $errorData,
    'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
];

$logLine = json_encode($logEntry) . PHP_EOL;
file_put_contents($logFile, $logLine, FILE_APPEND | LOCK_EX);

try {
    require_once '../config/database.php';
    $conn = getDBConnection();
    
    $sql = "INSERT INTO log_aktivitas (id_pengguna, aktivitas, modul, detail_data, ip_address, user_agent, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())";
    
    $stmt = $conn->prepare($sql);
    $userId = $_SESSION['user_id'] ?? null;
    $activity = match($errorType) {
        '404' => '404 Page Not Found',
        '403' => '403 Access Denied',
        '500' => '500 Internal Server Error',
        'security' => 'Security Violation',
        default => 'Error Occurred'
    };
    $module = 'error_handler';
    $details = json_encode($errorData);
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    $stmt->bind_param("isssss", $userId, $activity, $module, $details, $ip, $userAgent);
    $stmt->execute();
    
    if ($errorType === 'security') {
        $sql = "INSERT INTO audit_trail (id_pengguna, tipe_aksi, tabel_affected, id_record, data_lama, data_baru, ip_address, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $conn->prepare($sql);
        $actionType = 'SECURITY_VIOLATION';
        $table = 'security_log';
        $recordId = null;
        $oldData = null;
        $newData = json_encode($errorData);
        
        $stmt->bind_param("issssss", $userId, $actionType, $table, $recordId, $oldData, $newData, $ip);
        $stmt->execute();
    }
    
} catch (Exception $e) {
}

if (in_array($errorType, ['500', 'security'])) {
    $to = getSetting('alert_email', 'admin@company.com');
    $subject = "Sistem Alert: {$errorType} Error";
    
    $message = "Error Type: {$errorType}\n";
    $message .= "Timestamp: " . date('Y-m-d H:i:s') . "\n";
    $message .= "URL: " . ($errorData['url'] ?? 'N/A') . "\n";
    $message .= "IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'N/A') . "\n";
    $message .= "User Agent: " . ($_SERVER['HTTP_USER_AGENT'] ?? 'N/A') . "\n";
    $message .= "Details: " . json_encode($errorData, JSON_PRETTY_PRINT) . "\n";
    
    $headers = "From: noreply@company.com\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    
    @mail($to, $subject, $message, $headers);
}

echo json_encode([
    'success' => true,
    'message' => 'Error logged successfully',
    'error_id' => $errorData['errorId'] ?? null
]);
?>
