<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['id_utilisateur'])) {
    header("Location: login.php");
    exit();
}

// Fonction de validation du téléphone (inchangée)
function validatePhone($phone) {
    $phone = preg_replace('/[-\s]/', '', $phone);
    if (preg_match('/^(06|07|05)[0-9]{8}$/', $phone)) return true;
    if (preg_match('/^0[1-9][0-9]{7}$/', $phone)) return true;
    return false;
}

// Ajout patient (inchangé)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'ajouter') {
        $nom = htmlspecialchars($_POST['nom']);
        $prenom = htmlspecialchars($_POST['prenom']);
        $dateDeNaissance = $_POST['date_naissance'];
        $telephone = htmlspecialchars($_POST['telephone']);
        $email = !empty($_POST['email']) ? htmlspecialchars($_POST['email']) : null;
        $adresse = !empty($_POST['adresse']) ? htmlspecialchars($_POST['adresse']) : null;
        
        if ($dateDeNaissance > date('Y-m-d')) {
            $_SESSION['error'] = "La date de naissance ne peut pas être dans le futur.";
            header("Location: patients.php");
            exit();
        }
        if (empty($telephone)) {
            $_SESSION['error'] = "Le numéro de téléphone est obligatoire.";
            header("Location: patients.php");
            exit();
        }
        if (!validatePhone($telephone)) {
            $_SESSION['error'] = "Le numéro de téléphone n'est pas valide. Formats acceptés : 06XXXXXXXX, 07XXXXXXXX, 05XXXXXXXX ou 034XXXXXX.";
            header("Location: patients.php");
            exit();
        }
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = "L'adresse email n'est pas valide.";
            header("Location: patients.php");
            exit();
        }
        
        // --- Vérification doublon patient (nom, prénom, date naissance, téléphone) ---
        $check = $conn->prepare("SELECT COUNT(*) FROM patients WHERE nom = ? AND prenom = ? AND date_naissance = ? AND telephone = ?");
        $check->execute([$nom, $prenom, $dateDeNaissance, preg_replace('/[-\s]/', '', $telephone)]);
        if ($check->fetchColumn() > 0) {
            $_SESSION['error'] = "Un patient avec les mêmes nom, prénom, date de naissance et téléphone existe déjà.";
            header("Location: patients.php");
            exit();
        }
        
        $query = "INSERT INTO patients (nom, prenom, date_naissance, telephone, email, adresse) 
                  VALUES (:nom, :prenom, :date_naissance, :telephone, :email, :adresse)";
        $stmt = $conn->prepare($query);
        $stmt->execute([
            'nom' => $nom,
            'prenom' => $prenom,
            'date_naissance' => $dateDeNaissance,
            'telephone' => preg_replace('/[-\s]/', '', $telephone),
            'email' => $email,
            'adresse' => $adresse
        ]);
        header("Location: patients.php");
        exit();
    }
        

    
    if ($_POST['action'] == 'modifier') {
        $id = $_POST['id_patient'];
        $nom = htmlspecialchars($_POST['nom']);
        $prenom = htmlspecialchars($_POST['prenom']);
        $telephone = htmlspecialchars($_POST['telephone']);
        $email = !empty($_POST['email']) ? htmlspecialchars($_POST['email']) : null;
        $adresse = !empty($_POST['adresse']) ? htmlspecialchars($_POST['adresse']) : null;
        $notes = htmlspecialchars($_POST['notes_cliniques']);
        
        if (empty($telephone)) {
            $_SESSION['error'] = "Le numéro de téléphone est obligatoire.";
            header("Location: patients.php?id=" . $id);
            exit();
        }
        if (!validatePhone($telephone)) {
            $_SESSION['error'] = "Le numéro de téléphone n'est pas valide.";
            header("Location: patients.php?id=" . $id);
            exit();
        }
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = "L'adresse email n'est pas valide.";
            header("Location: patients.php?id=" . $id);
            exit();
        }
        
        $query = "UPDATE patients SET nom = :nom, prenom = :prenom, telephone = :telephone, email = :email, 
                  adresse = :adresse, notes_cliniques = :notes WHERE id_patient = :id";
        $stmt = $conn->prepare($query);
        $stmt->execute([
            'nom' => $nom,
            'prenom' => $prenom,
            'telephone' => preg_replace('/[-\s]/', '', $telephone),
            'email' => $email,
            'adresse' => $adresse,
            'notes' => $notes,
            'id' => $id
        ]);
        header("Location: patients.php?id=" . $id);
        exit();
    }
    
    // NOUVEAU : Archiver un patient
    if ($_POST['action'] == 'archiver') {
        $id = intval($_POST['id_patient']);
        $stmt = $conn->prepare("UPDATE patients SET archive = 1 WHERE id_patient = ?");
        $stmt->execute([$id]);
        $_SESSION['success'] = "Patient archivé.";
        header("Location: patients.php");
        exit();
    }
    
    // NOUVEAU : Restaurer un patient (désarchiver)
    if ($_POST['action'] == 'restaurer') {
        $id = intval($_POST['id_patient']);
        $stmt = $conn->prepare("UPDATE patients SET archive = 0 WHERE id_patient = ?");
        $stmt->execute([$id]);
        $_SESSION['success'] = "Patient restauré.";
        header("Location: patients.php");
        exit();
    }
    
    // NOUVEAU : Marquer comme décédé
    if ($_POST['action'] == 'marquer_decede') {
        $id = intval($_POST['id_patient']);
        $stmt = $conn->prepare("UPDATE patients SET decede = 1 WHERE id_patient = ?");
        $stmt->execute([$id]);
        $_SESSION['success'] = "Patient marqué comme décédé.";
        header("Location: patients.php?id=" . $id);
        exit();
    }
    
    // NOUVEAU : Annuler décès
    if ($_POST['action'] == 'annuler_deces') {
        $id = intval($_POST['id_patient']);
        $stmt = $conn->prepare("UPDATE patients SET decede = 0 WHERE id_patient = ?");
        $stmt->execute([$id]);
        $_SESSION['success'] = "Décès annulé.";
        header("Location: patients.php?id=" . $id);
        exit();
    }
}

