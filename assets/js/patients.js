// Toast notification (JOptionPane-like)
function showToast(message, type = "info") {
    const toast = document.getElementById('toastMessage');
    if (!toast) return;
    toast.textContent = message;
    toast.className = "toast-message " + type;
    toast.style.display = "block";
    setTimeout(() => {
        toast.style.display = "none";
    }, 4000);
}

// Validation téléphone (mobile: 06/07/05 + 8 chiffres, fixe: 0 + 9 chiffres)
function validatePhone(phone) {
    const clean = phone.replace(/[^0-9]/g, '');
    if (clean.length === 10 && /^(06|07|05)[0-9]{8}$/.test(clean)) return true;
    if (clean.length === 10 && /^0[0-9]{9}$/.test(clean)) return true;
    return false;
}

// Validation email
function validateEmail(email) {
    if (email === "") return true;
    const re = /^[^\s@]+@([^\s@]+\.)+[^\s@]+$/;
    return re.test(email);
}

// Validation formulaire ajout
const formAjout = document.getElementById('formAjoutPatient');
if (formAjout) {
    formAjout.addEventListener('submit', function(e) {
        const phone = document.getElementById('telephone').value;
        const email = document.getElementById('email').value;
        if (!validatePhone(phone)) {
            e.preventDefault();
            showToast("Numéro de téléphone invalide. Format attendu : 06XXXXXXXX, 07XXXXXXXX ou 034XXXXXX.", "error");
            return;
        }
        if (!validateEmail(email)) {
            e.preventDefault();
            showToast("Adresse email invalide.", "error");
            return;
        }
    });
}

// Validation formulaire modification
const formModif = document.getElementById('formModifierPatient');
if (formModif) {
    formModif.addEventListener('submit', function(e) {
        const phone = document.getElementById('edit_telephone').value;
        const email = document.getElementById('edit_email').value;
        if (!validatePhone(phone)) {
            e.preventDefault();
            showToast("Numéro de téléphone invalide. Format attendu : 06XXXXXXXX, 07XXXXXXXX ou 034XXXXXX.", "error");
            return;
        }
        if (!validateEmail(email)) {
            e.preventDefault();
            showToast("Adresse email invalide.", "error");
            return;
        }
    });
}

// Fonction d'ouverture du modal RDV avec pré‑remplissage
function openRdvModal(patientId, patientDisplay) {
    document.getElementById('modal_id_patient').value = patientId;
    document.getElementById('modalPatientSearch').value = patientDisplay;
    const today = new Date().toISOString().slice(0,10);
    document.getElementById('modal_date_rdv').value = today;
    document.getElementById('modalRdv').style.display = 'flex';
}

// Recherche dans le tableau des patients (filtre)
const searchInput = document.getElementById('patientSearch');
const table = document.getElementById('patientsTable');
if (searchInput && table) {
    const rows = table.getElementsByTagName('tr');
    searchInput.addEventListener('keyup', function() {
        const filter = this.value.toLowerCase();
        for (let i = 1; i < rows.length; i++) {
            const text = rows[i].innerText.toLowerCase();
            rows[i].style.display = text.includes(filter) ? '' : 'none';
        }
    });
}

// Gestion du modal RDV : récupération de l'ID patient depuis le datalist
const modalPatientSearch = document.getElementById('modalPatientSearch');
const modalIdHidden = document.getElementById('modal_id_patient');
const datalist = document.getElementById('patientsDatalist');
if (modalPatientSearch && datalist) {
    modalPatientSearch.addEventListener('input', function() {
        const value = this.value;
        let found = false;
        for (let i = 0; i < datalist.options.length; i++) {
            if (datalist.options[i].value === value) {
                modalIdHidden.value = value;
                found = true;
                break;
            }
        }
        if (!found) modalIdHidden.value = '';
    });
}

// Validation avant envoi du formulaire RDV
const formRdv = document.getElementById('formRdvModal');
if (formRdv) {
    formRdv.addEventListener('submit', function(e) {
        if (!modalIdHidden.value) {
            e.preventDefault();
            showToast("Veuillez sélectionner un patient valide dans la liste.", "error");
        }
    });
}

// Custom select pour le type de consultation
const modalCustomSelect = document.getElementById('modalCustomSelectType');
if (modalCustomSelect) {
    const modalTrigger = modalCustomSelect.querySelector('.select-trigger');
    const modalOptionsDiv = modalCustomSelect.querySelector('.select-options');
    const modalHiddenType = document.getElementById('modal_type_consultation');

    modalTrigger.addEventListener('click', () => {
        modalCustomSelect.classList.toggle('open');
        modalOptionsDiv.style.display = modalCustomSelect.classList.contains('open') ? 'block' : 'none';
    });

    modalOptionsDiv.querySelectorAll('div').forEach(opt => {
        opt.addEventListener('click', () => {
            const value = opt.dataset.value;
            const label = opt.textContent;
            modalTrigger.querySelector('span').textContent = label;
            modalHiddenType.value = value;
            modalOptionsDiv.style.display = 'none';
            modalCustomSelect.classList.remove('open');
        });
    });

    document.addEventListener('click', (e) => {
        if (!modalCustomSelect.contains(e.target)) {
            modalOptionsDiv.style.display = 'none';
            modalCustomSelect.classList.remove('open');
        }
    });
}

// Conversion des dates (saisie libre)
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