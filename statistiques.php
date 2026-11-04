<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['id_utilisateur'])) {
    header("Location: login.php");
    exit();
}

$id_utilisateur = $_SESSION['id_utilisateur'];

// Récupérer les années disponibles (années des RDV)
$stmtYears = $conn->prepare("SELECT DISTINCT YEAR(date_rdv) as annee FROM rendez_vous WHERE id_utilisateur = ? ORDER BY annee DESC");
$stmtYears->execute([$id_utilisateur]);
$annees_disponibles = $stmtYears->fetchAll(PDO::FETCH_COLUMN);
if (empty($annees_disponibles)) {
    $annees_disponibles = [date('Y')];
}

$selected_year = isset($_GET['annee']) ? intval($_GET['annee']) : date('Y');
if (!in_array($selected_year, $annees_disponibles)) {
    $selected_year = $annees_disponibles[0];
}

// ========== 1. RDV par mois pour l'année sélectionnée ==========
$stats_rdv_par_mois = array_fill(1, 12, 0);
$query = "SELECT MONTH(date_rdv) as mois, COUNT(*) as total 
          FROM rendez_vous 
          WHERE id_utilisateur = ? AND YEAR(date_rdv) = ? 
          GROUP BY MONTH(date_rdv)";
$stmt = $conn->prepare($query);
$stmt->execute([$id_utilisateur, $selected_year]);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $stats_rdv_par_mois[$row['mois']] = (int)$row['total'];
}
$rdv_par_mois_labels = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'];
$rdv_par_mois_data = array_values($stats_rdv_par_mois);

// ========== 2. RDV par type pour l'année sélectionnée ==========
$types = ['Consultation', 'Longue durée 3 mois', 'Longue durée 6 mois', 'Contrôle / Suivi', 'Urgence'];
$rdv_par_type = array_fill_keys($types, 0);
$query = "SELECT type_rdv, COUNT(*) as total FROM rendez_vous 
          WHERE id_utilisateur = ? AND YEAR(date_rdv) = ? 
          GROUP BY type_rdv";
$stmt = $conn->prepare($query);
$stmt->execute([$id_utilisateur, $selected_year]);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    if (isset($rdv_par_type[$row['type_rdv']])) {
        $rdv_par_type[$row['type_rdv']] = (int)$row['total'];
    }
}
$type_labels = array_keys($rdv_par_type);
$type_data = array_values($rdv_par_type);

// ========== 3. Nouveaux patients par mois pour l'année sélectionnée ==========
$nouveaux_patients_par_mois = array_fill(1, 12, 0);
$query = "SELECT MONTH(date_creation) as mois, COUNT(*) as total 
          FROM patients 
          WHERE YEAR(date_creation) = ? 
          GROUP BY MONTH(date_creation)";
$stmt = $conn->prepare($query);
$stmt->execute([$selected_year]);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $nouveaux_patients_par_mois[$row['mois']] = (int)$row['total'];
}
$patients_data = array_values($nouveaux_patients_par_mois);

// ========== 4. Totaux globaux ==========
$total_rdv_globaux = 0;
$query = "SELECT COUNT(*) as total FROM rendez_vous WHERE id_utilisateur = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$id_utilisateur]);
$total_rdv_globaux = $stmt->fetchColumn();

$total_patients_globaux = 0;
$stmt = $conn->query("SELECT COUNT(*) FROM patients");
$total_patients_globaux = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Statistiques - Cabinet Médical</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/global.css">
    <link rel="stylesheet" href="assets/css/statistiques.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<?php include 'includes/sidebar.php'; ?>
<main class="main-area">
    <header class="topbar">
        <h2><i class="fa-solid fa-chart-line"></i> Statistiques</h2>
        <div class="topbar-right">
            <div class="profile-pill">
                Dr. <?= htmlspecialchars($_SESSION['nom'] ?? 'Hammou'); ?>
                <img src="uploads/<?= $_SESSION['photo'] ?? 'default-avatar.png' ?>" style="width:35px; height:35px; border-radius:50%; object-fit:cover;" onerror="this.src='https://cdn-icons-png.flaticon.com/512/3774/3774299.png'">
            </div>
        </div>
    </header>
    <div class="page-content">
        <!-- Filtre année -->
        <div class="filters-card">
            <form method="GET" action="" class="filter-form">
                <div class="filter-group">
                    <label>Année</label>
                    <select name="annee" onchange="this.form.submit()">
                        <?php foreach ($annees_disponibles as $annee): ?>
                            <option value="<?= $annee ?>" <?= $annee == $selected_year ? 'selected' : '' ?>><?= $annee ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon icon-rdv"><i class="fa-solid fa-calendar-check"></i></div>
                <div class="stat-info"><h4>Total RDV (<?= $selected_year ?>)</h4><p><?= array_sum($rdv_par_mois_data) ?></p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon icon-patients"><i class="fa-solid fa-user-plus"></i></div>
                <div class="stat-info"><h4>Nouveaux patients (<?= $selected_year ?>)</h4><p><?= array_sum($patients_data) ?></p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon icon-rdv"><i class="fa-solid fa-chart-simple"></i></div>
                <div class="stat-info"><h4>Total RDV (toutes années)</h4><p><?= $total_rdv_globaux ?></p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon icon-patients"><i class="fa-solid fa-users"></i></div>
                <div class="stat-info"><h4>Total patients</h4><p><?= $total_patients_globaux ?></p></div>
            </div>
        </div>

        <div class="charts-grid">
            <div class="chart-card">
                <h3>Rendez-vous par mois (<?= $selected_year ?>)</h3>
                <canvas id="rdvParMoisChart" width="500" height="300"></canvas>
            </div>
            <div class="chart-card">
                <h3>Répartition par type (<?= $selected_year ?>)</h3>
                <canvas id="rdvParTypeChart" width="500" height="300"></canvas>
            </div>
            <div class="chart-card">
                <h3>Nouveaux patients par mois (<?= $selected_year ?>)</h3>
                <canvas id="patientsParMoisChart" width="500" height="300"></canvas>
            </div>
        </div>
    </div>
</main>
<script>
    window.statistiquesData = {
        rdvParMois: {
            labels: <?= json_encode($rdv_par_mois_labels) ?>,
            data: <?= json_encode($rdv_par_mois_data) ?>
        },
        rdvParType: {
            labels: <?= json_encode($type_labels) ?>,
            data: <?= json_encode($type_data) ?>
        },
        patientsParMois: {
            labels: <?= json_encode($rdv_par_mois_labels) ?>,
            data: <?= json_encode($patients_data) ?>
        }
    };
</script>
<script src="assets/js/statistiques.js"></script>
<?php include 'includes/footer.php'; ?>
</body>
</html>