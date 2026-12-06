<?php
// Profil public d'un étudiant : réputation, transactions, avis reçus et annonces en cours
require_once 'includes/functions.php';

$id = (int) ($_GET['id'] ?? 0);
$req = db()->prepare("SELECT id, prenom, nom, filiere, photo, date_inscription FROM utilisateurs WHERE id = ? AND statut = 'actif'");
$req->execute([$id]);
$u = $req->fetch();

if (!$u) {
    http_response_code(404);
    $titre_page = 'Profil introuvable';
    require 'includes/header.php';
    echo '<p class="vide">Ce profil n\'existe pas.</p>';
    require 'includes/footer.php';
    exit;
}

$req = db()->prepare(
    "SELECT a.*, c.nom AS categorie FROM annonces a JOIN categories c ON c.id = a.categorie_id
     WHERE a.utilisateur_id = ? AND a.statut IN ('disponible', 'reserve')
     ORDER BY a.date_publication DESC, a.id DESC"
);
$req->execute([$id]);
$annonces = $req->fetchAll();

$rep = reputation($id);

// Répartition des notes (combien de 5 étoiles, de 4 étoiles...)
$req = db()->prepare('SELECT note, COUNT(*) FROM avis WHERE cible_id = ? GROUP BY note');
$req->execute([$id]);
$repartition = $req->fetchAll(PDO::FETCH_KEY_PAIR);

$req = db()->prepare(
    'SELECT av.*, u.prenom, u.nom, u.photo, a.titre, a.id AS annonce_id
     FROM avis av JOIN utilisateurs u ON u.id = av.auteur_id JOIN annonces a ON a.id = av.annonce_id
     WHERE av.cible_id = ? ORDER BY av.date_avis DESC LIMIT 12'
);
$req->execute([$id]);
$avis = $req->fetchAll();

$titre_page = $u['prenom'] . ' ' . mb_substr($u['nom'], 0, 1) . '.';
require 'includes/header.php';
?>
<section class="profil-public">
    <?= avatar($u, 'tres-grand') ?>
    <div class="profil-identite">
        <h1><?= e($titre_page) ?></h1>
        <p><?= e($u['filiere']) ?> · membre depuis le <?= date_fr($u['date_inscription']) ?></p>
        <?= ligne_reputation($id) ?>
    </div>
    <div class="profil-chiffres">
        <div><strong><?= $rep['moyenne'] !== null ? number_format($rep['moyenne'], 1, ',', '') : '—' ?></strong><span>note moyenne</span></div>
        <div><strong><?= $rep['transactions'] ?></strong><span>transaction<?= $rep['transactions'] > 1 ? 's' : '' ?></span></div>
        <div><strong><?= count($annonces) ?></strong><span>annonce<?= count($annonces) > 1 ? 's' : '' ?> en cours</span></div>
    </div>
</section>

<div class="profil-colonnes">
    <section>
        <div class="section-titre"><h2>Annonces en cours</h2></div>
        <?php if ($annonces): ?>
            <div class="grille-cartes etroite">
                <?php foreach ($annonces as $a) echo carte_annonce($a); ?>
            </div>
        <?php else: ?>
            <p class="vide">Aucune annonce en cours.</p>
        <?php endif; ?>
    </section>

    <aside class="bloc-avis">
        <h2>Avis reçus <small>(<?= $rep['nb_avis'] ?>)</small></h2>
        <?php if ($rep['nb_avis']): ?>
            <div class="avis-resume">
                <div class="avis-note"><?= number_format($rep['moyenne'], 1, ',', '') ?><?= etoiles($rep['moyenne']) ?></div>
                <div class="avis-barres">
                    <?php for ($n = 5; $n >= 1; $n--): $nb = (int) ($repartition[$n] ?? 0); ?>
                        <div class="barre-ligne"><span><?= $n ?> ★</span>
                            <div class="barre"><div class="barre-remplie" style="width: <?= round($nb / $rep['nb_avis'] * 100) ?>%"></div></div>
                            <small><?= $nb ?></small></div>
                    <?php endfor; ?>
                </div>
            </div>
            <ul class="liste-avis">
                <?php foreach ($avis as $av): ?>
                    <li>
                        <div class="avis-entete">
                            <?= avatar($av, 'petit') ?>
                            <span><strong><?= e($av['prenom'] . ' ' . mb_substr($av['nom'], 0, 1) . '.') ?></strong>
                                <small><?= date_fr($av['date_avis']) ?> · <?= e($av['titre']) ?></small></span>
                            <?= etoiles((float) $av['note'], 'petites') ?>
                        </div>
                        <?php if ($av['commentaire']): ?><p><?= e($av['commentaire']) ?></p><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="vide">Pas encore d'avis. Les avis apparaissent après une transaction conclue.</p>
        <?php endif; ?>
    </aside>
</div>
<?php require 'includes/footer.php'; ?>
