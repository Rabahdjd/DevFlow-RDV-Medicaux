<?php
// install_db.php – à exécuter UNE SEULE FOIS
require_once 'config/database.php';

$sql = "
-- Insertion d'un administrateur par défaut
INSERT INTO utilisateurs (nom, prenom, email, telephone, mot_de_passe, role)
VALUES ('Admin', 'Système', 'admin@cabinet.com', '0000000000', '" . password_hash('admin123', PASSWORD_DEFAULT) . "', 'Admin');
";

try {
    $conn->exec($sql);
    echo "Base de données créée avec succès.<br>";
    echo "Identifiants admin : <strong>admin@cabinet.com</strong> / <strong>admin123</strong>";
} catch (PDOException $e) {
    echo "Erreur : " . $e->getMessage();
}
?>