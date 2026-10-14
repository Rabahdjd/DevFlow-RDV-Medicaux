// Contenu de l'aide pour chaque page
const aideContenu = {
    'index.php': `
        <h4>📊 Dashboard</h4>
        <ul>
            <li><strong>Planning du jour :</strong> Liste des rendez-vous du jour triés par jeton. Vous pouvez modifier le statut de chaque RDV via le menu déroulant (En attente, En consultation, Terminé, Absent).</li>
            <li><strong>Modifier un RDV :</strong> Cliquez sur l'icône <i class="fa-regular fa-pen-to-square"></i> pour modifier la date, le numéro de jeton ou le type de consultation.</li>
            <li><strong>Supprimer un RDV :</strong> Cliquez sur l'icône <i class="fa-regular fa-trash-can"></i> pour supprimer un rendez-vous.</li>
            <li><strong>Alertes :</strong> Si un RDV reste en "En consultation" pendant plus de 10 minutes, une alerte apparaît pour appeler le patient suivant.</li>
            <li><strong>Statistiques rapides :</strong> Nombre total de patients et nombre de consultations du jour.</li>
        </ul>
    `,
    'patients.php': `
        <h4>👥 Gestion des patients</h4>
        <ul>
            <li><strong>Ajouter un patient :</strong> Cliquez sur "Ajouter Patient", remplissez le formulaire (téléphone obligatoire, format attendu : 06XXXXXXXX, 07XXXXXXXX ou 034XXXXXX).</li>
            <li><strong>Modifier un patient :</strong> Cliquez sur l'icône <i class="fa-solid fa-pen"></i> à côté du nom ou sur le bouton "Modifier" en bas de la fiche.</li>
            <li><strong>Rechercher :</strong> Utilisez la barre de recherche en haut à gauche pour filtrer les patients par nom, prénom ou ID.</li>
            <li><strong>Exporter CSV :</strong> Un bouton permet d'exporter la liste des patients au format CSV (compatible Excel).</li>
            <li><strong>Ajouter un RDV depuis la fiche :</strong> Le bouton "Ajouter RDV" pré-remplit le patient et la date du jour.</li>
        </ul>
    `,
    'rendezvous.php': `
        <h4>📅 Planifier un rendez-vous</h4>
        <ul>
            <li><strong>Patient :</strong> Commencez à taper le nom, prénom ou ID pour sélectionner un patient dans la liste.</li>
            <li><strong>Date :</strong> Choisissez une date (vous pouvez la taper manuellement au format JJ/MM/AAAA ou utiliser le calendrier).</li>
            <li><strong>Type :</strong> Sélectionnez le type de consultation (Standard, Longue durée 3/6 mois, Contrôle, Urgence).</li>
            <li><strong>Jeton :</strong> Attribué automatiquement (incrémenté par date).</li>
            <li>Le médecin ne peut pas créer de rendez-vous un jour où il est absent (message d'erreur).</li>
        </ul>
    `,
    'calendrier.php': `
        <h4>📆 Calendrier des consultations</h4>
        <ul>
            <li><strong>Vue :</strong> Mois, semaine, jour. Navigation par flèches.</li>
            <li><strong>Cliquer sur un RDV :</strong> Affiche les informations du patient (âge, notes, historique) et un bouton pour modifier le rendez-vous.</li>
            <li><strong>Absences :</strong> Les jours d'absence du médecin sont grisés et bloquent la création/modification de RDV.</li>
            <li><strong>Exporter iCal :</strong> Un bouton permet de télécharger le calendrier au format iCal (importable dans Google Agenda, Outlook).</li>
        </ul>
    `,
    'absences.php': `
        <h4>🏖️ Gestion des absences / congés</h4>
        <ul>
            <li><strong>Ajouter une absence :</strong> Choisissez une période (date début et fin). Un motif optionnel peut être saisi.</li>
            <li><strong>Supprimer :</strong> Cliquez sur l'icône corbeille pour supprimer une absence.</li>
            <li>Pendant une absence, aucun rendez-vous ne peut être créé ou modifié sur ces dates.</li>
        </ul>
    `,
    'assistants.php': `
        <h4>👩‍⚕️ Gestion des assistants (médecin/admin uniquement)</h4>
        <ul>
            <li><strong>Ajouter :</strong> Créez un compte assistant (nom, prénom, email, téléphone, mot de passe).</li>
            <li><strong>Modifier :</strong> Changez les informations ou le mot de passe (vide = inchangé).</li>
            <li><strong>Supprimer :</strong> Supprime définitivement le compte assistant.</li>
        </ul>
    `,
    'statistiques.php': `
        <h4>📈 Statistiques</h4>
        <ul>
            <li><strong>Graphiques :</strong> Évolution des RDV par mois, répartition par type, nouveaux patients par mois.</li>
            <li>Les données concernent l'année en cours.</li>
        </ul>
    `,
    'historique_rdv.php': `
        <h4>📜 Historique des rendez-vous</h4>
        <ul>
            <li><strong>Filtres :</strong> Recherche par nom/prénom du patient, par plage de dates, par type de consultation.</li>
            <li><strong>Action :</strong> Cliquez sur "Voir patient" pour accéder à sa fiche.</li>
        </ul>
    `
};

// Gestion de la modale : ouverture, fermeture, clic extérieur
document.addEventListener('DOMContentLoaded', function() {
    const helpBtn = document.getElementById('helpButton');
    const helpModal = document.getElementById('helpModal');
    const closeBtn = document.getElementById('closeHelpModal');
    const modalBody = document.querySelector('.help-modal-body');

    // Ouvrir la modale avec le contenu adapté
    function openHelp() {
        const currentFile = window.location.pathname.split('/').pop();
        const content = aideContenu[currentFile] || `
            <h4>ℹ️ Aide générale</h4>
            <p>Cette page n'a pas d'aide spécifique. Consultez les pages principales (Dashboard, Patients, Rendez-vous, Calendrier).</p>
        `;
        if (modalBody) modalBody.innerHTML = content;
        if (helpModal) helpModal.style.display = 'flex';
    }

    // Fermer la modale
    function closeHelp() {
        if (helpModal) helpModal.style.display = 'none';
    }

    // Événements
    if (helpBtn) helpBtn.addEventListener('click', openHelp);
    if (closeBtn) closeBtn.addEventListener('click', closeHelp);
    if (helpModal) {
        helpModal.addEventListener('click', function(e) {
            // Ferme si on clique sur le fond (la modale elle-même)
            if (e.target === helpModal) closeHelp();
        });
    }
});