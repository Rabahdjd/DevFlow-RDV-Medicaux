<?php
session_start();
require_once 'config/database.php';
require_once 'includes/logger.php';

if (isset($_SESSION['id_utilisateur'])) {
    if (($_SESSION['role'] ?? '') === 'Patient') {
        header("Location: patient_portal.php");
    } else {
        header("Location: index.php");
    }
    exit();
}

$erreur = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = htmlspecialchars(trim($_POST['email']));
    $password = $_POST['password'];

    try {
        $query = "SELECT * FROM utilisateurs WHERE email = :email";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($utilisateur && password_verify($password, $utilisateur['mot_de_passe'])) {
            $_SESSION['id_utilisateur'] = $utilisateur['id_utilisateur'];
            $_SESSION['nom'] = $utilisateur['nom'];
            $_SESSION['prenom'] = $utilisateur['prenom'];
            $_SESSION['role'] = $utilisateur['role'];
            $_SESSION['email'] = $utilisateur['email'];
            $_SESSION['photo'] = $utilisateur['photo'] ?? 'default-avatar.png';

            log_info("Authentification réussie pour {$utilisateur['email']} (rôle: {$utilisateur['role']})");

            if ($utilisateur['role'] === 'Patient') {
                header("Location: patient_portal.php");
            } else {
                header("Location: index.php");
            }
            exit();
        } else {
            log_security("Échec d'authentification pour l'adresse: {$email}");
            $erreur = "Identifiant ou mot de passe incorrect.";
        }
    } catch (PDOException $e) {
        log_error("Erreur PDO lors de la connexion: " . $e->getMessage());
        $erreur = "Erreur de connexion à la base de données.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <link rel="manifest" href="manifest.json">
    <title>DevFlow Santé — Authentification</title>
    <link rel="stylesheet" href="assets/css/authentification.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <div class="main-wrapper" style="background-image: url('images/authentification_back.png'); background-size: cover; background-position: center;">
        <div class="login-card">
            <div class="header">
                <div class="logo-area">
                    <img src="images/logo.png" alt="Logo" class="logo-image" onerror="this.style.display='none'">
                    <span class="logo-text">DEVFLOW SANTÉ</span>
                </div>
                <h2>Authentification</h2>
            </div>

            <?php if (!empty($erreur)): ?>
                <div style="background-color: #ffebee; color: #c62828; padding: 10px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-size: 14px; border: 1px solid #ffcdd2;">
                    <?php echo $erreur; ?>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <div class="input-group">
                    <label>Identifiant / E-mail</label>
                    <div class="input-wrapper">
                        <i class="fas fa-user icon-left"></i>
                        <input type="email" name="email" placeholder="Entrez votre email" required>
                    </div>
                </div>

                <div class="input-group">
                    <label>Mot de passe</label>
                    <div class="input-wrapper">
                        <i class="fas fa-key icon-left"></i>
                        <input type="password" name="password" placeholder="••••••••" required id="passwordInput">
                        <i class="fas fa-eye-slash icon-right" id="togglePassword" style="cursor: pointer;"></i>
                    </div>
                </div>

                <button type="submit" class="btn-login">SE CONNECTER</button>
            </form>

            <div style="margin-top: 18px; text-align: center; font-size: 13.5px; color: #475569;">
                <p style="margin-bottom: 8px;">Nouveau patient ? <a href="register.php" style="color: #2563eb; font-weight: 600; text-decoration: none;">Créer un compte patient</a></p>
                <a href="patient_portal.php" style="display: inline-flex; align-items: center; gap: 6px; color: #0ea5e9; font-weight: 600; text-decoration: none;">
                    <i class="fa-solid fa-mobile-screen-button"></i> Consulter les praticiens (Web & Mobile PWA)
                </a>
            </div>
        </div>
    </div>

    <script>
        const togglePassword = document.querySelector('#togglePassword');
        const password = document.querySelector('#passwordInput');
        if (togglePassword && password) {
            togglePassword.addEventListener('click', function () {
                const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                password.setAttribute('type', type);
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });
        }
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('sw.js').catch(() => {});
        }
    </script>
</body>
</html>
