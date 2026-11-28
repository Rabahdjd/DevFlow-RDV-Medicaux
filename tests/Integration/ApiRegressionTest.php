<?php

namespace Tests\Integration;

class ApiRegressionTest {
    public function testOpenApiContractSynchronized() {
        $specPath = __DIR__ . '/../../docs/openapi.yaml';
        if (!file_exists($specPath)) {
            throw new \Exception("docs/openapi.yaml missing");
        }
        $content = file_get_contents($specPath);
        foreach (['/api/v1/auth.php', '/api/v1/practitioners.php', '/api/v1/slots.php', '/api/v1/appointments.php'] as $endpoint) {
            if (strpos($content, $endpoint) === false) {
                throw new \Exception("OpenAPI contract missing required endpoint: {$endpoint}");
            }
            $filePath = __DIR__ . '/../../' . ltrim($endpoint, '/');
            if (!file_exists($filePath)) {
                throw new \Exception("Endpoint file missing: {$filePath}");
            }
        }
        return true;
    }

    public function testPwaManifestValid() {
        $manifestPath = __DIR__ . '/../../manifest.json';
        if (!file_exists($manifestPath)) {
            throw new \Exception("manifest.json missing");
        }
        $data = json_decode(file_get_contents($manifestPath), true);
        if (!is_array($data) || empty($data['start_url']) || ($data['display'] ?? '') !== 'standalone') {
            throw new \Exception("Invalid PWA manifest.json");
        }
        if (!file_exists(__DIR__ . '/../../sw.js')) {
            throw new \Exception("Service Worker sw.js missing");
        }
        return true;
    }

    public function testApiDatabaseIntegrationIfConnected() {
        require_once __DIR__ . '/../../config/database.php';
        require_once __DIR__ . '/../../api/v1/_helpers.php';

        if (!isset($conn) || !($conn instanceof \PDO)) {
            // Mode hors-base (tests unitaires sans serveur MySQL local) : validation logique
            if (!api_is_working_day('2026-12-02')) {
                throw new \Exception("2026-12-02 (Wednesday) should be a working day");
            }
            if (api_is_working_day('2026-12-04')) {
                throw new \Exception("2026-12-04 (Friday) should be closed");
            }
            return true;
        }

        // En CI avec MySQL actif : test réel de non-régression sur les praticiens & créneaux
        $stmt = $conn->query("SELECT id_utilisateur FROM utilisateurs WHERE role = 'Medecin' LIMIT 1");
        $pracId = (int)$stmt->fetchColumn();
        if ($pracId <= 0) {
            throw new \Exception("Expected seeded practitioner in database");
        }

        // Trouver le prochain mercredi ouvrable (sans absence)
        $nextWed = date('Y-m-d', strtotime('next wednesday'));
        $slots = api_compute_free_slots($conn, $pracId, $nextWed);
        if (!$slots['available'] || empty($slots['slots'])) {
            throw new \Exception("Expected available slots for practitioner {$pracId} on {$nextWed}");
        }

        return true;
    }
}
