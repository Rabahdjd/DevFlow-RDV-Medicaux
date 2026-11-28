<?php

namespace Tests\Unit;

class DatabaseConfigTest {
    public function testEnvironmentFallback() {
        putenv('DB_HOST=127.0.0.1');
        putenv('DB_PORT=3307');
        putenv('DB_NAME=test_db');

        $host = getenv('DB_HOST') ?: 'localhost';
        $port = getenv('DB_PORT') ?: '3306';
        $db = getenv('DB_NAME') ?: 'cabinet_medical';

        if ($host !== '127.0.0.1') throw new \Exception("Expected DB_HOST 127.0.0.1");
        if ($port !== '3307') throw new \Exception("Expected DB_PORT 3307");
        if ($db !== 'test_db') throw new \Exception("Expected DB_NAME test_db");
        return true;
    }

    public function testDefaultValuesWhenEnvNotSet() {
        putenv('DB_NONEXISTENT_VAR=');
        $val = getenv('DB_NONEXISTENT_VAR') ?: 'default_val';
        if ($val !== 'default_val') {
            throw new \Exception("Expected fallback default_val, got {$val}");
        }
        return true;
    }
}
