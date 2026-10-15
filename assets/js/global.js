// Conversion des dates (saisie JJ/MM/AAAA)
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
function initDateConversion() {
    document.querySelectorAll('input[type="date"]').forEach(input => {
        input.addEventListener('blur', () => convertDateInput(input));
        input.addEventListener('input', () => convertDateInput(input));
    });
}

// Custom select générique
function initCustomSelect(selectId, hiddenId) {
    const customSelect = document.getElementById(selectId);
    if (!customSelect) return;
    const trigger = customSelect.querySelector('.select-trigger');
    const optionsDiv = customSelect.querySelector('.select-options');
    const hidden = document.getElementById(hiddenId);
    trigger.addEventListener('click', () => {
        customSelect.classList.toggle('open');
        optionsDiv.style.display = customSelect.classList.contains('open') ? 'block' : 'none';
    });
    optionsDiv.querySelectorAll('div').forEach(opt => {
        opt.addEventListener('click', () => {
            const value = opt.dataset.value;
            const label = opt.textContent;
            trigger.querySelector('span').textContent = label;
            hidden.value = value;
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

// Profil utilisateur
function initProfilModal() {
    const userMenu = document.getElementById('userMenu');
    const modal = document.getElementById('modalProfil');
    const closeBtn = document.getElementById('closeProfilModal');
    if (userMenu && modal) {
        userMenu.addEventListener('click', () => modal.style.display = 'flex');
        if (closeBtn) closeBtn.addEventListener('click', () => modal.style.display = 'none');
    }
    const formProfil = document.getElementById('formProfil');
    if (formProfil) {
        formProfil.addEventListener('submit', function(e) {
            e.preventDefault();
            let formData = new FormData(this);
            fetch('update_profil.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.text())
            .then(res => {
                if (res === 'ok') location.reload();
                else if (res === 'email_existe') alert("Cet email est déjà utilisé.");
                else alert('Erreur mise à jour.');
            });
        });
    }
}