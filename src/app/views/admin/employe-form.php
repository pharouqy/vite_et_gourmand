<?php
$titre_page = 'Nouvel employé';
require dirname(__DIR__) . '/partials/header.php';
?>

<div class="container py-xl">
    <div class="row justify-content-center">
        <div class="col-lg-6">

            <div class="d-flex align-items-center gap-3 mb-4">
                <a href="/admin/employes" class="btn btn-ghost btn-sm">← Retour</a>
                <h1 class="h4 mb-0" style="color:var(--color-primary);">
                    Nouvel employé
                </h1>
            </div>

            <div class="card">
                <div class="card-body">

                    <div class="alerte alerte-info" style="font-size:var(--font-size-sm);">
                        Vous ne choisissez pas de mot de passe. L'employé recevra un email
                        contenant un <strong>lien valable 48 heures</strong>, à usage unique,
                        pour définir le sien.
                    </div>

                    <form action="/admin/employes/creer" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_generer()) ?>">

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label for="prenom">Prénom *</label>
                                    <input type="text" id="prenom" name="prenom"
                                        value="<?= e((string) ($saisie['prenom'] ?? '')) ?>" required maxlength="100"
                                        autocomplete="off">
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label for="nom">Nom *</label>
                                    <input type="text" id="nom" name="nom"
                                        value="<?= e((string) ($saisie['nom'] ?? '')) ?>" required maxlength="100"
                                        autocomplete="off">
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="email">Adresse email *</label>
                            <input type="email" id="email" name="email"
                                value="<?= e((string) ($saisie['email'] ?? '')) ?>" required maxlength="150"
                                autocomplete="off">
                            <small class="text-muted">
                                C'est l'identifiant de connexion de l'employé.
                            </small>
                        </div>

                        <div class="form-group">
                            <label for="telephone">Téléphone *</label>
                            <input type="tel" id="telephone" name="telephone"
                                value="<?= e((string) ($saisie['telephone'] ?? '')) ?>" required maxlength="20"
                                autocomplete="off">
                        </div>

                        <button type="submit" class="btn btn-primary w-100 mt-2">
                            Créer le compte et envoyer l'invitation
                        </button>
                    </form>

                </div>
            </div>

        </div>
    </div>
</div>

</main>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>