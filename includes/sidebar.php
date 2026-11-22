<aside class="sidebar">
    <div class="sidebar-logo">
        <i class="fa-solid fa-notes-medical" style="color: #38bdf8;"></i> DEVFLOW
    </div>
    
    <ul class="nav-menu">
        <li><a href="index.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>"><i class="fa-solid fa-border-all"></i> Dashboard</a></li>
        <li><a href="patients.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'patients.php' ? 'active' : '' ?>"><i class="fa-solid fa-user-injured"></i> Patients</a></li>
        <li><a href="rendezvous.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'rendezvous.php' ? 'active' : '' ?>"><i class="fa-regular fa-calendar-plus"></i> Nouveau RDV</a></li>
        <li><a href="calendrier.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'calendrier.php' ? 'active' : '' ?>"><i class="fa-regular fa-calendar"></i> Calendrier</a></li>
        <li><a href="absences.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'absences.php' ? 'active' : '' ?>"><i class="fa-solid fa-calendar-times"></i> Absences</a></li>        
        <?php if (isset($_SESSION['role']) && ($_SESSION['role'] == 'Medecin' || $_SESSION['role'] == 'Admin')): ?>
            <li><a href="assistants.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'assistants.php' ? 'active' : '' ?>"><i class="fa-solid fa-user-doctor"></i> Équipe / Cabinet</a></li>
            <li><a href="statistiques.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'statistiques.php' ? 'active' : '' ?>"><i class="fa-solid fa-chart-line"></i> Statistiques</a></li>
        <?php endif; ?>
        <li><a href="patient_portal.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'patient_portal.php' ? 'active' : '' ?>"><i class="fa-solid fa-mobile-screen-button"></i> Espace Patient</a></li>
        <li><a href="api-docs.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'api-docs.php' ? 'active' : '' ?>"><i class="fa-solid fa-code"></i> API Docs</a></li>
        <li><a href="health.php" target="_blank" class="nav-item"><i class="fa-solid fa-heart-pulse"></i> Healthcheck</a></li>
    </ul>

    <ul class="nav-menu" style="padding-bottom: 20px; margin-top: auto;">
        <li><a href="logout.php" class="nav-item"><i class="fa-solid fa-arrow-right-from-bracket"></i> Déconnexion</a></li>
    </ul>
</aside>
