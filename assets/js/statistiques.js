document.addEventListener('DOMContentLoaded', function() {
    console.log('Statistiques : chargement des graphiques...');

    if (typeof Chart === 'undefined') {
        console.error('Chart.js n\'est pas chargé !');
        return;
    }

    if (!window.statistiquesData) {
        console.error('Données statistiques non trouvées');
        return;
    }

    // Récupérer les canvas
    const canvas1 = document.getElementById('rdvParMoisChart');
    const canvas2 = document.getElementById('rdvParTypeChart');
    const canvas3 = document.getElementById('patientsParMoisChart');

    if (canvas1) {
        try {
            new Chart(canvas1, {
                type: 'line',
                data: {
                    labels: window.statistiquesData.rdvParMois.labels,
                    datasets: [{
                        label: 'Nombre de rendez-vous',
                        data: window.statistiquesData.rdvParMois.data,
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        tension: 0.3,
                        fill: true
                    }]
                },
                options: { responsive: true, maintainAspectRatio: true }
            });
            console.log('Graphique RDV par mois OK');
        } catch(e) { console.error(e); }
    }

    if (canvas2) {
        try {
            new Chart(canvas2, {
                type: 'pie',
                data: {
                    labels: window.statistiquesData.rdvParType.labels,
                    datasets: [{
                        data: window.statistiquesData.rdvParType.data,
                        backgroundColor: ['#10b981', '#3b82f6', '#8b5cf6', '#f59e0b', '#ef4444']
                    }]
                },
                options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
            });
            console.log('Graphique RDV par type OK');
        } catch(e) { console.error(e); }
    }

    if (canvas3) {
        try {
            new Chart(canvas3, {
                type: 'line',
                data: {
                    labels: window.statistiquesData.patientsParMois.labels,
                    datasets: [{
                        label: 'Nouveaux patients',
                        data: window.statistiquesData.patientsParMois.data,
                        borderColor: '#f59e0b',
                        backgroundColor: 'rgba(245, 158, 11, 0.1)',
                        tension: 0.3,
                        fill: true
                    }]
                },
                options: { responsive: true, maintainAspectRatio: true }
            });
            console.log('Graphique nouveaux patients OK');
        } catch(e) { console.error(e); }
    }
});