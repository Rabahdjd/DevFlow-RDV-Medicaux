<?php
session_start();
$isLogged = isset($_SESSION['id_utilisateur']);
$userRole = $_SESSION['role'] ?? '';
$userName = trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? ''));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#059669">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="manifest" href="manifest.json">
    <link rel="icon" type="image/png" href="images/logo.png">
    <title>Espace Patient - Cabinet Médical</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        body {
            display: flex;
            min-height: 100vh;
            background-color: #f4f7fe;
            color: #2b3674;
            -webkit-font-smoothing: antialiased;
        }

        /* Sidebar émeraude fidèle au thème Cabinet Médical (global.css) */
        .sidebar {
            width: 250px;
            background: linear-gradient(180deg, #059669 0%, #047857 100%);
            color: white;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            box-shadow: 2px 0 12px rgba(5, 150, 105, 0.08);
        }
        .sidebar-logo {
            padding: 25px 20px;
            font-size: 1.2rem;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 12px;
            letter-spacing: 0.02em;
        }
        .sidebar-logo i {
            background: white;
            color: #059669;
            padding: 8px;
            border-radius: 10px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        }
        .nav-menu {
            list-style: none;
            padding: 10px 0;
            flex: 1;
        }
        .nav-item {
            padding: 13px 24px;
            display: flex;
            align-items: center;
            gap: 14px;
            color: #d1fae5;
            text-decoration: none;
            font-weight: 500;
            border-radius: 0 10px 10px 0;
            margin-right: 12px;
            transition: all 0.2s ease;
            cursor: pointer;
            border: none;
            background: transparent;
            width: calc(100% - 12px);
            text-align: left;
            font-size: 1rem;
        }
        .nav-item:hover,
        .nav-item.active {
            background-color: rgba(255, 255, 255, 0.14);
            color: white;
            border-left: 4px solid white;
        }

        .main-area {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }
        .topbar {
            padding: 20px 30px;
            background-color: #f4f7fe;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e2e8f0;
            gap: 15px;
            flex-wrap: wrap;
        }
        .topbar h2 {
            color: #2b3674;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .topbar-right {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .profile-pill {
            display: flex;
            align-items: center;
            gap: 10px;
            background-color: white;
            padding: 8px 15px;
            border-radius: 40px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            color: #2b3674;
            font-weight: 600;
            font-size: 0.9rem;
        }
        .profile-pill i { color: #10b981; }

        .page-content {
            padding: 25px 30px 40px;
            flex: 1;
            overflow-y: auto;
        }

        .search-card {
            background: white;
            border-radius: 16px;
            padding: 22px 25px;
            border: 1px solid #eef2f7;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
            margin-bottom: 25px;
        }
        .search-card h3 {
            color: #2b3674;
            margin-bottom: 15px;
            font-size: 1.1rem;
        }
        .search-bar {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto;
            gap: 12px;
        }
        .form-control {
            width: 100%;
            padding: 11px 14px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #f8fafc;
            font-size: 0.95rem;
            color: #2b3674;
            transition: all 0.2s ease;
        }
        .form-control:focus {
            border-color: #10b981;
            outline: none;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(16,185,129,0.14);
        }

        .btn-green {
            background: #10b981;
            color: white;
            border: none;
            padding: 11px 20px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
        }
        .btn-green:hover {
            background: #059669;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.22);
        }
        .btn-outline {
            background: white;
            border: 1px solid #e2e8f0;
            color: #2b3674;
            padding: 9px 16px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.9rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }
        .btn-outline:hover { background: #ecfdf5; border-color: #10b981; color: #059669; }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        .card {
            background: white;
            border-radius: 16px;
            padding: 22px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
            border: 1px solid #eef2f7;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 15px;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.07);
        }
        .prac-header {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #ecfdf5;
            color: #059669;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.1rem;
            border: 2px solid #10b981;
        }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.78rem;
            font-weight: 600;
        }
        .badge-green { background: #ecfdf5; color: #065f46; }
        .badge-yellow { background: #fef3c7; color: #b45309; }
        .badge-red { background: #fee2e2; color: #991b1b; }
        .badge-gray { background: #edf2f7; color: #4a5568; }

        .meta-list {
            display: flex;
            flex-direction: column;
            gap: 7px;
            font-size: 0.88rem;
            color: #718096;
        }
        .meta-list i { width: 18px; color: #10b981; }

        .rdv-actions { display: flex; gap: 10px; }
        .btn-sm {
            padding: 8px 14px;
            border-radius: 8px;
            border: none;
            font-size: 0.84rem;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }
        .btn-edit { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
        .btn-edit:hover { background: #d1fae5; }
        .btn-cancel { background: #fee2e2; color: #991b1b; }
        .btn-cancel:hover { background: #fecaca; }

        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(2px);
            align-items: center;
            justify-content: center;
            z-index: 1000;
            padding: 15px;
        }
        .modal.open { display: flex; }
        .modal-content {
            background: white;
            padding: 28px;
            border-radius: 16px;
            width: 500px;
            max-width: 100%;
            max-height: 88vh;
            overflow-y: auto;
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        .modal-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }
        .close-btn {
            background: none;
            border: none;
            font-size: 26px;
            color: #a3aed1;
            cursor: pointer;
        }
        .close-btn:hover { color: #ef4444; }
        .form-field { margin-top: 15px; }
        .form-field label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            font-size: 0.9rem;
            color: #2b3674;
        }
        .slots-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            margin: 8px 0;
        }
        .slot-btn {
            padding: 9px 4px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: #f8fafc;
            font-weight: 600;
            font-size: 0.85rem;
            color: #2b3674;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .slot-btn:hover { border-color: #10b981; color: #059669; background: #ecfdf5; }
        .slot-btn.selected {
            background: #10b981;
            color: white;
            border-color: #10b981;
        }

        .mobile-header, .mobile-nav { display: none; }

        .toast {
            position: fixed;
            bottom: 24px;
            right: 24px;
            background: #059669;
            color: white;
            padding: 12px 20px;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 500;
            display: none;
            z-index: 1200;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        }

        @media (max-width: 768px) {
            body { flex-direction: column; padding-bottom: 65px; }
            .sidebar { display: none; }
            .mobile-header {
                display: flex;
                background: #059669;
                color: white;
                padding: 14px 18px;
                justify-content: space-between;
                align-items: center;
                font-weight: 700;
            }
            .topbar { padding: 15px 18px; }
            .page-content { padding: 16px; }
            .search-bar { grid-template-columns: 1fr; }
            .slots-grid { grid-template-columns: repeat(3, 1fr); }
            .mobile-nav {
                display: flex;
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                background: white;
                border-top: 1px solid #e2e8f0;
                padding: 8px 0;
                justify-content: space-around;
                z-index: 900;
            }
            .mobile-nav button {
                background: none;
                border: none;
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 3px;
                font-size: 0.75rem;
                font-weight: 600;
                color: #718096;
                cursor: pointer;
            }
            .mobile-nav button.active { color: #059669; }
            .mobile-nav i { font-size: 1.15rem; }
            .toast { bottom: 78px; right: 16px; left: 16px; text-align: center; }
        }
    </style>
</head>
<body>

<div class="mobile-header">
    <span><i class="fa-solid fa-cloud"></i> CABINET MÉDICAL</span>
    <a href="<?= $isLogged ? 'logout.php' : 'login.php' ?>" style="color:white; text-decoration:none; font-size:0.88rem;">
        <?= $isLogged ? 'Déconnexion' : 'Connexion' ?>
    </a>
</div>

<aside class="sidebar">
    <div class="sidebar-logo"><i class="fa-solid fa-cloud"></i> CABINET</div>
    <ul class="nav-menu">
        <li>
            <button id="tabBtnSearch" class="nav-item active" onclick="switchTab('search')">
                <i class="fa-solid fa-user-doctor"></i> Praticiens
            </button>
        </li>
        <li>
            <button id="tabBtnAppointments" class="nav-item" onclick="switchTab('appointments')">
                <i class="fa-regular fa-calendar-check"></i> Mes Rendez-vous
            </button>
        </li>
        <?php if ($isLogged && $userRole !== 'Patient'): ?>
            <li><a href="index.php" class="nav-item"><i class="fa-solid fa-border-all"></i> Dashboard Cabinet</a></li>
        <?php endif; ?>
        <li><a href="api-docs.php" class="nav-item"><i class="fa-solid fa-code"></i> API Docs</a></li>
    </ul>
    <ul class="nav-menu" style="padding-bottom: 20px; flex: 0;">
        <?php if ($isLogged): ?>
            <li><a href="logout.php" class="nav-item"><i class="fa-solid fa-arrow-right-from-bracket"></i> Déconnexion</a></li>
        <?php else: ?>
            <li><a href="login.php" class="nav-item"><i class="fa-solid fa-right-to-bracket"></i> Connexion</a></li>
            <li><a href="register.php" class="nav-item"><i class="fa-solid fa-user-plus"></i> Créer un compte</a></li>
        <?php endif; ?>
    </ul>
</aside>

<main class="main-area">
    <header class="topbar">
        <h2><i class="fa-regular fa-calendar-check" style="color:#059669;"></i> Espace Patient — Prise de rendez-vous</h2>
        <div class="topbar-right">
            <button id="installPwaBtn" class="btn-outline" style="display: none;">
                <i class="fa-solid fa-download"></i> Installer l'application
            </button>
            <?php if ($isLogged): ?>
                <div class="profile-pill">
                    <i class="fa-solid fa-user-circle" style="font-size: 1.3rem;"></i>
                    <span><?= htmlspecialchars($userName) ?></span>
                </div>
            <?php else: ?>
                <a href="register.php" class="btn-outline">Inscription</a>
                <a href="login.php" class="btn-green">Connexion</a>
            <?php endif; ?>
        </div>
    </header>

    <div class="page-content">
        <div class="search-card">
            <h3>Rechercher un praticien disponible</h3>
            <div class="search-bar">
                <input type="text" id="filterQ" class="form-control" placeholder="Nom du médecin, spécialité ou ville...">
                <select id="filterSpec" class="form-control"><option value="">Toutes spécialités</option></select>
                <select id="filterVille" class="form-control"><option value="">Toutes villes</option></select>
                <button class="btn-green" onclick="loadPractitioners()">
                    <i class="fa-solid fa-magnifying-glass"></i> Rechercher
                </button>
            </div>
        </div>

        <div id="sectionSearch">
            <div id="practitionersGrid" class="grid">
                <p style="color: #718096;">Chargement des praticiens...</p>
            </div>
        </div>

        <div id="sectionAppointments" style="display: none;">
            <?php if (!$isLogged): ?>
                <div class="card" style="text-align: center; padding: 36px;">
                    <i class="fa-solid fa-lock" style="font-size: 2rem; color: #10b981; margin-bottom: 10px;"></i>
                    <h3>Connectez-vous pour consulter vos rendez-vous</h3>
                    <p style="color: #718096;">Accédez à votre historique, modifiez ou annulez vos réservations.</p>
                    <div>
                        <a href="login.php" class="btn-green">Se connecter</a>
                    </div>
                </div>
            <?php else: ?>
                <div id="appointmentsGrid" class="grid"></div>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Modale Prise / Modification de RDV -->
<div id="bookingModal" class="modal">
    <div class="modal-content">
        <div class="modal-head">
            <h3 id="modalTitle" style="color:#2b3674;">Réserver un rendez-vous</h3>
            <button class="close-btn" onclick="closeModal()">&times;</button>
        </div>
        <p id="modalPracInfo" style="color: #718096; font-size: 0.92rem; margin-bottom: 10px;"></p>

        <input type="hidden" id="modalRdvId" value="">
        <input type="hidden" id="modalPracId" value="">
        <input type="hidden" id="selectedSlot" value="">

        <div class="form-field">
            <label>Date souhaitée *</label>
            <input type="date" id="modalDate" class="form-control" min="<?= date('Y-m-d') ?>" onchange="loadSlots()">
        </div>

        <div class="form-field">
            <label>Créneaux disponibles *</label>
            <div id="slotsContainer" class="slots-grid"></div>
            <small id="slotsMessage" style="color: #718096;"></small>
        </div>

        <div class="form-field">
            <label>Type de consultation</label>
            <select id="modalType" class="form-control">
                <option value="Consultation">Consultation Standard</option>
                <option value="Contrôle / Suivi">Contrôle / Suivi</option>
                <option value="Longue durée 3 mois">Longue durée 3 mois</option>
                <option value="Longue durée 6 mois">Longue durée 6 mois</option>
                <option value="Urgence">Urgence</option>
            </select>
        </div>

        <div class="form-field">
            <label>Motif de consultation <span style="color: #718096; font-weight: normal;">(optionnel)</span></label>
            <input type="text" id="modalMotif" class="form-control" placeholder="Ex: Renouvellement ordonnance">
        </div>

        <button class="btn-green" style="width:100%; margin-top:20px;" onclick="submitAppointment()">
            <i class="fa-solid fa-check"></i> Confirmer le rendez-vous
        </button>
    </div>
</div>

<!-- Navigation mobile -->
<nav class="mobile-nav">
    <button id="mobBtnSearch" class="active" onclick="switchTab('search')">
        <i class="fa-solid fa-user-doctor"></i><span>Praticiens</span>
    </button>
    <button id="mobBtnAppointments" onclick="switchTab('appointments')">
        <i class="fa-regular fa-calendar-check"></i><span>Mes RDV</span>
    </button>
    <button onclick="window.location.href='<?= $isLogged ? 'logout.php' : 'login.php' ?>'">
        <i class="fa-solid fa-<?= $isLogged ? 'right-from-bracket' : 'right-to-bracket' ?>"></i>
        <span><?= $isLogged ? 'Déconnexion' : 'Connexion' ?></span>
    </button>
</nav>

<div id="toast" class="toast"></div>

<script>
    const isLogged = <?= $isLogged ? 'true' : 'false' ?>;
    let deferredPrompt = null;

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('sw.js').catch(() => {});
    }

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        const btn = document.getElementById('installPwaBtn');
        btn.style.display = 'inline-flex';
        btn.onclick = async () => {
            deferredPrompt.prompt();
            await deferredPrompt.userChoice;
            deferredPrompt = null;
            btn.style.display = 'none';
        };
    });

    function showToast(msg, isError = false) {
        const t = document.getElementById('toast');
        t.textContent = msg;
        t.style.background = isError ? '#991b1b' : '#059669';
        t.style.display = 'block';
        setTimeout(() => { t.style.display = 'none'; }, 3500);
    }

    function switchTab(tab) {
        document.getElementById('sectionSearch').style.display = tab === 'search' ? 'block' : 'none';
        document.getElementById('sectionAppointments').style.display = tab === 'appointments' ? 'block' : 'none';
        document.getElementById('tabBtnSearch').classList.toggle('active', tab === 'search');
        document.getElementById('tabBtnAppointments').classList.toggle('active', tab === 'appointments');
        document.getElementById('mobBtnSearch').classList.toggle('active', tab === 'search');
        document.getElementById('mobBtnAppointments').classList.toggle('active', tab === 'appointments');
        if (tab === 'appointments' && isLogged) {
            loadAppointments();
        }
    }

    async function loadPractitioners() {
        const q = encodeURIComponent(document.getElementById('filterQ').value);
        const spec = encodeURIComponent(document.getElementById('filterSpec').value);
        const ville = encodeURIComponent(document.getElementById('filterVille').value);

        const res = await fetch(`api/v1/practitioners.php?q=${q}&specialite=${spec}&ville=${ville}`);
        const data = await res.json();

        const specSelect = document.getElementById('filterSpec');
        if (specSelect.options.length <= 1 && data.filters) {
            data.filters.specialites.forEach(s => {
                specSelect.innerHTML += `<option value="${s}">${s}</option>`;
            });
            data.filters.villes.forEach(v => {
                document.getElementById('filterVille').innerHTML += `<option value="${v}">${v}</option>`;
            });
        }

        const grid = document.getElementById('practitionersGrid');
        if (!data.practitioners || data.practitioners.length === 0) {
            grid.innerHTML = '<div class="card"><p>Aucun praticien trouvé.</p></div>';
            return;
        }

        grid.innerHTML = data.practitioners.map(p => `
            <div class="card">
                <div>
                    <div class="prac-header">
                        <div class="avatar">Dr</div>
                        <div>
                            <h3 style="font-size:1.05rem; color:#2b3674;">Dr. ${p.prenom} ${p.nom}</h3>
                            <span class="badge badge-green">${p.specialite || 'Médecine Générale'}</span>
                        </div>
                    </div>
                    <div class="meta-list" style="margin-top:12px;">
                        <div><i class="fa-solid fa-location-dot"></i> ${p.adresse || ''} (${p.ville || 'Béjaïa'})</div>
                        <div><i class="fa-solid fa-money-bill-wave"></i> Tarif : <strong>${p.tarif ? p.tarif + ' DA' : '2000 DA'}</strong></div>
                        <div><i class="fa-regular fa-clock"></i> Durée : ${p.duree_consultation} min</div>
                    </div>
                </div>
                <button class="btn-green" style="width:100%;" onclick="openBooking(${p.id_utilisateur}, 'Dr. ${p.prenom} ${p.nom} — ${p.specialite || ''}')">
                    <i class="fa-regular fa-calendar-plus"></i> Prendre rendez-vous
                </button>
            </div>
        `).join('');
    }

    function openBooking(pracId, pracLabel, rdvId = '', existingDate = '', existingType = 'Consultation', existingMotif = '') {
        if (!isLogged) {
            showToast('Veuillez vous connecter pour réserver.', true);
            setTimeout(() => { window.location.href = 'login.php'; }, 1000);
            return;
        }
        document.getElementById('modalRdvId').value = rdvId;
        document.getElementById('modalPracId').value = pracId;
        document.getElementById('modalPracInfo').textContent = pracLabel;
        document.getElementById('modalTitle').textContent = rdvId ? 'Modifier le rendez-vous' : 'Réserver un rendez-vous';
        document.getElementById('modalDate').value = existingDate || new Date().toISOString().split('T')[0];
        document.getElementById('modalType').value = existingType;
        document.getElementById('modalMotif').value = existingMotif || '';
        document.getElementById('selectedSlot').value = '';
        document.getElementById('bookingModal').classList.add('open');
        loadSlots();
    }

    function closeModal() {
        document.getElementById('bookingModal').classList.remove('open');
    }

    async function loadSlots() {
        const pracId = document.getElementById('modalPracId').value;
        const dateVal = document.getElementById('modalDate').value;
        const container = document.getElementById('slotsContainer');
        const msg = document.getElementById('slotsMessage');
        document.getElementById('selectedSlot').value = '';

        container.innerHTML = '';
        msg.textContent = 'Recherche des créneaux libres...';

        const res = await fetch(`api/v1/slots.php?practitioner_id=${pracId}&date=${dateVal}`);
        const data = await res.json();

        if (!data.available) {
            msg.textContent = data.reason || 'Aucun créneau disponible.';
            return;
        }
        if (!data.slots || data.slots.length === 0) {
            msg.textContent = 'Tous les créneaux sont complets pour cette date.';
            return;
        }

        msg.textContent = `${data.slots.length} créneau(x) libre(s)`;
        container.innerHTML = data.slots.map(s => `
            <button type="button" class="slot-btn" onclick="selectSlot(this, '${s}')">${s}</button>
        `).join('');
    }

    function selectSlot(btn, slot) {
        document.querySelectorAll('.slot-btn').forEach(b => b.classList.remove('selected'));
        btn.classList.add('selected');
        document.getElementById('selectedSlot').value = slot;
    }

    async function submitAppointment() {
        const rdvId = document.getElementById('modalRdvId').value;
        const pracId = document.getElementById('modalPracId').value;
        const dateVal = document.getElementById('modalDate').value;
        const heureVal = document.getElementById('selectedSlot').value;
        const typeVal = document.getElementById('modalType').value;
        const motifVal = document.getElementById('modalMotif').value;

        if (!heureVal) {
            showToast('Veuillez sélectionner un créneau horaire.', true);
            return;
        }

        const method = rdvId ? 'PATCH' : 'POST';
        const payload = rdvId
            ? { id_rdv: parseInt(rdvId), date_rdv: dateVal, heure_rdv: heureVal, type_rdv: typeVal, motif: motifVal }
            : { practitioner_id: parseInt(pracId), date_rdv: dateVal, heure_rdv: heureVal, type_rdv: typeVal, motif: motifVal };

        const res = await fetch('api/v1/appointments.php', {
            method,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();

        if (data.success) {
            showToast(data.message || 'Rendez-vous enregistré !');
            closeModal();
            switchTab('appointments');
        } else {
            showToast(data.error || 'Erreur lors de la réservation.', true);
        }
    }

    async function loadAppointments() {
        const grid = document.getElementById('appointmentsGrid');
        grid.innerHTML = '<p style="color: #718096;">Chargement...</p>';

        const res = await fetch('api/v1/appointments.php');
        const data = await res.json();

        if (!data.appointments || data.appointments.length === 0) {
            grid.innerHTML = '<div class="card"><p>Aucun rendez-vous enregistré.</p></div>';
            return;
        }

        const badgeMap = {
            'attente': 'badge-green',
            'consultation': 'badge-yellow',
            'termine': 'badge-gray',
            'annule': 'badge-red',
            'absent': 'badge-red'
        };

        grid.innerHTML = data.appointments.map(a => `
            <div class="card">
                <div style="display:flex; justify-content:space-between; align-items:start;">
                    <div>
                        <h4 style="font-size:1rem; color:#2b3674;">Dr. ${a.praticien_prenom} ${a.praticien_nom}</h4>
                        <small style="color:#718096;">${a.specialite || 'Consultation'}</small>
                    </div>
                    <span class="badge ${badgeMap[a.statut_consultation] || 'badge-green'}">${a.statut_consultation}</span>
                </div>
                <div class="meta-list">
                    <div><i class="fa-regular fa-calendar"></i> <strong>${a.date_rdv}</strong> à <strong>${a.heure_rdv || '09:00'}</strong> (Jeton #${a.numero_jeton})</div>
                    <div><i class="fa-solid fa-stethoscope"></i> ${a.type_rdv}</div>
                    <div><i class="fa-regular fa-note-sticky"></i> Motif : ${a.motif ? a.motif : '<em>Aucun motif</em>'}</div>
                </div>
                ${a.statut_consultation === 'attente' ? `
                    <div class="rdv-actions">
                        <button class="btn-sm btn-edit" onclick="openBooking(${a.id_praticien}, 'Dr. ${a.praticien_prenom} ${a.praticien_nom}', ${a.id_rdv}, '${a.date_rdv}', '${a.type_rdv}', '${(a.motif || '').replace(/'/g, "\\'")}')">
                            <i class="fa-regular fa-pen-to-square"></i> Modifier
                        </button>
                        <button class="btn-sm btn-cancel" onclick="cancelAppointment(${a.id_rdv})">
                            <i class="fa-solid fa-xmark"></i> Annuler
                        </button>
                    </div>
                ` : ''}
            </div>
        `).join('');
    }

    async function cancelAppointment(idRdv) {
        if (!confirm('Confirmer l\'annulation de ce rendez-vous ?')) return;
        const res = await fetch(`api/v1/appointments.php?id_rdv=${idRdv}`, { method: 'DELETE' });
        const data = await res.json();
        if (data.success) {
            showToast(data.message || 'Rendez-vous annulé.');
            loadAppointments();
        } else {
            showToast(data.error || 'Annulation impossible.', true);
        }
    }

    loadPractitioners();
</script>
</body>
</html>
