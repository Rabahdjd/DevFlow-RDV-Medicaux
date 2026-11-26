<?php
namespace Tests\Integration;
class HealthCheckTest {
    public function testHealthEndpointStructure() {
        ob_start();
        include __DIR__ . '/../../health.php';
        $output = ob_get_clean();
        $data = json_decode($output, true);
        if (!is_array($data) || !isset($data['status'])) throw new \Exception("Invalid health payload");
        return true;
    }
}
