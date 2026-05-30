<?php
/**
 * ═══════════════════════════════════════════════════════
 *  UATM GASA FORMATION — config/db.php
 *  Configuration de la connexion à la base de données
 *  ⚠️  Ne jamais exposer ce fichier publiquement
 * ═══════════════════════════════════════════════════════
 */

/* ── Paramètres de connexion MySQL ── */
define('DB_HOST',    'localhost');       // Hôte (localhost pour XAMPP/WAMP)
define('DB_NAME',    'uatm_gasa_db');   // Nom de la base de données
define('DB_USER',    'root');           // Utilisateur MySQL (changer en prod)
define('DB_PASS',    '');               // Mot de passe MySQL (changer en prod)
define('DB_CHARSET', 'utf8mb4');        // Encodage UTF-8 complet

/* ── Paramètres Email ── */
define('ADMIN_EMAIL',   'info@uatm-gasa.com');
define('ADMIN_EMAIL_2', 'admissions@uatm-gasa.com');
define('SITE_NAME',     'UATM GASA Formation');
define('SITE_URL',      'https://uatm-gasa.com');

/* ── Anti-spam ── */
define('MAX_REQUESTS', 10);  // max tentatives par IP / 10 minutes

/**
 * Retourne une connexion PDO à la base de données.
 * Lance une exception en cas d'échec.
 */
function getDB(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST, DB_NAME, DB_CHARSET
    );
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    return $pdo;
}
?>