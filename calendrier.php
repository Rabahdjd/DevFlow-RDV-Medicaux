<?php
session_start();
require_once 'config/database.php';

// Vérifie si la date est un jour ouvrable (lundi à jeudi)
function isWorkingDay($date) {
    $dayOfWeek = date('N', strtotime($date));
    return ($dayOfWeek >= 1 && $dayOfWeek <= 4)|| $dayOfWeek == 7;
}

if (!isset($_SESSION['id_utilisateur'])) {
    header("Location: login.php");
    exit();
}

// ------------------ AJOUT RDV ------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'ajouter_rdv') {
    if (!isset($_POST['id_patient'], $_POST['date_rdv'], $_POST['type_consultation'])) {
        die("Données manquantes pour l'ajout du rendez-vous.");
    }

    $id_patient = intval($_POST['id_patient']);
    $date_rdv = $_POST['date_rdv'];
    $type_rdv = $_POST['type_consultation'];
    $id_utilisateur = $_SESSION['id_utilisateur'];

    // Vérifier weekend
    if (!isWorkingDay($date_rdv)) {
        $_SESSION['error'] = "Le cabinet est fermé les vendredis et samedis. Veuillez choisir un jour ouvrable (Dimanche à jeudi).";
        header("Location: calendrier.php");
        exit();
    }

    // Vérifier absence commune
    $stmt = $conn->prepare("SELECT COUNT(*) FROM absences WHERE date_debut <= ? AND date_fin >= ?");
    $stmt->execute([$date_rdv, $date_rdv]);
    if ($stmt->fetchColumn() > 0) {
        $_SESSION['error'] = "Le cabinet est fermé ce jour (congé / jour férié). Impossible de créer un rendez-vous.";
        header("Location: calendrier.php");
        exit();
    }

    $stmt = $conn->prepare("SELECT COALESCE(MAX(numero_jeton), 0) + 1 AS next FROM rendez_vous WHERE date_rdv = ?");
    $stmt->execute([$date_rdv]);
    $numero_jeton = $stmt->fetch(PDO::FETCH_ASSOC)['next'];

    $query = "INSERT INTO rendez_vous (id_patient, id_utilisateur, date_rdv, numero_jeton, type_rdv) 
              VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->execute([$id_patient, $id_utilisateur, $date_rdv, $numero_jeton, $type_rdv]);

    header("Location: calendrier.php");
    exit();
}

// ------------------ MODIFICATION RDV ------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'modifier_rdv') {
    header('Content-Type: application/json');
    try {
        $id_rdv = intval($_POST['id_rdv']);
        $new_date_rdv = $_POST['date_rdv'];
        $new_type_rdv = $_POST['type_rdv'];
        $id_utilisateur = $_SESSION['id_utilisateur'];

        // Vérifier weekend
        if (!isWorkingDay($new_date_rdv)) {
            echo json_encode(['success' => false, 'message' => 'Les vendredis et samedis sont fermés. Choisissez un jour ouvrable.']);
            exit;
        }

        // Vérifier absence commune sur la nouvelle date
        $stmt = $conn->prepare("SELECT COUNT(*) FROM absences WHERE date_debut <= ? AND date_fin >= ?");
        $stmt->execute([$new_date_rdv, $new_date_rdv]);
        if ($stmt->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'message' => 'Date indisponible (cabinet fermé ce jour-là).']);
            exit;
        }

        $stmt = $conn->prepare("SELECT id_rdv, date_rdv FROM rendez_vous WHERE id_rdv = ?");
        $stmt->execute([$id_rdv]);
        $rdv = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$rdv) {
            echo json_encode(['success' => false, 'message' => 'Rendez-vous introuvable.']);
            exit;
        }

        $old_date = $rdv['date_rdv'];
        $update_success = false;

        if ($new_date_rdv != $old_date) {
            $stmt = $conn->prepare("SELECT COALESCE(MAX(numero_jeton), 0) + 1 AS next FROM rendez_vous WHERE date_rdv = ? AND id_rdv != ?");
            $stmt->execute([$new_date_rdv, $id_rdv]);
            $new_jeton = $stmt->fetch(PDO::FETCH_ASSOC)['next'];
            $update = $conn->prepare("UPDATE rendez_vous SET date_rdv = ?, type_rdv = ?, numero_jeton = ? WHERE id_rdv = ?");
            $update_success = $update->execute([$new_date_rdv, $new_type_rdv, $new_jeton, $id_rdv]);
        } else {
            $update = $conn->prepare("UPDATE rendez_vous SET type_rdv = ? WHERE id_rdv = ?");
            $update_success = $update->execute([$new_type_rdv, $id_rdv]);
        }

        if ($update_success) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'La modification a échoué (erreur SQL).']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur SQL : ' . $e->getMessage()]);
    }
    exit();
}

// ------------------ SUPPRESSION RDV ------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'supprimer_rdv') {
    header('Content-Type: application/json');
    $id_rdv = intval($_POST['id_rdv']);
    $delete = $conn->prepare("DELETE FROM rendez_vous WHERE id_rdv = ?");
    $success = $delete->execute([$id_rdv]);
    echo json_encode(['success' => $success]);
    exit();
}

// ------------------ RECUPERATION EVENTS + ABSENCES (communes) ------------------
$events = [];

// RDV
$query = "SELECT r.id_rdv, r.date_rdv, r.type_rdv, r.numero_jeton, p.nom, p.prenom, p.id_patient 
          FROM rendez_vous r 
          JOIN patients p ON r.id_patient = p.id_patient";
