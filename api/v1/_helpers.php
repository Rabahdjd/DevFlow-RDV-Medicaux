<?php
/**
 * Helpers communs pour l'API REST v1 (Web & Mobile PWA)
 * DevFlow - Thème 13 : Rendez-vous médicaux
 */

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/logger.php';

if (!function_exists('api_json_response')) {
    function api_json_response($data, $statusCode = 200) {
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, no-cache, must-revalidate');
            header('X-Content-Type-Options: nosniff');
        }
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if (!defined('TEST_MODE')) {
            exit;
        }
    }

    function api_get_json_body() {
        $raw = file_get_contents('php://input');
        if ($raw !== false && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return $_POST;
    }

    function api_require_auth() {
        if (empty($_SESSION['id_utilisateur'])) {
            api_json_response([
                'success' => false,
                'error' => 'Authentification requise.'
            ], 401);
            return null;
        }
        return [
            'id_utilisateur' => (int)$_SESSION['id_utilisateur'],
            'nom' => $_SESSION['nom'] ?? '',
            'prenom' => $_SESSION['prenom'] ?? '',
            'email' => $_SESSION['email'] ?? '',
            'role' => $_SESSION['role'] ?? 'Patient'
        ];
    }

    function api_is_working_day($dateStr) {
        $ts = strtotime($dateStr);
        if ($ts === false) {
            return false;
        }
        $dayOfWeek = (int)date('N', $ts);
        // Dimanche (7) à Jeudi (4) ouvrables en Algérie
        return ($dayOfWeek >= 1 && $dayOfWeek <= 4) || $dayOfWeek === 7;
    }

    function api_compute_free_slots(PDO $conn, $practitionerId, $dateStr) {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
            return ['available' => false, 'reason' => 'Format de date invalide (YYYY-MM-DD attendu).', 'slots' => []];
        }

        // Vérifier que le praticien existe
        $stmtPrac = $conn->prepare("SELECT id_utilisateur, nom, prenom, specialite, duree_consultation, tarif FROM utilisateurs WHERE id_utilisateur = ? AND role = 'Medecin'");
        $stmtPrac->execute([$practitionerId]);
        $prac = $stmtPrac->fetch(PDO::FETCH_ASSOC);
        if (!$prac) {
            return ['available' => false, 'reason' => 'Praticien introuvable.', 'slots' => []];
        }

        // Vérifier jours ouvrables
        if (!api_is_working_day($dateStr)) {
            return ['available' => false, 'reason' => 'Le cabinet est fermé les vendredis et samedis.', 'slots' => []];
        }

        // Vérifier les absences du praticien (ou globales)
        $stmtAbs = $conn->prepare("SELECT motif FROM absences WHERE id_utilisateur = ? AND date_debut <= ? AND date_fin >= ? LIMIT 1");
        $stmtAbs->execute([$practitionerId, $dateStr, $dateStr]);
        $abs = $stmtAbs->fetch(PDO::FETCH_ASSOC);
        if ($abs) {
            return ['available' => false, 'reason' => 'Praticien indisponible à cette date.', 'slots' => []];
        }

        // Récupérer l'horaire du jour de la semaine
        $dayOfWeek = (int)date('N', strtotime($dateStr));
        $stmtHor = $conn->prepare("SELECT heure_debut, heure_fin, actif FROM horaires_praticien WHERE id_utilisateur = ? AND jour_semaine = ?");
        $stmtHor->execute([$practitionerId, $dayOfWeek]);
        $horaire = $stmtHor->fetch(PDO::FETCH_ASSOC);

        if ($horaire && !(int)$horaire['actif']) {
            return ['available' => false, 'reason' => 'Le praticien ne consulte pas ce jour.', 'slots' => []];
        }

        $startTimeStr = $horaire['heure_debut'] ?? '08:30:00';
        $endTimeStr   = $horaire['heure_fin'] ?? '16:30:00';
        $durationMin  = max(10, (int)($prac['duree_consultation'] ?: 30));

        // Récupérer les créneaux déjà réservés (non annulés)
        $stmtBooked = $conn->prepare("SELECT TIME_FORMAT(heure_rdv, '%H:%i') AS h FROM rendez_vous WHERE id_utilisateur = ? AND date_rdv = ? AND statut_consultation != 'annule'");
        $stmtBooked->execute([$practitionerId, $dateStr]);
        $booked = $stmtBooked->fetchAll(PDO::FETCH_COLUMN);
        $bookedMap = array_flip($booked);

        // Générer les créneaux disponibles
        $slots = [];
        $current = strtotime("$dateStr $startTimeStr");
        $end     = strtotime("$dateStr $endTimeStr");
        $now     = time();
        $isToday = ($dateStr === date('Y-m-d'));

        while ($current + ($durationMin * 60) <= $end) {
            $label = date('H:i', $current);
            // Exclure pause déjeuner standard 12:30 - 13:30
            $hourMin = (int)date('Hi', $current);
            $isLunch = ($hourMin >= 1230 && $hourMin < 1330);

            if (!$isLunch && !isset($bookedMap[$label])) {
                if (!$isToday || $current > $now) {
                    $slots[] = $label;
                }
            }
            $current += ($durationMin * 60);
        }

        return [
            'available' => true,
            'practitioner' => [
                'id_utilisateur' => (int)$prac['id_utilisateur'],
                'nom' => $prac['nom'],
                'prenom' => $prac['prenom'],
                'specialite' => $prac['specialite'],
                'duree_consultation' => $durationMin,
                'tarif' => $prac['tarif']
            ],
            'date' => $dateStr,
            'slots' => $slots
        ];
    }

    function api_ensure_patient_record(PDO $conn, array $user) {
        $stmt = $conn->prepare("SELECT id_patient FROM patients WHERE id_utilisateur = ? LIMIT 1");
        $stmt->execute([$user['id_utilisateur']]);
        $idPatient = $stmt->fetchColumn();
        if ($idPatient) {
            return (int)$idPatient;
        }

        // Lier par email si existant
        if (!empty($user['email'])) {
            $stmtEmail = $conn->prepare("SELECT id_patient FROM patients WHERE email = ? LIMIT 1");
            $stmtEmail->execute([$user['email']]);
            $existingId = $stmtEmail->fetchColumn();
            if ($existingId) {
                $conn->prepare("UPDATE patients SET id_utilisateur = ? WHERE id_patient = ?")->execute([$user['id_utilisateur'], $existingId]);
                return (int)$existingId;
            }
        }

        // Créer une fiche patient rattachée
        $stmtFull = $conn->prepare("SELECT nom, prenom, email, telephone, adresse FROM utilisateurs WHERE id_utilisateur = ?");
        $stmtFull->execute([$user['id_utilisateur']]);
        $u = $stmtFull->fetch(PDO::FETCH_ASSOC);

        $ins = $conn->prepare("INSERT INTO patients (id_utilisateur, nom, prenom, date_naissance, telephone, email, adresse) VALUES (?, ?, ?, '1995-01-01', ?, ?, ?)");
        $ins->execute([
            $user['id_utilisateur'],
            $u['nom'] ?? $user['nom'],
            $u['prenom'] ?? $user['prenom'],
            $u['telephone'] ?? '0000000000',
            $u['email'] ?? $user['email'],
            $u['adresse'] ?? ''
        ]);
        return (int)$conn->lastInsertId();
    }
}
