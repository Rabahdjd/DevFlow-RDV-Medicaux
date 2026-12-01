let calendar;
let currentRdvId = null;
let currentPatientId = null;
let currentRdvDate = null;
let currentRdvType = null;

document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');
    calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'fr',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        buttonText: {
            today: "Aujourd'hui",
            month: "Mois",
            week: "Semaine",
            day: "Jour"
        },
        events: window.calendarEvents,
        eventClick: function(info) {
            const props = info.event.extendedProps;
            currentRdvId = props.id_rdv;
            currentPatientId = props.id_patient;
            currentRdvDate = props.date_rdv;
            currentRdvType = props.type_rdv;
            $.ajax({
                url: 'api/get_patient_details.php',
                type: 'GET',
                data: { id: currentPatientId },
                success: function(html) {
                    $('#patientDetailsContent').html(html);
                    $('#modalPatientDetails').css('display', 'flex');
                },
                error: function() {
                    $('#patientDetailsContent').html('<p>Erreur de chargement des informations patient.</p>');
                    $('#modalPatientDetails').css('display', 'flex');
                }
            });
        },
        height: 'auto'
    });
    calendar.render();

    // Initialiser le custom select
    initCustomSelect();
});

// Gestion du custom select
function initCustomSelect() {
    const customSelect = document.getElementById('customSelectType');
    if (!customSelect) return;
    const trigger = customSelect.querySelector('.select-trigger');
    const optionsDiv = customSelect.querySelector('.select-options');
    const hiddenInput = document.getElementById('edit_type_rdv');

    trigger.addEventListener('click', () => {
        customSelect.classList.toggle('open');
        optionsDiv.style.display = customSelect.classList.contains('open') ? 'block' : 'none';
    });

    optionsDiv.querySelectorAll('div').forEach(opt => {
        opt.addEventListener('click', () => {
            const value = opt.dataset.value;
            const label = opt.textContent;
            trigger.querySelector('span').textContent = label;
            hiddenInput.value = value;
            optionsDiv.style.display = 'none';
            customSelect.classList.remove('open');
        });
    });

    document.addEventListener('click', (e) => {
        if (!customSelect.contains(e.target)) {
            optionsDiv.style.display = 'none';
            customSelect.classList.remove('open');
        }
    });
}

// Ouvrir la modale d'édition avec les valeurs actuelles
function openEditModal() {
    if (!currentRdvId) return;
    $('#edit_id_rdv').val(currentRdvId);
    $('#edit_date_rdv').val(currentRdvDate);
    
    // Mettre à jour le custom select
    let typeLabel = '';
    switch (currentRdvType) {
        case 'Consultation':
            typeLabel = 'Standard';
            break;
        case 'Longue durée 3 mois':
            typeLabel = 'Longue durée 3 mois';
            break;
        case 'Longue durée 6 mois':
            typeLabel = 'Longue durée 6 mois';
            break;
        case 'Contrôle / Suivi':
            typeLabel = 'Contrôle / Suivi';
            break;
        case 'Urgence':
            typeLabel = 'Urgence';
            break;
        default:
            typeLabel = 'Standard';
            currentRdvType = 'Consultation';
    }
    $('#selectedTypeLabel').text(typeLabel);
    $('#edit_type_rdv').val(currentRdvType);
    $('#modalEditRdv').css('display', 'flex');
}

$('#btnEditFromPatient').click(function() {
    $('#modalPatientDetails').hide();
    openEditModal();
});

$('#closePatientModal').click(function() {
    $('#modalPatientDetails').hide();
});

$('#closeEditModal').click(function() {
    $('#modalEditRdv').hide();
});

$('#formEditRdv').submit(function(e) {
    e.preventDefault();
    let type_rdv = $('#edit_type_rdv').val();
    if (!type_rdv) {
        alert('Veuillez choisir un type de consultation.');
        return;
    }
    $.ajax({
        url: 'calendrier.php',
        type: 'POST',
        data: {
            action: 'modifier_rdv',
            id_rdv: $('#edit_id_rdv').val(),
            date_rdv: $('#edit_date_rdv').val(),
            type_rdv: type_rdv
        },
        dataType: 'json',
        success: function(res) {
            if (res.success) {
                location.reload();
            } else {
                alert('Erreur : ' + (res.message || 'Modification échouée'));
            }
        },
        error: function(xhr) {
            alert('Erreur de communication : ' + xhr.status + ' ' + xhr.statusText);
            console.error(xhr.responseText);
        }
    });
});