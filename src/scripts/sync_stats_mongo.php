<?php

declare(strict_types=1);

// ── Chargement des variables d'environnement ─────────────────────────
$env_path = dirname(__DIR__) . '/.env';

if (is_file($env_path)) {
    $lignes = file($env_path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lignes as $ligne) {
        if (str_starts_with(trim($ligne), '#') || !str_contains($ligne, '=')) {
            continue;
        }
        [$cle, $valeur] = explode('=', $ligne, 2);
        putenv(trim($cle) . '=' . trim($valeur));
    }
}


/**
 * Synchronise les statistiques MySQL vers MongoDB.
 * Usage : docker exec Vite_et_Gourmand php scripts/sync_stats_mongo.php
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../app/config/constants.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/config/mongo.php';
require_once __DIR__ . '/../app/models/stats_mongo_model.php';

$n = stats_mongo_synchroniser();

echo "✅ Statistiques MongoDB synchronisées : {$n} menu(s).\n";