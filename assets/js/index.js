// Gestion du changement de statut
$(document).on('change', '.statut-select', function() {
    let id_rdv = $(this).data('id');
    let statut = $(this).val();
    $.ajax({
        url: 'index.php',
        type: 'POST',
        data: { action: 'changer_statut', id_rdv: id_rdv, statut: statut },
        success: function() { location.reload(); }
    });
});

// Ouverture de la modale de modification (sans jeton)
$('.edit-rdv').click(function() {
    let today = new Date().toISOString().slice(0,10);
    let currentType = $(this).data('type');
    $('#edit_id_rdv').val($(this).data('id'));
    $('#edit_date_rdv').val(today);
    $('#edit_type_rdv').val(currentType);
    $('#modalEditRdv').css('display', 'flex');
});

// ========== Gestion du custom select (sans conflit) ==========
$(document).on('click', '#modalEditRdv .custom-select .select-trigger', function(e) {
    e.stopPropagation();
    let parent = $(this).closest('.custom-select');
    parent.toggleClass('open');
    parent.find('.select-options').slideToggle(200);
});

$(document).on('click', '#modalEditRdv .custom-select .select-options div', function(e) {
    e.stopPropagation();
    let value = $(this).data('value');
    let label = $(this).text();
    let parent = $(this).closest('.custom-select');
    parent.find('.select-trigger span').text(label);
    parent.find('input[type="hidden"]').val(value);
    parent.find('.select-options').hide();
    parent.removeClass('open');
});

$(document).on('click', function(e) {
    if ($('#modalEditRdv').is(':visible') && !$(e.target).closest('#modalEditRdv .custom-select').length) {
        $('#modalEditRdv .custom-select').each(function() {
            $(this).removeClass('open');
            $(this).find('.select-options').hide();
        });
    }
});

// Modification RDV (sans envoi de numero_jeton)
$('#formEditRdv').submit(function(e) {
    e.preventDefault();
    let type_rdv = $('#edit_type_rdv').val();
    if (!type_rdv) { alert('Veuillez choisir un type.'); return; }
    $.ajax({
        url: 'index.php',
        type: 'POST',
        data: {
            action: 'modifier_rdv',
            id_rdv: $('#edit_id_rdv').val(),
            date_rdv: $('#edit_date_rdv').val(),
            type_rdv: type_rdv
        },
        success: function(res) {
            let data = JSON.parse(res);
            if(data.success) location.reload();
            else alert(data.message);
        }
    });
});

// Suppression RDV
$('.delete-rdv').click(function() {
    if(confirm('Supprimer ce rendez-vous ?')) {
        let id = $(this).data('id');
        $.post('index.php', {action: 'supprimer_rdv', id_rdv: id}, function() { location.reload(); });
    }
});

// Fermeture modales
$('#closeEditModal, #closeProfilModal').click(function() { $('.modal').hide(); });

// Initialisations globales (date conversion + profil)
initDateConversion();
initProfilModal();