<?php
require_once 'config/database.php';
require_once 'includes/logger.php';
$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nom = htmlspecialchars(trim($_POST['nom']));
    $prenom = htmlspecialchars(trim($_POST['prenom']));
    $email = filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL);
    $telephone = htmlspecialchars(trim($_POST['telephone']));
    $date_naissance = $_POST['date_naissance'] ?? '1995-01-01';
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];

    if (!$email) {
        $message = "<div class='alert alert-danger'>Adresse email invalide.</div>";
    } elseif ($password !== $confirmPassword) {
        $message = "<div class='alert alert-danger'>Les mots de passe ne correspondent pas.</div>";
    } elseif (strlen($password) < 6) {
        $message = "<div class='alert alert-danger'>Le mot de passe doit contenir au moins 6 caractères.</div>";
    } else {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $role = 'Patient';
        try {
            $query = "INSERT INTO utilisateurs (nom, prenom, email, telephone, mot_de_passe, role) 
                      VALUES (:nom, :prenom, :email, :telephone, :mot_de_passe, :role)";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':nom', $nom);
            $stmt->bindParam(':prenom', $prenom);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':telephone', $telephone);
            $stmt->bindParam(':mot_de_passe', $hashed_password);
            $stmt->bindParam(':role', $role);

            if ($stmt->execute()) {
                $userId = $conn->lastInsertId();
                $patStmt = $conn->prepare("INSERT INTO patients (id_utilisateur, nom, prenom, date_naissance, telephone, email) VALUES (?, ?, ?, ?, ?, ?)");
                $patStmt->execute([$userId, $nom, $prenom, $date_naissance, $telephone, $email]);

                log_info("Nouveau compte Patient créé", ['email' => $email]);
                $message = "<div class='alert alert-success'>Compte créé avec succès ! <a href='login.php'>Se connecter</a></div>";
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $message = "<div class='alert alert-danger'>Erreur : Cet email est déjà utilisé.</div>";
            } else {
                $message = "<div class='alert alert-danger'>Erreur BDD : " . htmlspecialchars($e->getMessage()) . "</div>";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un compte - Cabinet Médical</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/register.css">
</head>
<body style="background-image: url('images/register_back.png'); background-size: cover; background-position: center;">

<div class="register-card">
    <div class="logo-container">
        <img src="images/logo.png" alt="Logo Cabinet Médical" onerror="this.style.display='none'">
        <h1>CABINET MEDICAL</h1>
        <h2>Créer un Compte Patient</h2>
    </div>

    <?php if (!empty($message)) echo $message; ?>

    <form action="register.php" method="POST" class="form-grid">
        <div class="input-group">
            <label>Nom</label>
            <div class="input-wrapper">
                <i class="fa-regular fa-user icon-left"></i>
                <input type="text" name="nom" required placeholder="Entrez votre nom">
            </div>
        </div>
        <div class="input-group">
            <label>Prénom</label>
            <div class="input-wrapper">
                <i class="fa-regular fa-user icon-left"></i>
                <input type="text" name="prenom" required placeholder="Entrez votre prénom">
            </div>
        </div>
        <div class="input-group">
            <label>E-mail</label>
            <div class="input-wrapper">
                <i class="fa-regular fa-envelope icon-left"></i>
                <input type="email" name="email" required placeholder="patient@gmail.com">
            </div>
        </div>
        <div class="input-group">
            <label>Numéro de Mobile</label>
            <div class="input-wrapper">
                <i class="fa-solid fa-phone icon-left"></i>
                <input type="tel" name="telephone" required placeholder="Numéro de Mobile">
            </div>
        </div>
        <div class="input-group">
            <label>Mot de passe</label>
            <div class="input-wrapper">
                <i class="fa-solid fa-key icon-left"></i>
                <input type="password" name="password" required placeholder="••••••••••••">
            </div>
        </div>
        <div class="input-group">
            <label>Confirmer le mot de passe</label>
            <div class="input-wrapper">
                <i class="fa-solid fa-key icon-left"></i>
                <input type="password" name="confirmPassword" required placeholder="••••••••••••">
            </div>
        </div>
        <div class="input-group" style="grid-column: span 2;">
            <label>Date de naissance</label>
            <div class="input-wrapper">
                <i class="fa-regular fa-calendar icon-left"></i>
                <input type="date" name="date_naissance" required value="1995-01-01">
            </div>
        </div>
        <button type="submit" class="btn-submit">S'INSCRIRE</button>
    </form>

    <div class="login-link">
        Vous avez déjà un compte ? <a href="login.php">Se connecter</a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
</body>
</html>
