<?php

declare(strict_types=1);

function admin_statistiques(): void
{
    require_role(ROLE_ADMIN);

    render('admin/statistiques', [
        'titre_page' => 'Statistiques',
    ]);
}

// Squelettes Sprint 4

// ══════════════════════════════════════════════════════
// COMPTES EMPLOYÉS — liste, désactivation, réactivation
// ══════════════════════════════════════════════════════

function admin_employes_liste(): void
{
    require_role(ROLE_ADMIN);

    render('admin/employes-liste', [
        'titre_page' => 'Comptes employés',
        'employes' => employes_liste(),
    ]);
}

function admin_employe_desactiver(): void
{
    _admin_employe_changer_actif(false);
}

function admin_employe_reactiver(): void
{
    _admin_employe_changer_actif(true);
}

/**
 * Traitement commun aux deux boutons.
 */
function _admin_employe_changer_actif(bool $actif): void
{
    require_role(ROLE_ADMIN);
    csrf_verifier();

    // employe_par_id() ne retourne que des employés : un identifiant de client
    // ou d'administrateur, même falsifié, donne "introuvable"
    $employe = employe_par_id((int) post_param('utilisateur_id', 0));

    if (!$employe) {
        _employe_flash_redirect('danger', 'Compte employé introuvable.', '/admin/employes');
    }

    $nom = trim($employe['prenom'] . ' ' . $employe['nom']);

    if (employe_changer_actif((int) $employe['utilisateur_id'], $actif)) {
        _employe_flash_redirect(
            'success',
            $actif
            ? "Le compte de {$nom} est réactivé."
            : "Le compte de {$nom} est désactivé.",
            '/admin/employes'
        );
    }

    // Rien n'a changé : le compte était déjà dans cet état
    _employe_flash_redirect(
        'info',
        $actif
        ? "Le compte de {$nom} est déjà actif."
        : "Le compte de {$nom} est déjà désactivé.",
        '/admin/employes'
    );
}

// ══════════════════════════════════════════════════════
// COMPTES EMPLOYÉS — création
// ══════════════════════════════════════════════════════

function admin_employe_creer_form(): void
{
    require_role(ROLE_ADMIN);

    // Saisie gardée après une erreur (usage unique)
    $saisie = $_SESSION['employe_saisie'] ?? [];
    unset($_SESSION['employe_saisie']);

    render('admin/employe-form', [
        'titre_page' => 'Nouvel employé',
        'saisie' => $saisie,
    ]);
}

function admin_employe_creer_traiter(): void
{
    require_role(ROLE_ADMIN);
    csrf_verifier();

    $donnees = [
        'nom' => post_param('nom', ''),
        'prenom' => post_param('prenom', ''),
        'email' => post_param('email', ''),
        'telephone' => post_param('telephone', ''),
    ];

    $erreurs = [];

    if (mb_strlen($donnees['prenom']) < 2 || mb_strlen($donnees['prenom']) > 100) {
        $erreurs[] = 'Le prénom doit contenir entre 2 et 100 caractères.';
    }
    if (mb_strlen($donnees['nom']) < 2 || mb_strlen($donnees['nom']) > 100) {
        $erreurs[] = 'Le nom doit contenir entre 2 et 100 caractères.';
    }
    if (
        !filter_var($donnees['email'], FILTER_VALIDATE_EMAIL)
        || mb_strlen($donnees['email']) > 150
    ) {
        $erreurs[] = 'L\'adresse email est invalide.';
    }
    if (!preg_match('/^[0-9+\-\s().]{8,20}$/', $donnees['telephone'])) {
        $erreurs[] = 'Le numéro de téléphone est invalide (8 à 20 caractères, chiffres uniquement).';
    }
    if (empty($erreurs) && utilisateur_email_existe($donnees['email'])) {
        $erreurs[] = 'Cette adresse email est déjà utilisée par un compte.';
    }

    if (!empty($erreurs)) {
        $saisie = $_POST;
        unset($saisie['csrf_token']);
        $_SESSION['employe_saisie'] = $saisie;

        _employe_flash_redirect('danger', implode(' ', $erreurs), '/admin/employes/creer');
    }

    // ── Création du compte, puis du lien d'invitation ──────────────
    $employe_id = employe_creer($donnees);

    $heures = 48;
    $token = token_creer($employe_id, $heures * 3600);
    $lien = (getenv('APP_URL') ?: 'http://localhost:8080')
        . '/reinitialisation?token=' . $token;

    $nom = trim($donnees['prenom'] . ' ' . $donnees['nom']);

    if (_admin_envoyer_invitation($donnees, $lien, $heures)) {
        _employe_flash_redirect(
            'success',
            "Compte créé pour {$nom}. Un email d'invitation lui a été envoyé.",
            '/admin/employes'
        );
    }

    // Le compte existe, mais le mail n'est pas parti
    _employe_flash_redirect(
        'danger',
        "Compte créé pour {$nom}, mais l'email n'a pas pu être envoyé. "
        . "Demandez-lui d'utiliser « Mot de passe oublié » avec l'adresse {$donnees['email']}.",
        '/admin/employes'
    );
}

