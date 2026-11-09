<?php
/**
 * API REST v1 - Créneaux disponibles d'un praticien pour une date donnée
 * GET ?practitioner_id=2&date=2026-12-03
 */

require_once __DIR__ . '/_helpers.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    api_json_response(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
}

$practitionerId = intval($_GET['practitioner_id'] ?? 0);
$dateStr = trim($_GET['date'] ?? date('Y-m-d'));

if ($practitionerId <= 0) {
    api_json_response(['success' => false, 'error' => 'Paramètre practitioner_id requis.'], 400);
}

try {
    $result = api_compute_free_slots($conn, $practitionerId, $dateStr);
    api_json_response(array_merge(['success' => true], $result), 200);
} catch (Exception $e) {
    log_error("Erreur API slots: " . $e->getMessage());
    api_json_response(['success' => false, 'error' => 'Erreur lors du calcul des créneaux.'], 500);
}
