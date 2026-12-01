<?php
if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
}

require_once __DIR__ . '/config/database.php';

$startTime = microtime(true);
$status = 'UP';
$httpCode = 200;

$dbStatus = 'DOWN';
$dbLatencyMs = null;
$dbMessage = null;
$metrics = [
    'appointments_today' => null,
    'active_practitioners' => null,
    'registered_patients' => null
];

if (isset($conn) && $conn instanceof PDO) {
    try {
        $dbStart = microtime(true);
        $conn->query("SELECT 1")->fetch();
        $dbLatencyMs = round((microtime(true) - $dbStart) * 1000, 2);
        $dbStatus = 'UP';

        $metrics['appointments_today'] = (int)$conn->query("SELECT COUNT(*) FROM rendez_vous WHERE date_rdv = CURDATE() AND statut_consultation != 'annule'")->fetchColumn();
        $metrics['active_practitioners'] = (int)$conn->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'Medecin'")->fetchColumn();
        $metrics['registered_patients'] = (int)$conn->query("SELECT COUNT(*) FROM patients WHERE archive = 0")->fetchColumn();
    } catch (Exception $e) {
        $dbStatus = 'DOWN';
        $dbMessage = $e->getMessage();
        $status = 'DEGRADED';
        $httpCode = 503;
    }
} else {
    $dbStatus = 'DOWN';
    $dbMessage = $db_error ?? 'Connexion non initialisée';
    $status = 'DOWN';
    $httpCode = 503;
}

$storageWritable = is_writable(__DIR__ . '/uploads') || is_writable(__DIR__);
$memoryUsageMb = round(memory_get_usage(true) / 1024 / 1024, 2);
$totalLatencyMs = round((microtime(true) - $startTime) * 1000, 2);

if (!headers_sent()) {
    http_response_code($httpCode);
}

if ($dbMessage !== null) {
    $dbMessage = mb_convert_encoding($dbMessage, 'UTF-8', 'UTF-8, Windows-1252, ISO-8859-1');
}

$response = [
    'status' => $status,
    'service' => 'devflow-rdv-medicaux',
    'timestamp' => date('c'),
    'environment' => getenv('APP_ENV') ?: 'production',
    'version' => '1.0.0',
    'uptime_check_ms' => $totalLatencyMs,
    'indicators' => $metrics,
    'checks' => [
        'database' => [
            'status' => $dbStatus,
            'driver' => 'mysql',
            'host' => getenv('DB_HOST') ?: 'localhost',
            'database' => getenv('DB_NAME') ?: 'cabinet_medical',
            'latency_ms' => $dbLatencyMs,
            'error' => $dbMessage
        ],
        'runtime' => [
            'status' => 'UP',
            'php_version' => PHP_VERSION,
            'memory_used_mb' => $memoryUsageMb
        ],
        'filesystem' => [
            'status' => $storageWritable ? 'UP' : 'WARNING',
            'uploads_writable' => $storageWritable
        ]
    ]
];

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
if (!defined('TEST_MODE')) {
    exit;
}
