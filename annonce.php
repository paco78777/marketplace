<?php
// F3 — Détail d'une annonce (+ contact, favori, signalement)
require_once 'includes/functions.php';

$id = (int) ($_GET['id'] ?? 0);
$req = db()->prepare(
    'SELECT a.*, c.nom AS categorie,
            u.prenom, u.nom AS nom_annonceur, u.filiere, u.photo, u.date_inscription, u.statut AS statut_annonceur
     FROM annonces a
     JOIN categories c ON c.id = a.categorie_id
     JOIN utilisateurs u ON u.id = a.utilisateur_id
     WHERE a.id = ?'
);
$req->execute([$id]);
$a = $req->fetch();

$moi = utilisateur();
$est_proprietaire = $moi && (int) $moi['id'] === (int) ($a['utilisateur_id'] ?? 0);

// Une annonce masquée n'est visible que par son auteur et les administrateurs
if (!$a || (($a['statut'] === 'masque' || $a['statut_annonceur'] !== 'actif') && !$est_proprietaire && !est_admin())) {
    http_response_code(404);
    $titre_page = 'Annonce introuvable';
    require 'includes/header.php';
    echo '<p class="vide">Cette annonce n\'existe pas ou a été retirée. <a href="' . url('annonces.php') . '">Voir les annonces</a></p>';
    require 'includes/footer.php';
    exit;
}

$req = db()->prepare('SELECT chemin FROM photos WHERE annonce_id = ? ORDER BY id');
$req->execute([$id]);
$photos = $req->fetchAll(PDO::FETCH_COLUMN);

// Conversation déjà ouverte avec l'annonceur ?
$conversation_id = null;
if ($moi && !$est_proprietaire) {
    $req = db()->prepare('SELECT id FROM conversations WHERE annonce_id = ? AND acheteur_id = ?');
    $req->execute([$id, $moi['id']]);
    $conversation_id = $req->fetchColumn() ?: null;
}

// Après une transaction conclue, vendeur et acheteur peuvent se noter une fois
$peut_noter = false;
$nom_a_noter = '';
if ($moi && $a['statut'] === 'conclu' && $a['acheteur_id']) {
    $est_acheteur = (int) $a['acheteur_id'] === (int) $moi['id'];
    if ($est_proprietaire || $est_acheteur) {
        $req = db()->prepare('SELECT 1 FROM avis WHERE annonce_id = ? AND auteur_id = ?');
        $req->execute([$id, $moi['id']]);
        $peut_noter = !$req->fetchColumn();
        $req = db()->prepare('SELECT prenom FROM utilisateurs WHERE id = ?');
        $req->execute([$est_proprietaire ? $a['acheteur_id'] : $a['utilisateur_id']]);
        $nom_a_noter = (string) $req->fetchColumn();
    }
}

$titre_page = $a['titre'];
$description_page = mb_substr($a['description'], 0, 150);
require 'includes/header.php';

$messages_proposes = [
    'vente'     => 'Bonjour, ton annonce est-elle toujours disponible ?',
    'location'  => 'Bonjour, je voudrais louer cet objet. Quelles sont tes disponibilités ?',
    'echange'   => 'Bonjour, je suis intéressé par un échange. Je te propose : ',
    'recherche' => "Bonjour, j'ai ce que tu cherches : ",
];
?>
<p class="ariane"><a href="<?= url('annonces.php') ?>">Annonces</a> › <a href="<?= url('annonces.php?categorie=' . $a['categorie_id']) ?>"><?= e($a['categorie']) ?></a></p>

