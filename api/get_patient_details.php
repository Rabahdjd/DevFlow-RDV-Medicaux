<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_utilisateur']) || !isset($_GET['id'])) exit;

$id = intval($_GET['id']);
$stmt = $conn->prepare("SELECT * FROM patients WHERE id_patient = ?");
$stmt->execute([$id]);
$patient = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$patient) { echo "<p>Patient introuvable.</p>"; exit; }

$age = (new DateTime())->diff(new DateTime($patient['date_naissance']))->y;

echo "<p><strong>Nom :</strong> " . htmlspecialchars($patient['nom']) . "</p>";
echo "<p><strong>Prénom :</strong> " . htmlspecialchars($patient['prenom']) . "</p>";
echo "<p><strong>Âge :</strong> $age ans</p>";
echo "<p><strong>Notes médicales :</strong><br>" . nl2br(htmlspecialchars($patient['notes_cliniques'] ?? 'Aucune')) . "</p>";

// Historique des RDV
$rdv = $conn->prepare("SELECT date_rdv, type_rdv, numero_jeton FROM rendez_vous WHERE id_patient = ? ORDER BY date_rdv DESC LIMIT 5");
$rdv->execute([$id]);
$historique = $rdv->fetchAll();
if ($historique) {
    echo "<div class='historique'><strong>Derniers rendez-vous :</strong><ul>";
    foreach ($historique as $h) {
        echo "<li>" . date('d/m/Y', strtotime($h['date_rdv'])) . " - Jeton " . $h['numero_jeton'] . " (" . $h['type_rdv'] . ")</li>";
    }
    echo "</ul></div>";
} else {
    echo "<p>Aucun rendez-vous passé.</p>";
}
?>