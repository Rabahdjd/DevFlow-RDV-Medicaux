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
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#0f172a">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="manifest" href="manifest.json">
    <link rel="icon" type="image/png" href="images/logo.png">
    <title>DevFlow Santé — Portail Patient (Web & Mobile PWA)</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --bg: #f1f5f9;
            --card: #ffffff;
            --primary: #0ea5e9;
            --primary-dark: #0284c7;
            --navy: #0f172a;
            --text: #1e293b;
            --muted: #64748b;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --border: #e2e8f0;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; }
        body { background: var(--bg); color: var(--text); padding-bottom: 80px; }

        .topbar {
            background: var(--navy);
            color: #fff;
            padding: 14px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 50;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.2);
        }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 700; font-size: 1.1rem; }
        .brand i { color: var(--primary); font-size: 1.3rem; }
        .top-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .btn-pill {
            border: none; border-radius: 999px; padding: 8px 14px; font-size: 0.85rem;
            font-weight: 600; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;
            transition: all 0.2s;
        }
        .btn-pwa { background: rgba(56, 189, 248, 0.18); color: #38bdf8; border: 1px solid rgba(56,189,248,0.4); }
        .btn-pwa:hover { background: var(--primary); color: #fff; }
        .btn-light { background: #fff; color: var(--navy); }
        .btn-outline { background: transparent; color: #cbd5e1; border: 1px solid #475569; }
        .btn-outline:hover { border-color: #fff; color: #fff; }

        .container { max-width: 1120px; margin: 24px auto; padding: 0 16px; }

        .hero {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
            color: #fff;
            border-radius: 16px;
            padding: 26px;
            margin-bottom: 24px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.15);
        }
        .hero h1 { font-size: 1.55rem; margin-bottom: 6px; }
        .hero p { color: #cbd5e1; font-size: 0.95rem; margin-bottom: 18px; }

        .search-bar {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto;
            gap: 10px;
        }
        .search-bar input, .search-bar select {
            padding: 11px 14px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.2);
            background: rgba(255,255,255,0.96); font-size: 0.92rem; color: var(--text);
        }
        .btn-search {
            background: var(--primary); color: #fff; border: none; border-radius: 10px;
            padding: 11px 20px; font-weight: 600; cursor: pointer;
        }
        .btn-search:hover { background: var(--primary-dark); }

        .tabs {
            display: flex; gap: 10px; margin-bottom: 20px; border-bottom: 2px solid var(--border); padding-bottom: 10px;
        }
        .tab-btn {
            background: transparent; border: none; padding: 9px 16px; border-radius: 10px;
            font-weight: 600; color: var(--muted); cursor: pointer; display: inline-flex; align-items: center; gap: 8px;
        }
        .tab-btn.active { background: var(--primary); color: #fff; }

        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(310px, 1fr)); gap: 16px; }
        .card {
            background: var(--card); border-radius: 14px; padding: 18px;
            border: 1px solid var(--border); box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
            display: flex; flex-direction: column; justify-content: space-between;
        }
        .prac-header { display: flex; gap: 14px; align-items: center; margin-bottom: 12px; }
        .avatar {
            width: 52px; height: 52px; border-radius: 14px; background: #e0f2fe; color: var(--primary-dark);
            display: flex; align-items: center; justify-content: center; font-size: 1.4rem; font-weight: 700;
        }
        .badge {
            display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 0.76rem; font-weight: 600;
        }
        .badge-blue { background: #e0f2fe; color: #0369a1; }
        .badge-green { background: #dcfce7; color: #15803d; }
        .badge-yellow { background: #fef3c7; color: #b45309; }
        .badge-red { background: #fee2e2; color: #b91c1c; }

        .meta-list { font-size: 0.88rem; color: var(--muted); display: flex; flex-direction: column; gap: 6px; margin-bottom: 14px; }
        .meta-list i { width: 18px; color: var(--primary); }

        .btn-primary {
            width: 100%; background: var(--navy); color: #fff; border: none; padding: 10px;
            border-radius: 10px; font-weight: 600; cursor: pointer; transition: 0.2s;
        }
        .btn-primary:hover { background: var(--primary-dark); }

        .modal {
            display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55);
            z-index: 100; align-items: center; justify-content: center; padding: 16px;
        }
        .modal.open { display: flex; }
        .modal-box {
            background: #fff; border-radius: 16px; width: 100%; max-width: 500px;
            padding: 24px; box-shadow: 0 20px 40px rgba(0,0,0,0.2); max-height: 90vh; overflow-y: auto;
        }
        .modal-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .close-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--muted); }

        .slots-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin: 12px 0; }
        .slot-btn {
            padding: 8px 4px; border: 1px solid var(--border); border-radius: 8px; background: #f8fafc;
            font-weight: 600; font-size: 0.86rem; cursor: pointer; text-align: center;
        }
        .slot-btn:hover { border-color: var(--primary); color: var(--primary-dark); }
        .slot-btn.selected { background: var(--primary); color: #fff; border-color: var(--primary); }

        .form-field { margin-bottom: 14px; }
        .form-field label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px; color: var(--text); }
        .form-field input, .form-field select {
            width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 0.92rem;
        }

        .rdv-card { display: flex; flex-direction: column; gap: 10px; }
        .rdv-actions { display: flex; gap: 8px; margin-top: 6px; }
        .btn-sm { padding: 7px 12px; border-radius: 8px; border: none; font-size: 0.82rem; font-weight: 600; cursor: pointer; }
        .btn-edit { background: #e0f2fe; color: #0369a1; }
        .btn-cancel { background: #fee2e2; color: #b91c1c; }

        .mobile-nav {
            display: none; position: fixed; bottom: 0; left: 0; right: 0; background: #fff;
            border-top: 1px solid var(--border); padding: 8px 0; justify-content: space-around; z-index: 60;
        }
        .mobile-nav button {
            background: none; border: none; display: flex; flex-direction: column; align-items: center;
            gap: 3px; font-size: 0.72rem; color: var(--muted); font-weight: 600; cursor: pointer;
        }
        .mobile-nav button.active { color: var(--primary-dark); }
        .mobile-nav i { font-size: 1.15rem; }

        .toast {
            position: fixed; bottom: 90px; right: 20px; background: var(--navy); color: #fff;
            padding: 12px 18px; border-radius: 10px; font-size: 0.9rem; display: none; z-index: 200;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }

        @media (max-width: 768px) {
            .search-bar { grid-template-columns: 1fr; }
            .tabs { display: none; }
            .mobile-nav { display: flex; }
            .slots-grid { grid-template-columns: repeat(3, 1fr); }
        }
    </style>
</head>
<body>

<header class="topbar">
    <div class="brand">
        <i class="fa-solid fa-heart-pulse"></i>
        <span>DevFlow Santé</span>
    </div>
    <div class="top-actions">
        <button id="installPwaBtn" class="btn-pill btn-pwa" style="display: none;">
            <i class="fa-solid fa-download"></i> Installer App Mobile
        </button>
        <?php if ($isLogged): ?>
            <span style="font-size: 0.85rem; color: #cbd5e1;">
                <i class="fa-regular fa-user"></i> <?= htmlspecialchars($userName) ?> (<?= htmlspecialchars($userRole) ?>)
            </span>
            <?php if ($userRole !== 'Patient'): ?>
                <a href="index.php" class="btn-pill btn-light"><i class="fa-solid fa-gauge"></i> Tableau Cabinet</a>
            <?php endif; ?>
            <a href="logout.php" class="btn-pill btn-outline"><i class="fa-solid fa-right-from-bracket"></i></a>
        <?php else: ?>
            <a href="register.php" class="btn-pill btn-outline">Inscription Patient</a>
            <a href="login.php" class="btn-pill btn-light">Connexion</a>
        <?php endif; ?>
    </div>
</header>

<div class="container">
    <section class="hero">
        <h1>Prenez rendez-vous avec votre praticien</h1>
        <p>Recherchez un médecin par spécialité ou ville et choisissez un créneau disponible.</p>
        <div class="search-bar">
            <input type="text" id="filterQ" placeholder="Nom du médecin, spécialité ou ville...">
            <select id="filterSpec"><option value="">Toutes spécialités</option></select>
            <select id="filterVille"><option value="">Toutes villes</option></select>
            <button class="btn-search" onclick="loadPractitioners()"><i class="fa-solid fa-magnifying-glass"></i> Rechercher</button>
        </div>
    </section>

    <div class="tabs">
        <button class="tab-btn active" id="tabBtnSearch" onclick="switchTab('search')"><i class="fa-solid fa-user-doctor"></i> Praticiens disponibles</button>
        <button class="tab-btn" id="tabBtnAppointments" onclick="switchTab('appointments')"><i class="fa-regular fa-calendar-check"></i> Mes rendez-vous</button>
        <a href="api-docs.php" class="tab-btn" style="text-decoration:none;"><i class="fa-solid fa-code"></i> API OpenAPI</a>
    </div>

    <!-- Section Praticiens -->
    <div id="sectionSearch">
        <div id="practitionersGrid" class="grid">
            <p style="color: var(--muted);">Chargement des praticiens...</p>
        </div>
    </div>

    <!-- Section Mes Rendez-vous -->
    <div id="sectionAppointments" style="display: none;">
        <?php if (!$isLogged): ?>
            <div class="card" style="text-align: center; padding: 36px;">
                <i class="fa-solid fa-lock" style="font-size: 2rem; color: var(--primary); margin-bottom: 12px;"></i>
                <h3>Connectez-vous pour gérer vos rendez-vous</h3>
                <p style="color: var(--muted); margin: 8px 0 18px;">Accédez à votre historique, modifiez un créneau ou annulez en un clic.</p>
                <a href="login.php" class="btn-pill btn-search" style="margin: 0 auto;">Se connecter</a>
            </div>
        <?php else: ?>
            <div id="appointmentsGrid" class="grid"></div>
        <?php endif; ?>
    </div>
</div>

<!-- Modale Prise / Modification de RDV -->
<div id="bookingModal" class="modal">
    <div class="modal-box">
        <div class="modal-head">
            <h3 id="modalTitle">Réserver un rendez-vous</h3>
            <button class="close-btn" onclick="closeModal()">&times;</button>
        </div>
        <p id="modalPracInfo" style="color: var(--muted); font-size: 0.9rem; margin-bottom: 14px;"></p>

        <input type="hidden" id="modalRdvId" value="">
        <input type="hidden" id="modalPracId" value="">
        <input type="hidden" id="selectedSlot" value="">

        <div class="form-field">
            <label>Date souhaitée *</label>
            <input type="date" id="modalDate" min="<?= date('Y-m-d') ?>" onchange="loadSlots()">
        </div>

        <div class="form-field">
            <label>Créneaux disponibles *</label>
            <div id="slotsContainer" class="slots-grid"></div>
            <small id="slotsMessage" style="color: var(--muted);"></small>
        </div>

        <div class="form-field">
            <label>Type de consultation</label>
            <select id="modalType">
                <option value="Consultation">Consultation Standard</option>
                <option value="Contrôle / Suivi">Contrôle / Suivi</option>
                <option value="Longue durée 3 mois">Longue durée 3 mois</option>
                <option value="Longue durée 6 mois">Longue durée 6 mois</option>
                <option value="Urgence">Urgence</option>
            </select>
        </div>

        <div class="form-field">
            <label>Motif de consultation <span style="color: var(--muted); font-weight: normal;">(optionnel)</span></label>
            <input type="text" id="modalMotif" placeholder="Ex: Renouvellement ordonnance">
        </div>

        <button class="btn-primary" onclick="submitAppointment()"><i class="fa-solid fa-check"></i> Confirmer le rendez-vous</button>
    </div>
</div>

<!-- Barre navigation mobile (PWA) -->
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
        t.style.background = isError ? '#b91c1c' : '#0f172a';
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
            grid.innerHTML = '<div class="card"><p>Aucun praticien trouvé pour ces critères.</p></div>';
            return;
        }

        grid.innerHTML = data.practitioners.map(p => `
            <div class="card">
                <div>
                    <div class="prac-header">
                        <div class="avatar">Dr</div>
                        <div>
                            <h3 style="font-size:1.05rem;">Dr. ${p.prenom} ${p.nom}</h3>
                            <span class="badge badge-blue">${p.specialite || 'Médecine Générale'}</span>
                        </div>
                    </div>
                    <div class="meta-list">
                        <div><i class="fa-solid fa-location-dot"></i> ${p.adresse || ''} (${p.ville || 'Béjaïa'})</div>
                        <div><i class="fa-solid fa-money-bill-wave"></i> Tarif consultation : <strong>${p.tarif ? p.tarif + ' DA' : '2000 DA'}</strong></div>
                        <div><i class="fa-regular fa-clock"></i> Durée : ${p.duree_consultation} min</div>
                    </div>
                </div>
                <button class="btn-primary" onclick="openBooking(${p.id_utilisateur}, 'Dr. ${p.prenom} ${p.nom} — ${p.specialite || ''}')">
                    <i class="fa-regular fa-calendar-plus"></i> Prendre rendez-vous
                </button>
            </div>
        `).join('');
    }

    function openBooking(pracId, pracLabel, rdvId = '', existingDate = '', existingType = 'Consultation', existingMotif = '') {
        if (!isLogged) {
            showToast('Veuillez vous connecter pour réserver un créneau.', true);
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

        msg.textContent = `${data.slots.length} créneau(x) libre(s) — Cliquez pour sélectionner.`;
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
        grid.innerHTML = '<p style="color: var(--muted);">Chargement de vos rendez-vous...</p>';

        const res = await fetch('api/v1/appointments.php');
        const data = await res.json();

        if (!data.appointments || data.appointments.length === 0) {
            grid.innerHTML = '<div class="card"><p>Vous n\'avez aucun rendez-vous pour le moment.</p></div>';
            return;
        }

        const badgeMap = {
            'attente': 'badge-blue',
            'consultation': 'badge-yellow',
            'termine': 'badge-green',
            'annule': 'badge-red',
            'absent': 'badge-red'
        };

        grid.innerHTML = data.appointments.map(a => `
            <div class="card rdv-card">
                <div style="display:flex; justify-content:space-between; align-items:start;">
                    <div>
                        <h4 style="font-size:1rem;">Dr. ${a.praticien_prenom} ${a.praticien_nom}</h4>
                        <small style="color:var(--muted);">${a.specialite || 'Consultation'}</small>
                    </div>
                    <span class="badge ${badgeMap[a.statut_consultation] || 'badge-blue'}">${a.statut_consultation}</span>
                </div>
                <div class="meta-list" style="margin-bottom:0;">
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
