// Fonction d'édition d'un assistant
function editAssistant(id, nom, prenom, email, telephone) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_nom').value = nom;
    document.getElementById('edit_prenom').value = prenom;
    document.getElementById('edit_email').value = email;
    document.getElementById('edit_telephone').value = telephone;
    document.getElementById('edit_password').value = '';
    document.getElementById('modalEdit').style.display = 'flex';
}