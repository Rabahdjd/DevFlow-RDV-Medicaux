<?php
/**
 * API REST v1 - Recherche & Liste des Praticiens
 * Paramètres optionnels : specialite, ville, q
 */

require_once __DIR__ . '/_helpers.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    api_json_response(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
}

$specialite = trim($_GET['specialite'] ?? '');
$ville      = trim($_GET['ville'] ?? '');
$q          = trim($_GET['q'] ?? '');

try {
    $sql = "SELECT id_utilisateur, nom, prenom, specialite, ville, adresse, tarif, duree_consultation, telephone, email, photo 
            FROM utilisateurs 
            WHERE role = 'Medecin'";
    $params = [];

    if ($specialite !== '') {
        $sql .= " AND specialite LIKE ?";
        $params[] = "%$specialite%";
    }
    if ($ville !== '') {
        $sql .= " AND ville LIKE ?";
        $params[] = "%$ville%";
    }
    if ($q !== '') {
        $sql .= " AND (nom LIKE ? OR prenom LIKE ? OR specialite LIKE ? OR ville LIKE ?)";
        $params[] = "%$q%";
        $params[] = "%$q%";
        $params[] = "%$q%";
        $params[] = "%$q%";
    }

    $sql .= " ORDER BY nom ASC, prenom ASC";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $practitioners = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les filtres disponibles (spécialités et villes)
    $specs = $conn->query("SELECT DISTINCT specialite FROM utilisateurs WHERE role = 'Medecin' AND specialite IS NOT NULL ORDER BY specialite")->fetchAll(PDO::FETCH_COLUMN);
    $villes = $conn->query("SELECT DISTINCT ville FROM utilisateurs WHERE role = 'Medecin' AND ville IS NOT NULL ORDER BY ville")->fetchAll(PDO::FETCH_COLUMN);

    api_json_response([
        'success' => true,
        'count' => count($practitioners),
        'filters' => [
            'specialites' => $specs,
            'villes' => $villes
        ],
        'practitioners' => $practitioners
    ], 200);
} catch (Exception $e) {
    log_error("Erreur API practitioners: " . $e->getMessage());
    api_json_response(['success' => false, 'error' => 'Erreur interne du serveur.'], 500);
}
