<?php
// Commun à toutes les pages du back-office : vérification du rôle admin + menu
require_once __DIR__ . '/../includes/functions.php';
$admin = exiger_admin();

function menu_admin(string $actif): void
{
    $pages = [
        'index.php'        => 'Tableau de bord',
        'utilisateurs.php' => 'Utilisateurs',
        'annonces.php'     => 'Annonces',
        'categories.php'   => 'Catégories',
        'signalements.php' => 'Signalements',
    ];
    $attente = (int) db()->query("SELECT COUNT(*) FROM signalements WHERE statut = 'en_attente'")->fetchColumn();
    echo '<nav class="menu-admin" aria-label="Back-office">';
    foreach ($pages as $fichier => $nom) {
        $badge = $fichier === 'signalements.php' && $attente ? ' <span class="pastille">' . $attente . '</span>' : '';
        echo '<a href="' . url('admin/' . $fichier) . '" class="' . ($fichier === $actif ? 'actif' : '') . '">' . e($nom) . $badge . '</a>';
    }
    echo '</nav>';
}
