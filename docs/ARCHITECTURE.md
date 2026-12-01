# Architecture technique — DevFlow

## Vue d'ensemble

L'application repose sur une architecture PHP 8.2 / Apache et MySQL 8.0 conteneurisée avec Docker Compose (`devflow_app`, `devflow_db`, `devflow_phpmyadmin`).

Un back-end REST JSON unique (`/api/v1/*`) dessert deux clients :
- Le **portail patient** responsive et installable en PWA (`patient_portal.php`, `manifest.json`, `sw.js`).
- L'**interface cabinet** destinée aux médecins et assistants (`index.php`, `calendrier.php`, `patients.php`, `absences.php`, `statistiques.php`).

## Sécurité et configuration

- Variables d'environnement gérées hors dépôt (`.env.example` versionné, `.env` ignoré dans `.gitignore` et `.dockerignore`).
- Secrets Docker Hub stockés dans GitHub Actions Secrets (`DOCKERHUB_USERNAME`, `DOCKERHUB_TOKEN`).
- Requêtes préparées PDO (`PDO::ATTR_EMULATE_PREPARES => false`), mots de passe hachés avec bcrypt et contrôle d'accès par rôle (`Admin`, `Medecin`, `Assistant`, `Patient`).
- Données de santé : le motif de consultation est optionnel (`NULL` autorisé en base) et le déploiement derrière un reverse proxy HTTPS (Nginx/Caddy) assure le chiffrement en transit.

## Observabilité

- `/health.php` : vérifie la connexion MySQL, mesure la latence SQL et expose les indicateurs d'exploitation (`appointments_today`, `active_practitioners`, `registered_patients`).
- `includes/logger.php` : journalise les connexions, erreurs et événements de sécurité vers `logs/app.log` et `stderr`.

## Workflow Git

Stratégie GitFlow :
- `main` : versions stables taguées (`v1.0.0`, `v1.0`).
- `develop` : branche d'intégration.
- `feature/*` : branches de développement fusionnées par Pull Request.
