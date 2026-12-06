<?php
// =====================================================================
//  Configuration de DealCampus
//  Adapte ces valeurs à ton installation XAMPP si besoin.
// =====================================================================

// Connexion MySQL (valeurs par défaut de XAMPP)
define('DB_HOST', 'localhost');
define('DB_NAME', 'dealcampus');
define('DB_USER', 'root');
define('DB_PASS', '');

// Adresse du site : le dossier doit s'appeler "dealcampus" dans htdocs
// -> le site s'ouvre sur http://localhost/dealcampus/
define('BASE_URL', '/dealcampus');

// Dossier où sont rangées les photos envoyées
define('UPLOAD_DIR', __DIR__ . '/../uploads');

// Règles sur les photos
define('PHOTO_MAX_TAILLE', 2 * 1024 * 1024); // 2 Mo
define('PHOTO_MAX_NOMBRE', 4);

// Nombre d'annonces par page
define('ANNONCES_PAR_PAGE', 24);

date_default_timezone_set('Africa/Tunis');
