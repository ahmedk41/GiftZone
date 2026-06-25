<?php
/**
 * GiftZone - Database Connection (PDO)
 * Secure database connection using PDO with prepared statements support
 */

require_once __DIR__ . '/config.php';

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET
    ];

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

} catch (PDOException $e) {
    // In production, log the error instead of displaying
    error_log("Database Connection Error: " . $e->getMessage());
    die('<div style="text-align:center;padding:50px;font-family:Inter,sans-serif;">
        <h2 style="color:#FF6B6B;">Database Connection Error</h2>
        <p>Unable to connect to the database. Please check your configuration.</p>
    </div>');
}
?>
