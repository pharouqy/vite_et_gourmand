<?php

declare(strict_types=1);

/**
 * Recalcule les statistiques de chaque menu depuis MySQL et met à jour
 * la collection MongoDB "stats_menus". Retourne le nombre de menus traités.
 * Peut être appelée autant de fois qu'on veut : le résultat est toujours le même.
 */
function stats_mongo_synchroniser(): int
{
    $pdo = getPDO();

    // 1. Commandes par menu (un menu sans commande ressort avec des zéros)
    $menus = $pdo->query("
        SELECT
            m.menu_id,
            m.titre,
            COUNT(c.numero_commande)                                  AS total_commandes,
            COALESCE(SUM(c.statut = 'annulée'), 0)                   AS commandes_annulees,
            COALESCE(SUM(CASE WHEN c.statut <> 'annulée'
                              THEN c.prix_menu + c.prix_livraison END), 0) AS ca_total
        FROM menu m
        LEFT JOIN commande c ON c.menu_id = m.menu_id
        GROUP BY m.menu_id, m.titre
    ")->fetchAll();

    // 2. Avis publiés par menu : requête à part, sinon les lignes
    //    de commande seraient multipliées par le nombre d'avis
    $avis = [];
    $lignes_avis = $pdo->query("
        SELECT c.menu_id, COUNT(*) AS total_avis, AVG(a.note) AS note_moyenne
        FROM avis a
        JOIN commande c ON c.numero_commande = a.commande_id
        WHERE a.statut = 'publié'
        GROUP BY c.menu_id
    ")->fetchAll();

    foreach ($lignes_avis as $ligne) {
        $avis[(int) $ligne['menu_id']] = $ligne;
    }

    // 3. Écriture dans MongoDB, un document par menu
    $collection = getMongoCollection('stats_menus');
    $ids = [];

    foreach ($menus as $m) {
        $id = (int) $m['menu_id'];
        $total = (int) $m['total_commandes'];
        $annulees = (int) $m['commandes_annulees'];
        $valides = $total - $annulees;
        $ids[] = $id;

        $collection->updateOne(
            ['menu_id' => $id],
            [
                '$set' => [
                    'titre' => (string) $m['titre'],
                    'stats.total_commandes' => $total,
                    'stats.commandes_annulees' => $annulees,
                    'stats.commandes_valides' => $valides,
                    'stats.taux_conversion' => $total > 0
                        ? round($valides / $total * 100, 2) : 0.0,
                    'stats.ca_total' => (float) $m['ca_total'],
                    'stats.note_moyenne' => round((float) ($avis[$id]['note_moyenne'] ?? 0), 2),
                    'stats.total_avis' => (int) ($avis[$id]['total_avis'] ?? 0),
                    'last_updated' => new MongoDB\BSON\UTCDateTime(),
                ],
                // Le compteur de vues n'est initialisé qu'à la création du document
                '$setOnInsert' => ['stats.total_vues' => 0],
            ],
            ['upsert' => true]
        );
    }

    // 4. Un menu supprimé dans MySQL ne doit plus apparaître dans les statistiques
    $collection->deleteMany(['menu_id' => ['$nin' => $ids]]);

    return count($menus);
}

/**
 * Lit les statistiques dans MongoDB (et non dans MySQL), un menu par ligne.
 */
function stats_mongo_menus(): array
{
    $lignes = [];

    $documents = getMongoCollection('stats_menus')->find([], [
        'sort' => ['menu_id' => 1],
    ]);

    foreach ($documents as $doc) {
        $s = $doc['stats'] ?? [];

        $lignes[] = [
            'menu_id' => (int) $doc['menu_id'],
            'titre' => (string) $doc['titre'],
            'commandes_valides' => (int) ($s['commandes_valides'] ?? 0),
            'commandes_annulees' => (int) ($s['commandes_annulees'] ?? 0),
            'ca_total' => (float) ($s['ca_total'] ?? 0),
            'note_moyenne' => (float) ($s['note_moyenne'] ?? 0),
            'total_avis' => (int) ($s['total_avis'] ?? 0),
        ];
    }

    return $lignes;
}

/**
 * À appeler après une écriture qui change les statistiques.
 * Ne lève JAMAIS d'exception : l'action de l'utilisateur (commande, annulation,
 * modération…) est déjà enregistrée, une panne de MongoDB ne doit pas la bloquer.
 */
function stats_mongo_maj(): void
{
    try {
        stats_mongo_synchroniser();
    } catch (Throwable $e) {
        error_log('[Stats MongoDB] Synchronisation impossible : ' . $e->getMessage());
    }
}