// --- TRI DES PATIENTS (modifié pour exclure les archivés par défaut) ---
$order = isset($_GET['order']) ? $_GET['order'] : 'nom';
$direction = isset($_GET['dir']) && $_GET['dir'] == 'desc' ? 'DESC' : 'ASC';
$allowed = ['id_patient', 'nom', 'prenom'];
if (!in_array($order, $allowed)) $order = 'nom';

// Gestion de l'affichage des archivés
$showArchived = isset($_GET['archives']) && $_GET['archives'] == '1';
$sql = "SELECT * FROM patients WHERE archive = " . ($showArchived ? "1" : "0") . " ORDER BY $order $direction";
$stmtPatients = $conn->query($sql);
$listePatients = $stmtPatients->fetchAll(PDO::FETCH_ASSOC);

// Récupération patient sélectionné (même si archivé, on peut le voir)
$patientSelectionne = null;
$historiqueRdv = [];
$id_actif = isset($_GET['id']) ? $_GET['id'] : (count($listePatients) > 0 ? $listePatients[0]['id_patient'] : null);
if ($id_actif) {
    $q = "SELECT * FROM patients WHERE id_patient = :id";
    $s = $conn->prepare($q);
    $s->execute(['id' => $id_actif]);
    $patientSelectionne = $s->fetch(PDO::FETCH_ASSOC);
    try {
        $qRdv = "SELECT date_rdv, type_rdv, numero_jeton FROM rendez_vous WHERE id_patient = :id ORDER BY date_rdv DESC LIMIT 5";
        $sRdv = $conn->prepare($qRdv);
        $sRdv->execute(['id' => $id_actif]);
        $historiqueRdv = $sRdv->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}
}
if (isset($_SESSION['error'])) {
    echo "<script>alert('" . addslashes($_SESSION['error']) . "');</script>";
    unset($_SESSION['error']);
}
if (isset($_SESSION['success'])) {
    echo "<script>alert('" . addslashes($_SESSION['success']) . "');</script>";
    unset($_SESSION['success']);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Patients - Cabinet Médical</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/global.css">
    <link rel="stylesheet" href="assets/css/patients.css">
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<main class="main-area">
    <header class="topbar">
        <h2><i class="fa-solid fa-user-injured"></i> Gestion des patients</h2>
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

    <div class="content-grid">
        <!-- Colonne gauche : liste des patients -->
        <div class="card">
            <div class="search-wrapper">
                <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 15px; top: 12px;"></i>
                <input type="text" id="patientSearch" class="search-input" placeholder="Rechercher un patient...">
            </div>
            <div style="display: block; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; padding: 0 10px;">
                <button class="btn-green" onclick="document.getElementById('modalAjout').style.display='flex'" style="flex:1;"><i class="fa-solid fa-plus"></i> Ajouter Patient</button>
                <a href="api/export_patients.php?format=csv" class="btn-outline" style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none; color: black;"><i class="fa-solid fa-download"></i> Exporter CSV</a>
                <?php if ($showArchived): ?>
                    <a href="patients.php?order=<?= $order ?>&dir=<?= $direction ?>" class="btn-outline" style="background:#fee2e2; text-decoration: none; color: black;">❌ Masquer archives</a>
                <?php else: ?>
                    <a href="patients.php?archives=1&order=<?= $order ?>&dir=<?= $direction ?>" class="btn-outline" style="text-decoration: none; color: black;">📂 Voir archives</a>
                <?php endif; ?>
            </div>
            <table id="patientsTable">
                <thead>
                    <tr>
                        <th><a href="?order=id_patient&dir=<?= $order=='id_patient' && $direction=='ASC' ? 'desc' : 'asc' ?><?= $showArchived ? '&archives=1' : '' ?>">ID <i class="fa-solid fa-sort"></i></a></th>
                        <th><a href="?order=nom&dir=<?= $order=='nom' && $direction=='ASC' ? 'desc' : 'asc' ?><?= $showArchived ? '&archives=1' : '' ?>">Nom <i class="fa-solid fa-sort"></i></a></th>
                        <th><a href="?order=prenom&dir=<?= $order=='prenom' && $direction=='ASC' ? 'desc' : 'asc' ?><?= $showArchived ? '&archives=1' : '' ?>">Prénom <i class="fa-solid fa-sort"></i></a></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($listePatients as $p): ?>
                    <tr class="<?= ($id_actif == $p['id_patient']) ? 'active-row' : '' ?>" onclick="window.location='patients.php?id=<?= $p['id_patient'] ?>&order=<?= $order ?>&dir=<?= $direction ?><?= $showArchived ? '&archives=1' : '' ?>'">
                        <td><?= $p['id_patient'] ?></td>
                        <td><strong><?= htmlspecialchars($p['nom']) ?></strong><?php if($p['archive']): ?> <span style="color:#ef4444;">(archivé)</span><?php endif; ?><?php if($p['decede']): ?> <span style="color:#6b7280;"></span><?php endif; ?></td>
                        <td><?= htmlspecialchars($p['prenom']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Colonne droite : détails patient -->
        <div class="card">
            <?php if($patientSelectionne): ?>
                <div class="patient-header">
                    <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" class="avatar-large" alt="Patient">
                    <div>
                        <h3><?= htmlspecialchars($patientSelectionne['nom'] . ' ' . $patientSelectionne['prenom']) ?> 
                            <i class="fa-solid fa-pen" style="color:#10b981; cursor:pointer;" onclick="document.getElementById('modalModifier').style.display='flex'"></i>
                            <?php if($patientSelectionne['decede']): ?> <span style="background:#6b7280; color:white; padding:2px 8px; border-radius:20px; font-size:0.7rem;">Décédé</span> <?php endif; ?>
                            <?php if($patientSelectionne['archive']): ?> <span style="background:#ef4444; color:white; padding:2px 8px; border-radius:20px; font-size:0.7rem;">Archivé</span> <?php endif; ?>
                        </h3>
                        <?php $age = (new DateTime())->diff(new DateTime($patientSelectionne['date_naissance']))->y; ?>
                        <p><i class="fa-regular fa-square-check" style="color:#48bb78;"></i> Âgé(e) de <?= $age ?> ans</p>
                        <p><i class="fa-solid fa-phone"></i> <?= htmlspecialchars($patientSelectionne['telephone'] ?? 'Non renseigné') ?></p>
                        <?php if (!empty($patientSelectionne['email'])): ?>
                            <p><i class="fa-regular fa-envelope"></i> <?= htmlspecialchars($patientSelectionne['email']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <h4 class="section-title">Derniers rendez-vous</h4>
                <div class="history-grid">
                    <?php if(count($historiqueRdv) > 0): ?>
                        <?php foreach($historiqueRdv as $rdv): ?>
                            <div class="history-item">
                                <i class="fa-regular fa-calendar"></i> <?= date('d/m/Y', strtotime($rdv['date_rdv'])) ?> - Jeton <?= $rdv['numero_jeton'] ?> (<?= $rdv['type_rdv'] ?>)
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div>Aucun rendez-vous passé.</div>
                    <?php endif; ?>
                </div>
                <h4 class="section-title">Notes Médicales</h4>
                <div class="notes-box">
                    <?= nl2br(htmlspecialchars($patientSelectionne['notes_cliniques'] ?? 'Aucune note.')) ?>
                </div>
                <div class="action-buttons">
                    <button class="btn-green" onclick="openRdvModal(<?= $patientSelectionne['id_patient'] ?>, '<?= addslashes('#' . $patientSelectionne['id_patient'] . ' - ' . $patientSelectionne['nom'] . ' ' . $patientSelectionne['prenom']) ?>')">Ajouter RDV</button>
                    <button class="btn-outline" onclick="document.getElementById('modalModifier').style.display='flex'">Modifier</button>
                    
                    <!-- Boutons archivage / décès -->
                    <?php if(!$patientSelectionne['archive']): ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Archiver ce patient ? Il ne sera plus visible par défaut.');">
                            <input type="hidden" name="action" value="archiver">
                            <input type="hidden" name="id_patient" value="<?= $patientSelectionne['id_patient'] ?>">
                            <button type="submit" class="btn-outline" style="color:#f97316;"><i class="fa-solid fa-archive"></i> Archiver</button>
                        </form>
                    <?php else: ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Restaurer ce patient ? Il réapparaîtra dans la liste.');">
                            <input type="hidden" name="action" value="restaurer">
                            <input type="hidden" name="id_patient" value="<?= $patientSelectionne['id_patient'] ?>">
                            <button type="submit" class="btn-outline" style="color:#10b981;"><i class="fa-solid fa-box-open"></i> Restaurer</button>
                        </form>
                    <?php endif; ?>
                    
                    <?php if(!$patientSelectionne['decede']): ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Marquer ce patient comme décédé ?');">
                            <input type="hidden" name="action" value="marquer_decede">
                            <input type="hidden" name="id_patient" value="<?= $patientSelectionne['id_patient'] ?>">
                            <button type="submit" class="btn-outline" style="color:#6b7280;"><i class="fa-solid fa-skull"></i> Décédé</button>
                        </form>
                    <?php else: ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Annuler le statut décédé ?');">
                            <input type="hidden" name="action" value="annuler_deces">
                            <input type="hidden" name="id_patient" value="<?= $patientSelectionne['id_patient'] ?>">
                            <button type="submit" class="btn-outline" style="color:#10b981;"><i class="fa-solid fa-heartbeat"></i> Annuler décès</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div style="text-align:center; margin-top:100px;">
                    <i class="fa-solid fa-users" style="font-size:50px; margin-bottom:20px;"></i>
                    <h3>Aucun patient sélectionné</h3>
                    <p>Sélectionnez ou créez un patient.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- MODAL AJOUT PATIENT (inchangé) -->
<div id="modalAjout" class="modal">
    <div class="modal-content">
        <h3>Ajouter Patient</h3>
        <form id="formAjout" action="patients.php" method="POST">
            <input type="hidden" name="action" value="ajouter">
            <label>Nom : <span class="required">*</span></label> <input type="text" name="nom" required>
            <label>Prénom : <span class="required">*</span></label> <input type="text" name="prenom" required>
            <label>Date de naissance : <span class="required">*</span></label> <input type="date" name="date_naissance" required>
            <label>Téléphone : <span class="required">*</span></label> <input type="tel" name="telephone" id="telephone_ajout" placeholder="06XXXXXXXX ou 034XXXXXX" required>
            <label>Email :</label> <input type="email" name="email" id="email_ajout">
            <label>Adresse :</label> <textarea name="adresse" rows="2"></textarea>
            <div class="flex-buttons">
                <button type="button" class="btn-outline" onclick="document.getElementById('modalAjout').style.display='none'">Annuler</button>
                <button type="submit" class="btn-green">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL MODIFIER PATIENT (inchangé) -->
<div id="modalModifier" class="modal">
    <div class="modal-content">
        <h3>Modifier Patient</h3>
        <form id="formModifier" action="patients.php" method="POST">
            <input type="hidden" name="action" value="modifier">
            <input type="hidden" name="id_patient" value="<?= $patientSelectionne['id_patient'] ?? '' ?>">
            <label>Nom : <span class="required">*</span></label> <input type="text" name="nom" value="<?= htmlspecialchars($patientSelectionne['nom'] ?? '') ?>" required>
            <label>Prénom : <span class="required">*</span></label> <input type="text" name="prenom" value="<?= htmlspecialchars($patientSelectionne['prenom'] ?? '') ?>" required>
            <label>Date de naissance :</label> <input type="date" name="date_naissance" value="<?= $patientSelectionne['date_naissance'] ?? '' ?>" disabled>
            <label>Téléphone : <span class="required">*</span></label> <input type="tel" name="telephone" id="telephone_modif" value="<?= htmlspecialchars($patientSelectionne['telephone'] ?? '') ?>" required>
            <label>Email :</label> <input type="email" name="email" id="email_modif" value="<?= htmlspecialchars($patientSelectionne['email'] ?? '') ?>">
            <label>Adresse :</label> <textarea name="adresse" rows="2"><?= htmlspecialchars($patientSelectionne['adresse'] ?? '') ?></textarea>
            <label>Notes médicales :</label>
            <textarea name="notes_cliniques" rows="5"><?= htmlspecialchars($patientSelectionne['notes_cliniques'] ?? '') ?></textarea>
            <div class="flex-buttons">
                <button type="button" class="btn-outline" onclick="document.getElementById('modalModifier').style.display='none'">Annuler</button>
                <button type="submit" class="btn-green">Sauvegarder</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL RENDEZ-VOUS (inchangé) -->
<div id="modalRdv" class="modal">
    <div class="modal-content">
        <h3>Prendre Rendez-vous</h3>
        <form id="formRdvModal" action="calendrier.php" method="POST">
            <input type="hidden" name="action" value="ajouter_rdv">
            <input type="hidden" name="id_patient" id="modal_id_patient" required>

            <div class="form-group">
                <label>Patient (tapez nom, prénom ou ID)</label>
                <input type="text" id="modalPatientSearch" class="form-control" list="patientsDatalist" placeholder="Commencez à taper..." autocomplete="off">
                <datalist id="patientsDatalist">
                    <?php foreach ($listePatients as $patient): ?>
                        <option value="<?= $patient['id_patient'] ?>">
                            #<?= $patient['id_patient'] ?> - <?= htmlspecialchars($patient['nom'] . ' ' . $patient['prenom']) ?>
                        </option>
                    <?php endforeach; ?>
                </datalist>
            </div>

            <div class="form-group">
                <label>Date du rendez-vous *</label>
                <input type="date" name="date_rdv" id="modal_date_rdv" class="form-control" required min="<?= date('Y-m-d') ?>">
            </div>

            <div class="form-group">
                <label>Type de consultation</label>
                <div class="custom-select" id="modalCustomSelectType">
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
                <input type="hidden" name="type_consultation" id="modal_type_consultation" value="Consultation" required>
            </div>

            <div class="flex-buttons">
                <button type="button" class="btn-outline" onclick="document.getElementById('modalRdv').style.display='none'">Annuler</button>
                <button type="submit" class="btn-green">Confirmer RDV</button>
            </div>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="assets/js/global.js"></script>
<script src="assets/js/patients.js"></script>
<?php include 'includes/footer.php'; ?>
</body>
</html>