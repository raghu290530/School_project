<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

startSecureSession();

if (isLoggedIn()) {
    logActivity(getUserId(), 'logout', 'Déconnexion');
}

session_unset();
session_destroy();

header('Location: ' . SITE_URL . '/login.php');
exit;
