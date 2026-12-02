-- Base de données DevFlow RDV Médicaux (MySQL 8.0)
SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

CREATE DATABASE IF NOT EXISTS `cabinet_medical` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `cabinet_medical`;

CREATE TABLE IF NOT EXISTS `utilisateurs` (
    `id_utilisateur` INT AUTO_INCREMENT PRIMARY KEY,
    `nom` VARCHAR(50) NOT NULL,
    `prenom` VARCHAR(50) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `telephone` VARCHAR(20) NOT NULL,
    `mot_de_passe` VARCHAR(255) NOT NULL,
    `role` ENUM('Admin', 'Medecin', 'Assistant', 'Patient') NOT NULL DEFAULT 'Patient',
    `specialite` VARCHAR(100) NULL DEFAULT NULL,
    `ville` VARCHAR(100) NULL DEFAULT NULL,
    `adresse` VARCHAR(255) NULL DEFAULT NULL,
    `tarif` DECIMAL(10,2) NULL DEFAULT 2000.00,
    `duree_consultation` INT NOT NULL DEFAULT 30,
    `date_creation` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `photo` VARCHAR(255) DEFAULT 'default-avatar.png',
    INDEX `idx_utilisateurs_role` (`role`),
    INDEX `idx_utilisateurs_specialite_ville` (`specialite`, `ville`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Horaires hebdomadaires (1=Lundi .. 7=Dimanche)
CREATE TABLE IF NOT EXISTS `horaires_praticien` (
    `id_horaire` INT AUTO_INCREMENT PRIMARY KEY,
    `id_utilisateur` INT NOT NULL,
    `jour_semaine` TINYINT NOT NULL,
    `heure_debut` TIME NOT NULL DEFAULT '08:30:00',
    `heure_fin` TIME NOT NULL DEFAULT '16:30:00',
    `actif` TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT `fk_horaire_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateurs`(`id_utilisateur`) ON DELETE CASCADE,
    UNIQUE KEY `uk_praticien_jour` (`id_utilisateur`, `jour_semaine`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `patients` (
    `id_patient` INT AUTO_INCREMENT PRIMARY KEY,
    `id_utilisateur` INT NULL DEFAULT NULL,
    `nom` VARCHAR(50) NOT NULL,
    `prenom` VARCHAR(50) NOT NULL,
    `date_naissance` DATE NOT NULL,
    `telephone` VARCHAR(20) NOT NULL,
    `email` VARCHAR(100) NULL,
    `adresse` TEXT NULL,
    `notes_cliniques` TEXT NULL,
    `date_creation` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `archive` TINYINT(1) NOT NULL DEFAULT 0,
    `decede` TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT `fk_patient_compte` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateurs`(`id_utilisateur`) ON DELETE SET NULL,
    INDEX `idx_patients_nom_prenom` (`nom`, `prenom`),
    INDEX `idx_patients_archive` (`archive`),
    INDEX `idx_patients_user` (`id_utilisateur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rendez_vous` (
    `id_rdv` INT AUTO_INCREMENT PRIMARY KEY,
    `id_patient` INT NOT NULL,
    `id_utilisateur` INT NOT NULL,
    `date_rdv` DATE NOT NULL,
    `heure_rdv` TIME NOT NULL DEFAULT '09:00:00',
    `type_rdv` ENUM('Consultation', 'Longue durée 3 mois', 'Longue durée 6 mois', 'Contrôle / Suivi', 'Urgence') NOT NULL DEFAULT 'Consultation',
    `motif` VARCHAR(255) NULL DEFAULT NULL,
    `numero_jeton` INT NOT NULL,
    `statut_consultation` ENUM('attente', 'consultation', 'termine', 'absent', 'annule') DEFAULT 'attente',
    `debut_consultation` DATETIME NULL,
    `date_creation` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_rdv_patient` FOREIGN KEY (`id_patient`) REFERENCES `patients`(`id_patient`) ON DELETE CASCADE,
    CONSTRAINT `fk_rdv_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateurs`(`id_utilisateur`) ON DELETE CASCADE,
    INDEX `idx_rdv_date` (`date_rdv`),
    INDEX `idx_rdv_patient` (`id_patient`),
    INDEX `idx_rdv_medecin` (`id_utilisateur`),
    INDEX `idx_rdv_slot` (`id_utilisateur`, `date_rdv`, `heure_rdv`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `absences` (
    `id_absence` INT AUTO_INCREMENT PRIMARY KEY,
    `id_utilisateur` INT NOT NULL,
    `date_debut` DATE NOT NULL,
    `date_fin` DATE NOT NULL,
    `motif` VARCHAR(255) NULL,
    CONSTRAINT `fk_absences_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateurs`(`id_utilisateur`) ON DELETE CASCADE,
    INDEX `idx_absences_dates` (`date_debut`, `date_fin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jeu de données initial (utilisateurs, horaires, patients, RDV)
INSERT INTO `utilisateurs` (`id_utilisateur`, `nom`, `prenom`, `email`, `telephone`, `mot_de_passe`, `role`, `specialite`, `ville`, `adresse`, `tarif`, `duree_consultation`, `photo`)
VALUES 
(1, 'Admin', 'Système', 'admin@cabinet.com', '0550000001', '$2y$10$7YBtso3OFQuR4ugoQ8edzOMaX0WOSA6uVrPCB0WYp5By1InKFMd9O', 'Admin', NULL, 'Béjaïa', 'Administration', NULL, 30, 'default-avatar.png'),
(2, 'Djouad', 'Rabah', 'rabahdjouad@gmail.com', '0669694647', '$2y$10$10CE3OxMuH/CF0tJ5Me1Ie7CQc433exmclV6HjQTtH06cjuUzsLQ6', 'Medecin', 'Médecine Générale', 'Béjaïa', 'Rue de la Liberté, Béjaïa', 2000.00, 30, 'default-avatar.png'),
(3, 'Chibane', 'Feriel', 'feriel.chibane@se.univ-bejaia.dz', '0669694648', '$2y$10$10CE3OxMuH/CF0tJ5Me1Ie7CQc433exmclV6HjQTtH06cjuUzsLQ6', 'Medecin', 'Cardiologie', 'Béjaïa', 'Boulevard Krim Belkacem, Béjaïa', 3500.00, 30, 'default-avatar.png'),
(4, 'Kaci', 'Inas', 'ineskaci02@gmail.com', '0669694649', '$2y$10$tE0xeLV7p4nTDggvmAnaK.XC9oDDSgh3HqtILnWwadX.r0ptyK2me', 'Assistant', NULL, 'Béjaïa', 'Accueil', NULL, 30, 'default-avatar.png'),
(5, 'Khaine', 'Nesrine', 'nesrinekhaine275@gmail.com', '0669694650', '$2y$10$tE0xeLV7p4nTDggvmAnaK.XC9oDDSgh3HqtILnWwadX.r0ptyK2me', 'Assistant', NULL, 'Béjaïa', 'Secrétariat', NULL, 30, 'default-avatar.png'),
(6, 'Bedjou', 'Khaled', 'khaled.bedjou@gmail.com', '0677777777', '$2y$10$tE0xeLV7p4nTDggvmAnaK.XC9oDDSgh3HqtILnWwadX.r0ptyK2me', 'Patient', NULL, 'Béjaïa', 'Béjaïa Centre', NULL, 30, 'default-avatar.png'),
(7, 'Djouad', 'Asma', 'asma.djouad@gmail.com', '0659033924', '$2y$10$tE0xeLV7p4nTDggvmAnaK.XC9oDDSgh3HqtILnWwadX.r0ptyK2me', 'Patient', NULL, 'Béjaïa', 'Béjaïa Ville', NULL, 30, 'default-avatar.png')
ON DUPLICATE KEY UPDATE `email` = VALUES(`email`);

INSERT INTO `horaires_praticien` (`id_utilisateur`, `jour_semaine`, `heure_debut`, `heure_fin`, `actif`)
VALUES
(2, 7, '08:30:00', '16:30:00', 1),
(2, 1, '08:30:00', '16:30:00', 1),
(2, 2, '08:30:00', '16:30:00', 1),
(2, 3, '08:30:00', '16:30:00', 1),
(2, 4, '08:30:00', '14:00:00', 1),
(3, 7, '09:00:00', '16:00:00', 1),
(3, 1, '09:00:00', '16:00:00', 1),
(3, 2, '09:00:00', '16:00:00', 1),
(3, 3, '09:00:00', '16:00:00', 1),
(3, 4, '09:00:00', '13:00:00', 1)
ON DUPLICATE KEY UPDATE `heure_debut` = VALUES(`heure_debut`), `heure_fin` = VALUES(`heure_fin`);

INSERT INTO `patients` (`id_patient`, `id_utilisateur`, `nom`, `prenom`, `date_naissance`, `telephone`, `email`, `adresse`, `notes_cliniques`, `archive`, `decede`)
VALUES 
(1, 6, 'Bedjou', 'Khaled', '1985-04-12', '0677777777', 'khaled.bedjou@gmail.com', 'Béjaïa Centre', 'Hypertension artérielle sous traitement.', 0, 0),
(2, NULL, 'Madi', 'Karim', '1978-07-30', '0661223344', 'karim.madi@gmail.com', 'El Kseur, Béjaïa', 'Douleurs lombaires.', 0, 0),
(3, 7, 'Djouad', 'Asma', '1995-12-19', '0659033924', 'asma.djouad@gmail.com', 'Béjaïa Ville', 'Bilan de santé.', 0, 0),
(4, NULL, 'Rakib', 'Mehdi', '2001-03-14', '0550112233', 'mehdi.rakib@gmail.com', 'Sidi Ahmed, Béjaïa', 'Visite annuelle.', 0, 0),
(5, NULL, 'Naili', 'Nabil', '1982-11-20', '0555112233', 'nabil.naili@gmail.com', 'Amizour, Béjaïa', 'Contrôle glycémique.', 0, 0),
(6, NULL, 'Belala', 'Yasser', '1998-05-16', '0660445566', 'yasser.belala@gmail.com', 'Tichy, Béjaïa', 'Asthme allergique.', 0, 0),
(7, NULL, 'Djohri', 'Salima', '1972-09-08', '0660307999', 'salima.djohri@gmail.com', 'Béjaïa Ville', 'Dossier archivé.', 1, 0)
ON DUPLICATE KEY UPDATE `nom` = VALUES(`nom`);

INSERT INTO `rendez_vous` (`id_rdv`, `id_patient`, `id_utilisateur`, `date_rdv`, `heure_rdv`, `type_rdv`, `motif`, `numero_jeton`, `statut_consultation`)
VALUES 
(1, 1, 2, CURDATE(), '09:00:00', 'Consultation', 'Suivi tensionnel', 1, 'consultation'),
(2, 2, 2, CURDATE(), '09:30:00', 'Contrôle / Suivi', NULL, 2, 'attente'),
(3, 5, 2, CURDATE(), '10:00:00', 'Longue durée 3 mois', 'Bilan trimestriel', 3, 'attente'),
(4, 4, 3, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '09:30:00', 'Consultation', NULL, 1, 'attente'),
(5, 6, 3, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:30:00', 'Urgence', 'Essoufflement', 2, 'attente'),
(6, 3, 2, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '11:00:00', 'Contrôle / Suivi', 'Lecture analyses', 1, 'attente')
ON DUPLICATE KEY UPDATE `id_rdv` = VALUES(`id_rdv`);

INSERT INTO `absences` (`id_absence`, `id_utilisateur`, `date_debut`, `date_fin`, `motif`)
VALUES 
(1, 2, DATE_ADD(CURDATE(), INTERVAL 7 DAY), DATE_ADD(CURDATE(), INTERVAL 9 DAY), 'Congrès médical')
ON DUPLICATE KEY UPDATE `id_absence` = VALUES(`id_absence`);
