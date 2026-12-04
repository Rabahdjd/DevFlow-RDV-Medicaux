# DevFlow - Rendez-vous médicaux (Web et Mobile)

[![CI/CD Pipeline](https://github.com/Rabahdjd/DevFlow-RDV-Medicaux/actions/workflows/ci-cd.yml/badge.svg)](https://github.com/Rabahdjd/DevFlow-RDV-Medicaux/actions)

Application web et mobile installable (PWA) pour la prise et la gestion de rendez-vous médicaux. Projet réalisé dans le cadre du module DevOps (Université de Béjaïa, Thème 13).

## Fonctionnalités

- Portail Patient (`patient_portal.php`) et PWA (`manifest.json`, `sw.js`) : recherche de médecins par spécialité ou ville, affichage des créneaux libres, réservation, modification et annulation selon le délai configuré (`MIN_CANCEL_HOURS`).
- Espace Cabinet : tableau de bord du jour avec gestion des jetons, dossiers patients, export CSV, calendrier mensuel, gestion des absences et statistiques.
- API REST (`/api/v1/*`) : endpoints utilisés par le web et la PWA (`auth.php`, `practitioners.php`, `slots.php`, `appointments.php`).

## Installation et lancement

### Avec Docker Compose

```bash
git clone https://github.com/Rabahdjd/DevFlow-RDV-Medicaux.git
cd DevFlow-RDV-Medicaux
cp .env.example .env
docker compose pull
docker compose up -d
```

Accès aux services :
- Portail Patient / PWA : `http://localhost:8080/patient_portal.php`
- Espace Cabinet : `http://localhost:8080/login.php`
- Documentation API (Swagger) : `http://localhost:8080/api-docs.php`
- Healthcheck : `http://localhost:8080/health.php`
- phpMyAdmin : `http://localhost:8081`

### Avec Docker Hub directement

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

La base est initialisée automatiquement au démarrage (`database/init.sql`) :

| Rôle | Email | Mot de passe |
| :--- | :--- | :--- |
| Patient | `khaled.bedjou@gmail.com` | `assistant123` |
| Patient | `asma.djouad@gmail.com` | `assistant123` |
| Médecin | `rabahdjouad@gmail.com` | `doctor123` |
| Médecin | `feriel.chibane@se.univ-bejaia.dz` | `doctor123` |
| Assistant | `ineskaci02@gmail.com` | `assistant123` |
| Assistant | `nesrinekhaine275@gmail.com` | `assistant123` |
| Admin | `admin@cabinet.com` | `admin123` |

## Pipeline CI/CD et scripts

Le workflow GitHub Actions (`.github/workflows/ci-cd.yml`) s'exécute sur `main` et `develop` :
1. Vérification syntaxique PHP (`php -l`), JSON et contrat `docs/openapi.yaml` via `scripts/validate_openapi.php`.
2. Tests automatisés sur MySQL 8.0 via `scripts/run_tests.php`.
3. Construction et publication de l'image Docker (`rabahdjouad/devflow-rdv-medicaux:v1.0`) et du bundle PWA.
4. Smoke test avec Docker Compose sur `/health.php`, l'API et le portail patient.

Scripts utiles dans `scripts/` :
- `deploy.sh [tag]` et `rollback.sh <tag>` pour déployer ou revenir à une version précédente.
- `backup_db.sh` et `restore_db.sh` pour la sauvegarde et la restauration de la base MySQL.

## Documentation

- Architecture : `docs/ARCHITECTURE.md`
- Manuel utilisateur : `docs/USER_GUIDE.md`
- Contrat OpenAPI 3.0 : `docs/openapi.yaml`

## Équipe

- Rabah Djouad (`@Rabahdjd`, `rabahdjouad@gmail.com`)
- Feriel Chibane (`@feerielch`, `ferielchibanepro@gmail.com`)
- Inas Kaci (`@Ineskaci`, `ineskaci02@gmail.com`)
- Nesrine Khaine (`@nesrinekhaine275-spec`, `nesrinekhaine275@gmail.com`)
