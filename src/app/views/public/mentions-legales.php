<?php
$titre_page = 'Mentions légales';
require dirname(__DIR__) . '/partials/header.php';
?>

<div class="container py-xl">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <h1>Mentions légales</h1>
            <p class="text-muted">
                Conformément à la loi n° 2004-575 du 21 juin 2004 pour la confiance
                dans l'économie numérique.
            </p>

            <hr class="my-4">

            <h2 class="h4 mt-4">Éditeur du site</h2>
            <p>
                <strong><?= e(ENTREPRISE_NOM) ?></strong>,
                <?= e(ENTREPRISE_FORME) ?> au capital de <?= e(ENTREPRISE_CAPITAL) ?><br>
                Siège social : <?= e(ENTREPRISE_ADRESSE) ?><br>
                SIRET : <?= e(ENTREPRISE_SIRET) ?><br>
                Téléphone : <?= e(ENTREPRISE_TELEPHONE) ?><br>
                Email : <a href="mailto:<?= e(ENTREPRISE_EMAIL) ?>"><?= e(ENTREPRISE_EMAIL) ?></a>
            </p>

            <h2 class="h4 mt-4">Directeur de la publication</h2>
            <p><?= e(ENTREPRISE_DIRECTEUR) ?></p>

            <h2 class="h4 mt-4">Hébergeur</h2>
            <p>
                <?= e(HEBERGEUR_NOM) ?><br>
                <?= e(HEBERGEUR_LOCALISATION) ?><br>
                <a href="<?= e(HEBERGEUR_SITE) ?>" target="_blank" rel="noopener">
                    <?= e(HEBERGEUR_SITE) ?>
                </a>
            </p>

            <h2 class="h4 mt-4">Données personnelles (RGPD)</h2>
            <p>
                Conformément au Règlement général sur la protection des données (RGPD),
                vous disposez des droits suivants sur vos données :
            </p>
            <ul>
                <li><strong>Accès</strong> : consulter vos données depuis votre espace personnel.</li>
                <li><strong>Rectification</strong> : modifier vos informations depuis votre profil.</li>
                <li><strong>Effacement</strong> : demander la suppression de votre compte.</li>
                <li><strong>Portabilité</strong> : recevoir vos données dans un format lisible.</li>
                <li><strong>Opposition</strong> : vous opposer au traitement de vos données.</li>
            </ul>
            <p>
                <strong>Données collectées :</strong> nom, prénom, adresse email, téléphone,
                adresse postale, historique de vos commandes et avis.<br>
                <strong>Finalité :</strong> gestion de vos commandes et communication liée
                à vos prestations.<br>
                <strong>Durée de conservation :</strong> 3 ans après votre dernière activité.<br>
                <strong>Exercer vos droits :</strong>
                <a href="mailto:<?= e(ENTREPRISE_EMAIL) ?>"><?= e(ENTREPRISE_EMAIL) ?></a>
            </p>

            <h2 class="h4 mt-4">Cookies</h2>
            <p>
                Ce site utilise uniquement un cookie de session, indispensable au
                fonctionnement de votre espace personnel. Aucun cookie publicitaire ou
                de suivi n'est déposé.
            </p>

            <h2 class="h4 mt-4">Propriété intellectuelle</h2>
            <p>
                L'ensemble des contenus de ce site (textes, images, code) est protégé
                par le droit d'auteur. Toute reproduction sans autorisation est interdite.
            </p>

            <p class="mt-4">
                Voir aussi nos <a href="/cgv">conditions générales de vente</a>.
            </p>

        </div>
    </div>
</div>

</main>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>