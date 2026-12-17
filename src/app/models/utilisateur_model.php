<?php

declare(strict_types=1);

/**
 * Vérifie si un email est déjà utilisé en base.
 */
function utilisateur_email_existe(string $email): bool
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM utilisateur WHERE email = ?');
    $stmt->execute([$email]);
    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Insère un nouvel utilisateur en base.
 * Retourne l'ID de l'utilisateur créé.
 */
function utilisateur_creer(array $donnees): int
{
    $pdo = getPDO();
    $stmt = $pdo->prepare("
        INSERT INTO utilisateur
            (nom, prenom, email, password, telephone,
             adresse_postale, ville, pays, role_id, actif)
        VALUES
            (:nom, :prenom, :email, :password, :telephone,
             :adresse_postale, :ville, :pays, :role_id, 1)
    ");

    $stmt->execute([
        ':nom' => $donnees['nom'],
        ':prenom' => $donnees['prenom'],
        ':email' => $donnees['email'],
        ':password' => $donnees['password'], // déjà hashé
        ':telephone' => $donnees['telephone'],
        ':adresse_postale' => $donnees['adresse_postale'],
        ':ville' => $donnees['ville'],
        ':pays' => $donnees['pays'],
        ':role_id' => ROLE_CLIENT,           // toujours Client à l'inscription
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Récupère un utilisateur par son email, ou null s'il n'existe pas.
 * Par défaut, seuls les comptes actifs sont retournés. La connexion demande
 * aussi les comptes désactivés ($actifs_seulement = false) pour pouvoir
 * leur afficher un message explicite.
 */
function utilisateur_par_email(string $email, bool $actifs_seulement = true): ?array
{
    $sql = 'SELECT * FROM utilisateur WHERE email = ?';

    if ($actifs_seulement) {
        $sql .= ' AND actif = 1';
    }

    $stmt = getPDO()->prepare($sql);
    $stmt->execute([$email]);
    $result = $stmt->fetch();

    return $result ?: null;
}

/**
 * Récupère un utilisateur par son ID.
 */
function utilisateur_par_id(int $id): ?array
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT * FROM utilisateur WHERE utilisateur_id = ?');
    $stmt->execute([$id]);
    $result = $stmt->fetch();
    return $result ?: null;
}

/**
 * Met à jour le mot de passe d'un utilisateur.
 */
function utilisateur_maj_password(int $utilisateur_id, string $hash): void
{
    $pdo = getPDO();
    $pdo->prepare('UPDATE utilisateur SET password = ? WHERE utilisateur_id = ?')
        ->execute([$hash, $utilisateur_id]);
}

/**
 * Met à jour le profil d'un utilisateur.
 */
function utilisateur_modifier_profil(int $id, array $d): void
{
    getPDO()->prepare("
        UPDATE utilisateur
        SET nom=?, prenom=?, telephone=?,
            adresse_postale=?, ville=?, pays=?
        WHERE utilisateur_id=?
    ")->execute([
                $d['nom'],
                $d['prenom'],
                $d['telephone'],
                $d['adresse_postale'],
                $d['ville'],
                $d['pays'],
                $id,
            ]);
}

/**
 * Comptes employés (rôle 2), les comptes actifs d'abord.
 */
function employes_liste(): array
{
    $stmt = getPDO()->prepare("
        SELECT utilisateur_id, nom, prenom, email, telephone, actif
        FROM utilisateur
        WHERE role_id = ?
        ORDER BY actif DESC, nom, prenom
    ");
    $stmt->execute([ROLE_EMPLOYE]);

    return $stmt->fetchAll();
}

/**
 * Un employé par son identifiant, ou null.
 * Filtre sur le rôle : cette fonction ne retourne jamais un client ni un admin.
 */
function employe_par_id(int $utilisateur_id): ?array
{
    $stmt = getPDO()->prepare("
        SELECT * FROM utilisateur
        WHERE utilisateur_id = ? AND role_id = ?
    ");
    $stmt->execute([$utilisateur_id, ROLE_EMPLOYE]);
    $employe = $stmt->fetch();

    return $employe ?: null;
}

/**
 * Crée un compte employé. Retourne son identifiant.
 * $d : nom, prenom, email, telephone.
 *
 * Le mot de passe est un secret aléatoire que personne ne connaît :
 * le compte est inutilisable tant que l'employé n'a pas défini le sien
 * via le lien d'invitation.
 */
function employe_creer(array $d): int
{
    $pdo = getPDO();

    $inutilisable = password_hash(bin2hex(random_bytes(32)), PASSWORD_BCRYPT);

    $pdo->prepare("
        INSERT INTO utilisateur
            (nom, prenom, email, password, telephone,
             adresse_postale, ville, pays, role_id, actif)
        VALUES
            (:nom, :prenom, :email, :password, :telephone,
             :adresse, :ville, :pays, :role, 1)
    ")->execute([
                ':nom' => $d['nom'],
                ':prenom' => $d['prenom'],
                ':email' => $d['email'],
                ':password' => $inutilisable,
                ':telephone' => $d['telephone'],
                // Adresse professionnelle : celle de l'entreprise
                ':adresse' => 'Siège Vite & Gourmand',
                ':ville' => 'Bordeaux',
                ':pays' => 'France',
                ':role' => ROLE_EMPLOYE,
            ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Active ou désactive un compte employé.
 * Retourne true si l'état a changé, false sinon (compte déjà dans cet état,
 * identifiant inexistant, ou compte qui n'est pas un employé).
 */
function employe_changer_actif(int $utilisateur_id, bool $actif): bool
{
    $stmt = getPDO()->prepare("
        UPDATE utilisateur
        SET actif = ?
        WHERE utilisateur_id = ? AND role_id = ?
    ");
    $stmt->execute([$actif ? 1 : 0, $utilisateur_id, ROLE_EMPLOYE]);

    return $stmt->rowCount() === 1;
}

/**
 * Le compte est-il actif ? Un compte supprimé est considéré inactif.
 * Servira à couper l'accès d'une session déjà ouverte (fichier 5).
 */
function utilisateur_est_actif(int $utilisateur_id): bool
{
    $stmt = getPDO()->prepare(
        'SELECT actif FROM utilisateur WHERE utilisateur_id = ?'
    );
    $stmt->execute([$utilisateur_id]);

    return (int) $stmt->fetchColumn() === 1;
}