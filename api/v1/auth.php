<?php
/**
 * API REST v1 - Authentification (Web & Client Mobile PWA)
 * Endpoints : POST ?action=login | register | logout, GET ?action=me
 */

require_once __DIR__ . '/_helpers.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? ($method === 'GET' ? 'me' : 'login');

if ($method === 'GET' && $action === 'me') {
    if (empty($_SESSION['id_utilisateur'])) {
        api_json_response(['authenticated' => false, 'user' => null], 200);
    }
    api_json_response([
        'authenticated' => true,
        'user' => [
            'id_utilisateur' => (int)$_SESSION['id_utilisateur'],
            'nom' => $_SESSION['nom'] ?? '',
            'prenom' => $_SESSION['prenom'] ?? '',
            'email' => $_SESSION['email'] ?? '',
            'role' => $_SESSION['role'] ?? 'Patient'
        ]
    ], 200);
}

if ($method === 'POST' && $action === 'login') {
    $data = api_get_json_body();
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';

    if ($email === '' || $password === '') {
        api_json_response(['success' => false, 'error' => 'Email et mot de passe requis.'], 400);
    }

    $stmt = $conn->prepare("SELECT * FROM utilisateurs WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['mot_de_passe'])) {
        $_SESSION['id_utilisateur'] = $user['id_utilisateur'];
        $_SESSION['nom'] = $user['nom'];
        $_SESSION['prenom'] = $user['prenom'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['photo'] = $user['photo'] ?? 'default-avatar.png';

        log_info("Connexion API réussie", ['email' => $user['email'], 'role' => $user['role']]);

        api_json_response([
            'success' => true,
            'user' => [
                'id_utilisateur' => (int)$user['id_utilisateur'],
                'nom' => $user['nom'],
                'prenom' => $user['prenom'],
                'email' => $user['email'],
                'role' => $user['role']
            ]
        ], 200);
    }

    log_security("Échec connexion API", ['email' => $email]);
    api_json_response(['success' => false, 'error' => 'Identifiants incorrects.'], 401);
}

if ($method === 'POST' && $action === 'register') {
    $data = api_get_json_body();
    $nom = htmlspecialchars(trim($data['nom'] ?? ''));
    $prenom = htmlspecialchars(trim($data['prenom'] ?? ''));
    $email = filter_var(trim($data['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $telephone = htmlspecialchars(trim($data['telephone'] ?? ''));
    $password = $data['password'] ?? '';
    $dateNaissance = $data['date_naissance'] ?? '1995-01-01';

    if (!$nom || !$prenom || !$email || !$telephone || strlen($password) < 6) {
        api_json_response(['success' => false, 'error' => 'Champs invalides (mot de passe min. 6 caractères).'], 400);
    }

    $check = $conn->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email = ?");
    $check->execute([$email]);
    if ($check->fetchColumn() > 0) {
        api_json_response(['success' => false, 'error' => 'Cet email est déjà utilisé.'], 409);
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $conn->prepare("INSERT INTO utilisateurs (nom, prenom, email, telephone, mot_de_passe, role) VALUES (?, ?, ?, ?, ?, 'Patient')");
    $stmt->execute([$nom, $prenom, $email, $telephone, $hash]);
    $userId = (int)$conn->lastInsertId();

    $stmtPat = $conn->prepare("INSERT INTO patients (id_utilisateur, nom, prenom, date_naissance, telephone, email) VALUES (?, ?, ?, ?, ?, ?)");
    $stmtPat->execute([$userId, $nom, $prenom, $dateNaissance, $telephone, $email]);

    log_info("Nouveau compte Patient inscrit via API", ['email' => $email]);

    api_json_response([
        'success' => true,
        'message' => 'Compte patient créé avec succès.',
        'user_id' => $userId
    ], 201);
}

if ($method === 'POST' && $action === 'logout') {
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    api_json_response(['success' => true, 'message' => 'Déconnexion réussie.'], 200);
}

api_json_response(['success' => false, 'error' => 'Méthode ou action non supportée.'], 405);
