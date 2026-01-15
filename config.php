<?php
// config.php - Add these constants
define('CURRENCY_SYMBOL', 'PKR ');
define('CURRENCY_CODE', 'PKR');
define('SITE_NAME', 'FIS Smart Donation System');

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'fis_app');

// Site settings
define('ITEMS_PER_PAGE', 20);
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_FILE_TYPES', 'jpg,jpeg,png,gif,pdf,doc,docx');

// User roles
define('ROLE_ADMIN', 'admin');
define('ROLE_MANAGER', 'manager');
define('ROLE_USER', 'user');
?>