<div class="detail-grille">
    <section class="galerie">
        <?php if ($photos): ?>
            <img class="galerie-principale" src="<?= e(url('uploads/' . $photos[0])) ?>" alt="<?= e($a['titre']) ?>">
            <?php if (count($photos) > 1): ?>
                <div class="galerie-vignettes">
                    <?php foreach ($photos as $i => $p): ?>
                        <button type="button" class="vignette <?= $i === 0 ? 'actif' : '' ?>" data-src="<?= e(url('uploads/' . $p)) ?>">
                            <img src="<?= e(url('uploads/' . $p)) ?>" alt="Photo <?= $i + 1 ?>">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="sans-photo grand"><?= icone_categorie($a['categorie']) ?></div>
        <?php endif; ?>

        <h2>Description</h2>
        <p class="description"><?= nl2br(e($a['description'])) ?></p>
    </section>

    <aside class="detail-infos">
        <span class="badge badge-<?= e($a['type']) ?>"><?= e(TYPES[$a['type']]) ?></span>
        <?php if ($a['statut'] !== 'disponible'): ?>
            <span class="statut statut-<?= e($a['statut']) ?>"><?= e(libelle_statut($a)) ?></span>
        <?php endif; ?>
        <h1><?= e($a['titre']) ?></h1>
        <p class="prix grand"><?= e(texte_prix($a)) ?></p>
        <?php if ($a['type'] === 'location' && $a['caution'] !== null): ?>
            <p>Caution : <strong><?= e(format_tnd($a['caution'])) ?></strong></p>
        <?php endif; ?>
        <ul class="caracteristiques">
            <li><span>État</span> <?= e(ETATS[$a['etat']]) ?></li>
            <li><span>Catégorie</span> <?= e($a['categorie']) ?></li>
            <li><span>Publiée le</span> <?= date_fr($a['date_publication']) ?></li>
        </ul>

        <a class="annonceur" href="<?= url('utilisateur.php?id=' . $a['utilisateur_id']) ?>">
            <?= avatar(['photo' => $a['photo'], 'prenom' => $a['prenom']], 'moyen') ?>
            <span><strong><?= e($a['prenom'] . ' ' . mb_substr($a['nom_annonceur'], 0, 1) . '.') ?></strong>
                <small><?= e($a['filiere']) ?> · membre depuis <?= date('m/Y', strtotime($a['date_inscription'])) ?></small>
                <?= ligne_reputation((int) $a['utilisateur_id']) ?></span>
        </a>

        <?php if ($est_proprietaire): ?>
            <div class="actions">
                <a class="bouton" href="<?= url('publier.php?id=' . $a['id']) ?>">Modifier l'annonce</a>
                <a class="bouton bouton-secondaire" href="<?= url('mes-annonces.php') ?>">Gérer mes annonces</a>
            </div>
        <?php elseif (!$moi): ?>
            <a class="bouton bouton-large" href="<?= url('connexion.php') ?>">Se connecter pour contacter</a>
        <?php elseif ($a['statut'] === 'conclu'): ?>
            <p class="alerte alerte-info">Cette annonce est terminée.</p>
        <?php elseif ($conversation_id): ?>
            <a class="bouton bouton-large" href="<?= url('messages.php?c=' . $conversation_id) ?>">Voir la conversation</a>
        <?php else: ?>
            <form method="post" action="<?= url('messages.php') ?>" class="contact">
                <?= csrf_champ() ?>
                <input type="hidden" name="action" value="demarrer">
                <input type="hidden" name="annonce_id" value="<?= $a['id'] ?>">
                <label>Contacter <?= e($a['prenom']) ?>
                    <textarea name="contenu" rows="3" required maxlength="1000"><?= e($messages_proposes[$a['type']]) ?></textarea>
                </label>
                <button class="bouton bouton-large" type="submit"><?= icone('envoyer') ?> Envoyer le message</button>
            </form>
        <?php endif; ?>

        <?php if ($peut_noter): ?>
            <form method="post" action="<?= url('noter.php') ?>" class="form-avis">
                <?= csrf_champ() ?>
                <input type="hidden" name="annonce_id" value="<?= $a['id'] ?>">
                <p><strong>Note <?= e($nom_a_noter) ?></strong> pour cette transaction</p>
                <div class="choix-etoiles" role="radiogroup" aria-label="Note">
                    <?php for ($n = 5; $n >= 1; $n--): ?>
                        <input type="radio" name="note" value="<?= $n ?>" id="note-<?= $n ?>" required>
                        <label for="note-<?= $n ?>" title="<?= $n ?> étoile<?= $n > 1 ? 's' : '' ?>">★</label>
                    <?php endfor; ?>
                </div>
                <textarea name="commentaire" rows="2" maxlength="500" placeholder="Un mot sur la transaction (facultatif)" aria-label="Commentaire"></textarea>
                <button class="bouton bouton-large" type="submit">Envoyer mon avis</button>
            </form>
        <?php endif; ?>

        <?php if ($moi && !$est_proprietaire): ?>
            <div class="actions secondaires">
                <form method="post" action="<?= url('favoris.php') ?>">
                    <?= csrf_champ() ?>
                    <input type="hidden" name="annonce_id" value="<?= $a['id'] ?>">
                    <?php $fav = est_favori((int) $moi['id'], (int) $a['id']); ?>
                    <button class="bouton bouton-secondaire" type="submit"><?= icone('coeur') ?> <?= $fav ? 'Retirer des favoris' : 'Ajouter aux favoris' ?></button>
                </form>
                <details class="signaler">
                    <summary><?= icone('drapeau', 'icone mini') ?> Signaler l'annonce</summary>
                    <form method="post" action="<?= url('signaler.php') ?>">
                        <?= csrf_champ() ?>
                        <input type="hidden" name="annonce_id" value="<?= $a['id'] ?>">
                        <label>Motif
                            <select name="motif" required>
                                <option value="Arnaque ou fraude">Arnaque ou fraude</option>
                                <option value="Objet interdit">Objet interdit</option>
                                <option value="Contenu inapproprié">Contenu inapproprié</option>
                                <option value="Fausse annonce">Fausse annonce</option>
                                <option value="Autre">Autre</option>
                            </select>
                        </label>
                        <button class="bouton bouton-danger" type="submit">Envoyer le signalement</button>
                    </form>
                </details>
            </div>
        <?php endif; ?>

        <p class="conseil"><?= icone('bouclier') ?> Rencontrez-vous dans un lieu public du campus et vérifiez l'objet avant de payer.</p>
    </aside>
</div>
<?php require 'includes/footer.php'; ?>
