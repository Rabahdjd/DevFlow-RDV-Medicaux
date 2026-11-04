<?php
session_start();
require_once 'config/database.php';

// Vérifie si la date est un jour ouvrable (Dimanche à jeudi)
function isWorkingDay($date) {
    $dayOfWeek = date('N', strtotime($date));
    return ($dayOfWeek >= 1 && $dayOfWeek <= 4) || $dayOfWeek == 7; // Ajout du dimanche comme jour ouvrable
}

if (!isset($_SESSION['id_utilisateur'])) {
    header("Location: login.php");
    exit();
}

// Traitement AJAX (modification, suppression, changement de statut)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    $action = $_POST['action'] ?? '';
    if ($action == 'modifier_rdv') {
        $id_rdv = intval($_POST['id_rdv']);
        $date_rdv = $_POST['date_rdv'];
        $type_rdv = $_POST['type_rdv'];

        // Vérifier weekend
        if (!isWorkingDay($date_rdv)) {
            echo json_encode(['success' => false, 'message' => 'Le cabinet est fermé les vendredis et samedis.']);
            exit;
        }

        // Vérification absence
        $checkAbs = $conn->prepare("SELECT COUNT(*) FROM absences WHERE date_debut <= ? AND date_fin >= ?");
        $checkAbs->execute([$date_rdv, $date_rdv]);
        if ($checkAbs->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'message' => 'Le cabinet est fermé ce jour.']);
            exit;
        }

        // Récupérer l'ancienne date
        $stmt = $conn->prepare("SELECT date_rdv FROM rendez_vous WHERE id_rdv = ?");
        $stmt->execute([$id_rdv]);
        $old_date = $stmt->fetchColumn();

        if ($date_rdv != $old_date) {
            // Recalcul du jeton pour la nouvelle date
            $stmt = $conn->prepare("SELECT COALESCE(MAX(numero_jeton), 0) + 1 AS next FROM rendez_vous WHERE date_rdv = ? AND id_rdv != ?");
            $stmt->execute([$date_rdv, $id_rdv]);
            $new_jeton = $stmt->fetch(PDO::FETCH_ASSOC)['next'];
            $update = $conn->prepare("UPDATE rendez_vous SET date_rdv = ?, type_rdv = ?, numero_jeton = ? WHERE id_rdv = ?");
            $update->execute([$date_rdv, $type_rdv, $new_jeton, $id_rdv]);
        } else {
            $update = $conn->prepare("UPDATE rendez_vous SET type_rdv = ? WHERE id_rdv = ?");
            $update->execute([$type_rdv, $id_rdv]);
        }

        echo json_encode(['success' => true]);
        exit;
    } elseif ($action == 'supprimer_rdv') {
        $id_rdv = intval($_POST['id_rdv']);
        $delete = $conn->prepare("DELETE FROM rendez_vous WHERE id_rdv = ?");
        $delete->execute([$id_rdv]);
        echo json_encode(['success' => true]);
        exit;
    } elseif ($action == 'changer_statut') {
        $id_rdv = intval($_POST['id_rdv']);
        $statut = $_POST['statut'];
        $debut_consultation = ($statut == 'consultation') ? date('Y-m-d H:i:s') : null;
        $update = $conn->prepare("UPDATE rendez_vous SET statut_consultation = ?, debut_consultation = ? WHERE id_rdv = ?");
        $update->execute([$statut, $debut_consultation, $id_rdv]);
        echo json_encode(['success' => true]);
        exit;
    }
    exit;
}

