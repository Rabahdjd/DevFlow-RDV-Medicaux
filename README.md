# DevFlow — Rendez-vous médicaux (Web & Mobile)

[![CI/CD Pipeline](https://github.com/Rabahdjd/DevFlow-RDV-Medicaux/actions/workflows/ci-cd.yml/badge.svg)](https://github.com/Rabahdjd/DevFlow-RDV-Medicaux/actions)

Application web et mobile installable (PWA) de prise et gestion de rendez-vous médicaux, réalisée dans le cadre du module **DevOps** (Université de Béjaïa — Thème 13).

## Fonctionnalités

- **Portail Patient (`patient_portal.php`) & PWA (`manifest.json`, `sw.js`)** : recherche de praticiens (spécialité, ville), affichage des créneaux libres selon l'agenda et les absences du médecin, réservation (motif optionnel), modification et annulation avec délai minimum configurable (`MIN_CANCEL_HOURS`).
- **Espace Cabinet** : tableau de bord du jour avec gestion des jetons, dossiers patients, export CSV, calendrier mensuel, gestion des absences et statistiques.
- **API REST (`/api/v1/*`)** : back-end unique consommé par le client web et la PWA (`auth.php`, `practitioners.php`, `slots.php`, `appointments.php`).

## Installation et lancement

### Avec Docker Compose (recommandé)

```bash
git clone https://github.com/Rabahdjd/DevFlow-RDV-Medicaux.git
cd DevFlow-RDV-Medicaux
cp .env.example .env
docker compose up -d
```

Accès aux services :
- Portail Patient / PWA : `http://localhost:8080/patient_portal.php`
- Espace Cabinet : `http://localhost:8080/login.php`
- Documentation API (Swagger) : `http://localhost:8080/api-docs.php`
- Healthcheck & indicateurs : `http://localhost:8080/health.php`
- phpMyAdmin : `http://localhost:8081`

### Avec Docker Hub

```bash
docker run -d -p 8080:80 \
  -e DB_HOST=host.docker.internal \
  -e DB_NAME=cabinet_medical \
  -e DB_USER=root \
  -e DB_PASSWORD= \
  --name devflow_app \
  rabahdjouad/devflow-rdv-medicaux:v1.0
```

## Comptes de test

La base est initialisée automatiquement au premier démarrage (`database/init.sql`) :

| Rôle | Email | Mot de passe |
| :--- | :--- | :--- |
| Patient | `khaled.bedjou@gmail.com` | `assistant123` |
| Patient | `asma.djouad@gmail.com` | `assistant123` |
| Médecin | `rabahdjouad@gmail.com` | `doctor123` |
| Médecin | `feriel.chibane@se.univ-bejaia.dz` | `doctor123` |
| Assistant | `ineskaci02@gmail.com` | `assistant123` |
| Assistant | `nesrinekhaine275@gmail.com` | `assistant123` |
| Admin | `admin@cabinet.com` | `admin123` |

## Pipeline CI/CD & Exploitation

Le workflow GitHub Actions (`.github/workflows/ci-cd.yml`) s'exécute à chaque push/PR sur `main` et `develop` :
1. **Lint & OpenAPI** : vérification syntaxique PHP (`php -l`), validation JSON et contrôle du contrat `docs/openapi.yaml` via `scripts/validate_openapi.php`.
2. **Tests & Non-régression API** : exécution sur un service MySQL 8.0 via `scripts/run_tests.php`.
3. **Build** : image Docker (`rabahdjouad/devflow-rdv-medicaux:v1.0`) + artefact client PWA (`devflow-pwa-client`).
4. **Smoke test** : démarrage de la stack Compose et test HTTP de `/health.php`, `/api/v1/practitioners.php` et `/patient_portal.php`.

Scripts disponibles dans `scripts/` :
- `deploy.sh [tag]` / `rollback.sh <tag>` : déploiement et retour arrière sur une version précédente.
- `backup_db.sh` / `restore_db.sh` : sauvegarde compressée MySQL (rétention 7 jours) et restauration.

## Architecture et documentation

- Architecture technique : `docs/ARCHITECTURE.md`
- Manuel utilisateur : `docs/USER_GUIDE.md`
- Contrat OpenAPI 3.0 : `docs/openapi.yaml`

## Équipe DevFlow

- **Rabah Djouad** (`@Rabahdjd` — `rabahdjouad@gmail.com`)
- **Feriel Chibane** (`@feerielch` — `ferielchibanepro@gmail.com`)
- **Inas Kaci** (`@Ineskaci` — `ineskaci02@gmail.com`)
- **Nesrine Khaine** (`@nesrinekhaine275-spec` — `nesrinekhaine275@gmail.com`)
