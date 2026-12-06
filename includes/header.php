<?php
// En-tête commun : chaque page définit $titre_page (et éventuellement $description_page) avant l'include.
$moi = utilisateur();
$non_lus = $moi ? nb_messages_non_lus((int) $moi['id']) : 0;
$nb_fav = $moi ? nb_favoris((int) $moi['id']) : 0;
$page_active = basename($_SERVER['SCRIPT_NAME']);
$dans_admin = str_contains($_SERVER['SCRIPT_NAME'], '/admin/');
$type_actif = $page_active === 'annonces.php' ? ($_GET['type'] ?? '') : null;
$menu_categories = db()->query('SELECT id, nom FROM categories ORDER BY id')->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($titre_page ?? 'Accueil') . ' — DealCampus') ?></title>
    <meta name="description" content="<?= e($description_page ?? 'DealCampus : achète, vends, loue et échange des objets entre étudiants de ton université.') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Mulish:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    <link rel="icon" href="<?= url('assets/img/logo.svg') ?>" type="image/svg+xml">
</head>
<body>
<header class="entete">
    <!-- Ligne 1 : logo, recherche, raccourcis du compte -->
    <div class="conteneur entete-haut">
        <button class="menu-bouton" aria-label="Ouvrir le menu" aria-expanded="false"><?= icone('menu') ?></button>

        <a href="<?= url('index.php') ?>" class="logo">
            <img src="<?= url('assets/img/logo.svg') ?>" alt="" width="40" height="40">
            <span><strong>DealCampus</strong><small>Marketplace étudiante</small></span>
        </a>

        <form class="recherche" action="<?= url('annonces.php') ?>" method="get" role="search">
            <select name="categorie" aria-label="Catégorie">
                <option value="">Toutes catégories</option>
                <?php foreach ($menu_categories as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= (int) ($_GET['categorie'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="search" name="q" placeholder="Je cherche un livre, une calculatrice…" aria-label="Rechercher" value="<?= e($_GET['q'] ?? '') ?>">
            <button type="submit" aria-label="Lancer la recherche"><?= icone('recherche') ?></button>
        </form>

        <div class="raccourcis">
            <?php if ($moi): ?>
                <details class="compte">
                    <summary aria-label="Mon compte">
                        <?php if (photo_profil($moi)): ?>
                            <img class="avatar mini" src="<?= e(photo_profil($moi)) ?>" alt="">
                        <?php else: ?>
                            <?= icone('utilisateur') ?>
                        <?php endif; ?>
                    </summary>
                    <div class="compte-menu">
                        <p class="compte-nom"><strong><?= e($moi['prenom'] . ' ' . $moi['nom']) ?></strong><small><?= e($moi['email']) ?></small></p>
                        <a href="<?= url('mes-annonces.php') ?>"><?= icone('tag') ?> Mes annonces</a>
                        <a href="<?= url('profil.php') ?>"><?= icone('utilisateur') ?> Mon profil</a>
                        <?php if ($moi['role'] === 'admin'): ?>
                            <a href="<?= url('admin/index.php') ?>"><?= icone('tableau') ?> Back-office</a>
                        <?php endif; ?>
                        <a href="<?= url('deconnexion.php') ?>"><?= icone('sortie') ?> Déconnexion</a>
                    </div>
                </details>
                <a href="<?= url('favoris.php') ?>" class="raccourci" aria-label="Mes favoris">
                    <?= icone('coeur') ?><?php if ($nb_fav): ?><span class="compteur"><?= $nb_fav ?></span><?php endif; ?>
                </a>
                <a href="<?= url('messages.php') ?>" class="raccourci" aria-label="Mes messages">
                    <?= icone('message') ?><?php if ($non_lus): ?><span class="compteur alerte-compteur"><?= $non_lus ?></span><?php endif; ?>
                </a>
            <?php else: ?>
                <a href="<?= url('connexion.php') ?>" class="raccourci connexion-lien"><?= icone('utilisateur') ?><span>Connexion</span></a>
            <?php endif; ?>
            <a href="<?= url('publier.php') ?>" class="bouton bouton-publier"><?= icone('plus') ?><span>Publier</span></a>
        </div>
    </div>

    <!-- Ligne 2 : catégories et navigation -->
    <nav class="entete-bas" aria-label="Navigation principale">
        <div class="conteneur entete-bas-ligne">
            <details class="menu-categories">
                <summary class="bouton-categories"><?= icone('menu') ?> Parcourir par catégorie</summary>
                <div class="menu-categories-liste">
                    <?php foreach ($menu_categories as $c): ?>
                        <a href="<?= url('annonces.php?categorie=' . $c['id']) ?>"><?= icone_categorie($c['nom'], 'icone-cat petite') ?><?= e($c['nom']) ?></a>
                    <?php endforeach; ?>
                </div>
            </details>
            <div class="liens-nav">
                <a href="<?= url('annonces.php') ?>" class="<?= $type_actif === '' ? 'actif' : '' ?>"><?= icone('eclair') ?> Toutes les annonces</a>
                <a href="<?= url('annonces.php?type=vente') ?>" class="<?= $type_actif === 'vente' ? 'actif' : '' ?>"><?= icone('tag') ?> Ventes</a>
                <a href="<?= url('annonces.php?type=location') ?>" class="<?= $type_actif === 'location' ? 'actif' : '' ?>"><?= icone('cle') ?> Locations</a>
                <a href="<?= url('annonces.php?type=echange') ?>" class="<?= $type_actif === 'echange' ? 'actif' : '' ?>"><?= icone('echange') ?> Échanges</a>
                <a href="<?= url('annonces.php?type=recherche') ?>" class="<?= $type_actif === 'recherche' ? 'actif' : '' ?>"><?= icone('loupe-plus') ?> Recherches</a>
                <a href="<?= url('a-propos.php') ?>" class="<?= $page_active === 'a-propos.php' ? 'actif' : '' ?>"><?= icone('aide') ?> Comment ça marche</a>
            </div>
        </div>
    </nav>
</header>

<main class="principal <?= $page_active === 'index.php' && !$dans_admin ? 'accueil' : 'conteneur' ?>">
    <?php $flashs = lire_flash(); if ($flashs): ?>
        <div class="<?= $page_active === 'index.php' && !$dans_admin ? 'conteneur' : '' ?>">
            <?php foreach ($flashs as $f): ?>
                <div class="alerte alerte-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
