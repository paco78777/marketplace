<?php
// Page d'accueil : bannières, catégories, dernières annonces, types d'annonce
require_once 'includes/functions.php';

$categories = db()->query(
    "SELECT c.id, c.nom, COUNT(a.id) AS total
     FROM categories c
     LEFT JOIN annonces a ON a.categorie_id = c.id AND a.statut = 'disponible'
     GROUP BY c.id, c.nom ORDER BY c.id"
)->fetchAll();

$dernieres = db()->query(
    "SELECT a.*, c.nom AS categorie
     FROM annonces a
     JOIN categories c ON c.id = a.categorie_id
     JOIN utilisateurs u ON u.id = a.utilisateur_id
     WHERE a.statut = 'disponible' AND u.statut = 'actif'
     ORDER BY a.date_publication DESC, a.id DESC
     LIMIT 20"
)->fetchAll();

$par_type = db()->query(
    "SELECT a.type, COUNT(*) FROM annonces a JOIN utilisateurs u ON u.id = a.utilisateur_id
     WHERE a.statut = 'disponible' AND u.statut = 'actif' GROUP BY a.type"
)->fetchAll(PDO::FETCH_KEY_PAIR);

$prix_location_min = db()->query("SELECT MIN(prix) FROM annonces WHERE type = 'location' AND statut = 'disponible'")->fetchColumn();

$titre_page = 'Accueil';
require 'includes/header.php';
?>
<!-- ============ Bannières ============ -->
<section class="hero-zone">
    <div class="conteneur hero-grille">
        <div class="banniere banniere-principale">
            <div class="banniere-texte">
                <span class="surtitre">Rentrée, examens, déménagement…</span>
                <h1>Tout pour ton semestre,<br>entre étudiants</h1>
                <p>Livres, calculatrices, ordinateurs, meubles : achète d'occasion, loue ce qui te sert une fois ou échange ce que tu n'utilises plus.</p>
                <div class="banniere-actions">
                    <a class="bouton bouton-blanc" href="<?= url('annonces.php') ?>">Voir les annonces</a>
                    <a class="lien-fleche" href="<?= url('publier.php') ?>">Publier gratuitement <?= icone('chevron', 'icone mini') ?></a>
                </div>
            </div>
            <img class="banniere-image" src="<?= url('assets/img/hero-bureau.svg') ?>" alt="">
        </div>

        <div class="banniere banniere-jaune">
            <div class="banniere-texte">
                <span class="surtitre">Nouveau</span>
                <h2>Location dès<br><?= $prix_location_min !== false && $prix_location_min !== null ? e(format_tnd($prix_location_min)) : '2 TND' ?> / jour</h2>
                <p>Calculatrice pour un examen, appareil photo pour un projet…</p>
                <a class="bouton bouton-blanc" href="<?= url('annonces.php?type=location') ?>">Voir les locations</a>
            </div>
            <img class="banniere-image" src="<?= url('assets/img/hero-location.svg') ?>" alt="">
        </div>
    </div>
</section>

<div class="conteneur">
    <!-- ============ Catégories ============ -->
    <section class="section">
        <div class="section-titre">
            <h2>Parcourir par catégorie</h2>
            <a href="<?= url('annonces.php') ?>" class="lien-discret">Toutes les annonces <?= icone('chevron', 'icone mini') ?></a>
        </div>
        <div class="tuiles-categories">
            <?php foreach ($categories as $c): ?>
                <a class="tuile-categorie" href="<?= url('annonces.php?categorie=' . $c['id']) ?>">
                    <?= icone_categorie($c['nom']) ?>
                    <span><?= e($c['nom']) ?></span>
                    <small><?= (int) $c['total'] ?> annonce<?= $c['total'] > 1 ? 's' : '' ?></small>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ============ Dernières annonces ============ -->
    <section class="section">
        <div class="section-titre">
            <h2>Bons plans du moment</h2>
            <a href="<?= url('annonces.php') ?>" class="lien-discret">Tout voir <?= icone('chevron', 'icone mini') ?></a>
        </div>
        <?php if ($dernieres): ?>
            <div class="grille-cartes">
                <?php foreach ($dernieres as $a) echo carte_annonce($a); ?>
            </div>
            <div class="charger-plus">
                <a class="bouton bouton-secondaire" href="<?= url('annonces.php') ?>">Voir toutes les annonces <?= icone('chevron', 'icone mini') ?></a>
            </div>
        <?php else: ?>
            <p class="vide">Aucune annonce pour le moment. <a href="<?= url('publier.php') ?>">Publie la première !</a></p>
        <?php endif; ?>
    </section>

    <!-- ============ Les 4 types d'annonce ============ -->
    <section class="section">
        <div class="section-titre"><h2>Que veux-tu faire ?</h2></div>
        <div class="tuiles-types">
            <?php
            $types_accueil = [
                'vente'     => ['tag', 'Acheter d\'occasion', 'Des prix étudiants, négociables en direct.'],
                'location'  => ['cle', 'Louer pour quelques jours', 'Paie seulement le temps dont tu as besoin.'],
                'echange'   => ['echange', 'Échanger sans argent', 'Troque ce qui dort dans ton placard.'],
                'recherche' => ['loupe-plus', 'Trouver un objet précis', 'Publie ce que tu cherches, on te contacte.'],
            ];
            foreach ($types_accueil as $cle => [$ic, $titre, $texte]): ?>
                <a class="tuile-type tuile-<?= $cle ?>" href="<?= url('annonces.php?type=' . $cle) ?>">
                    <span class="tuile-type-icone"><?= icone($ic, 'icone grande') ?></span>
                    <strong><?= e($titre) ?></strong>
                    <span><?= e($texte) ?></span>
                    <small><?= (int) ($par_type[$cle] ?? 0) ?> annonce(s) <?= icone('chevron', 'icone mini') ?></small>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ============ Comment ça marche ============ -->
    <section class="section etapes">
        <div class="etapes-intro">
            <span class="surtitre">Simple et gratuit</span>
            <h2>Comment ça marche ?</h2>
            <p>Trois étapes, et l'affaire est conclue sur le campus.</p>
            <a class="bouton" href="<?= url(utilisateur() ? 'publier.php' : 'inscription.php') ?>"><?= utilisateur() ? 'Publier une annonce' : 'Créer mon compte' ?></a>
        </div>
        <ol class="etapes-liste">
            <li><span class="etape-icone"><?= icone('photo', 'icone grande') ?></span><strong>Publie ton annonce</strong><span>Une photo, un prix, et c'est en ligne en 2 minutes.</span></li>
            <li><span class="etape-icone"><?= icone('message', 'icone grande') ?></span><strong>Discute en privé</strong><span>Négocie et fixe le rendez-vous par la messagerie.</span></li>
            <li><span class="etape-icone"><?= icone('portefeuille', 'icone grande') ?></span><strong>Conclus sur le campus</strong><span>Paiement ou échange en main propre, en toute sécurité.</span></li>
        </ol>
    </section>
</div>
<?php require 'includes/footer.php'; ?>
