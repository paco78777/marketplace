<?php
// F6 — Gestion des utilisateurs : bloquer, débloquer, supprimer
require_once __DIR__ . '/inc.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $id = (int) ($_POST['utilisateur_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($id === (int) $admin['id']) {
        flash('erreur', 'Tu ne peux pas modifier ton propre compte ici.');
    } elseif ($action === 'bloquer' || $action === 'debloquer') {
        db()->prepare('UPDATE utilisateurs SET statut = ? WHERE id = ?')->execute([$action === 'bloquer' ? 'bloque' : 'actif', $id]);
        flash('succes', $action === 'bloquer' ? 'Utilisateur bloqué : ses annonces ne sont plus visibles.' : 'Utilisateur débloqué.');
    } elseif ($action === 'supprimer') {
        // On efface aussi les fichiers photos de ses annonces et de son profil
        $req = db()->prepare('SELECT p.chemin FROM photos p JOIN annonces a ON a.id = p.annonce_id WHERE a.utilisateur_id = ?');
        $req->execute([$id]);
        foreach ($req->fetchAll(PDO::FETCH_COLUMN) as $chemin) supprimer_image($chemin);
        $req = db()->prepare('SELECT photo FROM utilisateurs WHERE id = ?');
        $req->execute([$id]);
        supprimer_image($req->fetchColumn() ?: null);
        db()->prepare('DELETE FROM utilisateurs WHERE id = ?')->execute([$id]);
        flash('succes', 'Utilisateur et toutes ses données supprimés.');
    }
    rediriger('admin/utilisateurs.php');
}

$q = trim($_GET['q'] ?? '');
$sql = 'SELECT u.*, (SELECT COUNT(*) FROM annonces a WHERE a.utilisateur_id = u.id) AS nb_annonces FROM utilisateurs u';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?';
    $params = ["%$q%", "%$q%", "%$q%"];
}
$req = db()->prepare($sql . ' ORDER BY u.id DESC');
$req->execute($params);
$utilisateurs = $req->fetchAll();

$titre_page = 'Utilisateurs — Back-office';
require __DIR__ . '/../includes/header.php';
menu_admin('utilisateurs.php');
?>
<div class="titre-ligne">
    <h1>Utilisateurs <small>(<?= count($utilisateurs) ?>)</small></h1>
    <form method="get" class="form-ligne">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Nom ou e-mail…" aria-label="Rechercher un utilisateur">
        <button class="bouton bouton-secondaire" type="submit">Rechercher</button>
    </form>
</div>
<div class="tableau-conteneur">
    <table class="tableau">
        <thead><tr><th>Nom</th><th>E-mail</th><th>Filière</th><th>Annonces</th><th>Inscrit le</th><th>Statut</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($utilisateurs as $u): ?>
            <tr>
                <td><a href="<?= url('utilisateur.php?id=' . $u['id']) ?>"><?= e($u['prenom'] . ' ' . $u['nom']) ?></a>
                    <?php if ($u['role'] === 'admin'): ?> <span class="badge badge-recherche">Admin</span><?php endif; ?></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e($u['filiere']) ?></td>
                <td><?= (int) $u['nb_annonces'] ?></td>
                <td><?= date_fr($u['date_inscription']) ?></td>
                <td><span class="statut statut-<?= $u['statut'] === 'actif' ? 'disponible' : 'masque' ?>"><?= $u['statut'] === 'actif' ? 'Actif' : 'Bloqué' ?></span></td>
                <td class="actions-ligne">
                    <?php if ((int) $u['id'] !== (int) $admin['id']): ?>
                        <form method="post">
                            <?= csrf_champ() ?>
                            <input type="hidden" name="utilisateur_id" value="<?= $u['id'] ?>">
                            <?php if ($u['statut'] === 'actif'): ?>
                                <button class="bouton bouton-petit bouton-secondaire" name="action" value="bloquer">Bloquer</button>
                            <?php else: ?>
                                <button class="bouton bouton-petit bouton-secondaire" name="action" value="debloquer">Débloquer</button>
                            <?php endif; ?>
                        </form>
                        <form method="post" data-confirmer="Supprimer ce compte et toutes ses annonces ?">
                            <?= csrf_champ() ?>
                            <input type="hidden" name="utilisateur_id" value="<?= $u['id'] ?>">
                            <button class="bouton bouton-petit bouton-danger" name="action" value="supprimer">Supprimer</button>
                        </form>
                    <?php else: ?>
                        <small>(toi)</small>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
