<?php
/**
 * API REST v1 - Gestion des Rendez-vous (Web & Mobile PWA)
 * - GET    : Liste des rendez-vous de l'utilisateur (ou du cabinet si staff)
 * - POST   : Réserver un rendez-vous (anti-double réservation + motif facultatif)
 * - PATCH  : Modifier date/heure/type (avec délai minimal paramétrable)
 * - DELETE : Annuler un rendez-vous (avec délai minimal paramétrable)
 */

require_once __DIR__ . '/_helpers.php';

$user = api_require_auth();
if (!$user) {
    return;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$minDelayHours = (int)(getenv('MIN_CANCEL_HOURS') !== false ? getenv('MIN_CANCEL_HOURS') : 2);

try {
    // -----------------------------------------------------------------
    // GET : Lister les rendez-vous
    // -----------------------------------------------------------------
    if ($method === 'GET') {
        if ($user['role'] === 'Patient') {
            $idPatient = api_ensure_patient_record($conn, $user);
            $stmt = $conn->prepare("
                SELECT r.id_rdv, r.date_rdv, TIME_FORMAT(r.heure_rdv, '%H:%i') AS heure_rdv,
                       r.type_rdv, r.motif, r.numero_jeton, r.statut_consultation,
                       u.id_utilisateur AS id_praticien, u.nom AS praticien_nom, u.prenom AS praticien_prenom,
                       u.specialite, u.ville, u.adresse, u.tarif
                FROM rendez_vous r
                JOIN utilisateurs u ON r.id_utilisateur = u.id_utilisateur
                WHERE r.id_patient = ?
                ORDER BY r.date_rdv DESC, r.heure_rdv DESC
            ");
            $stmt->execute([$idPatient]);
        } else {
            $stmt = $conn->query("
                SELECT r.id_rdv, r.date_rdv, TIME_FORMAT(r.heure_rdv, '%H:%i') AS heure_rdv,
                       r.type_rdv, r.motif, r.numero_jeton, r.statut_consultation,
                       p.id_patient, p.nom AS patient_nom, p.prenom AS patient_prenom,
                       u.id_utilisateur AS id_praticien, u.nom AS praticien_nom, u.prenom AS praticien_prenom
                FROM rendez_vous r
                JOIN patients p ON r.id_patient = p.id_patient
                JOIN utilisateurs u ON r.id_utilisateur = u.id_utilisateur
                ORDER BY r.date_rdv DESC, r.heure_rdv ASC
                LIMIT 100
            ");
        }
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        api_json_response(['success' => true, 'count' => count($rows), 'appointments' => $rows], 200);
    }

    // -----------------------------------------------------------------
    // POST : Prendre un rendez-vous
    // -----------------------------------------------------------------
    if ($method === 'POST') {
        $data = api_get_json_body();
        $practitionerId = intval($data['practitioner_id'] ?? $data['id_utilisateur'] ?? 0);
        $dateRdv = trim($data['date_rdv'] ?? '');
        $heureRdv = trim($data['heure_rdv'] ?? '');
        $typeRdv = trim($data['type_rdv'] ?? 'Consultation');
        // Le motif de consultation est facultatif (conformité données de santé Thème 13)
        $motif = isset($data['motif']) && trim($data['motif']) !== '' ? htmlspecialchars(trim($data['motif'])) : null;

        $allowedTypes = ['Consultation', 'Longue durée 3 mois', 'Longue durée 6 mois', 'Contrôle / Suivi', 'Urgence'];
        if (!in_array($typeRdv, $allowedTypes, true)) {
            $typeRdv = 'Consultation';
        }

        if ($practitionerId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateRdv) || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $heureRdv)) {
            api_json_response(['success' => false, 'error' => 'Praticien, date (YYYY-MM-DD) et heure (HH:MM) requis.'], 400);
        }
        $heureNorm = substr($heureRdv, 0, 5);
        $heureDb   = $heureNorm . ':00';

        // Vérifier que la date n'est pas dans le passé
        if (strtotime("$dateRdv $heureNorm") < time()) {
            api_json_response(['success' => false, 'error' => 'Impossible de réserver un créneau dans le passé.'], 400);
        }

        // Vérifier la disponibilité du créneau (anti-double réservation + jours ouvrables + absences)
        $slotsCheck = api_compute_free_slots($conn, $practitionerId, $dateRdv);
        if (!$slotsCheck['available']) {
            api_json_response(['success' => false, 'error' => $slotsCheck['reason']], 409);
        }
        if (!in_array($heureNorm, $slotsCheck['slots'], true)) {
            api_json_response(['success' => false, 'error' => 'Ce créneau est déjà réservé ou indisponible (protection anti-double réservation).'], 409);
        }

        // Résoudre le patient
        if ($user['role'] === 'Patient') {
            $idPatient = api_ensure_patient_record($conn, $user);
        } else {
            $idPatient = intval($data['id_patient'] ?? 0);
            if ($idPatient <= 0) {
                api_json_response(['success' => false, 'error' => 'id_patient requis pour le personnel du cabinet.'], 400);
            }
        }

        // Numéro de jeton quotidien
        $stmtJeton = $conn->prepare("SELECT COALESCE(MAX(numero_jeton), 0) + 1 FROM rendez_vous WHERE date_rdv = ? AND id_utilisateur = ?");
        $stmtJeton->execute([$dateRdv, $practitionerId]);
        $jeton = (int)$stmtJeton->fetchColumn();

        $ins = $conn->prepare("INSERT INTO rendez_vous (id_patient, id_utilisateur, date_rdv, heure_rdv, type_rdv, motif, numero_jeton, statut_consultation) VALUES (?, ?, ?, ?, ?, ?, ?, 'attente')");
        $ins->execute([$idPatient, $practitionerId, $dateRdv, $heureDb, $typeRdv, $motif, $jeton]);
        $newId = (int)$conn->lastInsertId();

        log_info("Nouveau RDV réservé via API", ['id_rdv' => $newId, 'date' => $dateRdv, 'heure' => $heureNorm]);

        api_json_response([
            'success' => true,
            'message' => 'Rendez-vous confirmé.',
            'appointment' => [
                'id_rdv' => $newId,
                'date_rdv' => $dateRdv,
                'heure_rdv' => $heureNorm,
                'numero_jeton' => $jeton,
                'type_rdv' => $typeRdv,
                'statut_consultation' => 'attente'
            ]
        ], 201);
    }

    // -----------------------------------------------------------------
    // PATCH / PUT : Modifier un rendez-vous
    // -----------------------------------------------------------------
    if ($method === 'PATCH' || $method === 'PUT') {
        $data = api_get_json_body();
        $idRdv = intval($data['id_rdv'] ?? $_GET['id_rdv'] ?? 0);
        if ($idRdv <= 0) {
            api_json_response(['success' => false, 'error' => 'id_rdv requis.'], 400);
        }

        $stmt = $conn->prepare("SELECT * FROM rendez_vous WHERE id_rdv = ?");
        $stmt->execute([$idRdv]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            api_json_response(['success' => false, 'error' => 'Rendez-vous introuvable.'], 404);
        }

        if ($user['role'] === 'Patient') {
            $idPatient = api_ensure_patient_record($conn, $user);
            if ((int)$existing['id_patient'] !== $idPatient) {
                api_json_response(['success' => false, 'error' => 'Accès refusé à ce rendez-vous.'], 403);
            }
        }

        // Vérification du délai minimal paramétrable
        $rdvTs = strtotime($existing['date_rdv'] . ' ' . $existing['heure_rdv']);
        if ($user['role'] === 'Patient' && ($rdvTs - time()) < ($minDelayHours * 3600)) {
            api_json_response(['success' => false, 'error' => "Modification impossible moins de {$minDelayHours}h avant le rendez-vous."], 422);
        }

        $newDate = trim($data['date_rdv'] ?? $existing['date_rdv']);
        $newHeure = substr(trim($data['heure_rdv'] ?? $existing['heure_rdv']), 0, 5);
        $newType = trim($data['type_rdv'] ?? $existing['type_rdv']);
        $newMotif = array_key_exists('motif', $data) ? (trim($data['motif']) !== '' ? htmlspecialchars(trim($data['motif'])) : null) : $existing['motif'];

        if ($newDate !== $existing['date_rdv'] || $newHeure !== substr($existing['heure_rdv'], 0, 5)) {
            $slotsCheck = api_compute_free_slots($conn, (int)$existing['id_utilisateur'], $newDate);
            if (!$slotsCheck['available'] || !in_array($newHeure, $slotsCheck['slots'], true)) {
                api_json_response(['success' => false, 'error' => 'Nouveau créneau indisponible ou déjà réservé.'], 409);
            }
        }

        $upd = $conn->prepare("UPDATE rendez_vous SET date_rdv = ?, heure_rdv = ?, type_rdv = ?, motif = ? WHERE id_rdv = ?");
        $upd->execute([$newDate, $newHeure . ':00', $newType, $newMotif, $idRdv]);

        log_info("RDV modifié via API", ['id_rdv' => $idRdv, 'date' => $newDate, 'heure' => $newHeure]);
        api_json_response(['success' => true, 'message' => 'Rendez-vous mis à jour.'], 200);
    }

    // -----------------------------------------------------------------
    // DELETE : Annuler un rendez-vous
    // -----------------------------------------------------------------
    if ($method === 'DELETE') {
        $data = api_get_json_body();
        $idRdv = intval($_GET['id_rdv'] ?? $data['id_rdv'] ?? 0);
        if ($idRdv <= 0) {
            api_json_response(['success' => false, 'error' => 'id_rdv requis.'], 400);
        }

        $stmt = $conn->prepare("SELECT * FROM rendez_vous WHERE id_rdv = ?");
        $stmt->execute([$idRdv]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            api_json_response(['success' => false, 'error' => 'Rendez-vous introuvable.'], 404);
        }

        if ($user['role'] === 'Patient') {
            $idPatient = api_ensure_patient_record($conn, $user);
            if ((int)$existing['id_patient'] !== $idPatient) {
                api_json_response(['success' => false, 'error' => 'Accès refusé à ce rendez-vous.'], 403);
            }
            $rdvTs = strtotime($existing['date_rdv'] . ' ' . $existing['heure_rdv']);
            if (($rdvTs - time()) < ($minDelayHours * 3600)) {
                api_json_response(['success' => false, 'error' => "Annulation impossible moins de {$minDelayHours}h avant le rendez-vous."], 422);
            }
        }

        $upd = $conn->prepare("UPDATE rendez_vous SET statut_consultation = 'annule' WHERE id_rdv = ?");
        $upd->execute([$idRdv]);

        log_info("RDV annulé via API", ['id_rdv' => $idRdv]);
        api_json_response(['success' => true, 'message' => 'Rendez-vous annulé et créneau libéré.'], 200);
    }

    api_json_response(['success' => false, 'error' => 'Méthode non supportée.'], 405);
} catch (Exception $e) {
    log_error("Erreur API appointments: " . $e->getMessage());
    api_json_response(['success' => false, 'error' => 'Erreur interne du serveur.'], 500);
}
