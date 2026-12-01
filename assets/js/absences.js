// Validation en direct des dates
document.addEventListener('DOMContentLoaded', function() {
    const dateDebut = document.getElementById('date_debut');
    const dateFin = document.getElementById('date_fin');
    const dateError = document.getElementById('dateError');
    const submitBtn = document.getElementById('submitAbsence');
    const modal = document.getElementById('modalAdd');

    function validateDates() {
        if (dateDebut.value && dateFin.value) {
            if (dateFin.value < dateDebut.value) {
                dateError.style.display = 'block';
                submitBtn.disabled = true;
                return false;
            } else {
                dateError.style.display = 'none';
                submitBtn.disabled = false;
                return true;
            }
        }
        submitBtn.disabled = false;
        return true;
    }

    dateDebut.addEventListener('change', validateDates);
    dateFin.addEventListener('change', validateDates);

    // Fermeture de la modale si clic en dehors
    window.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.style.display = 'none';
            // Réinitialiser le formulaire et l'erreur
            document.getElementById('formAbsence').reset();
            dateError.style.display = 'none';
            submitBtn.disabled = false;
        }
    });

    // Réinitialiser le formulaire quand on ouvre la modale (si besoin)
    const openModalBtn = document.querySelector('.btn-green[onclick*="modalAdd"]');
    if (openModalBtn) {
        openModalBtn.addEventListener('click', function() {
            document.getElementById('formAbsence').reset();
            dateError.style.display = 'none';
            submitBtn.disabled = false;
        });
    }
});