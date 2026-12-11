<?php

declare(strict_types=1);

/**
 * Ajoute une ligne dans l'historique des statuts d'une commande.
 * Alimente la frise de suivi (client) et l'historique (employé).
 */
function historique_statut_ajouter(
    string $numero_commande,
    string $statut,
    ?string $commentaire = null
): void {
    getPDO()->prepare("
        INSERT INTO historique_statut_commande
            (numero_commande, statut, commentaire)
        VALUES (?, ?, ?)
    ")->execute([$numero_commande, $statut, $commentaire]);
}