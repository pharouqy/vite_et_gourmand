<?php
$titre_page = 'Comptes employés';
require dirname(__DIR__) . '/partials/header.php';
?>

<div class="container py-xl">

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h1 style="color:var(--color-primary);">Comptes employés</h1>
        <a href="/admin/employes/creer" class="btn btn-primary">
            + Nouvel employé
        </a>
    </div>

    <p class="text-muted mb-4" style="font-size:var(--font-size-sm);">
        Un compte <strong>désactivé</strong> ne peut plus se connecter.
        Son historique (commandes traitées, avis modérés) est conservé, et
        le compte peut être réactivé à tout moment.
    </p>

    <?php if (empty($employes)): ?>

        <div class="text-center py-xl">
            <p style="font-size:2.5rem;">👥</p>
            <p class="text-muted">Aucun compte employé pour le moment.</p>
            <a href="/admin/employes/creer" class="btn btn-primary mt-2">
                Créer le premier compte
            </a>
        </div>

    <?php else: ?>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead style="background:var(--color-primary);color:#fff;">
                    <tr>
                        <th>Employé</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($employes as $emp): ?>
                        <?php
                        $actif = (int) $emp['actif'] === 1;
                        $nom = trim($emp['prenom'] . ' ' . $emp['nom']);
                        ?>
                        <tr style="<?= $actif ? '' : 'opacity:.65;' ?>">
                            <td><strong><?= e($nom) ?></strong></td>
                            <td><?= e($emp['email']) ?></td>
                            <td><?= e($emp['telephone']) ?></td>
                            <td>
                                <?php if ($actif): ?>
                                    <span class="badge badge-accepte">Actif</span>
                                <?php else: ?>
                                    <span class="badge badge-annulee">Désactivé</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form action="/admin/employes/<?= $actif ? 'desactiver' : 'reactiver' ?>" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_generer()) ?>">
                                    <input type="hidden" name="utilisateur_id" value="<?= (int) $emp['utilisateur_id'] ?>">

                                    <?php if ($actif): ?>
                                        <button type="submit" class="btn btn-outline btn-sm"
                                            aria-label="Désactiver le compte de <?= e($nom) ?>">
                                            Désactiver
                                        </button>
                                    <?php else: ?>
                                        <button type="submit" class="btn btn-primary btn-sm"
                                            aria-label="Réactiver le compte de <?= e($nom) ?>">
                                            Réactiver
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>

</div>

</main>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>