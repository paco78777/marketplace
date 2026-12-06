<?php
// F6 — Traitement des signalements
require_once __DIR__ . '/inc.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $id = (int) ($_POST['signalement_id'] ?? 0);
    $req = db()->prepare('SELECT s.*, a.utilisateur_id AS auteur_id FROM signalements s JOIN annonces a ON a.id = s.annonce_id WHERE s.id = ?');
    $req->execute([$id]);
    $s = $req->fetch();

    if ($s) {
        $action = $_POST['action'] ?? '';
        if ($action === 'masquer' || $action === 'bloquer') {
            db()->prepare("UPDATE annonces SET statut = 'masque' WHERE id = ?")->execute([$s['annonce_id']]);
        }
        if ($action === 'bloquer' && (int) $s['auteur_id'] !== (int) $admin['id']) {
            db()->prepare("UPDATE utilisateurs SET statut = 'bloque' WHERE id = ?")->execute([$s['auteur_id']]);
        }
        // Tous les signalements de cette annonce sont considérés comme traités
        db()->prepare("UPDATE signalements SET statut = 'traite' WHERE annonce_id = ?")->execute([$s['annonce_id']]);
        $messages = ['classer' => 'Signalement classé sans suite.', 'masquer' => 'Annonce masquée.', 'bloquer' => 'Annonce masquée et auteur bloqué.'];
        flash('succes', $messages[$action] ?? 'Signalement traité.');
    }
    rediriger('admin/signalements.php');
}

$vue = ($_GET['vue'] ?? '') === 'traites' ? 'traite' : 'en_attente';
$req = db()->prepare(
    'SELECT s.*, a.titre, a.statut AS statut_annonce, a.type,
            r.prenom AS rapporteur, auteur.prenom AS auteur_prenom, auteur.nom AS auteur_nom
     FROM signalements s
     JOIN annonces a ON a.id = s.annonce_id
     JOIN utilisateurs r ON r.id = s.utilisateur_id
     JOIN utilisateurs auteur ON auteur.id = a.utilisateur_id
     WHERE s.statut = ? ORDER BY s.id DESC'
);
$req->execute([$vue]);
$signalements = $req->fetchAll();

$titre_page = 'Signalements — Back-office';
require __DIR__ . '/../includes/header.php';
menu_admin('signalements.php');
?>
<div class="titre-ligne">
    <h1>Signalements</h1>
    <nav class="onglets">
        <a href="<?= url('admin/signalements.php') ?>" class="<?= $vue === 'en_attente' ? 'actif' : '' ?>">En attente</a>
        <a href="<?= url('admin/signalements.php?vue=traites') ?>" class="<?= $vue === 'traite' ? 'actif' : '' ?>">Traités</a>
    </nav>
</div>
<?php if (!$signalements): ?>
    <p class="vide">Aucun signalement <?= $vue === 'en_attente' ? 'en attente' : 'traité' ?>.</p>
<?php else: ?>
    <div class="tableau-conteneur">
        <table class="tableau">
            <thead><tr><th>Annonce</th><th>Motif</th><th>Signalé par</th><th>Date</th><th><?= $vue === 'en_attente' ? 'Décision' : 'Statut de l\'annonce' ?></th></tr></thead>
            <tbody>
            <?php foreach ($signalements as $s): ?>
                <tr>
                    <td><a href="<?= url('annonce.php?id=' . $s['annonce_id']) ?>"><?= e($s['titre']) ?></a><br>
                        <small>par <?= e($s['auteur_prenom'] . ' ' . $s['auteur_nom']) ?></small></td>
                    <td><?= e($s['motif']) ?></td>
                    <td><?= e($s['rapporteur']) ?></td>
                    <td><?= date_fr($s['date_signalement']) ?></td>
                    <td class="actions-ligne">
                        <?php if ($vue === 'en_attente'): ?>
                            <form method="post">
                                <?= csrf_champ() ?>
                                <input type="hidden" name="signalement_id" value="<?= $s['id'] ?>">
                                <button class="bouton bouton-petit bouton-secondaire" name="action" value="classer">Classer sans suite</button>
                                <button class="bouton bouton-petit" name="action" value="masquer">Masquer l'annonce</button>
                                <button class="bouton bouton-petit bouton-danger" name="action" value="bloquer" data-confirmer-bouton="Masquer l'annonce et bloquer son auteur ?">Bloquer l'auteur</button>
                            </form>
                        <?php else: ?>
                            <span class="statut statut-<?= e($s['statut_annonce']) ?>"><?= e(libelle_statut(['statut' => $s['statut_annonce'], 'type' => $s['type']])) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
