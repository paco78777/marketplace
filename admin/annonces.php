<?php
// F6 — Modération des annonces : masquer, réafficher, supprimer
require_once __DIR__ . '/inc.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $id = (int) ($_POST['annonce_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'masquer') {
        db()->prepare("UPDATE annonces SET statut = 'masque' WHERE id = ?")->execute([$id]);
        flash('succes', 'Annonce masquée.');
    } elseif ($action === 'reafficher') {
        db()->prepare("UPDATE annonces SET statut = 'disponible' WHERE id = ?")->execute([$id]);
        flash('succes', 'Annonce de nouveau visible.');
    } elseif ($action === 'supprimer') {
        $req = db()->prepare('SELECT chemin FROM photos WHERE annonce_id = ?');
        $req->execute([$id]);
        foreach ($req->fetchAll(PDO::FETCH_COLUMN) as $chemin) supprimer_image($chemin);
        db()->prepare('DELETE FROM annonces WHERE id = ?')->execute([$id]);
        flash('succes', 'Annonce supprimée.');
    }
    rediriger('admin/annonces.php' . (!empty($_POST['retour']) ? '?statut=' . urlencode($_POST['retour']) : ''));
}

$statuts = ['disponible' => 'Disponibles', 'reserve' => 'Réservées', 'conclu' => 'Conclues', 'masque' => 'Masquées'];
$filtre = array_key_exists($_GET['statut'] ?? '', $statuts) ? $_GET['statut'] : '';

$sql = 'SELECT a.*, c.nom AS categorie, u.prenom, u.nom AS nom_auteur,
               (SELECT COUNT(*) FROM signalements s WHERE s.annonce_id = a.id AND s.statut = \'en_attente\') AS nb_signalements
        FROM annonces a JOIN categories c ON c.id = a.categorie_id JOIN utilisateurs u ON u.id = a.utilisateur_id';
$params = [];
if ($filtre) {
    $sql .= ' WHERE a.statut = ?';
    $params[] = $filtre;
}
$req = db()->prepare($sql . ' ORDER BY a.date_publication DESC, a.id DESC');
$req->execute($params);
$annonces = $req->fetchAll();

$titre_page = 'Annonces — Back-office';
require __DIR__ . '/../includes/header.php';
menu_admin('annonces.php');
?>
<div class="titre-ligne">
    <h1>Annonces <small>(<?= count($annonces) ?>)</small></h1>
    <nav class="onglets">
        <a href="<?= url('admin/annonces.php') ?>" class="<?= $filtre === '' ? 'actif' : '' ?>">Toutes</a>
        <?php foreach ($statuts as $cle => $nom): ?>
            <a href="<?= url('admin/annonces.php?statut=' . $cle) ?>" class="<?= $filtre === $cle ? 'actif' : '' ?>"><?= e($nom) ?></a>
        <?php endforeach; ?>
    </nav>
</div>
<div class="tableau-conteneur">
    <table class="tableau">
        <thead><tr><th>Annonce</th><th>Type</th><th>Auteur</th><th>Publiée</th><th>Statut</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($annonces as $a): ?>
            <tr>
                <td><a href="<?= url('annonce.php?id=' . $a['id']) ?>"><?= e($a['titre']) ?></a><br><small><?= e($a['categorie']) ?></small>
                    <?php if ($a['nb_signalements']): ?><br><span class="statut statut-masque"><?= (int) $a['nb_signalements'] ?> signalement(s)</span><?php endif; ?></td>
                <td><span class="badge badge-<?= e($a['type']) ?>"><?= e(TYPES[$a['type']]) ?></span></td>
                <td><?= e($a['prenom'] . ' ' . $a['nom_auteur']) ?></td>
                <td><?= date_fr($a['date_publication']) ?></td>
                <td><span class="statut statut-<?= e($a['statut']) ?>"><?= e(libelle_statut($a)) ?></span></td>
                <td class="actions-ligne">
                    <form method="post">
                        <?= csrf_champ() ?>
                        <input type="hidden" name="annonce_id" value="<?= $a['id'] ?>">
                        <input type="hidden" name="retour" value="<?= e($filtre) ?>">
                        <?php if ($a['statut'] === 'masque'): ?>
                            <button class="bouton bouton-petit bouton-secondaire" name="action" value="reafficher">Réafficher</button>
                        <?php else: ?>
                            <button class="bouton bouton-petit bouton-secondaire" name="action" value="masquer">Masquer</button>
                        <?php endif; ?>
                    </form>
                    <form method="post" data-confirmer="Supprimer définitivement cette annonce ?">
                        <?= csrf_champ() ?>
                        <input type="hidden" name="annonce_id" value="<?= $a['id'] ?>">
                        <input type="hidden" name="retour" value="<?= e($filtre) ?>">
                        <button class="bouton bouton-petit bouton-danger" name="action" value="supprimer">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
