<?php

declare(strict_types=1);

/**
 * GET /api/menus
 * Retourne la liste des menus filtrés en JSON.
 * Utilisé par filtres-menus.js (AJAX sans rechargement)
 */
function api_menus_liste(): void
{
    $filtres = [
        'prix_max' => get_param('prix_max'),
        'prix_min' => get_param('prix_min'),
        'theme_id' => get_param('theme_id'),
        'regime_id' => get_param('regime_id'),
        'nb_personnes' => get_param('nb_personnes'),
    ];

    $menus = menus_liste($filtres);

    json_response([
        'success' => true,
        'count' => count($menus),
        'menus' => $menus,
    ]);
}

/**
 * GET /api/menus/detail
 * Retourne le détail d'un menu en JSON.
 */
function api_menu_detail(): void
{
    $menu_id = (int) get_param('id', 0);

    if (!$menu_id) {
        json_response(['success' => false, 'message' => 'ID manquant.'], 400);
    }

    $menu = menu_par_id($menu_id);

    if (!$menu) {
        json_response(['success' => false, 'message' => 'Menu introuvable.'], 404);
    }

    json_response(['success' => true, 'menu' => $menu]);
}

/**
 * GET /api/admin/stats-menus
 * Statistiques par menu, lues dans MongoDB (jamais dans MySQL).
 * Réservé à l'administrateur.
 */
function api_admin_stats(): void
{
    // Données internes : jamais mises en cache par le navigateur
    header('Cache-Control: no-store');

    if (!est_connecte()) {
        json_response(['success' => false, 'message' => 'Authentification requise.'], 401);
    }

    if (role_actuel() !== ROLE_ADMIN) {
        json_response(['success' => false, 'message' => 'Accès réservé à l\'administrateur.'], 403);
    }

    try {
        $menus = stats_mongo_menus();
    } catch (Throwable $e) {
        error_log('[API stats] MongoDB indisponible : ' . $e->getMessage());
        json_response(
            ['success' => false, 'message' => 'Statistiques momentanément indisponibles.'],
            503
        );
    }

    json_response([
        'success' => true,
        'source' => 'mongodb',
        'menus' => $menus,
    ]);
}