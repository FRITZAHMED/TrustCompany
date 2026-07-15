<?php
/**
 * Protection de page - Inclusion rapide
 *
 * Utilisation (depuis la racine) :
 *   require_once __DIR__ . '/includes/require_auth.php';
 *   Auth::requireRole('admin');
 *
 * (Depuis un sous-dossier, utilisez directement includes/bootstrap.php
 *  puis Auth::requireAuth() / Auth::requireRole().)
 */

require_once __DIR__ . '/bootstrap.php';

if (!Auth::check()) {
    Auth::redirect(Auth::loginUrl());
}
