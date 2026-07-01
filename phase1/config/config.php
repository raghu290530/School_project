<?php
// Database Configuration for CTEF
// Update these values for your OVH hosting environment

define('DB_HOST', 'localhost');
define('DB_NAME', 'ctef_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Site Configuration
define('SITE_URL', 'http://localhost/phase1');
define('SITE_NAME', 'Centre Tamoul d\'Enseignements en France');

// Session Configuration
define('SESSION_LIFETIME', 3600); // 1 hour

// Upload Configuration
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB

// Timezone
date_default_timezone_set('Europe/Paris');

// Error Reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
