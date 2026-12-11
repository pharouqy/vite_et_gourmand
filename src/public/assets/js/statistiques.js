/**
 * statistiques.js — Tableau de bord administrateur (US-4.6)
 * Récupère /api/admin/stats-menus (données MongoDB) et dessine le graphique.
 * Aucun script dans la page : tout est ici, ce qui respecte la CSP.
 */
document.addEventListener('DOMContentLoaded', () => {

    const message   = document.getElementById('stats-message');
    const carte     = document.getElementById('stats-carte');
    const tableauC  = document.getElementById('stats-tableau-conteneur');
    const tbody     = document.getElementById('stats-tableau');
    const canvas    = document.getElementById('graphique-commandes');
    const bouton    = document.getElementById('btn-actualiser');

    // Cette page n'a de sens que si tous les éléments sont présents
    if (!message || !carte || !canvas || !tbody) return;

    let graphique = null;   // l'instance Chart.js courante

    // ── Messages d'état ──────────────────────────────────────────────
    function afficherMessage(texte, type) {
        message.textContent = texte;
        message.className   = 'alerte alerte-' + type;
        message.hidden      = false;
        carte.hidden        = true;
        tableauC.hidden     = true;
    }

    // ── Graphique : une barre par menu ───────────────────────────────
    function dessinerGraphique(menus) {
        // Détruire l'ancien graphique, sinon Chart.js empile les canevas
        if (graphique) graphique.destroy();

        graphique = new Chart(canvas, {
            type: 'bar',
            data: {
                labels: menus.map(m => m.titre),
                datasets: [{
                    label: 'Commandes (hors annulées)',
                    data: menus.map(m => m.commandes_valides),
                    backgroundColor: '#4F345A',
                    borderRadius: 6,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 },   // uniquement des entiers
                        title: { display: true, text: 'Nombre de commandes' },
                    },
                },
            },
        });
    }

    // ── Tableau récapitulatif ────────────────────────────────────────
    function remplirTableau(menus) {
        tbody.replaceChildren();   // vide le tableau

        menus.forEach(m => {
            const ligne = document.createElement('tr');

            const cellules = [
                [m.titre, ''],
                [String(m.commandes_valides), 'text-end'],
                [String(m.commandes_annulees), 'text-end'],
                [m.total_avis > 0 ? m.note_moyenne.toFixed(1) + ' / 5' : '—', 'text-end'],
            ];

            cellules.forEach(([texte, classe]) => {
                const td = document.createElement('td');
                td.textContent = texte;   // textContent : aucun HTML interprété
                if (classe) td.className = classe;
                ligne.appendChild(td);
            });

            tbody.appendChild(ligne);
        });
    }

    // ── Chargement des données ───────────────────────────────────────
    async function charger() {
        afficherMessage('Chargement des statistiques…', 'info');

        try {
            const reponse = await fetch('/api/admin/stats-menus', {
                headers: { 'Accept': 'application/json' },
            });

            // Un refus d'accès ou une panne répond en JSON avec un message
            const donnees = await reponse.json();

            if (!reponse.ok || !donnees.success) {
                afficherMessage(donnees.message || 'Statistiques indisponibles.', 'danger');
                return;
            }

            if (donnees.menus.length === 0) {
                afficherMessage(
                    'Aucune donnée pour le moment. Les statistiques apparaîtront dès la première synchronisation.',
                    'info'
                );
                return;
            }

            message.hidden  = true;
            carte.hidden    = false;
            tableauC.hidden = false;

            dessinerGraphique(donnees.menus);
            remplirTableau(donnees.menus);

        } catch (erreur) {
            console.error('[Statistiques]', erreur);
            afficherMessage('Impossible de charger les statistiques. Réessayez.', 'danger');
        }
    }

    if (bouton) bouton.addEventListener('click', charger);

    charger();
});