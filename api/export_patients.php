<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['id_utilisateur'])) {
    header("Location: login.php");
    exit();
}

// Récupération des patients
$stmt = $conn->query("SELECT id_patient, nom, prenom, date_naissance, telephone, email, adresse, date_creation FROM patients ORDER BY nom");
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Nom du fichier
$filename = 'patients_' . date('Y-m-d') . '.csv';

// En-têtes HTTP pour le téléchargement (UTF-8 avec BOM pour Excel)
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Ajout du BOM pour les accents
echo "\xEF\xBB\xBF";

// Création du flux de sortie
$output = fopen('php://output', 'w');

// Séparateur point-virgule (compatible Excel France)
$separateur = ';';

// Entête des colonnes (en français)
fputcsv($output, ['ID', 'Nom', 'Prénom', 'Date naissance', 'Téléphone', 'Email', 'Adresse', 'Date création'], $separateur);

// Données
foreach ($patients as $p) {
    fputcsv($output, [
        $p['id_patient'],
        $p['nom'],
        $p['prenom'],
        date('d/m/Y', strtotime($p['date_naissance'])),
        $p['telephone'],
        $p['email'],
        $p['adresse'],
        date('d/m/Y H:i', strtotime($p['date_creation']))
    ], $separateur);
}

fclose($output);
exit();
?>