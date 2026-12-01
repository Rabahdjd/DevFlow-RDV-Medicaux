<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['id_utilisateur'])) {
    header("Location: login.php");
    exit();
}

$queryPatients = "SELECT id_patient, nom, prenom FROM patients ORDER BY nom ASC";
$stmtPatients = $conn->query($queryPatients);
$listePatients = $stmtPatients->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Nouveau Rendez-vous - Cabinet Médical</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/global.css">
    <link rel="stylesheet" href="assets/css/rendezvous.css">
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<main class="main-area">
    <header class="topbar">
        <h2><i class="fa-solid fa-calendar-plus"></i> Ajout de rendez-vous</h2>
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
        <div class="form-container">
            <h3>Détails du rendez-vous</h3>
            <div class="info-bulle"><i class="fa-solid fa-circle-info"></i> Le numéro de jeton est attribué automatiquement (unique par jour).</div>

            <form id="formRdv" action="calendrier.php" method="POST">
                <input type="hidden" name="action" value="ajouter_rdv">
                <input type="hidden" name="id_patient" id="id_patient" required>

                <div class="form-group" style="position: relative;">
                    <label>Patient (tapez nom, prénom ou ID)</label>
                    <input type="text" id="patientSearch" class="form-control" placeholder="Commencez à taper..." autocomplete="off">
                    <div id="autocompleteList" class="autocomplete-list"></div>
                </div>

                <div class="form-group">
                    <label>Date du rendez-vous *</label>
                    <input type="date" name="date_rdv" class="form-control" required min="<?= date('Y-m-d') ?>">
                </div>

                <div class="form-group">
                    <label>Type de consultation</label>
                    <div class="custom-select" id="customSelectType">
                        <div class="select-trigger">
                            <span>Standard</span>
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
                    <input type="hidden" name="type_consultation" id="type_consultation" value="Consultation" required>
                </div>

                <button type="submit" class="btn-submit" style="margin-top: 40px !important; margin-bottom: 40px;"><i class="fa-solid fa-check"></i> Enregistrer le rendez-vous</button>
            </form>
        </div>
    </div>
</main>

<script>
    // Passage des données PHP à JavaScript
    window.patientsList = <?php echo json_encode($listePatients); ?>;
</script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="assets/js/global.js"></script>
<script src="assets/js/rendezvous.js"></script>
<?php include 'includes/footer.php'; ?>
</body>
</html>