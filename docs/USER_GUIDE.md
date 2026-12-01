# Manuel utilisateur — DevFlow

## Accès aux interfaces

- Portail Patient (Web & PWA) : `http://localhost:8080/patient_portal.php`
- Espace Cabinet : `http://localhost:8080/login.php`
- Swagger UI : `http://localhost:8080/api-docs.php`
- Healthcheck : `http://localhost:8080/health.php`
- phpMyAdmin : `http://localhost:8081`

## Parcours Patient

1. Ouvrir `patient_portal.php` (possibilité d'installer la PWA sur mobile via le navigateur).
2. Filtrer les praticiens par spécialité, ville ou nom.
3. Se connecter (ou créer un compte via `register.php`).
4. Choisir une date puis un créneau disponible. Le motif de consultation est optionnel.
5. Consulter, modifier ou annuler un rendez-vous depuis l'onglet **Mes rendez-vous** (en respectant le délai minimal configuré).

## Parcours Cabinet (Médecin / Assistant)

- Tableau de bord : suivi des patients du jour, file de jetons et statuts de consultation.
- Patients : création, modification, notes cliniques, archivage et export CSV.
- Calendrier & Absences : vue mensuelle et déclaration des congés bloquant la prise de RDV.
