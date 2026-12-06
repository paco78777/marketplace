<?php
// Connexion unique à la base de données avec PDO
require_once __DIR__ . '/../config/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = defined('DB_DSN') ? DB_DSN : 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // erreurs SQL => exceptions
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // résultats en tableaux associatifs
                PDO::ATTR_EMULATE_PREPARES   => false,                  // vraies requêtes préparées
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('<h1>Base de données inaccessible</h1><p>Vérifie que MySQL est démarré dans XAMPP '
               . 'et que la base <b>dealcampus</b> a été importée (fichier database/dealcampus.sql).</p>');
        }
    }
    return $pdo;
}
