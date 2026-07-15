<?php
/**
 * Configuration de la base de données — Marelle
 * ------------------------------------------------
 * UNIQUE endroit à modifier pour l'hébergement.
 *
 * En local (XAMPP/WAMP) les valeurs par défaut suffisent.
 * En hébergement mutualisé / VPS, vous pouvez soit modifier
 * les valeurs ci-dessous, soit définir les variables
 * d'environnement : DB_HOST, DB_NAME, DB_USER, DB_PASS.
 */

return [
    'host'     => getenv('DB_HOST') ?: 'localhost',
    'dbname'   => getenv('DB_NAME') ?: 'educator_platform',
    'username' => getenv('DB_USER') ?: 'root',
    'password' => getenv('DB_PASS') ?: '',
    'charset'  => 'utf8mb4',
];