/**
 * Envoie le mail d'invitation. Retourne true si le mail est parti.
 * Un échec est journalisé : le compte est déjà créé à ce stade.
 */
function _admin_envoyer_invitation(array $donnees, string $lien, int $heures): bool
{
    // Variables lues par le gabarit du mail
    $prenom = $donnees['prenom'];
    $email = $donnees['email'];

    $niveau_tampon = ob_get_level();

    try {
        $mail = creer_mailer();
        $mail->addAddress($email, $prenom . ' ' . $donnees['nom']);
        $mail->isHTML(true);
        $mail->Subject = 'Votre compte employé Vite & Gourmand';

        ob_start();
        require dirname(__DIR__) . '/mail_templates/compte_employe_cree.php';
        $mail->Body = ob_get_clean();

        $mail->AltBody = "Bonjour {$prenom},\n\n"
            . "Un compte employé Vite & Gourmand a été créé pour vous.\n"
            . "Identifiant : {$email}\n\n"
            . "Choisissez votre mot de passe (lien valable {$heures} h, à usage unique) :\n"
            . $lien;

        $mail->send();
        return true;

    } catch (Throwable $e) {
        // Referme uniquement les tampons ouverts par cette fonction
        while (ob_get_level() > $niveau_tampon) {
            ob_end_clean();
        }
        error_log('[Mail invitation employé] Échec : ' . $e->getMessage());
        return false;
    }
}

// ══════════════════════════════════════════════════════
// CHIFFRE D'AFFAIRES
// ══════════════════════════════════════════════════════

function admin_ca(): void
{
    require_role(ROLE_ADMIN);

    $menus = menus_liste();
    $erreurs = [];

    $menu_id = (int) get_param('menu_id', 0);
    $debut = (string) get_param('debut', '');
    $fin = (string) get_param('fin', '');

    // Un menu inconnu ne doit pas faire croire à un chiffre d'affaires nul
    $ids_menus = array_map('intval', array_column($menus, 'menu_id'));
    if ($menu_id !== 0 && !in_array($menu_id, $ids_menus, true)) {
        $erreurs[] = 'Menu inconnu : le filtre par menu est ignoré.';
        $menu_id = 0;
    }

    if ($debut !== '' && !_ca_date_valide($debut)) {
        $erreurs[] = 'Date de début invalide : elle est ignorée.';
        $debut = '';
    }
    if ($fin !== '' && !_ca_date_valide($fin)) {
        $erreurs[] = 'Date de fin invalide : elle est ignorée.';
        $fin = '';
    }

    // Les dates au format AAAA-MM-JJ se comparent correctement comme du texte
    if ($debut !== '' && $fin !== '' && $debut > $fin) {
        $erreurs[] = 'La date de début doit précéder la date de fin : la période est ignorée.';
        $debut = '';
        $fin = '';
    }

    $lignes = chiffre_affaires_par_menu([
        'menu_id' => $menu_id,
        'debut' => $debut,
        'fin' => $fin,
    ]);

    render('admin/chiffre-affaires', [
        'titre_page' => 'Chiffre d\'affaires',
        'menus' => $menus,
        'lignes' => $lignes,
        'total_ca' => round(array_sum(array_column($lignes, 'ca')), 2),
        'total_commandes' => (int) array_sum(array_column($lignes, 'nb_commandes')),
        'filtre_menu' => $menu_id,
        'filtre_debut' => $debut,
        'filtre_fin' => $fin,
        'erreurs' => $erreurs,
    ]);
}

/**
 * Une date est valide si elle a le format AAAA-MM-JJ ET existe vraiment
 * (le 2026-02-31 est refusé, alors qu'il passerait un simple test de format).
 */
function _ca_date_valide(string $valeur): bool
{
    $date = DateTime::createFromFormat('Y-m-d', $valeur);

    return $date !== false && $date->format('Y-m-d') === $valeur;
}