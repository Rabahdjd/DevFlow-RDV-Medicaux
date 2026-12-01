<?php
require_once __DIR__ . '/../tests/bootstrap.php';
require_once __DIR__ . '/../tests/Unit/DatabaseConfigTest.php';
require_once __DIR__ . '/../tests/Unit/PasswordSecurityTest.php';
require_once __DIR__ . '/../tests/Unit/AppointmentQueueTest.php';
require_once __DIR__ . '/../tests/Integration/HealthCheckTest.php';
require_once __DIR__ . '/../tests/Integration/ApiRegressionTest.php';

$tests = [
    'DatabaseConfigTest::testEnvironmentFallback' => [new \Tests\Unit\DatabaseConfigTest(), 'testEnvironmentFallback'],
    'DatabaseConfigTest::testDefaultValuesWhenEnvNotSet' => [new \Tests\Unit\DatabaseConfigTest(), 'testDefaultValuesWhenEnvNotSet'],
    'PasswordSecurityTest::testPasswordHashingBcrypt' => [new \Tests\Unit\PasswordSecurityTest(), 'testPasswordHashingBcrypt'],
    'PasswordSecurityTest::testRolesAllowed' => [new \Tests\Unit\PasswordSecurityTest(), 'testRolesAllowed'],
    'AppointmentQueueTest::testWorkingDaysLogic' => [new \Tests\Unit\AppointmentQueueTest(), 'testWorkingDaysLogic'],
    'AppointmentQueueTest::testTokenIncrementLogic' => [new \Tests\Unit\AppointmentQueueTest(), 'testTokenIncrementLogic'],
    'HealthCheckTest::testHealthEndpointStructure' => [new \Tests\Integration\HealthCheckTest(), 'testHealthEndpointStructure'],
    'ApiRegressionTest::testOpenApiContractSynchronized' => [new \Tests\Integration\ApiRegressionTest(), 'testOpenApiContractSynchronized'],
    'ApiRegressionTest::testPwaManifestValid' => [new \Tests\Integration\ApiRegressionTest(), 'testPwaManifestValid'],
    'ApiRegressionTest::testApiDatabaseIntegrationIfConnected' => [new \Tests\Integration\ApiRegressionTest(), 'testApiDatabaseIntegrationIfConnected'],
];

$passed = 0;
$failed = 0;

foreach ($tests as $name => $callable) {
    try {
        call_user_func($callable);
        echo "[PASS] {$name}" . PHP_EOL;
        $passed++;
    } catch (\Throwable $e) {
        echo "[FAIL] {$name}: " . $e->getMessage() . PHP_EOL;
        $failed++;
    }
}

echo PHP_EOL . "Total: " . count($tests) . " | Passed: {$passed} | Failed: {$failed}" . PHP_EOL;
exit($failed > 0 ? 1 : 0);
