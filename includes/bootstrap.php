<?php
/**
 * Bootstrap — point d'initialisation commun à toutes les pages et tous les handlers.
 * Charge (dans l'ordre) :
 *   1. db.php        -> connexion PDO ($pdo) + classe Database + fonctions utilitaires
 *   2. session.php   -> démarrage de session sécurisé
 *   3. Auth_v2.php   -> classe Auth (initialisée avec $pdo)
 *
 * Toute page doit commencer par :
 *   require_once __DIR__ . '/../includes/bootstrap.php';   // depuis un sous-dossier
 *   require_once __DIR__ . '/includes/bootstrap.php';      // depuis la racine
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/Auth_v2.php';

if (isset($pdo)) {
    Auth::init($pdo);
}
