<?php
// ============================================
// CONFIGURATION BASE DE DONNÉES
// ============================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'mairie_gestion_personnel');
define('DB_USER', 'root');        // Modifier selon votre config
define('DB_PASS', '');            // Modifier selon votre config
define('DB_CHARSET', 'utf8mb4');

define('SITE_NAME', 'Mairie - Gestion du Personnel');
define('SITE_VERSION', '2.0');

// Connexion PDO
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Erreur de connexion BD: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

// Session (simplifiée - sans login)
session_start();

// Formatage
function formatMoney($amount) {
    return number_format($amount, 0, ',', ' ') . ' FCFA';
}

function formatDate($date) {
    if (!$date) return '-';
    return date('d/m/Y', strtotime($date));
}

function age($date_naissance) {
    return date_diff(date_create($date_naissance), date_create('today'))->y;
}

function anciennete($date_embauche) {
    $diff = date_diff(date_create($date_embauche), date_create('today'));
    $years = $diff->y;
    $months = $diff->m;
    if ($years > 0) return $years . ' an' . ($years > 1 ? 's' : '') . ($months > 0 ? ' ' . $months . ' mois' : '');
    return $months . ' mois';
}

function statutBadge($statut) {
    $classes = [
        'Actif'       => 'badge-success',
        'Suspendu'    => 'badge-warning',
        'Retraité'    => 'badge-secondary',
        'Démissionné' => 'badge-danger',
        'Payé'        => 'badge-success',
        'En attente'  => 'badge-warning',
        'Approuvée'   => 'badge-success',
        'Refusée'     => 'badge-danger',
        'Présent'     => 'badge-success',
        'Absent'      => 'badge-danger',
        'Retard'      => 'badge-warning',
        'Mission'     => 'badge-info',
        'Congé'       => 'badge-secondary',
    ];
    $class = $classes[$statut] ?? 'badge-secondary';
    return "<span class=\"badge $class\">$statut</span>";
}

function generateMatricule() {
    $db = getDB();
    $stmt = $db->query("SELECT MAX(CAST(SUBSTRING(matricule, 2) AS UNSIGNED)) as max_id FROM agents WHERE matricule REGEXP '^M[0-9]+'");
    $row = $stmt->fetch();
    $next = ($row['max_id'] ?? 0) + 1;
    return 'M' . str_pad($next, 3, '0', STR_PAD_LEFT);
}
