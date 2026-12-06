<?php
// F6 — Gestion des catégories : ajouter, renommer, supprimer
require_once __DIR__ . '/inc.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $action = $_POST['action'] ?? '';
    $nom = trim($_POST['nom'] ?? '');
    $id = (int) ($_POST['categorie_id'] ?? 0);

    try {
        if ($action === 'ajouter' && $nom !== '') {
            db()->prepare('INSERT INTO categories (nom) VALUES (?)')->execute([$nom]);
            flash('succes', 'Catégorie ajoutée.');
        } elseif ($action === 'renommer' && $nom !== '') {
            db()->prepare('UPDATE categories SET nom = ? WHERE id = ?')->execute([$nom, $id]);
            flash('succes', 'Catégorie renommée.');
        } elseif ($action === 'supprimer') {
            $req = db()->prepare('SELECT COUNT(*) FROM annonces WHERE categorie_id = ?');
            $req->execute([$id]);
            if ($req->fetchColumn() > 0) {
                flash('erreur', 'Impossible : des annonces utilisent encore cette catégorie.');
            } else {
                db()->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
                flash('succes', 'Catégorie supprimée.');
            }
        }
    } catch (PDOException $ex) {
        flash('erreur', 'Cette catégorie existe déjà.'); // nom en double (contrainte UNIQUE)
    }
    rediriger('admin/categories.php');
}

$categories = db()->query(
    'SELECT c.*, (SELECT COUNT(*) FROM annonces a WHERE a.categorie_id = c.id) AS nb FROM categories c ORDER BY c.nom'
)->fetchAll();

$titre_page = 'Catégories — Back-office';
require __DIR__ . '/../includes/header.php';
menu_admin('categories.php');
?>
<h1>Catégories</h1>
<form method="post" class="form-ligne bloc">
    <?= csrf_champ() ?>
    <input type="hidden" name="action" value="ajouter">
    <input type="text" name="nom" placeholder="Nouvelle catégorie" required maxlength="60" aria-label="Nom de la catégorie">
    <button class="bouton" type="submit">Ajouter</button>
</form>
<div class="tableau-conteneur">
    <table class="tableau">
        <thead><tr><th>Nom</th><th>Annonces</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($categories as $c): ?>
            <tr>
                <td>
                    <form method="post" class="form-ligne">
                        <?= csrf_champ() ?>
                        <input type="hidden" name="action" value="renommer">
                        <input type="hidden" name="categorie_id" value="<?= $c['id'] ?>">
                        <input type="text" name="nom" value="<?= e($c['nom']) ?>" required maxlength="60" aria-label="Nom">
                        <button class="bouton bouton-petit bouton-secondaire" type="submit">Renommer</button>
                    </form>
                </td>
                <td><?= (int) $c['nb'] ?></td>
                <td>
                    <form method="post" data-confirmer="Supprimer cette catégorie ?">
                        <?= csrf_champ() ?>
                        <input type="hidden" name="action" value="supprimer">
                        <input type="hidden" name="categorie_id" value="<?= $c['id'] ?>">
                        <button class="bouton bouton-petit bouton-danger" type="submit" <?= $c['nb'] ? 'disabled title="Catégorie utilisée"' : '' ?>>Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
