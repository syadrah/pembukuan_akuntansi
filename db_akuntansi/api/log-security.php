<?php

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rateLimitKey = 'security_log_' . md5($ip);
$rateLimitFile = '../temp/rate_limits/' . $rateLimitKey . '.json';

$tempDir = dirname($rateLimitFile);
if (!is_dir($tempDir)) {
    mkdir($tempDir, 0755, true);
}

$currentData = [];
if (file_exists($rateLimitFile)) {
    $currentData = json_decode(file_get_contents($rateLimitFile), true) ?: [];
}

$now = time();
$currentData = array_filter($currentData, function($timestamp) use ($now) {
    return ($now - $timestamp) < 60;
});

if (count($currentData) >= 10) {
    http_response_code(429);
    echo json_encode(['error' => 'Rate limit exceeded']);
    exit;
}

$currentData[] = $now;
file_put_contents($rateLimitFile, json_encode($currentData));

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

$violationType = sanitize($input['type']);
$violationData = $input['data'];

$validTypes = ['403', 'security', 'brute_force', 'injection_attempt', 'xss_attempt'];
if (!in_array($violationType, $validTypes)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid violation type']);
    exit;
}

$eventId = 'SEC_' . date('YmdHis') . '_' . substr(md5($ip . time()), 0, 8);

$securityLogFile = '../logs/security-' . date('Y-m-d') . '.log';
$logDir = dirname($securityLogFile);

if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}

$securityLogEntry = [
    'event_id' => $eventId,
    'timestamp' => date('Y-m-d H:i:s'),
    'type' => $violationType,
    'severity' => match($violationType) {
        '403' => 'medium',
        'security' => 'high',
        'brute_force' => 'critical',
        'injection_attempt' => 'critical',
        'xss_attempt' => 'high',
        default => 'medium'
    },
    'data' => $violationData,
    'ip' => $ip,
    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
    'session_id' => session_id() ?? 'none',
    'user_id' => $_SESSION['user_id'] ?? null
];

$logLine = json_encode($securityLogEntry) . PHP_EOL;
file_put_contents($securityLogFile, $logLine, FILE_APPEND | LOCK_EX);

try {
    require_once '../config/database.php';
    $conn = getDBConnection();
    
    $sql = "INSERT INTO log_aktivitas (id_pengguna, aktivitas, modul, detail_data, ip_address, user_agent, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())";
    
    $stmt = $conn->prepare($sql);
    $userId = $_SESSION['user_id'] ?? null;
    $activity = match($violationType) {
        '403' => '403 Access Denied',
        'security' => 'Security Violation',
        'brute_force' => 'Brute Force Attempt',
        'injection_attempt' => 'SQL Injection Attempt',
        'xss_attempt' => 'XSS Attempt',
        default => 'Security Event'
    };
    $module = 'security';
    $details = json_encode($violationData);
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    $stmt->bind_param("isssss", $userId, $activity, $module, $details, $ip, $userAgent);
    $stmt->execute();
    
    $sql = "INSERT INTO audit_trail (id_pengguna, tipe_aksi, tabel_affected, id_record, data_lama, data_baru, ip_address, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
    
    $stmt = $conn->prepare($sql);
    $actionType = 'SECURITY_VIOLATION';
    $table = 'security_log';
    $recordId = null;
    $oldData = null;
    $newData = json_encode([
        'event_id' => $eventId,
        'type' => $violationType,
        'data' => $violationData
    ]);
    
    $stmt->bind_param("issssss", $userId, $actionType, $table, $recordId, $oldData, $newData, $ip);
    $stmt->execute();
    
    if (in_array($violationType, ['brute_force', 'injection_attempt'])) {
        $recentCritical = countSecurityViolations($ip, ['brute_force', 'injection_attempt'], 300); 
        
        if ($recentCritical >= 3) {
            blockIP($ip, 3600); 
            
            $sql = "INSERT INTO log_aktivitas (id_pengguna, aktivitas, modul, detail_data, ip_address, user_agent, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, NOW())";
            
            $stmt = $conn->prepare($sql);
            $activity = 'IP Blocked - Too Many Security Violations';
            $module = 'security';
            $details = json_encode([
                'blocked_ip' => $ip,
                'reason' => 'Too many critical security violations',
                'duration' => '1 hour'
            ]);
            
            $stmt->bind_param("isssss", $userId, $activity, $module, $details, $ip, $userAgent);
            $stmt->execute();
        }
    }
    
} catch (Exception $e) {
}

if (in_array($violationType, ['brute_force', 'injection_attempt'])) {
    sendSecurityAlert($securityLogEntry);
}

echo json_encode([
    'success' => true,
    'message' => 'Security violation logged',
    'event_id' => $eventId,
    'severity' => $securityLogEntry['severity']
]);

function countSecurityViolations($ip, $types, $timeWindow) {
    $securityLogFile = '../logs/security-' . date('Y-m-d') . '.log';
    
    if (!file_exists($securityLogFile)) {
        return 0;
    }
    
    $lines = file($securityLogFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $count = 0;
    $cutoffTime = time() - $timeWindow;
    
    foreach ($lines as $line) {
        $entry = json_decode($line, true);
        if ($entry && 
            $entry['ip'] === $ip && 
            in_array($entry['type'], $types) &&
            (strtotime($entry['timestamp']) >= $cutoffTime)) {
            $count++;
        }
    }
    
    return $count;
}

function blockIP($ip, $duration) {
    $blockFile = '../temp/blocked_ips.json';
    $blockedIPs = [];
    
    if (file_exists($blockFile)) {
        $blockedIPs = json_decode(file_get_contents($blockFile), true) ?: [];
    }
    
    $blockedIPs[$ip] = [
        'blocked_at' => time(),
        'duration' => $duration,
        'reason' => 'Security violation'
    ];
    
    file_put_contents($blockFile, json_encode($blockedIPs));
}

function sendSecurityAlert($securityLogEntry) {
    $to = getSetting('security_email', 'security@company.com');
    $subject = "🚨 SECURITY ALERT: {$securityLogEntry['type']}";
    
    $message = "SECURITY VIOLATION DETECTED\n\n";
    $message .= "Event ID: {$securityLogEntry['event_id']}\n";
    $message .= "Type: {$securityLogEntry['type']}\n";
    $message .= "Severity: {$securityLogEntry['severity']}\n";
    $message .= "Timestamp: {$securityLogEntry['timestamp']}\n";
    $message .= "IP Address: {$securityLogEntry['ip']}\n";
    $message .= "User Agent: {$securityLogEntry['user_agent']}\n";
    $message .= "Session ID: {$securityLogEntry['session_id']}\n";
    $message .= "User ID: " . ($securityLogEntry['user_id'] ?? 'N/A') . "\n\n";
    $message .= "Details:\n" . json_encode($securityLogEntry['data'], JSON_PRETTY_PRINT) . "\n\n";
    $message .= "IMMEDIATE ACTION REQUIRED!\n";
    
    $headers = "From: security-alert@company.com\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $headers .= "X-Priority: 1 (Highest)\r\n";
    
    @mail($to, $subject, $message, $headers);
}
?>
