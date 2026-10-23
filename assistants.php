<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['id_utilisateur']) || $_SESSION['role'] != 'Admin') {
    header("Location: index.php");
    exit();
}

// Ajout
if (isset($_POST['ajouter'])) {
    $nom = htmlspecialchars($_POST['nom']);
    $prenom = htmlspecialchars($_POST['prenom']);
    $email = htmlspecialchars($_POST['email']);
    $telephone = htmlspecialchars($_POST['telephone']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    try {
        $stmt = $conn->prepare("INSERT INTO utilisateurs (nom, prenom, email, telephone, mot_de_passe, role) VALUES (?, ?, ?, ?, ?, 'Assistant')");
        $stmt->execute([$nom, $prenom, $email, $telephone, $password]);
        $success = "Assistant ajouté.";
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) $error = "Email déjà utilisé.";
        else $error = "Erreur.";
    }
    header("Location: assistants.php");
    exit();
}

// Suppression
if (isset($_POST['supprimer'])) {
    $id = intval($_POST['id']);
    $conn->prepare("DELETE FROM utilisateurs WHERE id_utilisateur = ? AND role = 'Assistant'")->execute([$id]);
    header("Location: assistants.php");
    exit();
}

// Modification (avec mot de passe optionnel)
if (isset($_POST['modifier'])) {
    $id = intval($_POST['id']);
    $nom = htmlspecialchars($_POST['nom']);
    $prenom = htmlspecialchars($_POST['prenom']);
    $email = htmlspecialchars($_POST['email']);
    $telephone = htmlspecialchars($_POST['telephone']);
    $new_password = $_POST['new_password'] ?? '';
    
    try {
        if (!empty($new_password)) {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE utilisateurs SET nom=?, prenom=?, email=?, telephone=?, mot_de_passe=? WHERE id_utilisateur=? AND role='Assistant'");
            $stmt->execute([$nom, $prenom, $email, $telephone, $hashed, $id]);
        } else {
            $stmt = $conn->prepare("UPDATE utilisateurs SET nom=?, prenom=?, email=?, telephone=? WHERE id_utilisateur=? AND role='Assistant'");
            $stmt->execute([$nom, $prenom, $email, $telephone, $id]);
        }
        $success = "Assistant modifié.";
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) $error = "Email déjà utilisé.";
        else $error = "Erreur.";
    }
    header("Location: assistants.php");
    exit();
}

$assistants = $conn->query("SELECT * FROM utilisateurs WHERE role = 'Assistant' ORDER BY nom")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des assistants - Cabinet Médical</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/global.css">
    <link rel="stylesheet" href="assets/css/assistants.css">
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<main class="main-area">
    <header class="topbar">
        <h2><i class="fa-solid fa-user-doctor"></i> Gestion des assistants</h2>
        <div class="topbar-right">
            <div class="profile-pill">
                Dr. <?= htmlspecialchars($_SESSION['nom'] ?? 'Hammou'); ?>
                <img src="uploads/<?= $_SESSION['photo'] ?? 'default-avatar.png' ?>" style="width:35px; height:35px; border-radius:50%; object-fit:cover;" onerror="this.src='https://cdn-icons-png.flaticon.com/512/3774/3774299.png'">
            </div>
        </div>
    </header>
    <div class="page-content">
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php elseif (isset($error)): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>

        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                <h3>Liste des assistants</h3>
                <button class="btn-green" onclick="document.getElementById('modalAdd').style.display='flex'"><i class="fa-solid fa-plus"></i> Ajouter</button>
            </div>
            <table>
                <thead>
                    <tr><th>ID</th><th>Nom</th><th>Prénom</th><th>Email</th><th>Téléphone</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($assistants as $a): ?>
                    <tr>
                        <td><?= $a['id_utilisateur'] ?></td>
                        <td><?= htmlspecialchars($a['nom']) ?></td>
                        <td><?= htmlspecialchars($a['prenom']) ?></td>
                        <td><?= htmlspecialchars($a['email']) ?></td>
                        <td><?= htmlspecialchars($a['telephone']) ?></td>
                        <td>
                            <button class="btn-outline" onclick="editAssistant(<?= $a['id_utilisateur'] ?>, '<?= addslashes($a['nom']) ?>', '<?= addslashes($a['prenom']) ?>', '<?= addslashes($a['email']) ?>', '<?= addslashes($a['telephone']) ?>')"><i class="fa-regular fa-pen-to-square"></i></button>
                            <form style="display:inline;" method="POST" onsubmit="return confirm('Supprimer cet assistant ?')">
                                <input type="hidden" name="id" value="<?= $a['id_utilisateur'] ?>">
                                <button type="submit" name="supprimer" class="btn-outline" style="color:red;"><i class="fa-regular fa-trash-can"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<!-- Modal Ajout -->
<div id="modalAdd" class="modal">
    <div class="modal-content">
        <h3>Ajouter un assistant</h3>
        <form method="POST">
            <input type="text" name="nom" placeholder="Nom" required>
            <input type="text" name="prenom" placeholder="Prénom" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="tel" name="telephone" placeholder="Téléphone" required>
            <input type="password" name="password" placeholder="Mot de passe" required>
            <div class="flex-buttons">
                <button type="button" class="btn-outline" onclick="document.getElementById('modalAdd').style.display='none'">Annuler</button>
                <button type="submit" name="ajouter" class="btn-green">Ajouter</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Modification -->
<div id="modalEdit" class="modal">
    <div class="modal-content">
        <h3>Modifier assistant</h3>
        <form method="POST">
            <input type="hidden" name="id" id="edit_id">
            <input type="text" name="nom" id="edit_nom" placeholder="Nom" required>
            <input type="text" name="prenom" id="edit_prenom" placeholder="Prénom" required>
            <input type="email" name="email" id="edit_email" placeholder="Email" required>
            <input type="tel" name="telephone" id="edit_telephone" placeholder="Téléphone" required>
            <hr>
            <label style="font-weight:normal;">Nouveau mot de passe (laisser vide pour ne pas changer)</label>
            <input type="password" name="new_password" id="edit_password" placeholder="Nouveau mot de passe">
            <div class="flex-buttons">
                <button type="button" class="btn-outline" onclick="document.getElementById('modalEdit').style.display='none'">Annuler</button>
                <button type="submit" name="modifier" class="btn-green">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script src="assets/js/assistants.js"></script>
<?php include 'includes/footer.php'; ?>
</body>
</html>