<?php
$titre_page = 'Statistiques';

// Chart.js d'abord, puis notre script (le footer les charge dans cet ordre)
$scripts = [
    'https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js',
    '/assets/js/statistiques.js',
];

require dirname(__DIR__) . '/partials/header.php';
?>

<div class="container py-xl">

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h1 style="color:var(--color-primary);">Tableau de bord</h1>
        <div class="d-flex gap-2">
            <button type="button" id="btn-actualiser" class="btn btn-outline btn-sm">
                ↻ Actualiser
            </button>
        </div>
    </div>

    <p class="text-muted mb-4" style="font-size:var(--font-size-sm);">
        Popularité des menus : nombre de commandes <strong>hors annulées</strong>.
        Les données proviennent de la base MongoDB.
    </p>

    <!-- Message d'état : chargement, erreur ou absence de données -->
    <div id="stats-message" class="alerte alerte-info" role="status">
        Chargement des statistiques…
    </div>

    <div class="card mb-4" id="stats-carte" hidden>
        <div class="card-body">
            <div style="position:relative; height:360px;">
                <canvas id="graphique-commandes" aria-label="Nombre de commandes par menu" role="img"></canvas>
            </div>
        </div>
    </div>

    <div class="table-responsive" id="stats-tableau-conteneur" hidden>
        <table class="table table-hover align-middle">
            <thead style="background:var(--color-primary);color:#fff;">
                <tr>
                    <th>Menu</th>
                    <th class="text-end">Commandes</th>
                    <th class="text-end">Annulées</th>
                    <th class="text-end">Note moyenne</th>
                </tr>
            </thead>
            <tbody id="stats-tableau"></tbody>
        </table>
    </div>

</div>

</main>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>