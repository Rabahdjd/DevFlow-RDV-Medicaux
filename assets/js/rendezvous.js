// Données des patients (définies dans window.patientsList par le fichier PHP)
const patients = window.patientsList || [];

const searchInput = document.getElementById('patientSearch');
const autocompleteDiv = document.getElementById('autocompleteList');
const idHidden = document.getElementById('id_patient');

// Autocomplétion patient
if (searchInput && autocompleteDiv && patients.length) {
    searchInput.addEventListener('input', function() {
        const query = this.value.toLowerCase();
        if (query === '') {
            autocompleteDiv.style.display = 'none';
            return;
        }
        const filtered = patients.filter(p =>
            p.nom.toLowerCase().includes(query) ||
            p.prenom.toLowerCase().includes(query) ||
            p.id_patient.toString().includes(query)
        );
        if (filtered.length === 0) {
            autocompleteDiv.style.display = 'none';
            return;
        }
        autocompleteDiv.innerHTML = '';
        filtered.forEach(p => {
            const div = document.createElement('div');
            div.textContent = `#${p.id_patient} - ${p.nom} ${p.prenom}`;
            div.dataset.id = p.id_patient;
            div.addEventListener('click', () => {
                searchInput.value = div.textContent;
                idHidden.value = p.id_patient;
                autocompleteDiv.style.display = 'none';
            });
            autocompleteDiv.appendChild(div);
        });
        autocompleteDiv.style.display = 'block';
    });

    document.addEventListener('click', function(e) {
        if (e.target !== searchInput && !autocompleteDiv.contains(e.target)) {
            autocompleteDiv.style.display = 'none';
        }
    });
}

// Custom select pour le type de consultation
const customSelect = document.getElementById('customSelectType');
if (customSelect) {
    const trigger = customSelect.querySelector('.select-trigger');
    const optionsDiv = customSelect.querySelector('.select-options');
    const hiddenType = document.getElementById('type_consultation');

    trigger.addEventListener('click', () => {
        customSelect.classList.toggle('open');
        optionsDiv.style.display = customSelect.classList.contains('open') ? 'block' : 'none';
    });

    optionsDiv.querySelectorAll('div').forEach(opt => {
        opt.addEventListener('click', () => {
            const value = opt.dataset.value;
            const label = opt.textContent;
            trigger.querySelector('span').textContent = label;
            hiddenType.value = value;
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

// Validation du formulaire
const formRdv = document.getElementById('formRdv');
if (formRdv) {
    formRdv.addEventListener('submit', function(e) {
        if (!idHidden.value) {
            e.preventDefault();
            alert('Veuillez sélectionner un patient valide.');
        }
    });
}

// Conversion des dates (saisie au clavier)
function convertDateInput(dateInput) {
    let raw = dateInput.value.trim();
    if (!raw) return;
    if (/^\d{4}-\d{2}-\d{2}$/.test(raw)) return;
    let numbers = raw.replace(/[^\d]/g, '');
    if (numbers.length === 8) {
        let day = numbers.substring(0,2);
        let month = numbers.substring(2,4);
        let year = numbers.substring(4,8);
        let newDate = `${year}-${month}-${day}`;
        if (!isNaN(new Date(newDate))) dateInput.value = newDate;
    } else if (numbers.length === 6 && raw.includes('/')) {
        let day = numbers.substring(0,2);
        let month = numbers.substring(2,4);
        let year = '20' + numbers.substring(4,6);
        let newDate = `${year}-${month}-${day}`;
        if (!isNaN(new Date(newDate))) dateInput.value = newDate;
    }
}

document.querySelectorAll('input[type="date"]').forEach(input => {
    input.addEventListener('blur', () => convertDateInput(input));
    input.addEventListener('input', () => convertDateInput(input));
});