<?php
// Journalisation applicative (fichier logs/app.log + stderr Docker)

if (!function_exists('app_log')) {
    function app_log($level, $message, array $context = []) {
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0777, true);
        }

        $timestamp = date('Y-m-d H:i:s');
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $user = $_SESSION['email'] ?? 'anonymous';
        $contextStr = !empty($context) ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';

        $line = sprintf("[%s] [%s] [user:%s] [ip:%s] %s%s%s",
            $timestamp,
            strtoupper($level),
            $user,
            $ip,
            $message,
            $contextStr,
            PHP_EOL
        );

        @file_put_contents($logDir . '/app.log', $line, FILE_APPEND | LOCK_EX);
        error_log(trim($line));
    }

    function log_info($message, array $context = []) { app_log('INFO', $message, $context); }
    function log_warning($message, array $context = []) { app_log('WARNING', $message, $context); }
    function log_error($message, array $context = []) { app_log('ERROR', $message, $context); }
    function log_security($message, array $context = []) { app_log('SECURITY', $message, $context); }
}
