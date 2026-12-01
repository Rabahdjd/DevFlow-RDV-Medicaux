<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['id_utilisateur'])) {
    header("Location: login.php");
    exit();
}

// Ajout d'une absence (tout le monde peut ajouter)
if (isset($_POST['ajouter'])) {
    $date_debut = $_POST['date_debut'];
    $date_fin   = $_POST['date_fin'];
    $motif      = htmlspecialchars($_POST['motif'] ?? '');
    $created_by = $_SESSION['id_utilisateur']; // pour info

    if ($date_fin < $date_debut) {
        $_SESSION['error'] = "La date de fin ne peut pas être antérieure à la date de début.";
        header("Location: absences.php");
        exit();
    }

    // Vérifier chevauchement avec une absence existante
    $stmt = $conn->prepare("SELECT COUNT(*) FROM absences WHERE ((date_debut <= ? AND date_fin >= ?) OR (date_debut <= ? AND date_fin >= ?))");
    $stmt->execute([$date_fin, $date_debut, $date_fin, $date_debut]);
    if ($stmt->fetchColumn() > 0) {
        $_SESSION['error'] = "Un congé/jour férié existe déjà sur cette période (ou la chevauche).";
        header("Location: absences.php");
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO absences (date_debut, date_fin, motif, id_utilisateur) VALUES (?, ?, ?, ?)");
    $stmt->execute([$date_debut, $date_fin, $motif, $created_by]);
    $_SESSION['success'] = "Congé/jour férié enregistré avec succès.";
    header("Location: absences.php");
    exit();
}

// Suppression (tout le monde peut supprimer)
if (isset($_GET['supprimer'])) {
    $id = intval($_GET['supprimer']);
    $stmt = $conn->prepare("DELETE FROM absences WHERE id_absence = ?");
    $stmt->execute([$id]);
    $_SESSION['success'] = "Congé/jour férié supprimé.";
    header("Location: absences.php");
    exit();
}

// Récupération de TOUTES les absences (congés du cabinet)
$absences = [];
$stmt = $conn->query("SELECT * FROM absences ORDER BY date_debut DESC");
$absences = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des congés / jours fériés - Cabinet Médical</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/global.css">
    <link rel="stylesheet" href="assets/css/absences.css">
</head>
<body>
<?php include 'includes/sidebar.php'; ?>
<main class="main-area">
    <header class="topbar">
        <h2><i class="fa-solid fa-calendar-times"></i> Gestion des absences</h2>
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
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
            <?php unset($_SESSION['success']); ?>
        <?php elseif (isset($_SESSION['error'])): ?>
            <div class="alert alert-error"><?= $_SESSION['error'] ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                <h3>Congés / Jours fériés</h3>
                <button class="btn-green" onclick="document.getElementById('modalAdd').style.display='flex'"><i class="fa-solid fa-plus"></i> Ajouter</button>
            </div>
            <?php if (count($absences) === 0): ?>
                <p class="empty-state">Aucun congé ou jour férié enregistré.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr><th>Du</th><th>Au</th><th>Motif</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($absences as $a): ?>
                            <tr>
                                <td><?= date('d/m/Y', strtotime($a['date_debut'])) ?></td>
                                <td><?= date('d/m/Y', strtotime($a['date_fin'])) ?></td>
                                <td><?= htmlspecialchars($a['motif'] ?: 'Congé') ?></td>
                                <td>
                                    <a href="?supprimer=<?= $a['id_absence'] ?>" onclick="return confirm('Supprimer cette période ?')" class="btn-outline"><i class="fa-regular fa-trash-can"></i> Supprimer</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Modal Ajout -->
<div id="modalAdd" class="modal">
    <div class="modal-content">
        <h3>Ajouter un congé / jour férié</h3>
        <form id="formAbsence" method="POST">
            <label>Date de début</label>
            <input type="date" name="date_debut" id="date_debut" required>
            <label>Date de fin</label>
            <input type="date" name="date_fin" id="date_fin" required>
            <div id="dateError" class="form-error">La date de fin doit être postérieure ou égale à la date de début.</div>
            <label>Motif (optionnel)</label>
            <input type="text" name="motif" placeholder="Ex: Congé annuel, Jour férié, etc.">
            <div class="flex-buttons">
                <button type="button" class="btn-outline" onclick="document.getElementById('modalAdd').style.display='none'">Annuler</button>
                <button type="submit" name="ajouter" class="btn-green" id="submitAbsence">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script src="assets/js/absences.js"></script>
<?php include 'includes/footer.php'; ?>
</body>
</html>