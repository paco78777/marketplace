<?php
// F2 — Gestion de ses annonces : statut, modification, suppression
require_once 'includes/functions.php';
$moi = exiger_connexion();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $id = (int) ($_POST['annonce_id'] ?? 0);

    // On vérifie toujours que l'annonce appartient à l'étudiant connecté
    $req = db()->prepare('SELECT * FROM annonces WHERE id = ? AND utilisateur_id = ?');
    $req->execute([$id, $moi['id']]);
    $annonce = $req->fetch();

    if (!$annonce) {
        flash('erreur', 'Annonce introuvable.');
    } elseif (($_POST['action'] ?? '') === 'statut') {
        $statut = $_POST['statut'] ?? '';
        if ($annonce['statut'] === 'masque') {
            flash('erreur', 'Cette annonce a été masquée par la modération.');
        } elseif (in_array($statut, ['disponible', 'reserve', 'conclu'], true)) {
            // L'acheteur n'a de sens que pour une annonce conclue
            if ($statut === 'conclu') {
                db()->prepare('UPDATE annonces SET statut = ? WHERE id = ?')->execute([$statut, $id]);
            } else {
                db()->prepare('UPDATE annonces SET statut = ?, acheteur_id = NULL WHERE id = ?')->execute([$statut, $id]);
            }
            flash('succes', 'Statut mis à jour : ' . libelle_statut(['statut' => $statut, 'type' => $annonce['type']]) . '.');
        }
    } elseif (($_POST['action'] ?? '') === 'acheteur') {
        // Avec qui l'affaire a été conclue : un étudiant qui a contacté l'annonceur pour cette annonce
        $acheteur = (int) ($_POST['acheteur_id'] ?? 0);
        $req = db()->prepare('SELECT 1 FROM conversations WHERE annonce_id = ? AND acheteur_id = ?');
        $req->execute([$id, $acheteur]);
        if ($annonce['statut'] === 'conclu' && $req->fetchColumn()) {
            db()->prepare('UPDATE annonces SET acheteur_id = ? WHERE id = ?')->execute([$acheteur, $id]);
            flash('succes', 'Transaction enregistrée : vous pouvez maintenant vous noter mutuellement depuis la page de l\'annonce.');
        }
    } elseif (($_POST['action'] ?? '') === 'supprimer') {
        $req = db()->prepare('SELECT chemin FROM photos WHERE annonce_id = ?');
        $req->execute([$id]);
        foreach ($req->fetchAll(PDO::FETCH_COLUMN) as $chemin) {
            supprimer_image($chemin);
        }
        // Les photos, conversations, favoris et signalements liés sont supprimés en cascade (ON DELETE CASCADE)
        db()->prepare('DELETE FROM annonces WHERE id = ?')->execute([$id]);
        flash('succes', 'Annonce supprimée.');
    }
    rediriger('mes-annonces.php');
}

$req = db()->prepare(
    'SELECT a.*, c.nom AS categorie,
            (SELECT COUNT(*) FROM conversations cv WHERE cv.annonce_id = a.id) AS nb_contacts,
            (SELECT COUNT(*) FROM favoris f WHERE f.annonce_id = a.id) AS nb_favoris,
            (SELECT prenom FROM utilisateurs u WHERE u.id = a.acheteur_id) AS prenom_acheteur
     FROM annonces a JOIN categories c ON c.id = a.categorie_id
     WHERE a.utilisateur_id = ?
     ORDER BY a.date_publication DESC, a.id DESC'
);
$req->execute([$moi['id']]);
$annonces = $req->fetchAll();

// Étudiants qui ont contacté l'annonceur, pour choisir avec qui l'affaire a été conclue
$req = db()->prepare('SELECT cv.annonce_id, u.id, u.prenom, u.nom FROM conversations cv JOIN utilisateurs u ON u.id = cv.acheteur_id WHERE cv.annonceur_id = ?');
$req->execute([$moi['id']]);
$contacts = [];
foreach ($req->fetchAll() as $c) {
    $contacts[$c['annonce_id']][] = $c;
}

$titre_page = 'Mes annonces';
require 'includes/header.php';
?>
<div class="titre-ligne">
    <h1>Mes annonces <small>(<?= count($annonces) ?>)</small></h1>
    <a class="bouton" href="<?= url('publier.php') ?>"><?= icone('plus') ?> Nouvelle annonce</a>
</div>

<?php if (!$annonces): ?>
    <p class="vide">Tu n'as encore rien publié. <a href="<?= url('publier.php') ?>">Publier ma première annonce</a></p>
<?php else: ?>
    <div class="tableau-conteneur">
        <table class="tableau">
            <thead>
                <tr><th>Annonce</th><th>Type</th><th>Prix</th><th>Intérêt</th><th>Statut</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($annonces as $a): ?>
                <tr>
                    <td><a href="<?= url('annonce.php?id=' . $a['id']) ?>"><strong><?= e($a['titre']) ?></strong></a><br>
                        <small><?= e($a['categorie']) ?> · <?= date_fr($a['date_publication']) ?></small></td>
                    <td><span class="badge badge-<?= e($a['type']) ?>"><?= e(TYPES[$a['type']]) ?></span></td>
                    <td><?= e(texte_prix($a)) ?></td>
                    <td><small><?= (int) $a['nb_contacts'] ?> contact(s)<br><?= (int) $a['nb_favoris'] ?> favori(s)</small></td>
                    <td>
                        <?php if ($a['statut'] === 'masque'): ?>
                            <span class="statut statut-masque">Masquée</span>
                        <?php else: ?>
                            <form method="post" class="form-ligne">
                                <?= csrf_champ() ?>
                                <input type="hidden" name="action" value="statut">
                                <input type="hidden" name="annonce_id" value="<?= $a['id'] ?>">
                                <select name="statut" class="auto-submit" aria-label="Statut">
                                    <?php foreach (['disponible', 'reserve', 'conclu'] as $s): ?>
                                        <option value="<?= $s ?>" <?= $a['statut'] === $s ? 'selected' : '' ?>><?= e(libelle_statut(['statut' => $s, 'type' => $a['type']])) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <noscript><button type="submit">OK</button></noscript>
                            </form>
                            <?php if ($a['statut'] === 'conclu' && $a['prenom_acheteur']): ?>
                                <small>avec <?= e($a['prenom_acheteur']) ?></small>
                            <?php elseif ($a['statut'] === 'conclu' && !empty($contacts[$a['id']])): ?>
                                <form method="post" class="form-ligne form-acheteur">
                                    <?= csrf_champ() ?>
                                    <input type="hidden" name="action" value="acheteur">
                                    <input type="hidden" name="annonce_id" value="<?= $a['id'] ?>">
                                    <select name="acheteur_id" aria-label="Conclu avec">
                                        <?php foreach ($contacts[$a['id']] as $c): ?>
                                            <option value="<?= $c['id'] ?>"><?= e($c['prenom'] . ' ' . $c['nom']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="bouton bouton-petit" type="submit">Conclu avec</button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td class="actions-ligne">
                        <a class="bouton bouton-petit bouton-secondaire" href="<?= url('publier.php?id=' . $a['id']) ?>">Modifier</a>
                        <form method="post" data-confirmer="Supprimer définitivement cette annonce ?">
                            <?= csrf_champ() ?>
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="annonce_id" value="<?= $a['id'] ?>">
                            <button class="bouton bouton-petit bouton-danger" type="submit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
