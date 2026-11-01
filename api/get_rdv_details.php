<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_utilisateur']) || !isset($_GET['id'])) {
    echo json_encode(['success' => false]);
    exit();
}

$id_rdv = intval($_GET['id']);
$stmt = $conn->prepare("SELECT id_rdv, date_rdv, type_rdv FROM rendez_vous WHERE id_rdv = ?");
$stmt->execute([$id_rdv]);
$rdv = $stmt->fetch(PDO::FETCH_ASSOC);
if ($rdv) {
    echo json_encode(['success' => true, 'id_rdv' => $rdv['id_rdv'], 'date_rdv' => $rdv['date_rdv'], 'type_rdv' => $rdv['type_rdv']]);
} else {
    echo json_encode(['success' => false]);
}