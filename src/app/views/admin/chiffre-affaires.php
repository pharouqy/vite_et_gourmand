<?php
$titre_page = 'Chiffre d\'affaires';
require dirname(__DIR__) . '/partials/header.php';
?>

<div class="container py-xl">

    <h1 class="mb-2" style="color:var(--color-primary);">Chiffre d'affaires</h1>
    <p class="text-muted mb-4" style="font-size:var(--font-size-sm);">
        Montant total des commandes (menu + livraison), <strong>hors commandes
            annulées</strong>. La période porte sur la <strong>date de prestation</strong>.
    </p>

    <!-- ── Filtres ────────────────────────────────────────────────── -->
    <form action="/admin/chiffre-affaires" method="GET" class="filtres-container">
        <div class="row g-3 align-items-end">

            <div class="col-md-4">
                <div class="filtre-group">
                    <label for="menu_id">Menu</label>
                    <select id="menu_id" name="menu_id">
                        <option value="">Tous les menus</option>
                        <?php foreach ($menus as $m): ?>
                            <option value="<?= (int) $m['menu_id'] ?>" <?= (int) $m['menu_id'] === $filtre_menu ? 'selected' : '' ?>>
                                <?= e($m['titre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="col-sm-6 col-md-2">
                <div class="filtre-group">
                    <label for="debut">Du</label>
                    <input type="date" id="debut" name="debut" value="<?= e($filtre_debut) ?>">
                </div>
            </div>

            <div class="col-sm-6 col-md-2">
                <div class="filtre-group">
                    <label for="fin">Au</label>
                    <input type="date" id="fin" name="fin" value="<?= e($filtre_fin) ?>">
                </div>
            </div>

            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Filtrer</button>
                <a href="/admin/chiffre-affaires" class="btn btn-outline">
                    Réinitialiser
                </a>
            </div>

        </div>
    </form>

    <!-- ── Avertissements sur les filtres ignorés ─────────────────── -->
    <?php foreach ($erreurs as $erreur): ?>
        <div class="alerte alerte-danger"><?= e($erreur) ?></div>
    <?php endforeach; ?>

    <?php if ($total_commandes === 0): ?>
        <div class="alerte alerte-info">
            Aucune commande valide pour cette sélection.
        </div>
    <?php endif; ?>

    <!-- ── Tableau de synthèse ────────────────────────────────────── -->
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead style="background:var(--color-primary);color:#fff;">
                <tr>
                    <th>Menu</th>
                    <th class="text-end">Commandes</th>
                    <th class="text-end">Chiffre d'affaires</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lignes as $l): ?>
                    <tr style="<?= $l['nb_commandes'] === 0 ? 'opacity:.55;' : '' ?>">
                        <td><strong><?= e($l['titre']) ?></strong></td>
                        <td class="text-end"><?= (int) $l['nb_commandes'] ?></td>
                        <td class="text-end"><?= prix_format($l['ca']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr style="font-weight:700; background:#f3eef7;">
                    <td>Total général</td>
                    <td class="text-end"><?= (int) $total_commandes ?></td>
                    <td class="text-end card-prix"><?= prix_format($total_ca) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>

</div>

</main>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>