// Recherche (optionnelle)
$q = $_GET['q'] ?? '';
$d = $_GET['d'] ?? '';
$is_searching = ($q !== '' || $d !== '');
$results = [];
if ($is_searching) {
    $sql = "SELECT DISTINCT p.* FROM patients p LEFT JOIN rendez_vous r ON p.id_patient = r.id_patient WHERE 1=1";
    $params = [];
    if ($q !== '') { $sql .= " AND (p.nom LIKE ? OR p.prenom LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; }
    if ($d !== '') { $sql .= " AND r.date_rdv = ?"; $params[] = $d; }
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll();
}

$nom_utilisateur = htmlspecialchars($_SESSION['nom'] ?? 'Utilisateur');
$prenom_utilisateur = htmlspecialchars($_SESSION['prenom'] ?? '');
$role_utilisateur = $_SESSION['role'] ?? 'Assistant';
$prefixe = ($role_utilisateur == 'Admin') ? "Dr. " : "";

$stmtPatients = $conn->query("SELECT COUNT(*) FROM patients");
$totalPatients = $stmtPatients->fetchColumn();
$stmtRdvToday = $conn->prepare("SELECT COUNT(*) FROM rendez_vous WHERE date_rdv = CURDATE()");
$stmtRdvToday->execute();
$rdvJour = $stmtRdvToday->fetchColumn();

// Récupération des RDV du jour avec statuts
$queryPlanning = "SELECT r.id_rdv, r.date_rdv, r.type_rdv, r.numero_jeton, 
                         r.statut_consultation, r.debut_consultation,
                         p.nom, p.prenom, p.id_patient 
                  FROM rendez_vous r 
                  JOIN patients p ON r.id_patient = p.id_patient 
                  WHERE r.date_rdv = CURDATE() 
                  ORDER BY r.numero_jeton ASC";
$stmtPlanning = $conn->prepare($queryPlanning);
$stmtPlanning->execute();
$planningJour = $stmtPlanning->fetchAll(PDO::FETCH_ASSOC);

// Calcul des alertes
$alertes = [];
for ($i = 0; $i < count($planningJour); $i++) {
    $rdv = $planningJour[$i];
    if ($rdv['statut_consultation'] == 'consultation' && $rdv['debut_consultation']) {
        $debut = new DateTime($rdv['debut_consultation']);
        $now = new DateTime();
        $diffMinutes = ($now->getTimestamp() - $debut->getTimestamp()) / 60;
        if ($diffMinutes > 10) {
            $suivant = isset($planningJour[$i+1]) ? $planningJour[$i+1] : null;
            $alertes[] = [
                'rdv_actuel' => $rdv,
                'suivant'    => $suivant,
                'minutes'    => round($diffMinutes)
            ];
        }
    }
}

function getBadgeColor($type) {
    switch ($type) {
        case 'Urgence': return '#ef4444';
        case 'Contrôle / Suivi': return '#f59e0b';
        case 'Longue durée 3 mois': return '#3b82f6';
        case 'Longue durée 6 mois': return '#8b5cf6';
        default: return '#10b981';
    }
}
function getBadgeText($type) {
    switch ($type) {
        case 'Urgence': return 'Urgence';
        case 'Contrôle / Suivi': return 'Suivi';
        case 'Longue durée 3 mois': return '3 mois';
        case 'Longue durée 6 mois': return '6 mois';
        default: return 'Standard';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Cabinet Médical</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/global.css">
    <link rel="stylesheet" href="assets/css/index.css">
</head>
<body>
<?php include 'includes/sidebar.php'; ?>
<main class="main-area">
    <header class="topbar">
        <h2><i class="fa-solid fa-border-all"></i> Tableau de bord</h2>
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
        <div class="stats-grid">
            <div class="stat-card"><div class="stat-icon icon-patients"><i class="fa-solid fa-users"></i></div><div class="stat-info"><h4>Patients inscrits</h4><p><?= $totalPatients ?></p></div></div>
            <div class="stat-card"><div class="stat-icon icon-rdv"><i class="fa-solid fa-calendar-check"></i></div><div class="stat-info"><h4>Consultations aujourd'hui</h4><p><?= $rdvJour ?></p></div></div>
        </div>
        <div class="planning-container">
            <div class="planning-header"><span><i class="fa-regular fa-clock"></i> Planning du jour</span></div>
            <?php if (count($planningJour) === 0): ?>
                <div class="empty-state"><i class="fa-solid fa-mug-hot"></i> Aucun rendez-vous aujourd'hui.</div>
            <?php else: ?>
                <?php foreach ($alertes as $alerte): ?>
                    <div class="alert-rdv">
                        <i class="fa-solid fa-bell"></i>
                        <strong>Rappel :</strong> Le patient <strong><?= htmlspecialchars($alerte['rdv_actuel']['prenom'] . ' ' . $alerte['rdv_actuel']['nom']) ?></strong>
                        (jeton <?= $alerte['rdv_actuel']['numero_jeton'] ?>) est en consultation depuis <?= $alerte['minutes'] ?> minutes.
                        <?php if ($alerte['suivant']): ?>
                            Veuillez appeler le patient suivant : <strong><?= htmlspecialchars($alerte['suivant']['prenom'] . ' ' . $alerte['suivant']['nom']) ?></strong>
                            (jeton <?= $alerte['suivant']['numero_jeton'] ?>).
                        <?php else: ?>
                            Aucun autre patient aujourd'hui.
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <?php foreach($planningJour as $rdv): 
                    $badgeColor = getBadgeColor($rdv['type_rdv']);
                    $badgeText = getBadgeText($rdv['type_rdv']);
                    $statut = $rdv['statut_consultation'] ?? 'attente';
                ?>
                <div class="rdv-card" style="border-left: 4px solid <?= $badgeColor ?>;">
                    <div class="rdv-time">Jeton <?= $rdv['numero_jeton'] ?></div>
                    <div class="rdv-info">
                        <h4><?= htmlspecialchars($rdv['nom'] . ' ' . $rdv['prenom']) ?></h4>
                        <p>Dossier N° <?= $rdv['id_patient'] ?></p>
                    </div>
                    <div><span class="badge" style="background: <?= $badgeColor ?>;"><?= $badgeText ?></span></div>
                    <div>
                        <select class="statut-select" data-id="<?= $rdv['id_rdv'] ?>">
                            <option value="attente" <?= $statut == 'attente' ? 'selected' : '' ?>>En attente</option>
                            <option value="consultation" <?= $statut == 'consultation' ? 'selected' : '' ?>>En consultation</option>
                            <option value="termine" <?= $statut == 'termine' ? 'selected' : '' ?>>Terminé</option>
                            <option value="absent" <?= $statut == 'absent' ? 'selected' : '' ?>>Absent</option>
                        </select>
                    </div>
                    <div class="rdv-actions">
                        <i class="fa-regular fa-pen-to-square edit-rdv" title="Modifier" data-id="<?= $rdv['id_rdv'] ?>" data-date="<?= $rdv['date_rdv'] ?>" data-jeton="<?= $rdv['numero_jeton'] ?>" data-type="<?= $rdv['type_rdv'] ?>"></i>
                        <i class="fa-regular fa-trash-can delete-rdv" title="Supprimer" data-id="<?= $rdv['id_rdv'] ?>"></i>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php include 'includes/footer.php'; ?>
    </div>
</main>

<!-- Modal modification RDV (sans champ jeton) -->
<div id="modalEditRdv" class="modal">
    <div class="modal-content">
        <h3>Modifier le rendez-vous</h3>
        <form id="formEditRdv">
            <input type="hidden" id="edit_id_rdv">
            <label>Date</label>
            <input type="date" id="edit_date_rdv" required>
            <label>Type de consultation</label>
            <select id="edit_type_rdv" class="form-control" required>
                <option value="Consultation">Standard</option>
                <option value="Longue durée 3 mois">Longue durée 3 mois</option>
                <option value="Longue durée 6 mois">Longue durée 6 mois</option>
                <option value="Contrôle / Suivi">Contrôle / Suivi</option>
                <option value="Urgence">Urgence</option>
            </select>
            <div class="flex-buttons">
                <button type="button" class="btn-outline" id="closeEditModal">Annuler</button>
                <button type="submit" class="btn-green">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal profil -->
<div id="modalProfil" class="modal">
    <div class="modal-content">
        <h3>Mon profil</h3>
        <form id="formProfil" enctype="multipart/form-data">
            <label>Photo</label><input type="file" name="photo" accept="image/*">
            <label>Nom</label><input type="text" name="nom" value="<?= htmlspecialchars($_SESSION['nom']) ?>" required>
            <label>Prénom</label><input type="text" name="prenom" value="<?= htmlspecialchars($_SESSION['prenom']) ?>" required>
            <label>Email</label><input type="email" name="email" value="<?= htmlspecialchars($_SESSION['email']) ?>" required>
            <label>Téléphone</label><input type="tel" name="telephone" value="<?= htmlspecialchars($_SESSION['telephone'] ?? '') ?>">
            <div class="flex-buttons">
                <button type="button" id="closeProfilModal" class="btn-outline">Annuler</button>
                <button type="submit" class="btn-green">Mettre à jour</button>
            </div>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="assets/js/global.js"></script>
<script src="assets/js/index.js"></script>
</body>
</html>