$stmt = $conn->query($query);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    switch ($row['type_rdv']) {
        case 'Urgence': $color = '#ef4444'; break;
        case 'Contrôle / Suivi': $color = '#f59e0b'; break;
        case 'Longue durée 3 mois': $color = '#3b82f6'; break;
        case 'Longue durée 6 mois': $color = '#8b5cf6'; break;
        default: $color = '#10b981';
    }

    $events[] = [
        'id'    => $row['id_rdv'],
        'title' => $row['prenom'] . ' ' . $row['nom'] . ' (Jeton ' . $row['numero_jeton'] . ')',
        'start' => $row['date_rdv'],
        'allDay' => true,
        'backgroundColor' => $color,
        'borderColor'     => $color,
        'extendedProps'   => [
            'id_rdv'     => $row['id_rdv'],
            'date_rdv'   => $row['date_rdv'],
            'type_rdv'   => $row['type_rdv'],
            'jeton'      => $row['numero_jeton'],
            'id_patient' => $row['id_patient']
        ]
    ];
}

// Absences communes (toutes les absences, quel que soit l'utilisateur)
$stmtAbs = $conn->prepare("SELECT date_debut, date_fin, motif FROM absences");
$stmtAbs->execute();
while ($abs = $stmtAbs->fetch(PDO::FETCH_ASSOC)) {
    $debut = new DateTime($abs['date_debut']);
    $fin = new DateTime($abs['date_fin']);
    $fin->modify('+1 day');
    $interval = new DateInterval('P1D');
    $periode = new DatePeriod($debut, $interval, $fin);
    foreach ($periode as $date) {
        $events[] = [
            'start' => $date->format('Y-m-d'),
            'display' => 'background',
            'backgroundColor' => '#e5e7eb',
            'title' => 'Fermeture : ' . ($abs['motif'] ?: 'Congé'),
            'allDay' => true,
            'interactive' => false
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Calendrier - Cabinet Médical</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/global.css">
    <link rel="stylesheet" href="assets/css/calendrier.css">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body>
<?php include 'includes/sidebar.php'; ?>
<main class="main-area">
    <header class="topbar">
        <h2><i class="fa-solid fa-calendar"></i> Gestion du calendrier</h2>
        <div class="topbar-right">
            <div class="profile-pill">
                <?php if (isset($_SESSION['role']) && ($_SESSION['role'] == 'Medecin' || $_SESSION['role'] == 'Admin')): ?>
                Dr. <?= htmlspecialchars($_SESSION['nom'] ?? 'Hammou'); ?>
                <?php else: ?>
                <?= htmlspecialchars($_SESSION['nom'] ?? 'Bienvenu'); ?> <?= htmlspecialchars($_SESSION['prenom'] ?? 'Assistant'); ?>
                <?php endif; ?>
                <img src="uploads/<?= $_SESSION['photo'] ?? 'default-avatar.png' ?>" style="width:35px; height:35px; border-radius:50%; object-fit:cover;" onerror="this.src='https://cdn-icons-png.flaticon.com/512/3774/3774299.png'">
            </div>
        </div>
    </header>
    <div class="page-content">
        <div class="calendar-card">
            <div id="calendar"></div>
        </div>
    </div>
</main>

<!-- MODALES (inchangées) -->
<div id="modalPatientDetails" class="modal">
    <div class="modal-content">
        <h3><i class="fa-solid fa-user"></i> Informations patient</h3>
        <div id="patientDetailsContent" class="patient-info-card">
            <p>Chargement...</p>
        </div>
        <div class="flex-buttons" style="justify-content: space-between;">
            <button type="button" id="btnEditFromPatient" class="btn-green"><i class="fa-solid fa-pen"></i> Modifier ce rendez-vous</button>
            <button type="button" id="closePatientModal" class="btn-outline">Fermer</button>
        </div>
    </div>
</div>

<div id="modalEditRdv" class="modal">
    <div class="modal-content">
        <h3><i class="fa-solid fa-pen"></i> Modifier le rendez-vous</h3>
        <form id="formEditRdv">
            <input type="hidden" id="edit_id_rdv">
            <label>Date</label>
            <input type="date" id="edit_date_rdv" required>
            <label>Type de consultation</label>
            <div class="custom-select" id="customSelectType">
                <div class="select-trigger">
                    <span id="selectedTypeLabel">Standard</span>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
                <div class="select-options">
                    <div data-value="Consultation">Standard</div>
                    <div data-value="Longue durée 3 mois">Longue durée 3 mois</div>
                    <div data-value="Longue durée 6 mois">Longue durée 6 mois</div>
                    <div data-value="Contrôle / Suivi">Contrôle / Suivi</div>
                    <div data-value="Urgence">Urgence</div>
                </div>
            </div>
            <input type="hidden" id="edit_type_rdv" name="type_rdv" value="">
            <div class="flex-buttons">
                <button type="button" class="btn-outline" id="closeEditModal">Annuler</button>
                <button type="submit" class="btn-green">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
    window.calendarEvents = <?php echo json_encode($events); ?>;
</script>
<script src="assets/js/calendrier.js"></script>
<?php if (isset($_SESSION['error'])): ?>
<script>alert("<?= addslashes($_SESSION['error']); ?>");</script>
<?php unset($_SESSION['error']); endif; ?>
<?php include 'includes/footer.php'; ?>
</body>
</html>