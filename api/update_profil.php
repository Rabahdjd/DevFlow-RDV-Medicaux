<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_utilisateur'])) {
    echo 'non connecté';
    exit;
}

$id = $_SESSION['id_utilisateur'];
$nom = htmlspecialchars($_POST['nom']);
$prenom = htmlspecialchars($_POST['prenom']);
$email = htmlspecialchars($_POST['email']);
$telephone = htmlspecialchars($_POST['telephone']);

// Vérifier que l'email n'est pas déjà utilisé par un autre utilisateur
$check = $conn->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email = ? AND id_utilisateur != ?");
$check->execute([$email, $id]);
if ($check->fetchColumn() > 0) {
    echo "email_existe";
    exit;
}

// Gestion photo
$photo = $_SESSION['photo'] ?? 'default-avatar.png';
if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, $allowed)) {
        $nom_fichier = uniqid() . '.' . $ext;
        if (!is_dir('uploads')) mkdir('uploads');
        move_uploaded_file($_FILES['photo']['tmp_name'], 'uploads/' . $nom_fichier);
        $photo = $nom_fichier;
    }
}

$stmt = $conn->prepare("UPDATE utilisateurs SET nom=?, prenom=?, email=?, telephone=?, photo=? WHERE id_utilisateur=?");
$stmt->execute([$nom, $prenom, $email, $telephone, $photo, $id]);

$_SESSION['nom'] = $nom;
$_SESSION['prenom'] = $prenom;
$_SESSION['email'] = $email;
$_SESSION['telephone'] = $telephone;
$_SESSION['photo'] = $photo;

echo 'ok';
?>